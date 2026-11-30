<?php
/**
 * AiProfile Inside: the link between this site and AiProfile, for "show my
 * changes at once" and the question form (since 1.2.0).
 *
 * Only when the owner switches one of the two on (since 1.4.0 also the visit
 * reports, which carry the secret), the plugin makes a random
 * secret and registers once with AiProfile: the site's address, the address of
 * the ping route below, the secret, the site's language and the plugin
 * version. AiProfile keeps only a hash of the secret.
 *
 * AiProfile then sends a signed "hello" to the ping route; the plugin answers
 * it only when the signature matches its own secret, which proves to AiProfile
 * that the registration came from this site. After that, when the owner
 * changes an answer on AiProfile, a signed "update" arrives and the plugin
 * drops its cached copy and purges the pages with the answers from the page
 * cache (since 1.3.2), so the page shows the change at once. Without pings
 * the 10-minute cache brings the change anyway, and on a site with a page
 * cache the twice-daily check does (includes/page-cache.php).
 *
 * Signature: HMAC-SHA256 over "<timestamp>.<body>", keyed with the SHA-256 of
 * the secret (hex). Refused when the timestamp is more than five minutes off,
 * or when the same signature was seen before (replay).
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option with the secret and the registration state. Not autoloaded. */
define( 'AIPROFILE_INSIDE_SITE_OPTION', 'aiprofile_inside_site' );
/** How far a ping's timestamp may be from our clock, in seconds. */
define( 'AIPROFILE_INSIDE_PING_WINDOW', 300 );

/**
 * The registration state.
 *
 * @return array { secret, key, registered_at, verified_at, error, bust, last_ping }
 */
function aiprofile_inside_site() {
	$s = get_option( AIPROFILE_INSIDE_SITE_OPTION, array() );
	return is_array( $s ) ? $s : array();
}

/**
 * Change the registration state.
 *
 * @param array $changes Keys to set; null removes a key.
 */
function aiprofile_inside_site_update( $changes ) {
	// Read it fresh: the hello ping is handled by another request while the
	// registration request still waits for AiProfile's answer.
	wp_cache_delete( AIPROFILE_INSIDE_SITE_OPTION, 'options' );
	$s = aiprofile_inside_site();
	foreach ( $changes as $k => $v ) {
		if ( null === $v ) {
			unset( $s[ $k ] );
		} else {
			$s[ $k ] = $v;
		}
	}
	update_option( AIPROFILE_INSIDE_SITE_OPTION, $s, false );
}

/**
 * The cache-busting value of the last ping, or 0.
 *
 * @return int
 */
function aiprofile_inside_bust() {
	$s = aiprofile_inside_site();
	return isset( $s['bust'] ) ? absint( $s['bust'] ) : 0;
}

/**
 * Does the site need the link: instant updates, the question form, (since
 * 1.4.0) the visit reports or (since 1.5.0) the AI assistant on? The reports
 * carry the secret, so only this site can send them (includes/visits.php);
 * the assistant's status and key go with it too (includes/assistant.php).
 */
function aiprofile_inside_wants_link() {
	return (bool) aiprofile_inside_option( 'instant' ) || (bool) aiprofile_inside_option( 'questions' ) || (bool) aiprofile_inside_option( 'visits' ) || (bool) aiprofile_inside_option( 'assistant' );
}

/** Is the link confirmed by AiProfile's hello ping? */
function aiprofile_inside_link_verified() {
	$s = aiprofile_inside_site();
	return ! empty( $s['secret'] ) && ! empty( $s['verified_at'] );
}

/** The address of the ping route. */
function aiprofile_inside_ping_url() {
	return rest_url( 'aiprofile-inside/v1/ping' );
}

/**
 * Register (or register again) with AiProfile. Called from the settings
 * screen only, after the owner switched instant updates or the question form
 * on, or connected another profile while one of them is on.
 *
 * @return true|string True, or a short reason it failed.
 */
function aiprofile_inside_register_site() {
	$settings = aiprofile_inside_settings();
	$origin   = aiprofile_inside_origin();
	if ( empty( $settings['key'] ) || '' === $origin ) {
		return 'not connected';
	}
	$site   = aiprofile_inside_site();
	$secret = ! empty( $site['secret'] ) ? (string) $site['secret'] : wp_generate_password( 64, false, false );
	// Stored before the call: AiProfile's hello ping can arrive while we wait.
	aiprofile_inside_site_update(
		array(
			'secret'      => $secret,
			'key'         => $settings['key'],
			'verified_at' => null,
			'error'       => null,
		)
	);
	$response = wp_safe_remote_post(
		$origin . '/api/v1/embed/site',
		aiprofile_inside_http_args(
			array(
				'timeout' => 10,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Referer'      => home_url( '/' ),
				),
				'body'    => wp_json_encode(
					array(
						'key'           => $settings['key'],
						'siteUrl'       => home_url( '/' ),
						'pingUrl'       => aiprofile_inside_ping_url(),
						'secret'        => $secret,
						'language'      => aiprofile_inside_lang( '', '' ),
						'pluginVersion' => AIPROFILE_INSIDE_VERSION,
					)
				),
			)
		)
	);
	if ( is_wp_error( $response ) ) {
		aiprofile_inside_site_update( array( 'error' => substr( $response->get_error_message(), 0, 200 ) ) );
		return $response->get_error_message();
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 200 !== $code ) {
		aiprofile_inside_site_update( array( 'error' => 'HTTP ' . $code ) );
		return 'HTTP ' . $code;
	}
	aiprofile_inside_site_update( array( 'registered_at' => time() ) );
	return true;
}

/**
 * Forget the registration, here and at AiProfile. Called when the owner
 * switches every setting that needs it off, and on uninstall. The AI
 * assistant's key pair (since 1.5.0) is kept in the same option and goes with
 * it.
 */
function aiprofile_inside_unregister_site() {
	$site   = aiprofile_inside_site();
	$origin = aiprofile_inside_origin();
	if ( ! empty( $site['secret'] ) && '' !== $origin ) {
		wp_safe_remote_request(
			$origin . '/api/v1/embed/site',
			aiprofile_inside_http_args(
				array(
					'method'  => 'DELETE',
					'timeout' => 5,
					'headers' => array( 'Authorization' => 'Bearer ' . $site['secret'] ),
				)
			)
		);
	}
	delete_option( AIPROFILE_INSIDE_SITE_OPTION );
}

/** The ping route. Public by design: the signature is the check. */
function aiprofile_inside_register_rest_route() {
	register_rest_route(
		'aiprofile-inside/v1',
		'/ping',
		array(
			'methods'             => 'POST',
			'callback'            => 'aiprofile_inside_handle_ping',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'aiprofile_inside_register_rest_route' );

/**
 * Check a ping's signature, time and freshness.
 *
 * @param string $secret    Our secret.
 * @param string $timestamp X-AiProfile-Timestamp.
 * @param string $signature X-AiProfile-Signature ("sha256=<hex>").
 * @param string $body      Raw request body.
 * @param int    $now       Current time.
 * @return true|string True, or why not.
 */
function aiprofile_inside_check_ping( $secret, $timestamp, $signature, $body, $now ) {
	if ( '' === (string) $secret ) {
		return 'not registered';
	}
	if ( ! preg_match( '/^\d{9,11}$/', (string) $timestamp ) ) {
		return 'no timestamp';
	}
	if ( abs( $now - (int) $timestamp ) > AIPROFILE_INSIDE_PING_WINDOW ) {
		return 'timestamp out of window';
	}
	$expected = 'sha256=' . hash_hmac( 'sha256', $timestamp . '.' . $body, hash( 'sha256', $secret ) );
	if ( ! hash_equals( $expected, (string) $signature ) ) {
		return 'bad signature';
	}
	return true;
}

/**
 * A ping from AiProfile.
 *
 * @param WP_REST_Request $request The request.
 * @return WP_REST_Response
 */
function aiprofile_inside_handle_ping( $request ) {
	$site      = aiprofile_inside_site();
	$secret    = isset( $site['secret'] ) ? (string) $site['secret'] : '';
	$timestamp = (string) $request->get_header( 'x_aiprofile_timestamp' );
	$signature = (string) $request->get_header( 'x_aiprofile_signature' );
	$body      = (string) $request->get_body();

	$ok = aiprofile_inside_check_ping( $secret, $timestamp, $signature, $body, time() );
	if ( true !== $ok ) {
		return new WP_REST_Response( array( 'ok' => false ), 401 );
	}

	// Each signature counts once.
	$seen = get_transient( 'aiprofile_inside_seen_pings' );
	$seen = is_array( $seen ) ? $seen : array();
	$hash = md5( $signature );
	if ( in_array( $hash, $seen, true ) ) {
		return new WP_REST_Response( array( 'ok' => false ), 409 );
	}
	$seen[] = $hash;
	set_transient( 'aiprofile_inside_seen_pings', array_slice( $seen, -100 ), 2 * AIPROFILE_INSIDE_PING_WINDOW );

	$data  = json_decode( $body, true );
	$event = is_array( $data ) && isset( $data['event'] ) ? (string) $data['event'] : '';

	if ( 'hello' === $event ) {
		aiprofile_inside_site_update(
			array(
				'verified_at' => time(),
				'error'       => null,
			)
		);
		/**
		 * AiProfile confirmed the site (since 1.5.0): the AI assistant then
		 * registers its key soon after (includes/assistant.php).
		 */
		do_action( 'aiprofile_inside_site_verified' );
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	if ( 'update' === $event ) {
		$bust = is_array( $data ) && isset( $data['v'] ) ? absint( $data['v'] ) : time();
		aiprofile_inside_site_update(
			array(
				'bust'      => $bust,
				'last_ping' => time(),
			)
		);
		aiprofile_inside_clear_fresh_cache();
		// With a full page cache the shortcode does not run on a page view:
		// purge the pages with the answers (includes/page-cache.php).
		aiprofile_inside_purge_block_pages();
		return new WP_REST_Response( array( 'ok' => true ), 200 );
	}

	return new WP_REST_Response( array( 'ok' => false ), 400 );
}

/**
 * Send a visitor's question to AiProfile. Only after the visitor pressed
 * Send in the question form; the email only with the visitor's consent.
 *
 * @param string $question The question, sanitized.
 * @param string $email    The email, sanitized, or ''.
 * @param string $page_url The page the form was on.
 * @return string 'ok', 'limit' or 'error'.
 */
function aiprofile_inside_send_question( $question, $email, $page_url ) {
	$site   = aiprofile_inside_site();
	$origin = aiprofile_inside_origin();
	if ( empty( $site['secret'] ) || '' === $origin ) {
		return 'error';
	}
	$response = wp_safe_remote_post(
		$origin . '/api/v1/embed/question',
		aiprofile_inside_http_args(
			array(
				'timeout' => 8,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $site['secret'],
				),
				'body'    => wp_json_encode(
					array(
						'question' => $question,
						'email'    => $email,
						'consent'  => '' !== $email,
						'language' => aiprofile_inside_lang( '', '' ),
						'pageUrl'  => $page_url,
					)
				),
			)
		)
	);
	if ( is_wp_error( $response ) ) {
		return 'error';
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 429 === $code ) {
		return 'limit';
	}
	return 200 === $code ? 'ok' : 'error';
}
