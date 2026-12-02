<?php
/**
 * AiProfile Inside: the AI assistant on the owner's own site (since 1.5.0,
 * AIP-767 and AIP-776).
 *
 * Off by default, also on a site that updates from 1.4.x: nothing in this file
 * prints anything on the public site until the owner ticks "Show the AI
 * assistant on my site" (setting `assistant`) AND AiProfile says the site may
 * have it. Then a round chat button shows in a corner of every public page;
 * a visitor who opens it chats with AiProfile, which answers only from the
 * answers the business confirmed, and passes on what it does not know.
 *
 * How the parts fit:
 *
 * 1. The link. Ticking the box registers the site with AiProfile exactly as
 *    instant updates do (includes/site-link.php, aiprofile_inside_wants_link()).
 *
 * 2. The status. GET {origin}/api/v1/embed/assistant with the site's secret
 *    as a bearer token. AiProfile answers { available, reason, siteId,
 *    leadsTo, keyRegistered, keyFingerprint }. The answer is kept in an option
 *    and refreshed from WP-Cron every hour while the box is ticked (five
 *    minutes after an error), on saving the settings with the box ticked, a
 *    few seconds after AiProfile's hello ping confirmed the site, and in
 *    WP-Cron after the settings screen found it old (the screen itself never
 *    waits for AiProfile). A visitor's page view never waits for AiProfile:
 *    it only reads the kept answer, and treats an answer older than a day as
 *    "not available". When the answer turns the widget on or off, the page
 *    caches are purged, so cached pages follow.
 *
 * 3. The key. The plugin makes an Ed25519 key pair (sodium, which WordPress
 *    always has, through sodium_compat when PHP lacks the extension), keeps
 *    it with the registration (the `aiprofile_inside_site` option, not
 *    autoloaded) and sends AiProfile only the public key (POST to the same
 *    address, with the secret). AiProfile stores only that public key, so a
 *    copy of AiProfile's database cannot sign tickets for this site.
 *    Switching the assistant off, or deactivating the plugin, makes a new key
 *    pair and sends its public key, so every ticket in a cached page stops
 *    working (a failed send is tried again from WP-Cron, also with the box
 *    off). When AiProfile reports another key's fingerprint (a staging copy
 *    of the site with the same secret registered its own), the plugin sends
 *    its own key again.
 *
 * 4. The ticket. The page carries a ticket signed with the private key:
 *      msg    = "aiprofile-assistant-ticket-v2." . siteId . "." . exp
 *      ticket = "v2." . siteId . "." . exp . "." . base64url( sodium_crypto_sign_detached( msg, sk ) )
 *    exp is the start of the current UTC day plus 8 days, so the ticket is the
 *    same all day and a page cache does not churn. This is exactly what
 *    src/lib/site-assistant/tokens.ts (parseTicket, checkTicketSignature)
 *    checks; tests/site-assistant/plugin-ticket-parity.test.ts proves it with
 *    a ticket made by this code. A page served from a page cache for more
 *    than a week asks the public route below for a fresh ticket. The ticket
 *    is public (it is in every page), so the route keeps no per-visitor
 *    count and writes nothing.
 *
 * 5. The widget. Only when the setting is on, the link is confirmed, the kept
 *    status says `available` and a ticket can be made: the bundled script
 *    assets/assistant.js (defer, in the footer; the panel
 *    assets/assistant-panel.js loads when the visitor reaches for the button)
 *    and one <script type="application/json" id="aiprofile-assistant-config">
 *    block. Both scripts come with the plugin: no code is loaded from
 *    AiProfile. Not in the admin, a preview, a feed, an embed, the REST API or
 *    a page builder's editor (the same guards as the visit reports).
 *
 * 6. Page optimisers. WP Rocket, Autoptimize, LiteSpeed Cache, SiteGround
 *    Optimizer and WP-Optimize are told to leave the scripts and the config
 *    block alone (not combined, not delayed until the first scroll).
 *
 * 7. Contact buttons (since 1.6.0, includes/contacts.php). The buttons the
 *    owner ticked go into the config block with the URL of the plugin's own
 *    assets/assistant-contacts.js, which the widget then loads; without
 *    buttons the block is that of 1.5.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option with AiProfile's last answer about the assistant. Not autoloaded. */
define( 'AIPROFILE_INSIDE_ASSISTANT_STATUS_OPTION', 'aiprofile_inside_assistant_status' );
/** Option with today's signed ticket, so it is signed once a day. Not autoloaded. */
define( 'AIPROFILE_INSIDE_ASSISTANT_TICKET_OPTION', 'aiprofile_inside_assistant_ticket' );
/** The hourly WP-Cron event that asks AiProfile again. */
define( 'AIPROFILE_INSIDE_ASSISTANT_STATUS_EVENT', 'aiprofile_inside_assistant_status' );
/** A one-off event: soon after the hello ping, or five minutes after an error. */
define( 'AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT', 'aiprofile_inside_assistant_status_soon' );
/** After this long the settings screen asks AiProfile again. */
define( 'AIPROFILE_INSIDE_ASSISTANT_STATUS_TTL', HOUR_IN_SECONDS );
/** After an error, ask again this much later. */
define( 'AIPROFILE_INSIDE_ASSISTANT_RETRY', 5 * MINUTE_IN_SECONDS );
/** A kept "available" older than this no longer counts. */
define( 'AIPROFILE_INSIDE_ASSISTANT_MAX_AGE', DAY_IN_SECONDS );
/** The ticket's lifetime: the start of today (UTC) plus this many days. */
define( 'AIPROFILE_INSIDE_TICKET_DAYS', 8 );
/** The ticket's own prefix, and the text in front of what is signed. */
define( 'AIPROFILE_INSIDE_TICKET_PREFIX', 'v2.' );
define( 'AIPROFILE_INSIDE_TICKET_MESSAGE', 'aiprofile-assistant-ticket-v2.' );
/** The script handle. */
define( 'AIPROFILE_INSIDE_ASSISTANT_HANDLE', 'aiprofile-inside-assistant' );
/** How long a browser or CDN may keep the fresh-ticket route's answer, in seconds. */
define( 'AIPROFILE_INSIDE_TICKET_ROUTE_MAX_AGE', 5 * MINUTE_IN_SECONDS );

/**
 * Is the owner's switch on?
 *
 * @return bool
 */
function aiprofile_inside_assistant_on() {
	return (bool) aiprofile_inside_option( 'assistant' );
}

// ── The key ────────────────────────────────────────────────────────────────

/**
 * Make sure the sodium functions exist. WordPress ships sodium_compat; it is
 * normally loaded already, this only covers a host where it was not.
 *
 * @return bool
 */
function aiprofile_inside_has_sodium() {
	if ( function_exists( 'sodium_crypto_sign_detached' ) ) {
		return true;
	}
	$compat = ABSPATH . WPINC . '/sodium_compat/autoload.php';
	if ( is_readable( $compat ) ) {
		require_once $compat;
	}
	return function_exists( 'sodium_crypto_sign_detached' );
}

/**
 * Base64url without padding, as the ticket wants it.
 *
 * @param string $bin Raw bytes.
 * @return string
 */
function aiprofile_inside_b64url( $bin ) {
	return rtrim( strtr( base64_encode( (string) $bin ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the ticket's encoding.
}

/**
 * The site's key pair, made the first time it is needed.
 *
 * @param bool $create Make one when there is none.
 * @return array { secret, public } as base64, or an empty array.
 */
function aiprofile_inside_assistant_keys( $create = false ) {
	$site = aiprofile_inside_site();
	if ( ! empty( $site['assistant_sk'] ) && ! empty( $site['assistant_pk'] ) ) {
		return array(
			'secret' => (string) $site['assistant_sk'],
			'public' => (string) $site['assistant_pk'],
		);
	}
	if ( ! $create || empty( $site['secret'] ) || ! aiprofile_inside_has_sodium() ) {
		return array();
	}
	try {
		$pair   = sodium_crypto_sign_keypair();
		$secret = base64_encode( sodium_crypto_sign_secretkey( $pair ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- key storage.
		$public = base64_encode( sodium_crypto_sign_publickey( $pair ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- the format AiProfile reads.
	} catch ( Throwable $e ) {
		return array();
	}
	aiprofile_inside_site_update(
		array(
			'assistant_sk'      => $secret,
			'assistant_pk'      => $public,
			'assistant_pk_sent' => null,
		)
	);
	delete_option( AIPROFILE_INSIDE_ASSISTANT_TICKET_OPTION );
	return array(
		'secret' => $secret,
		'public' => $public,
	);
}

/**
 * Send the public key to AiProfile. Only for a site AiProfile confirmed.
 *
 * @return bool True when AiProfile stored it.
 */
function aiprofile_inside_assistant_register_key() {
	$site   = aiprofile_inside_site();
	$origin = aiprofile_inside_origin();
	if ( empty( $site['secret'] ) || empty( $site['verified_at'] ) || '' === $origin ) {
		return false;
	}
	$keys = aiprofile_inside_assistant_keys( true );
	if ( empty( $keys['public'] ) ) {
		return false;
	}
	$response = wp_safe_remote_post(
		$origin . '/api/v1/embed/assistant',
		aiprofile_inside_http_args(
			array(
				'timeout' => 8,
				'headers' => array(
					'Accept'        => 'application/json',
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $site['secret'],
					'Referer'       => home_url( '/' ),
				),
				'body'    => wp_json_encode( array( 'publicKey' => $keys['public'] ) ),
			)
		)
	);
	if ( is_wp_error( $response ) ) {
		return false;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 401 === $code ) {
		aiprofile_inside_assistant_link_lost();
		return false;
	}
	if ( 200 !== $code ) {
		return false;
	}
	aiprofile_inside_site_update( array( 'assistant_pk_sent' => $keys['public'] ) );
	return true;
}

/**
 * AiProfile answered 401: it does not know this registration (any more).
 * The confirmation goes, so the next save of the settings registers the site
 * again (aiprofile_inside_sync_link()) and nothing retries in the meantime.
 */
function aiprofile_inside_assistant_link_lost() {
	aiprofile_inside_site_update( array( 'verified_at' => null ) );
}

/**
 * The fingerprint AiProfile reports for a public key: keyFingerprint() in
 * src/lib/site-assistant/tokens.ts. Pure.
 *
 * @param string $public The public key, base64 as sent.
 * @return string 16 hex characters.
 */
function aiprofile_inside_assistant_key_fingerprint( $public ) {
	return substr( hash( 'sha256', 'site-assistant-key.' . (string) $public ), 0, 16 );
}

/**
 * Is there a key AiProfile has not stored yet (a rotation whose send failed)?
 *
 * @return bool
 */
function aiprofile_inside_assistant_key_pending() {
	$site = aiprofile_inside_site();
	return ! empty( $site['assistant_pk'] ) && ( empty( $site['assistant_pk_sent'] ) || $site['assistant_pk_sent'] !== $site['assistant_pk'] );
}

/**
 * A new key pair, sent to AiProfile when the site is linked: every ticket
 * made with the old key stops working, also in cached pages. Used when the
 * owner switches the assistant off and when the plugin is deactivated. When
 * the send fails, WP-Cron tries again in five minutes and then every hour,
 * whatever the switch says (aiprofile_inside_assistant_cron()).
 *
 * @return bool True when AiProfile stored the new key (or there is no link).
 */
function aiprofile_inside_assistant_rotate_key() {
	delete_option( AIPROFILE_INSIDE_ASSISTANT_TICKET_OPTION );
	$site = aiprofile_inside_site();
	if ( empty( $site['secret'] ) ) {
		// No link (any more): the key went with it (aiprofile_inside_unregister_site()).
		return true;
	}
	aiprofile_inside_site_update(
		array(
			'assistant_sk'      => null,
			'assistant_pk'      => null,
			'assistant_pk_sent' => null,
		)
	);
	if ( ! aiprofile_inside_link_verified() ) {
		return true;
	}
	if ( aiprofile_inside_assistant_register_key() ) {
		return true;
	}
	if ( aiprofile_inside_link_verified() ) {
		// Not a 401: AiProfile was slow or down. The new pair is kept; WP-Cron sends it.
		aiprofile_inside_assistant_retry_soon( AIPROFILE_INSIDE_ASSISTANT_RETRY );
	}
	return false;
}

/**
 * Schedule the one-off event, unless one is waiting already.
 *
 * @param int $delay Seconds from now.
 */
function aiprofile_inside_assistant_retry_soon( $delay ) {
	if ( ! wp_next_scheduled( AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT ) ) {
		wp_schedule_single_event( time() + (int) $delay, AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT );
	}
}

// ── The ticket ─────────────────────────────────────────────────────────────

/**
 * The ticket's expiry for a moment: the start of that UTC day plus 8 days.
 * Pure; the same as ticketExpiry() in src/lib/site-assistant/tokens.ts.
 *
 * @param int $now Unix seconds.
 * @return int
 */
function aiprofile_inside_assistant_ticket_expiry( $now ) {
	$now = (int) $now;
	return ( $now - ( $now % DAY_IN_SECONDS ) ) + AIPROFILE_INSIDE_TICKET_DAYS * DAY_IN_SECONDS;
}

/**
 * Sign a ticket. Pure but for sodium.
 *
 * @param string $site_id    The EmbedSite id AiProfile gave in the status.
 * @param int    $exp        Unix seconds, from aiprofile_inside_assistant_ticket_expiry().
 * @param string $secret_key The 64-byte Ed25519 secret key, raw.
 * @return string The ticket, or '' when it cannot be made.
 */
function aiprofile_inside_assistant_sign_ticket( $site_id, $exp, $secret_key ) {
	$site_id = (string) $site_id;
	$exp     = (string) (int) $exp;
	if ( ! preg_match( '/^[A-Za-z0-9]{8,40}$/', $site_id ) || ! preg_match( '/^\d{9,11}$/', $exp ) || 64 !== strlen( (string) $secret_key ) ) {
		return '';
	}
	if ( ! aiprofile_inside_has_sodium() ) {
		return '';
	}
	try {
		$signature = sodium_crypto_sign_detached( AIPROFILE_INSIDE_TICKET_MESSAGE . $site_id . '.' . $exp, (string) $secret_key );
	} catch ( Throwable $e ) {
		return '';
	}
	return AIPROFILE_INSIDE_TICKET_PREFIX . $site_id . '.' . $exp . '.' . aiprofile_inside_b64url( $signature );
}

/**
 * Today's ticket for this site, signed once a day and kept in an option.
 *
 * @param int|null $now Unix seconds; now by default.
 * @return string The ticket, or ''.
 */
function aiprofile_inside_assistant_ticket( $now = null ) {
	$now     = null === $now ? time() : (int) $now;
	$status  = aiprofile_inside_assistant_status();
	$site_id = isset( $status['site_id'] ) ? (string) $status['site_id'] : '';
	$keys    = aiprofile_inside_assistant_keys();
	if ( '' === $site_id || empty( $keys['secret'] ) ) {
		return '';
	}
	$exp  = aiprofile_inside_assistant_ticket_expiry( $now );
	$kept = get_option( AIPROFILE_INSIDE_ASSISTANT_TICKET_OPTION, array() );
	if ( is_array( $kept ) && isset( $kept['exp'], $kept['site_id'], $kept['public'], $kept['ticket'] )
		&& (int) $kept['exp'] === $exp && $kept['site_id'] === $site_id && $kept['public'] === $keys['public'] ) {
		return (string) $kept['ticket'];
	}
	$ticket = aiprofile_inside_assistant_sign_ticket( $site_id, $exp, base64_decode( $keys['secret'], true ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- key storage.
	if ( '' !== $ticket ) {
		update_option(
			AIPROFILE_INSIDE_ASSISTANT_TICKET_OPTION,
			array(
				'exp'     => $exp,
				'site_id' => $site_id,
				'public'  => $keys['public'],
				'ticket'  => $ticket,
			),
			false
		);
	}
	return $ticket;
}

// ── The status ─────────────────────────────────────────────────────────────

/**
 * AiProfile's last answer, as kept.
 *
 * @return array { available, reason, site_id, leads_to, key_registered, theme, checked_at, ok_at, error }
 */
function aiprofile_inside_assistant_status() {
	$s = get_option( AIPROFILE_INSIDE_ASSISTANT_STATUS_OPTION, array() );
	return is_array( $s ) ? $s : array();
}

/**
 * The colours AiProfile may send with the status, each as #rrggbb; anything
 * else is dropped. The widget checks them again.
 *
 * @param mixed $raw The theme from the response.
 * @return array
 */
function aiprofile_inside_assistant_clean_theme( $raw ) {
	$theme = array();
	if ( ! is_array( $raw ) ) {
		return $theme;
	}
	foreach ( array( 'primary', 'onPrimary', 'surface', 'ink', 'inkMuted', 'line' ) as $name ) {
		if ( isset( $raw[ $name ] ) && is_string( $raw[ $name ] ) && preg_match( '/^#[0-9a-fA-F]{6}$/', $raw[ $name ] ) ) {
			$theme[ $name ] = $raw[ $name ];
		}
	}
	return $theme;
}

/**
 * Ask AiProfile once.
 *
 * @return array|string The decoded answer with its HTTP code under 'code', or a short error.
 */
function aiprofile_inside_assistant_fetch_status() {
	$site   = aiprofile_inside_site();
	$origin = aiprofile_inside_origin();
	if ( empty( $site['secret'] ) || '' === $origin ) {
		return 'not linked';
	}
	$url      = add_query_arg(
		array(
			'on' => aiprofile_inside_assistant_on() ? '1' : '0',
			'v'  => AIPROFILE_INSIDE_VERSION,
			// Since 1.6.0: the contact buttons that are on, by name only
			// (includes/contacts.php), so AiProfile counts clicks on those only.
			'c'  => aiprofile_inside_contacts_param(),
		),
		$origin . '/api/v1/embed/assistant'
	);
	$response = wp_safe_remote_get(
		$url,
		aiprofile_inside_http_args(
			array(
				'timeout' => 5,
				'headers' => array(
					'Accept'        => 'application/json',
					'Authorization' => 'Bearer ' . $site['secret'],
					'Referer'       => home_url( '/' ),
				),
			)
		)
	);
	if ( is_wp_error( $response ) ) {
		return substr( $response->get_error_message(), 0, 200 );
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	if ( 401 === $code ) {
		return array( 'code' => 401 );
	}
	$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( 200 !== $code || ! is_array( $body ) || ! array_key_exists( 'available', $body ) ) {
		return 'HTTP ' . $code;
	}
	$body['code'] = 200;
	return $body;
}

/**
 * Ask AiProfile, register the key when AiProfile has none (or another one),
 * and keep the answer. On an error the last good answer stays, and WP-Cron
 * asks again in five minutes.
 *
 * @return array The kept status.
 */
function aiprofile_inside_assistant_refresh_status() {
	$kept   = aiprofile_inside_assistant_status();
	$answer = aiprofile_inside_assistant_fetch_status();

	$before = aiprofile_inside_assistant_available();

	// A new key only while the switch is on: with it off, the status is only
	// read, for the settings screen (a rotation that failed is sent again by
	// aiprofile_inside_assistant_cron()). Sent again when AiProfile has none,
	// when we have not sent ours, and when AiProfile holds another key (a
	// staging copy with the same secret registered its own).
	if ( is_array( $answer ) && 200 === $answer['code'] && aiprofile_inside_assistant_on() && aiprofile_inside_link_verified() ) {
		$keys = aiprofile_inside_assistant_keys( true );
		$site = aiprofile_inside_site();
		$sent = isset( $site['assistant_pk_sent'] ) ? (string) $site['assistant_pk_sent'] : '';
		if ( ! empty( $keys['public'] ) && ( empty( $answer['keyRegistered'] ) || $sent !== $keys['public'] || aiprofile_inside_assistant_other_key( $answer, $keys['public'] ) ) ) {
			if ( aiprofile_inside_assistant_register_key() ) {
				$again  = aiprofile_inside_assistant_fetch_status();
				$answer = is_array( $again ) ? $again : $answer;
			}
		}
	} elseif ( is_array( $answer ) && 401 === $answer['code'] ) {
		aiprofile_inside_assistant_link_lost();
	}

	$now = time();
	if ( is_array( $answer ) && 401 === $answer['code'] ) {
		// AiProfile does not know this registration (any more); the next save registers again.
		$status = array(
			'available'  => false,
			'reason'     => 'not_registered',
			'checked_at' => $now,
			'ok_at'      => $now,
		);
	} elseif ( is_array( $answer ) ) {
		$reason = isset( $answer['reason'] ) && is_string( $answer['reason'] ) ? sanitize_key( $answer['reason'] ) : '';
		$status = array(
			'available'      => true === $answer['available'],
			'reason'         => $reason,
			'site_id'        => isset( $answer['siteId'] ) && is_string( $answer['siteId'] ) && preg_match( '/^[A-Za-z0-9]{8,40}$/', $answer['siteId'] ) ? $answer['siteId'] : '',
			'leads_to'       => isset( $answer['leadsTo'] ) && is_string( $answer['leadsTo'] ) ? substr( sanitize_text_field( $answer['leadsTo'] ), 0, 200 ) : '',
			'key_registered' => ! empty( $answer['keyRegistered'] ),
			'key_fp'         => isset( $answer['keyFingerprint'] ) && is_string( $answer['keyFingerprint'] ) && preg_match( '/^[0-9a-f]{16}$/', $answer['keyFingerprint'] ) ? $answer['keyFingerprint'] : '',
			'theme'          => aiprofile_inside_assistant_clean_theme( isset( $answer['theme'] ) ? $answer['theme'] : null ),
			'checked_at'     => $now,
			'ok_at'          => $now,
		);
	} else {
		$status               = $kept;
		$status['checked_at'] = $now;
		$status['error']      = (string) $answer;
		// With the box off nobody waits for it: the next look is in an hour.
		if ( aiprofile_inside_assistant_on() ) {
			aiprofile_inside_assistant_retry_soon( AIPROFILE_INSIDE_ASSISTANT_RETRY );
		}
	}
	update_option( AIPROFILE_INSIDE_ASSISTANT_STATUS_OPTION, $status, false );
	// The widget just turned on or off for visitors: pages in a page cache
	// must follow (a dead button, or none where it may show now).
	if ( aiprofile_inside_assistant_available() !== $before ) {
		aiprofile_inside_assistant_purge_pages();
	}
	return $status;
}

/**
 * Does AiProfile hold another public key than ours? Only when it says which
 * (keyFingerprint, since the server change with plugin 1.5.0).
 *
 * @param array  $answer The status answer.
 * @param string $public Our public key.
 * @return bool
 */
function aiprofile_inside_assistant_other_key( $answer, $public ) {
	if ( empty( $answer['keyFingerprint'] ) || ! is_string( $answer['keyFingerprint'] ) ) {
		return false;
	}
	return ! hash_equals( aiprofile_inside_assistant_key_fingerprint( $public ), $answer['keyFingerprint'] );
}

/** Purge every page from the page caches, once per request. */
function aiprofile_inside_assistant_purge_pages() {
	static $done = false;
	if ( $done || ! function_exists( 'aiprofile_inside_purge_all_pages' ) ) {
		return;
	}
	$done = true;
	aiprofile_inside_purge_all_pages();
}

/**
 * The WP-Cron job, only for a linked site. With the switch on: ask AiProfile
 * (and register the key when needed). With it off: send a new key whose send
 * failed (then again in an hour), and ask AiProfile when the settings screen
 * found the kept answer old.
 */
function aiprofile_inside_assistant_cron() {
	if ( ! aiprofile_inside_link_verified() ) {
		return;
	}
	if ( aiprofile_inside_assistant_on() ) {
		aiprofile_inside_assistant_refresh_status();
		return;
	}
	if ( aiprofile_inside_assistant_key_pending() && ! aiprofile_inside_assistant_register_key() && aiprofile_inside_link_verified() ) {
		aiprofile_inside_assistant_retry_soon( HOUR_IN_SECONDS );
	}
	if ( aiprofile_inside_assistant_status_stale() ) {
		aiprofile_inside_assistant_refresh_status();
	}
}
add_action( AIPROFILE_INSIDE_ASSISTANT_STATUS_EVENT, 'aiprofile_inside_assistant_cron' );
add_action( AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT, 'aiprofile_inside_assistant_cron' );

/** Keep the hourly event scheduled while the switch is on, and only then. */
function aiprofile_inside_assistant_schedule() {
	$next = wp_next_scheduled( AIPROFILE_INSIDE_ASSISTANT_STATUS_EVENT );
	if ( ! aiprofile_inside_assistant_on() ) {
		if ( $next ) {
			wp_clear_scheduled_hook( AIPROFILE_INSIDE_ASSISTANT_STATUS_EVENT );
		}
		return;
	}
	if ( ! $next ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', AIPROFILE_INSIDE_ASSISTANT_STATUS_EVENT );
	}
}
add_action( 'init', 'aiprofile_inside_assistant_schedule' );

/**
 * On deactivation: when the assistant has a key, a new one is sent to
 * AiProfile, so tickets in cached pages stop working (a deactivated plugin
 * cannot try again later; reactivating with the box ticked sends it then),
 * and the page caches are purged so the button goes. Then the events go;
 * uninstall.php clears them too.
 */
function aiprofile_inside_assistant_deactivate() {
	$site = aiprofile_inside_site();
	if ( ! empty( $site['assistant_pk'] ) ) {
		$was_shown = aiprofile_inside_assistant_available();
		aiprofile_inside_assistant_rotate_key();
		if ( $was_shown ) {
			aiprofile_inside_assistant_purge_pages();
		}
	}
	wp_clear_scheduled_hook( AIPROFILE_INSIDE_ASSISTANT_STATUS_EVENT );
	wp_clear_scheduled_hook( AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT );
}
register_deactivation_hook( AIPROFILE_INSIDE_FILE, 'aiprofile_inside_assistant_deactivate' );

/**
 * AiProfile's hello ping just confirmed the site: ask about the assistant a
 * few seconds later (in WP-Cron's own request), so the key is registered
 * without waiting for the hourly check. A check already queued (the
 * five-minute retry after an error) gives way to this one: the link is back
 * now, and the screen should say so in seconds, not minutes.
 */
function aiprofile_inside_assistant_after_hello() {
	if ( ! aiprofile_inside_assistant_on() ) {
		return;
	}
	wp_clear_scheduled_hook( AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT );
	wp_schedule_single_event( time() + 5, AIPROFILE_INSIDE_ASSISTANT_SOON_EVENT );
}
add_action( 'aiprofile_inside_site_verified', 'aiprofile_inside_assistant_after_hello' );

/**
 * Is the kept answer old enough to ask again? Over an hour; after 30 seconds
 * when AiProfile said it no longer knows the site and a save has linked it
 * again since (with the box off too: the screen says "Setting up the link"
 * meanwhile); with the box ticked also after 30 seconds while waiting for the
 * hello ping or the key, after AiProfile said it no longer knows the site
 * (a save registers it again), or after an error.
 *
 * @return bool
 */
function aiprofile_inside_assistant_status_stale() {
	$status  = aiprofile_inside_assistant_status();
	$checked = isset( $status['checked_at'] ) ? (int) $status['checked_at'] : 0;
	$age     = time() - $checked;
	if ( $age > AIPROFILE_INSIDE_ASSISTANT_STATUS_TTL ) {
		return true;
	}
	if ( isset( $status['reason'] ) && 'not_registered' === $status['reason'] && aiprofile_inside_link_verified() && $age > 30 ) {
		return true;
	}
	if ( ! aiprofile_inside_assistant_on() ) {
		return false;
	}
	$waiting = isset( $status['reason'] ) && in_array( $status['reason'], array( 'not_verified', 'no_key', 'not_registered' ), true );
	return ( $waiting || ! empty( $status['error'] ) ) && $age > 30;
}

/**
 * The settings screen never waits for AiProfile: when the kept answer is
 * old, it asks WP-Cron to ask again right away (in a request of its own), and
 * shows the kept answer meanwhile.
 */
function aiprofile_inside_assistant_refresh_for_screen() {
	if ( aiprofile_inside_link_verified() && aiprofile_inside_assistant_status_stale() ) {
		aiprofile_inside_assistant_retry_soon( 0 );
	}
}

/**
 * What the visitor's page shows of the assistant, to see whether a save
 * changed it.
 *
 * @return array
 */
function aiprofile_inside_assistant_snapshot() {
	return array(
		'on'       => aiprofile_inside_assistant_on(),
		'position' => (string) aiprofile_inside_option( 'assistant_position' ),
		'offset'   => aiprofile_inside_assistant_offset(),
		'privacy'  => (string) aiprofile_inside_option( 'assistant_privacy_url' ),
		'credit'   => (bool) aiprofile_inside_option( 'assistant_credit' ),
		'contacts' => aiprofile_inside_contacts_public(),
		'agent'    => aiprofile_inside_agent_tool_on(),
	);
}

/**
 * Bring the assistant in line with the switch after the settings were saved.
 *
 * @param array $before aiprofile_inside_assistant_snapshot() before this save.
 */
function aiprofile_inside_assistant_sync( $before ) {
	$was_on = ! empty( $before['on'] );
	$on     = aiprofile_inside_assistant_on();
	if ( $was_on && ! $on ) {
		// Off: tickets in cached pages must stop working now, not in 8 days.
		aiprofile_inside_assistant_rotate_key();
	}
	aiprofile_inside_assistant_schedule();
	// With the box off a save does not ask AiProfile (the screen's own check does, in WP-Cron).
	if ( $on && aiprofile_inside_link_verified() ) {
		aiprofile_inside_assistant_refresh_status();
	}
	// The button, its corner or its links changed: pages in a page cache follow.
	if ( ( $was_on || $on ) && aiprofile_inside_assistant_snapshot() !== $before ) {
		aiprofile_inside_assistant_purge_pages();
	}
}

/**
 * May the widget show? The switch, the confirmed link, AiProfile's kept
 * "available" (not older than a day), the site id and a registered key.
 *
 * @return bool
 */
function aiprofile_inside_assistant_available() {
	if ( ! aiprofile_inside_assistant_on() || ! aiprofile_inside_link_verified() ) {
		return false;
	}
	$status = aiprofile_inside_assistant_status();
	if ( empty( $status['available'] ) || empty( $status['site_id'] ) || empty( $status['ok_at'] ) ) {
		return false;
	}
	if ( time() - (int) $status['ok_at'] > AIPROFILE_INSIDE_ASSISTANT_MAX_AGE ) {
		return false;
	}
	$keys = aiprofile_inside_assistant_keys();
	$site = aiprofile_inside_site();
	if ( empty( $keys['public'] ) || ! isset( $site['assistant_pk_sent'] ) || $site['assistant_pk_sent'] !== $keys['public'] ) {
		return false;
	}
	// AiProfile holds another key (a staging copy registered its own): no button
	// that cannot work, until the next status check sends ours again.
	return empty( $status['key_fp'] ) || hash_equals( aiprofile_inside_assistant_key_fingerprint( $keys['public'] ), (string) $status['key_fp'] );
}

// ── The widget on the public site ──────────────────────────────────────────

/**
 * The owner's privacy page for the lead form: the address he gave, else
 * WordPress's own privacy page, else none.
 *
 * @return string
 */
function aiprofile_inside_assistant_privacy_url() {
	$url = (string) aiprofile_inside_option( 'assistant_privacy_url' );
	if ( '' === $url && function_exists( 'get_privacy_policy_url' ) ) {
		$url = (string) get_privacy_policy_url();
	}
	return esc_url_raw( $url, array( 'https', 'http' ) );
}

/**
 * The bottom offset in pixels, 0 to 200.
 *
 * @return int
 */
function aiprofile_inside_assistant_offset() {
	return min( 200, absint( aiprofile_inside_option( 'assistant_offset' ) ) );
}

/**
 * What the widget reads from the config block. Every value is checked
 * again by the widget (src/widgets/assistant/config.ts).
 *
 * @param string $ticket Today's ticket.
 * @return array
 */
function aiprofile_inside_assistant_config( $ticket ) {
	$settings = aiprofile_inside_settings();
	$status   = aiprofile_inside_assistant_status();
	$config   = array(
		'api'       => aiprofile_inside_origin(),
		'ticket'    => $ticket,
		'ticketUrl' => rest_url( 'aiprofile-inside/v1/assistant-ticket' ),
		'panelUrl'  => add_query_arg( 'ver', AIPROFILE_INSIDE_VERSION, plugins_url( 'assets/assistant-panel.js', AIPROFILE_INSIDE_FILE ) ),
		'position'  => 'left' === aiprofile_inside_option( 'assistant_position' ) ? 'left' : 'right',
		'offset'    => aiprofile_inside_assistant_offset(),
		'lang'      => aiprofile_inside_lang( determine_locale(), '' ),
		'name'      => isset( $settings['name'] ) ? wp_strip_all_tags( (string) $settings['name'] ) : '',
		'credit'    => (bool) aiprofile_inside_option( 'assistant_credit' ),
	);
	$privacy = aiprofile_inside_assistant_privacy_url();
	if ( '' !== $privacy ) {
		$config['privacyUrl'] = $privacy;
	}
	if ( ! empty( $status['theme'] ) && is_array( $status['theme'] ) ) {
		$config['theme'] = aiprofile_inside_assistant_clean_theme( $status['theme'] );
	}
	// Since 1.6.0: the contact buttons the owner ticked (includes/contacts.php),
	// with the plugin's own copy of their script. Without buttons neither key
	// is there, so the config is exactly that of 1.5.
	$contacts = aiprofile_inside_contacts_public();
	if ( ! empty( $contacts ) ) {
		$config['contacts']    = $contacts;
		$config['contactsUrl'] = add_query_arg( 'ver', AIPROFILE_INSIDE_VERSION, plugins_url( 'assets/assistant-contacts.js', AIPROFILE_INSIDE_FILE ) );
	}
	// Since 1.7.0: the site tool for AI agents (includes/agent-tool.php), only
	// when the owner switched it on. The widget loads it only in a browser
	// that offers site tools; without the key the config is that of 1.6.
	$agent = aiprofile_inside_agent_tool_url();
	if ( '' !== $agent ) {
		$config['agentUrl'] = $agent;
	}
	return $config;
}

/** The widget's script, on public pages only, when everything says yes. */
function aiprofile_inside_assistant_enqueue() {
	if ( ! aiprofile_inside_visit_counts() || ! aiprofile_inside_assistant_available() ) {
		return;
	}
	$ticket = aiprofile_inside_assistant_ticket();
	if ( '' === $ticket ) {
		return;
	}
	wp_enqueue_script(
		AIPROFILE_INSIDE_ASSISTANT_HANDLE,
		plugins_url( 'assets/assistant.js', AIPROFILE_INSIDE_FILE ),
		array(),
		AIPROFILE_INSIDE_VERSION,
		array(
			'strategy'  => 'defer',
			'in_footer' => true,
		)
	);
	aiprofile_inside_assistant_config_json( wp_json_encode( aiprofile_inside_assistant_config( $ticket ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) );
}
add_action( 'wp_enqueue_scripts', 'aiprofile_inside_assistant_enqueue' );

/**
 * The config block's JSON for this request, kept until the footer prints it.
 *
 * @param string|null $json The JSON to keep; null only reads.
 * @return string
 */
function aiprofile_inside_assistant_config_json( $json = null ) {
	static $kept = '';
	if ( is_string( $json ) ) {
		$kept = $json;
	}
	return $kept;
}

/**
 * Print the config block, before the footer scripts. A JSON data block: no
 * browser runs it, so a strict Content Security Policy is not touched. Printed
 * as is (not through wp_print_inline_script_tag(), which may add a CDATA
 * wrapper or a sourceURL comment to inline scripts and so break the JSON).
 */
function aiprofile_inside_assistant_print_config() {
	$json = aiprofile_inside_assistant_config_json();
	if ( '' === $json || ! wp_script_is( AIPROFILE_INSIDE_ASSISTANT_HANDLE, 'enqueued' ) ) {
		return;
	}
	// wp_json_encode() with JSON_HEX_TAG and JSON_HEX_AMP: no "<", ">" or "&"
	// can end the element or start a comment.
	echo '<script type="application/json" id="aiprofile-assistant-config">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON encoded with JSON_HEX_TAG | JSON_HEX_AMP above.
}
add_action( 'wp_footer', 'aiprofile_inside_assistant_print_config', 5 );

// ── The fresh-ticket route ─────────────────────────────────────────────────

/** GET /wp-json/aiprofile-inside/v1/assistant-ticket: public, for pages from a page cache. */
function aiprofile_inside_assistant_register_route() {
	register_rest_route(
		'aiprofile-inside/v1',
		'/assistant-ticket',
		array(
			'methods'             => 'GET',
			'callback'            => 'aiprofile_inside_assistant_ticket_route',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'aiprofile_inside_assistant_register_route' );

/**
 * A fresh ticket, or 404 when the assistant is not on and available.
 *
 * The ticket is public (every page prints it) and the same for everyone all
 * day, so there is no per-visitor limit: a count by IP address would only
 * write to the database on every call and, behind a CDN or a proxy, put all
 * visitors in one bucket. Signing happens at most once a day (the kept
 * ticket). A browser or CDN may keep the 200 for five minutes; the 404 is not
 * kept. Page-cache plugins are told not to keep either (LiteSpeed Cache keeps
 * REST answers by default), so a rotated key or a switch turned off is seen
 * at once.
 *
 * @return WP_REST_Response
 */
function aiprofile_inside_assistant_ticket_route() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the page caches' shared constant.
	}
	do_action( 'litespeed_control_set_nocache', 'aiprofile-inside assistant ticket' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	$ticket = aiprofile_inside_assistant_available() ? aiprofile_inside_assistant_ticket() : '';
	if ( '' === $ticket ) {
		$response = new WP_REST_Response( array( 'error' => 'not_found' ), 404 );
		$response->header( 'Cache-Control', 'no-store, max-age=0' );
		return $response;
	}
	$response = new WP_REST_Response( array( 'ticket' => $ticket ), 200 );
	$response->header( 'Cache-Control', 'public, max-age=' . AIPROFILE_INSIDE_TICKET_ROUTE_MAX_AGE );
	return $response;
}

// ── Page optimisers ────────────────────────────────────────────────────────

/**
 * What the optimisers must leave alone: the two scripts (by their path) and
 * the config block (by its id).
 *
 * @return string[]
 */
function aiprofile_inside_assistant_exclusions() {
	return array( 'aiprofile-inside/assets/assistant', 'aiprofile-assistant-config' );
}

/**
 * Add our patterns to an optimiser's exclusion list (an array).
 *
 * @param mixed $list The plugin's list.
 * @return array
 */
function aiprofile_inside_assistant_exclude( $list ) {
	return array_values( array_unique( array_merge( is_array( $list ) ? $list : array(), aiprofile_inside_assistant_exclusions() ) ) );
}

/**
 * Add our script handle to an optimiser's list of handles (SiteGround).
 *
 * @param mixed $handles The plugin's list.
 * @return array
 */
function aiprofile_inside_assistant_exclude_handle( $handles ) {
	$handles   = is_array( $handles ) ? $handles : array();
	$handles[] = AIPROFILE_INSIDE_ASSISTANT_HANDLE;
	return array_values( array_unique( $handles ) );
}

/**
 * Autoptimize keeps its exclusions as one comma-separated string.
 *
 * @param mixed $list The plugin's list.
 * @return string
 */
function aiprofile_inside_assistant_exclude_autoptimize( $list ) {
	$list = trim( (string) $list );
	return ( '' !== $list ? $list . ', ' : '' ) . implode( ', ', aiprofile_inside_assistant_exclusions() );
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the optimisers' own filters.
// WP Rocket: not delayed until the first interaction, not deferred again, not combined or minified.
add_filter( 'rocket_delay_js_exclusions', 'aiprofile_inside_assistant_exclude' );
add_filter( 'rocket_exclude_defer_js', 'aiprofile_inside_assistant_exclude' );
add_filter( 'rocket_exclude_js', 'aiprofile_inside_assistant_exclude' );
// Autoptimize: not aggregated.
add_filter( 'autoptimize_filter_js_exclude', 'aiprofile_inside_assistant_exclude_autoptimize' );
// LiteSpeed Cache: not combined or minified, not deferred or delayed.
add_filter( 'litespeed_optimize_js_excludes', 'aiprofile_inside_assistant_exclude' );
add_filter( 'litespeed_optm_js_defer_exc', 'aiprofile_inside_assistant_exclude' );
// SiteGround Optimizer: by script handle, and the config block by its content.
add_filter( 'sgo_javascript_combine_exclude', 'aiprofile_inside_assistant_exclude_handle' );
add_filter( 'sgo_js_minify_exclude', 'aiprofile_inside_assistant_exclude_handle' );
add_filter( 'sgo_js_async_exclude', 'aiprofile_inside_assistant_exclude_handle' );
add_filter( 'sgo_javascript_combine_excluded_inline_content', 'aiprofile_inside_assistant_exclude' );
// WP-Optimize: not minified or merged.
add_filter( 'wp-optimize-minify-default-exclusions', 'aiprofile_inside_assistant_exclude' );
// phpcs:enable

// ── The settings screen ────────────────────────────────────────────────────

/**
 * Did the last check fail while visitors see no chat? Then the settings
 * screen says AiProfile could not be reached, not what an older kept answer
 * said. With the box off only when no check ever got an answer.
 *
 * @return bool
 */
function aiprofile_inside_assistant_unreachable() {
	$status = aiprofile_inside_assistant_status();
	if ( empty( $status['error'] ) ) {
		return false;
	}
	if ( empty( $status['ok_at'] ) ) {
		return true;
	}
	return aiprofile_inside_assistant_on() && ! aiprofile_inside_assistant_available();
}

/**
 * One line on where the assistant stands, for the settings screen.
 *
 * @return string Plain text.
 */
function aiprofile_inside_assistant_status_text() {
	$status = aiprofile_inside_assistant_status();
	if ( ! aiprofile_inside_link_verified() ) {
		if ( ! aiprofile_inside_assistant_on() ) {
			return '';
		}
		// A 401 dropped the confirmation (aiprofile_inside_assistant_link_lost()): saving registers again.
		if ( isset( $status['reason'] ) && 'not_registered' === $status['reason'] ) {
			return __( 'AiProfile no longer knows this site. Save the settings again to link it.', 'aiprofile-inside' );
		}
		return __( 'Waiting for AiProfile to confirm this site. This takes a few seconds; reload this page.', 'aiprofile-inside' );
	}
	if ( empty( $status ) ) {
		return '';
	}
	if ( aiprofile_inside_assistant_unreachable() ) {
		// With the box off nobody waits for it: the next look is in about an hour, not in minutes.
		return aiprofile_inside_assistant_on()
			? __( 'AiProfile could not be reached. The plugin tries again in a few minutes.', 'aiprofile-inside' )
			: __( 'AiProfile could not be reached. The plugin tries again later.', 'aiprofile-inside' );
	}
	if ( ! empty( $status['available'] ) ) {
		if ( ! aiprofile_inside_assistant_on() ) {
			return __( 'Your site can have the AI assistant. Tick the box to show it.', 'aiprofile-inside' );
		}
		return aiprofile_inside_assistant_available()
			? __( 'On: the AI assistant shows on every page of your site.', 'aiprofile-inside' )
			: __( 'Setting up the link with AiProfile. Reload this page in a minute.', 'aiprofile-inside' );
	}
	$reason = isset( $status['reason'] ) ? (string) $status['reason'] : '';
	switch ( $reason ) {
		case 'no_pro':
			return __( 'Part of Pro. Start 14 days free on AiProfile.', 'aiprofile-inside' );
		case 'not_own_site':
			return __( 'The AI assistant works only on the business\'s own website: the website on your AiProfile must be this site.', 'aiprofile-inside' );
		case 'not_verified':
		case 'no_key':
		case 'not_registered':
			// not_registered with the link confirmed again: the save linked it, the next check follows in seconds.
			return __( 'Setting up the link with AiProfile. Reload this page in a minute.', 'aiprofile-inside' );
		default:
			// Also the kill switch ('disabled'), so no "yet": the site may have had it.
			return __( 'The AI assistant is not available for your site at the moment.', 'aiprofile-inside' );
	}
}

/**
 * The explanation under "Show the AI assistant on my site", on the settings
 * screen and (since 1.5.1) on the Connect form: one text in both places.
 */
function aiprofile_inside_assistant_help() {
	esc_html_e( 'A chat button in a corner of every page of your site. Visitors ask their question and get an answer from what you confirmed on AiProfile, from your own website and from your Google listing; what you confirmed always comes first. When the assistant does not know, it says so and asks for a name and a phone number or email address, which AiProfile mails to you. The button comes with the plugin. While it shows, your visitors\' browsers tell AiProfile about each page view (the language of the page and the first part of its address, no cookie and no identifier) and send it the questions asked in the chat. Like any browser request, these carry the visitor\'s IP address and user agent (the browser name); AiProfile keeps only a salted hash of the IP address, to limit abuse. This also sends your site\'s address and a secret key to AiProfile once, as above.', 'aiprofile-inside' );
}

/** The section "AI assistant on your site" inside the settings form. */
function aiprofile_inside_render_assistant_setting() {
	aiprofile_inside_assistant_refresh_for_screen();
	$status   = aiprofile_inside_assistant_status();
	$line     = aiprofile_inside_assistant_status_text();
	$position = 'left' === aiprofile_inside_option( 'assistant_position' ) ? 'left' : 'right';
	$privacy  = (string) aiprofile_inside_option( 'assistant_privacy_url' );
	$default  = function_exists( 'get_privacy_policy_url' ) ? (string) get_privacy_policy_url() : '';
	$no_pro   = empty( $status['available'] ) && isset( $status['reason'] ) && 'no_pro' === $status['reason'] && ! aiprofile_inside_assistant_unreachable();
	?>
	<h3><?php esc_html_e( 'AI assistant on your site', 'aiprofile-inside' ); ?></h3>
	<p><label><input type="checkbox" name="aiprofile_assistant" value="1" <?php checked( aiprofile_inside_assistant_on() ); ?>> <?php esc_html_e( 'Show the AI assistant on my site', 'aiprofile-inside' ); ?></label></p>
	<p class="description"><?php aiprofile_inside_assistant_help(); ?></p>
	<?php if ( '' !== $line ) : ?>
		<p><em><?php echo esc_html( $line ); ?></em>
		<?php if ( $no_pro ) : ?>
			<a href="<?php echo esc_url( aiprofile_inside_origin() . '/login' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open my AiProfile', 'aiprofile-inside' ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'aiprofile-inside' ); ?></span></a>
		<?php endif; ?>
		</p>
	<?php endif; ?>
	<?php if ( ! empty( $status['leads_to'] ) ) : ?>
		<p class="description">
			<?php
			/* translators: %s: masked email address, such as j***@bakery.nl */
			echo esc_html( sprintf( __( 'Visitors\' details are mailed to %s, the address of your AiProfile. You change it on AiProfile.', 'aiprofile-inside' ), (string) $status['leads_to'] ) );
			?>
		</p>
	<?php endif; ?>
	<fieldset>
		<p><?php esc_html_e( 'Corner:', 'aiprofile-inside' ); ?>
			<label><input type="radio" name="aiprofile_assistant_position" value="right" <?php checked( 'right', $position ); ?>> <?php esc_html_e( 'Bottom right', 'aiprofile-inside' ); ?></label>
			&nbsp;
			<label><input type="radio" name="aiprofile_assistant_position" value="left" <?php checked( 'left', $position ); ?>> <?php esc_html_e( 'Bottom left', 'aiprofile-inside' ); ?></label>
		</p>
	</fieldset>
	<p>
		<label for="aiprofile-assistant-offset"><?php esc_html_e( 'Distance from the bottom (pixels)', 'aiprofile-inside' ); ?></label>
		<input type="number" id="aiprofile-assistant-offset" name="aiprofile_assistant_offset" class="small-text" min="0" max="200" step="1" value="<?php echo esc_attr( (string) aiprofile_inside_assistant_offset() ); ?>">
	</p>
	<p class="description"><?php esc_html_e( 'Raise the button when a cookie bar or a WhatsApp button sits in the same corner.', 'aiprofile-inside' ); ?></p>
	<p>
		<label for="aiprofile-assistant-privacy"><?php esc_html_e( 'Your privacy page', 'aiprofile-inside' ); ?></label><br>
		<input type="url" id="aiprofile-assistant-privacy" name="aiprofile_assistant_privacy_url" class="regular-text" value="<?php echo esc_attr( $privacy ); ?>" placeholder="<?php echo esc_attr( $default ); ?>">
	</p>
	<p class="description"><?php esc_html_e( 'Linked in the chat next to the privacy policy of AiProfile. Empty: the privacy page set in Settings, Privacy.', 'aiprofile-inside' ); ?></p>
	<p><label><input type="checkbox" name="aiprofile_assistant_credit" value="1" <?php checked( (bool) aiprofile_inside_option( 'assistant_credit' ) ); ?>> <?php esc_html_e( 'Show "Powered by AiProfile" under the chat', 'aiprofile-inside' ); ?></label></p>
	<?php
	// Since 1.6.0: call, email, WhatsApp and Instagram next to the chat.
	aiprofile_inside_render_contact_settings();
}

/**
 * Read the assistant's fields from the settings form into $settings.
 * The caller checked the capability and the nonce.
 *
 * @param array $settings The settings being saved.
 * @return array
 */
function aiprofile_inside_assistant_read_form( $settings ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- aiprofile_inside_handle_settings() checked the nonce.
	$settings['assistant']          = ! empty( $_POST['aiprofile_assistant'] );
	$position                       = isset( $_POST['aiprofile_assistant_position'] ) ? sanitize_key( wp_unslash( $_POST['aiprofile_assistant_position'] ) ) : 'right';
	$settings['assistant_position'] = 'left' === $position ? 'left' : 'right';
	$offset                         = isset( $_POST['aiprofile_assistant_offset'] ) ? absint( wp_unslash( $_POST['aiprofile_assistant_offset'] ) ) : 20;
	$settings['assistant_offset']   = min( 200, $offset );
	$privacy                        = isset( $_POST['aiprofile_assistant_privacy_url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['aiprofile_assistant_privacy_url'] ) ) ) : '';
	$settings['assistant_privacy_url'] = '' !== $privacy ? esc_url_raw( $privacy, array( 'https', 'http' ) ) : '';
	$settings['assistant_credit']   = ! empty( $_POST['aiprofile_assistant_credit'] );
	// phpcs:enable
	// Since 1.6.0: the contact buttons next to the chat (includes/contacts.php).
	return aiprofile_inside_contacts_read_form( $settings );
}
