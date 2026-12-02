<?php
/**
 * AiProfile Inside: how often ChatGPT and other AI read the answers page
 * (since 1.4.0).
 *
 * Opt-in, off by default, also on a site that updates: the owner ticks "See
 * how often ChatGPT and other AI read your page" when he connects or on the
 * settings screen (setting `visits`). Without that nothing is sent.
 *
 * Ticking it registers the site with AiProfile the way automatic updates and
 * the question form do (includes/site-link.php): a random secret, of which
 * AiProfile keeps a hash, confirmed by AiProfile's signed hello ping. Every
 * report carries that secret, so nobody else can report visits for this site.
 * Until the hello ping confirmed the site, nothing is sent.
 *
 * With it, each time the answers of the connected profile are shown on the
 * front end (the shortcode; not in the admin, a preview, a page builder's
 * editor, the REST API, a feed or an embed), the plugin reports: the
 * visitor's full user agent, the page address without its query string, the
 * referring site (its address and path when it is this site, only the site
 * otherwise), the request method, whether a user is logged in, the time, the
 * plugin version and the profile key. Never an IP address, and no cookie is
 * read or set. Server side because AI crawlers do not load images or
 * scripts; a page served from a page cache runs no PHP and is not counted.
 *
 * The page never waits for it. Where the server can hand the page to the
 * visitor early (fastcgi_finish_request() or litespeed_finish_request()), the
 * report goes on the shutdown hook after that, non-blocking, with a 1 second
 * timeout. Elsewhere (mod_php and the like) nothing is sent during the
 * visitor's request: the report goes into a small queue (an option, not
 * autoloaded, at most the last AIPROFILE_INSIDE_VISIT_QUEUE_MAX) and WP-Cron
 * sends the queue in batches in its own request. The queue is changed only
 * under a short lock (aiprofile_inside_visit_lock()), so two views at once or
 * a view during a send do not lose a report. One report per request, however
 * often the shortcode runs. The page address and the referrer are at most
 * 512 characters, the user agent at most 1024, so a batch stays well under
 * what AiProfile reads (AIPROFILE_INSIDE_VISIT_BATCH_BYTES).
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Where the reports go, on the AiProfile origin. */
define( 'AIPROFILE_INSIDE_VISIT_PATH', '/api/v1/wp-visit' );
/** Option with the reports waiting for WP-Cron. Not autoloaded. */
define( 'AIPROFILE_INSIDE_VISIT_QUEUE_OPTION', 'aiprofile_inside_visit_queue' );
/** The most reports kept waiting; older ones go first. AiProfile takes this many in one batch. */
define( 'AIPROFILE_INSIDE_VISIT_QUEUE_MAX', 50 );
/** The WP-Cron event that sends the queue. */
define( 'AIPROFILE_INSIDE_VISIT_FLUSH_EVENT', 'aiprofile_inside_flush_visits' );
/** The option row used as a lock around the queue. */
define( 'AIPROFILE_INSIDE_VISIT_LOCK_OPTION', 'aiprofile_inside_visit_lock' );
/** A lock older than this many seconds is left over from a request that died. */
define( 'AIPROFILE_INSIDE_VISIT_LOCK_STALE', 10 );
/** The most bytes of JSON in one batch; AiProfile reads up to 64 KB. */
define( 'AIPROFILE_INSIDE_VISIT_BATCH_BYTES', 60000 );
/** The longest page address or referrer sent. */
define( 'AIPROFILE_INSIDE_VISIT_URL_MAX', 512 );

/**
 * Is this a front-end view of a page, the only kind we report? Not the admin,
 * AJAX, cron, the REST API, XML-RPC, a JSON request, a preview, a feed, an
 * embed, the Customizer, or a page builder's editor or preview.
 *
 * @return bool
 */
function aiprofile_inside_visit_counts() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return false;
	}
	if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) || wp_is_json_request() ) {
		return false;
	}
	if ( is_preview() || is_feed() || is_embed() || is_customize_preview() ) {
		return false;
	}
	// Page builders: Elementor, Divi, Beaver Builder, Oxygen, Bricks.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- only reads whether a builder is open.
	foreach ( array( 'elementor-preview', 'et_fb', 'fl_builder', 'ct_builder' ) as $param ) {
		if ( isset( $_GET[ $param ] ) ) {
			return false;
		}
	}
	if ( isset( $_GET['bricks'] ) && 'run' === sanitize_key( wp_unslash( $_GET['bricks'] ) ) ) {
		return false;
	}
	// phpcs:enable
	return true;
}

/**
 * The report waiting to be sent at shutdown. Set once per request.
 *
 * @param array|null $report The report to keep; null only reads.
 * @return array The kept report, or an empty array.
 */
function aiprofile_inside_visit_queue( $report = null ) {
	static $kept = array();
	if ( is_array( $report ) && empty( $kept ) ) {
		$kept = $report;
	}
	return $kept;
}

/**
 * The site's own scheme, host and port, as the home URL has them.
 *
 * @return string Such as https://www.example.nl, or ''.
 */
function aiprofile_inside_visit_site_origin() {
	$home = wp_parse_url( home_url( '/' ) );
	if ( empty( $home['host'] ) ) {
		return '';
	}
	return ( isset( $home['scheme'] ) ? $home['scheme'] : 'https' ) . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . (int) $home['port'] : '' );
}

/**
 * The address of the page being shown: the site's own origin with the
 * requested path. No query string and no fragment: those can hold search
 * terms, order keys or an email address.
 *
 * @return string
 */
function aiprofile_inside_visit_page_url() {
	$origin = aiprofile_inside_visit_site_origin();
	if ( '' === $origin ) {
		return '';
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only the path is kept, through esc_url_raw below.
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$path = '' !== $path && 0 === strpos( $path, '/' ) ? $path : '/';
	return substr( esc_url_raw( $origin . $path, array( 'http', 'https' ) ), 0, AIPROFILE_INSIDE_VISIT_URL_MAX );
}

/**
 * Where the visitor came from: the address and path when it is this site
 * itself, only the scheme and host for any other site, never a query string.
 *
 * @return string
 */
function aiprofile_inside_visit_referrer() {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- reduced to scheme, host and path below.
	$raw = isset( $_SERVER['HTTP_REFERER'] ) ? (string) wp_unslash( $_SERVER['HTTP_REFERER'] ) : '';
	$ref = wp_parse_url( $raw );
	if ( ! is_array( $ref ) || empty( $ref['host'] ) || empty( $ref['scheme'] ) || ! in_array( strtolower( $ref['scheme'] ), array( 'http', 'https' ), true ) ) {
		return '';
	}
	$origin = strtolower( $ref['scheme'] ) . '://' . $ref['host'] . ( isset( $ref['port'] ) ? ':' . (int) $ref['port'] : '' );
	$own    = preg_replace( '/^www\./', '', strtolower( (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ) ) );
	if ( preg_replace( '/^www\./', '', strtolower( $ref['host'] ) ) === $own ) {
		return substr( esc_url_raw( $origin . ( isset( $ref['path'] ) ? $ref['path'] : '/' ), array( 'http', 'https' ) ), 0, AIPROFILE_INSIDE_VISIT_URL_MAX );
	}
	return substr( esc_url_raw( $origin, array( 'http', 'https' ) ), 0, AIPROFILE_INSIDE_VISIT_URL_MAX );
}

/**
 * The visitor's user agent, whole (control characters out, at most 1024
 * characters). Sent only as data, never printed.
 *
 * @return string
 */
function aiprofile_inside_visit_user_agent() {
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the user agent is kept whole on purpose; control characters go below, and it is only sent as JSON.
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : '';
	return substr( trim( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $ua ) ), 0, 1024 );
}

/**
 * Note a view of the answers (called by the shortcode for the connected
 * profile). Queues the report for shutdown when the owner switched it on,
 * AiProfile confirmed the site, and this is a front-end view.
 *
 * @param string $key The connected profile key.
 */
function aiprofile_inside_note_visit( $key ) {
	if ( ! aiprofile_inside_option( 'visits' ) || '' === (string) $key || ! aiprofile_inside_link_verified() || ! aiprofile_inside_visit_counts() ) {
		return;
	}
	if ( ! empty( aiprofile_inside_visit_queue() ) ) {
		return;
	}
	$url = aiprofile_inside_visit_page_url();
	if ( '' === $url ) {
		return;
	}
	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	aiprofile_inside_visit_queue(
		array(
			'key'       => (string) $key,
			'url'       => $url,
			'ua'        => aiprofile_inside_visit_user_agent(),
			'referrer'  => aiprofile_inside_visit_referrer(),
			'method'    => '' !== $method ? $method : 'GET',
			'logged_in' => is_user_logged_in(),
			'time'      => time(),
			'version'   => AIPROFILE_INSIDE_VERSION,
		)
	);
	add_action( 'shutdown', 'aiprofile_inside_send_visit', 9999 );
}

/**
 * Can this server hand the page to the visitor before PHP is done?
 *
 * @return bool
 */
function aiprofile_inside_can_finish_early() {
	return (bool) apply_filters( 'aiprofile_inside_can_finish_early', function_exists( 'fastcgi_finish_request' ) || function_exists( 'litespeed_finish_request' ) );
}

/**
 * POST reports to AiProfile with the site's secret.
 *
 * @param array $body     One report, or array( 'visits' => reports ).
 * @param bool  $blocking Wait for the answer (WP-Cron) or not (after the page).
 * @param float $timeout  Seconds.
 */
function aiprofile_inside_post_visits( $body, $blocking, $timeout ) {
	$site   = aiprofile_inside_site();
	$origin = aiprofile_inside_origin();
	$json   = wp_json_encode( $body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	if ( empty( $site['secret'] ) || '' === $origin || ! is_string( $json ) ) {
		return;
	}
	wp_safe_remote_post(
		$origin . AIPROFILE_INSIDE_VISIT_PATH,
		aiprofile_inside_http_args(
			array(
				'timeout'     => $timeout,
				'blocking'    => $blocking,
				'redirection' => 0,
				'headers'     => array(
					'Content-Type'  => 'application/json',
					'Referer'       => home_url( '/' ),
					'Authorization' => 'Bearer ' . $site['secret'],
				),
				'body'        => $json,
			)
		)
	);
}

/**
 * At shutdown: send the report after the page went to the visitor, or, where
 * the server cannot do that, put it in the queue for WP-Cron.
 */
function aiprofile_inside_send_visit() {
	$report = aiprofile_inside_visit_queue();
	if ( empty( $report ) ) {
		return;
	}
	if ( ! aiprofile_inside_can_finish_early() ) {
		aiprofile_inside_enqueue_visit( $report );
		return;
	}
	if ( function_exists( 'fastcgi_finish_request' ) ) {
		fastcgi_finish_request();
	} elseif ( function_exists( 'litespeed_finish_request' ) ) {
		litespeed_finish_request();
	}
	// blocking false: the answer is not read. The timeout still has to cover
	// the TLS handshake and sending the body, or the report never arrives;
	// AiProfile answers 204 at once.
	aiprofile_inside_post_visits( $report, false, 1 );
}

/**
 * Take the queue's lock: one row in the options table, made with INSERT
 * IGNORE, as WordPress's own upgrader lock does (add_option() would overwrite
 * a row another request just made). A lock older than
 * AIPROFILE_INSIDE_VISIT_LOCK_STALE seconds is taken over. A few short tries.
 *
 * @return bool Whether this request holds the lock.
 */
function aiprofile_inside_visit_lock() {
	global $wpdb;
	for ( $try = 0; $try < 5; $try++ ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- an atomic lock row, as WP_Upgrader::create_lock().
		$made = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO `$wpdb->options` ( `option_name`, `option_value`, `autoload` ) VALUES ( %s, %s, 'no' )", AIPROFILE_INSIDE_VISIT_LOCK_OPTION, (string) time() ) );
		if ( $made ) {
			return true;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- read past the options cache.
		$since = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM `$wpdb->options` WHERE option_name = %s", AIPROFILE_INSIDE_VISIT_LOCK_OPTION ) );
		if ( $since && $since < time() - AIPROFILE_INSIDE_VISIT_LOCK_STALE ) {
			aiprofile_inside_visit_unlock();
			continue;
		}
		usleep( 20000 );
	}
	return false;
}

/** Give the queue's lock back. */
function aiprofile_inside_visit_unlock() {
	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the lock row, made the same way.
	$wpdb->query( $wpdb->prepare( "DELETE FROM `$wpdb->options` WHERE option_name = %s", AIPROFILE_INSIDE_VISIT_LOCK_OPTION ) );
	wp_cache_delete( AIPROFILE_INSIDE_VISIT_LOCK_OPTION, 'options' );
}

/**
 * The queue as stored now, past the options cache (another request may just
 * have changed it).
 *
 * @return array
 */
function aiprofile_inside_visit_queue_read() {
	wp_cache_delete( AIPROFILE_INSIDE_VISIT_QUEUE_OPTION, 'options' );
	$queue = get_option( AIPROFILE_INSIDE_VISIT_QUEUE_OPTION, array() );
	return is_array( $queue ) ? array_values( $queue ) : array();
}

/**
 * Keep a report for WP-Cron, at most the last AIPROFILE_INSIDE_VISIT_QUEUE_MAX,
 * and make sure a send is scheduled. Under the lock; when the lock cannot be
 * had in about a tenth of a second, this one report is dropped.
 *
 * @param array $report One report.
 */
function aiprofile_inside_enqueue_visit( $report ) {
	if ( ! aiprofile_inside_visit_lock() ) {
		return;
	}
	$queue   = aiprofile_inside_visit_queue_read();
	$queue[] = $report;
	update_option( AIPROFILE_INSIDE_VISIT_QUEUE_OPTION, array_slice( $queue, -AIPROFILE_INSIDE_VISIT_QUEUE_MAX ), false );
	aiprofile_inside_visit_unlock();
	if ( ! wp_next_scheduled( AIPROFILE_INSIDE_VISIT_FLUSH_EVENT ) ) {
		wp_schedule_single_event( time(), AIPROFILE_INSIDE_VISIT_FLUSH_EVENT );
	}
}

/**
 * Split reports into batches of at most AIPROFILE_INSIDE_VISIT_QUEUE_MAX and
 * at most AIPROFILE_INSIDE_VISIT_BATCH_BYTES of JSON each.
 *
 * @param array $reports The reports.
 * @return array[] Batches.
 */
function aiprofile_inside_visit_batches( $reports ) {
	$batches = array();
	$batch   = array();
	$bytes   = 20;
	foreach ( $reports as $report ) {
		$size = strlen( (string) wp_json_encode( $report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ) + 1;
		if ( ! empty( $batch ) && ( count( $batch ) >= AIPROFILE_INSIDE_VISIT_QUEUE_MAX || $bytes + $size > AIPROFILE_INSIDE_VISIT_BATCH_BYTES ) ) {
			$batches[] = $batch;
			$batch     = array();
			$bytes     = 20;
		}
		$batch[] = $report;
		$bytes  += $size;
	}
	if ( ! empty( $batch ) ) {
		$batches[] = $batch;
	}
	return $batches;
}

/**
 * WP-Cron: send the queue in batches, in a request of its own. Takes only the
 * reports it read: under the lock the queue is read and emptied in one go, so
 * a report that arrives while the batches go out waits for the next send.
 */
function aiprofile_inside_flush_visits() {
	if ( ! aiprofile_inside_visit_lock() ) {
		// Busy: try again in a minute.
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, AIPROFILE_INSIDE_VISIT_FLUSH_EVENT );
		return;
	}
	$queue = aiprofile_inside_visit_queue_read();
	delete_option( AIPROFILE_INSIDE_VISIT_QUEUE_OPTION );
	aiprofile_inside_visit_unlock();
	if ( empty( $queue ) || ! aiprofile_inside_option( 'visits' ) || ! aiprofile_inside_link_verified() ) {
		return;
	}
	foreach ( aiprofile_inside_visit_batches( array_slice( $queue, -AIPROFILE_INSIDE_VISIT_QUEUE_MAX ) ) as $batch ) {
		aiprofile_inside_post_visits( array( 'visits' => $batch ), true, 5 );
	}
}
add_action( AIPROFILE_INSIDE_VISIT_FLUSH_EVENT, 'aiprofile_inside_flush_visits' );

/** Drop what waits in the queue (the owner switched the reports off). */
function aiprofile_inside_clear_visit_queue() {
	delete_option( AIPROFILE_INSIDE_VISIT_QUEUE_OPTION );
	wp_clear_scheduled_hook( AIPROFILE_INSIDE_VISIT_FLUSH_EVENT );
}

/** The explanation next to the switch: what is sent, in one line. */
function aiprofile_inside_visits_help() {
	esc_html_e( 'Each time someone opens your answers page, the plugin sends AiProfile the visitor\'s user agent (the browser or bot name), the page address, the site the visitor came from, the time and whether they are logged in. No IP address, no cookies. For this the plugin registers your site with AiProfile once, as for automatic updates.', 'aiprofile-inside' );
}

/**
 * Suggested text for the site's privacy policy (Settings, Privacy), since
 * 1.4.0: what the plugin sends to AiProfile about visitors, and when. Since
 * 1.5.0 also the AI assistant, which is the one part that runs in the
 * visitor's browser and talks to AiProfile from there. Since 1.6.0 also the
 * contact buttons next to it, only while one is ticked: a site without
 * buttons keeps the 1.5 text word for word. Since 1.7.0 also the site tool
 * for AI agents, only while it is ticked.
 */
function aiprofile_inside_privacy_policy_content() {
	if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
		return;
	}
	$assistant = function_exists( 'aiprofile_inside_assistant_on' ) && aiprofile_inside_assistant_on();
	// The 1.4.2 text, word for word, unless the assistant is on: a site without
	// it is not told that its suggested text changed.
	$text = $assistant
		? '<p>' . esc_html__( 'This site shows questions and answers from AiProfile (www.aiprofile.com) with the AiProfile Inside plugin. The answers are fetched by our server, and AiProfile sets no cookie in your browser.', 'aiprofile-inside' ) . '</p>'
		: '<p>' . esc_html__( 'This site shows questions and answers from AiProfile (www.aiprofile.com) with the AiProfile Inside plugin. The answers are fetched by our server; no script or cookie from AiProfile reaches your browser.', 'aiprofile-inside' ) . '</p>';
	$text .= '<p>' . esc_html__( 'When the site owner has switched on the visit count, our server tells AiProfile each time our answers page is opened: your browser\'s user agent, the address of the page, the site you came from (without its search terms), the time and whether you are logged in. Your IP address is not sent. AiProfile uses this to count how often the page is read, by people and by AI services.', 'aiprofile-inside' ) . '</p>';
	$text .= '<p>' . esc_html__( 'When you send a question through the form under the answers, it goes to AiProfile with the language and the page address; your email address only if you add it and tick the consent box.', 'aiprofile-inside' ) . '</p>';
	if ( $assistant ) {
		$text .= '<p>' . esc_html__( 'When the site owner has switched on the AI assistant, a chat button shows on our pages. Its script comes from this site. When the button is shown, your browser tells AiProfile once per page view (the language of the page and the first part of its address, no cookie and no identifier). When you open the chat, your browser sends your messages to AiProfile, which answers them for us from the answers we confirmed. AiProfile does this on our behalf. Your browser\'s IP address reaches AiProfile with these requests; AiProfile keeps only a salted hash of it, to limit abuse. The text of the chat is deleted after 30 days (after 7 days for a health practice). The answers are written by an AI model through OpenRouter, which may not keep or learn from your messages.', 'aiprofile-inside' ) . '</p>';
		$text .= '<p>' . esc_html__( 'If the assistant cannot answer and you leave your name, phone number or email address with your question, after ticking the consent box, AiProfile emails them to us so we can contact you (through its mail service Loops). AiProfile removes your name and contact details after 90 days.', 'aiprofile-inside' ) . '</p>';
		if ( function_exists( 'aiprofile_inside_contacts_public' ) && aiprofile_inside_contacts_public() ) {
			$text .= '<p>' . esc_html__( 'When you click one of the buttons next to the chat to call, email, WhatsApp or Instagram us, your browser also tells AiProfile which button it was, so we can count the clicks (no cookie and no identifier; the number or address itself is not sent). WhatsApp and Instagram then open in a new tab, under their own privacy policy.', 'aiprofile-inside' ) . '</p>';
		}
	}
	// Since 1.7.0: the site tool for AI agents, only while it is ticked.
	if ( function_exists( 'aiprofile_inside_agent_tool_on' ) && aiprofile_inside_agent_tool_on() ) {
		$text .= '<p>' . esc_html__( 'When the site owner has switched on questions from AI agents, our pages offer a "site tool" that an AI agent browsing for you (such as the browser in the ChatGPT app) can use to ask us a question. Nothing is sent until the agent asks. Then the browser the agent runs in sends the question, the language and, with the chat assistant on, the address of the page (without its query string) to AiProfile, which answers from our answers on AiProfile. Your browser\'s IP address reaches AiProfile with that request; AiProfile keeps at most a salted hash or a shortened form of it, to count use and limit abuse.', 'aiprofile-inside' ) . '</p>';
	}
	$text .= '<p><a href="https://www.aiprofile.com/privacy">' . esc_html__( 'AiProfile privacy policy', 'aiprofile-inside' ) . '</a></p>';
	wp_add_privacy_policy_content( 'AiProfile Inside', wp_kses_post( $text ) );
}
add_action( 'admin_init', 'aiprofile_inside_privacy_policy_content' );
