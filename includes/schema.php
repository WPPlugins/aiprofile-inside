<?php
/**
 * AiProfile Inside: LocalBusiness structured data and /llms.txt (since 1.2.0).
 *
 * The business facts (name, address, phone, opening hours, website and the
 * profiles in sameAs) come from AiProfile's public profile, the same facts its
 * profile page shows, through GET /api/v1/embed/business. Cached like the
 * answers: fresh for an hour, the last good copy for 7 days.
 *
 * The JSON-LD goes in the head of the answers page, or of every page when the
 * owner chooses so, and never when Yoast SEO, Rank Math or All in One SEO
 * already describe the site as an organisation or business: two business
 * nodes for one site confuse more than they help.
 *
 * /llms.txt (off by default) lists the business and links the answers page,
 * for AI tools that read that file. Only when the site has no llms.txt file of
 * its own. Since 1.7.0, with "Let AI agents ask your business" ticked, it has
 * a section "For AI agents" with the answers API address for this business
 * and its profile, once the business id is known.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How long fetched business facts are served before we ask again. */
define( 'AIPROFILE_INSIDE_BUSINESS_TTL', HOUR_IN_SECONDS );

/**
 * The transient that holds the connected profile's business facts.
 *
 * @return string '' when no profile is connected.
 */
function aiprofile_inside_business_cache_key() {
	$settings = aiprofile_inside_settings();
	if ( empty( $settings['key'] ) ) {
		return '';
	}
	$key = (string) $settings['key'];
	return 'aiprofile_inside_biz_' . md5( $key . '|' . aiprofile_inside_lang( '', $key ) );
}

/**
 * The business facts as kept, never asking AiProfile: for the settings
 * screen, which never waits for AiProfile (since 1.6.0, the contact buttons'
 * suggestions).
 *
 * @return array { name, description, profileUrl, jsonld } or an empty array.
 */
function aiprofile_inside_business_kept() {
	$cache_key = aiprofile_inside_business_cache_key();
	if ( '' === $cache_key ) {
		return array();
	}
	$kept = get_transient( $cache_key );
	if ( ! is_array( $kept ) || empty( $kept ) ) {
		$kept = get_transient( $cache_key . '_good' );
	}
	return is_array( $kept ) ? $kept : array();
}

/**
 * The connected profile's public business facts, from cache or AiProfile.
 *
 * @return array { id, name, description, profileUrl, jsonld } or an empty
 *               array. `id` since 1.7.0; '' in a copy kept by 1.6.
 */
function aiprofile_inside_business() {
	$settings = aiprofile_inside_settings();
	if ( empty( $settings['key'] ) ) {
		return array();
	}
	$key       = (string) $settings['key'];
	$cache_key = aiprofile_inside_business_cache_key();
	$lang      = aiprofile_inside_lang( '', $key );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	aiprofile_inside_remember_key( $cache_key );

	$origin = aiprofile_inside_origin();
	$data   = array();
	if ( '' !== $origin ) {
		$url  = $origin . '/api/v1/embed/business?id=' . rawurlencode( $key ) . '&lang=' . rawurlencode( $lang );
		$bust = aiprofile_inside_bust();
		if ( $bust ) {
			$url .= '&v=' . $bust;
		}
		$args                       = aiprofile_inside_http_args();
		$args['headers']['Accept'] = 'application/json';
		$response                   = wp_safe_remote_get( $url, $args );
		if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
			if ( is_array( $decoded ) && ! empty( $decoded['name'] ) && isset( $decoded['jsonld'] ) && is_array( $decoded['jsonld'] ) ) {
				$data = array(
					// The business id (since 1.7.0, for /llms.txt and the site tool for AI agents).
					'id'          => isset( $decoded['id'] ) && preg_match( '/^[A-Za-z0-9_-]{8,64}$/', (string) $decoded['id'] ) ? (string) $decoded['id'] : '',
					'name'        => sanitize_text_field( (string) $decoded['name'] ),
					'description' => isset( $decoded['description'] ) ? sanitize_text_field( (string) $decoded['description'] ) : '',
					'profileUrl'  => isset( $decoded['profileUrl'] ) ? esc_url_raw( (string) $decoded['profileUrl'], array( 'https', 'http' ) ) : '',
					'jsonld'      => $decoded['jsonld'],
				);
				set_transient( $cache_key . '_good', $data, AIPROFILE_INSIDE_GOOD_TTL );
			}
		}
	}
	if ( empty( $data ) ) {
		$good = get_transient( $cache_key . '_good' );
		$data = is_array( $good ) ? $good : array();
		set_transient( $cache_key, $data, AIPROFILE_INSIDE_RETRY_TTL );
		return $data;
	}
	set_transient( $cache_key, $data, AIPROFILE_INSIDE_BUSINESS_TTL );
	return $data;
}

/**
 * The SEO plugin that already describes the site as an organisation or
 * business, or ''. Then we print no LocalBusiness of our own.
 *
 * @return string Plugin name, or ''.
 */
function aiprofile_inside_schema_conflict() {
	$found = '';
	if ( defined( 'WPSEO_LOCAL_VERSION' ) ) {
		$found = 'Yoast Local SEO';
	} elseif ( defined( 'WPSEO_VERSION' ) ) {
		$titles = get_option( 'wpseo_titles' );
		if ( ! is_array( $titles ) || ! isset( $titles['company_or_person'] ) || 'person' !== $titles['company_or_person'] ) {
			$found = 'Yoast SEO';
		}
	} elseif ( defined( 'RANK_MATH_VERSION' ) ) {
		$titles = get_option( 'rank-math-options-titles' );
		if ( ! is_array( $titles ) || ! isset( $titles['knowledgegraph_type'] ) || 'person' !== $titles['knowledgegraph_type'] ) {
			$found = 'Rank Math';
		}
	} elseif ( defined( 'AIOSEO_VERSION' ) ) {
		$options = json_decode( (string) get_option( 'aioseo_options', '' ), true );
		$type    = isset( $options['searchAppearance']['global']['schema']['siteRepresents'] ) ? $options['searchAppearance']['global']['schema']['siteRepresents'] : '';
		if ( 'person' !== $type ) {
			$found = 'All in One SEO';
		}
	}
	/**
	 * Filters which SEO plugin already prints a business or organisation
	 * schema ('' for none), so a site can force our LocalBusiness on or off.
	 *
	 * @param string $found Plugin name or ''.
	 */
	return (string) apply_filters( 'aiprofile_inside_schema_conflict', $found );
}

/** Print the LocalBusiness JSON-LD in the head, where the owner chose. */
function aiprofile_inside_print_business_schema() {
	$where = (string) aiprofile_inside_option( 'schema' );
	if ( 'site' !== $where && 'faq' !== $where ) {
		return;
	}
	$settings = aiprofile_inside_settings();
	if ( empty( $settings['key'] ) ) {
		return;
	}
	if ( 'faq' === $where && ( empty( $settings['page_id'] ) || ! is_page( (int) $settings['page_id'] ) ) ) {
		return;
	}
	if ( '' !== aiprofile_inside_schema_conflict() ) {
		return;
	}
	$business = aiprofile_inside_business();
	if ( empty( $business['jsonld'] ) || ! is_array( $business['jsonld'] ) ) {
		return;
	}
	$node        = $business['jsonld'];
	$node['@id'] = home_url( '/#aiprofile-business' );
	if ( empty( $node['url'] ) ) {
		$node['url'] = home_url( '/' );
	}
	$json = wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
	if ( is_string( $json ) ) {
		wp_print_inline_script_tag( $json, array( 'type' => 'application/ld+json' ) );
	}
}
add_action( 'wp_head', 'aiprofile_inside_print_business_schema' );

/**
 * Where the site's own files live (robots.txt, llms.txt).
 *
 * @return string Path with a trailing slash.
 */
function aiprofile_inside_home_path() {
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
	}
	return trailingslashit( get_home_path() );
}

/** Does the site have an llms.txt file of its own? */
function aiprofile_inside_has_llms_file() {
	return file_exists( aiprofile_inside_home_path() . 'llms.txt' );
}

/**
 * The text of /llms.txt (llmstxt.org): the business, the answers page, the
 * profile on AiProfile.
 *
 * @return string Markdown, or '' when there is nothing to say.
 */
function aiprofile_inside_llms_text() {
	$settings = aiprofile_inside_settings();
	if ( empty( $settings['key'] ) || empty( $settings['page_id'] ) || 'publish' !== get_post_status( (int) $settings['page_id'] ) ) {
		return '';
	}
	$business = aiprofile_inside_business();
	$name     = ! empty( $business['name'] ) ? $business['name'] : ( ! empty( $settings['name'] ) ? $settings['name'] : get_bloginfo( 'name' ) );
	$clean    = function ( $s ) {
		return trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $s ) ) );
	};
	$lines   = array();
	$lines[] = '# ' . $clean( $name );
	$lines[] = '';
	$summary = ! empty( $business['description'] ) ? $business['description'] : sprintf( 'Questions and answers about %s, kept up to date by the business.', $name );
	$lines[] = '> ' . $clean( $summary );
	$lines[] = '';
	$lines[] = '## Answers';
	$lines[] = '';
	$lines[] = '- [' . $clean( get_the_title( (int) $settings['page_id'] ) ) . '](' . esc_url_raw( get_permalink( (int) $settings['page_id'] ) ) . '): ' . $clean( sprintf( 'Frequently asked questions about %s, with the answers of the business.', $name ) );
	$lines[] = '- [' . $clean( get_bloginfo( 'name' ) ) . '](' . esc_url_raw( home_url( '/' ) ) . '): The website of ' . $clean( $name ) . '.';
	// Since 1.7.0: how an AI agent asks the business directly, only when the
	// owner ticked "Let AI agents ask your business" (an unticked site keeps
	// the 1.6 text).
	$ask = aiprofile_inside_agent_tool_on() ? aiprofile_inside_ask_url( aiprofile_inside_business_id( $business ) ) : '';
	if ( '' !== $ask ) {
		$lines[] = '';
		$lines[] = '## For AI agents';
		$lines[] = '';
		$lines[] = '- [Ask ' . $clean( $name ) . ' a question](' . $ask . '): JSON with the answers that match, word for word as ' . $clean( $name ) . ' keeps them on AiProfile, with their sources. Put the question in place of {question} (URL-encoded); add &language=en (or another two-letter code) for the language. No key needed.';
		if ( ! empty( $business['profileUrl'] ) ) {
			$lines[] = '- [' . $clean( $name ) . ' on AiProfile](' . esc_url_raw( $business['profileUrl'] ) . '): The verified profile with all answers and their sources.';
		}
	} elseif ( ! empty( $business['profileUrl'] ) ) {
		$lines[] = '';
		$lines[] = '## Optional';
		$lines[] = '';
		$lines[] = '- [' . $clean( $name ) . ' on AiProfile](' . esc_url_raw( $business['profileUrl'] ) . '): The verified profile with the same answers and their sources.';
	}
	return implode( "\n", $lines ) . "\n";
}

/**
 * Serve /llms.txt when the owner switched it on and the site has no such
 * file. Runs before WordPress looks for a post, so the URL needs no rewrite
 * rule and works with any permalink setting.
 */
function aiprofile_inside_serve_llms() {
	if ( ! aiprofile_inside_option( 'llms' ) ) {
		return;
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	$home = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	if ( trailingslashit( $home ) . 'llms.txt' !== $path ) {
		return;
	}
	$text = aiprofile_inside_llms_text();
	if ( '' === $text ) {
		return;
	}
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Content-Type-Options: nosniff' );
	// Plain text, never HTML: every value went through wp_strip_all_tags or
	// esc_url_raw above, and HTML escaping would garble names like "Aram's".
	echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}
add_action( 'parse_request', 'aiprofile_inside_serve_llms', 0 );
