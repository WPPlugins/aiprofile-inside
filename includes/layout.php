<?php
/**
 * AiProfile Inside: the plugin's own page layout for the answers page, for
 * themes that leave out the page content (since 1.3.6).
 *
 * Some themes, often ones an agency built for the business, make every page
 * from fields of their own (a hero, an intro, a contact block) and never call
 * the_content(). On such a theme the answers page shows the theme's
 * placeholders and not one answer, although the page holds the shortcode.
 *
 * Detection, on the answers page only. The shortcode notes that it ran
 * (aiprofile_inside_layout_note_render()); only a run after wp_head counts, so
 * an SEO plugin that renders the content in the head for a description does
 * not hide the problem. On wp_footer the plugin looks whether it ran. A view
 * without the answers is a miss; a view with them clears the count. Only
 * anonymous views count (a logged-in user may see a page builder's editor,
 * or content a membership plugin hides), and only views the theme itself
 * rendered: the template WordPress loaded is a
 * file of the active theme (not a page builder's, not a block theme's canvas,
 * not a maintenance page that stops before the template), the page is not
 * password protected, not a feed, embed, preview, AMP view or a later page of
 * a split page, and its content holds the shortcode.
 *
 * Self-heal. After two misses, on two separate views, the plugin records it
 * (option aiprofile_inside_use_own_template, with the page and the theme) and
 * from then on loads templates/answers-page.php for the answers page: the
 * theme's own header and footer (get_header(), get_footer()), and between
 * them the page title and the_content(); a theme can bring its own
 * aiprofile-inside/answers-page.php. A view that missed is kept out of page
 * caches (DONOTCACHEPAGE), the next views get no-cache headers for edge
 * caches, and a minute after the switch a WP-Cron event purges the cached
 * page. The update to 1.3.6 purges the answers page once, so a copy cached
 * before it does not hide the problem. Never by itself on the front page
 * (that would replace the home page's design): there, as when the owner
 * switched the layout off, the settings screen warns instead. Another theme
 * starts over, also with the owner's choice; another answers page restarts
 * the count.
 *
 * Never on a block theme: there the page content is a block of the
 * template (core/post-content), and get_header() has no header.php to load.
 * Never on another page. The owner can switch the layout on or off himself
 * on the settings screen (setting `layout`: auto, plugin or theme); "theme"
 * also stops the switch by itself.
 *
 * Why not an output buffer or a loopback request: a buffer around every
 * view of the page clashes with page cache plugins that buffer too, and its
 * callback runs at shutdown, where writing an option is fragile; a loopback
 * request after Connect is blocked on many hosts (basic auth, firewalls,
 * maintenance mode), may get a cached copy, and would not reach the sites
 * that connected before this version. The flag needs no extra request and
 * works on every site after the update, at the first views of the page.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option with what the detection saw: page_id, theme, misses, active, since, purged. */
define( 'AIPROFILE_INSIDE_LAYOUT_OPTION', 'aiprofile_inside_use_own_template' );

/** Views without the answers, on separate requests, before the plugin's layout takes over. */
define( 'AIPROFILE_INSIDE_LAYOUT_MISSES', 2 );

/** The WP-Cron event that purges the answers page once after the switch. */
define( 'AIPROFILE_INSIDE_LAYOUT_PURGE_EVENT', 'aiprofile_inside_layout_purge' );

/**
 * What this request saw: whether the shortcode ran in the page body, and the
 * template WordPress loaded.
 *
 * @param string $name  rendered or template.
 * @param mixed  $value The value to store; null only reads.
 * @return mixed The stored value, or null.
 */
function aiprofile_inside_layout_seen( $name, $value = null ) {
	static $seen = array();
	if ( null !== $value ) {
		$seen[ $name ] = $value;
	}
	return isset( $seen[ $name ] ) ? $seen[ $name ] : null;
}

/**
 * Called by the shortcode: it ran. Only a run in the page body counts, after
 * wp_head and before wp_footer; a plugin that renders the content in the head
 * (for a description) or in the footer says nothing about the theme.
 */
function aiprofile_inside_layout_note_render() {
	if ( did_action( 'wp_head' ) && ! doing_action( 'wp_head' ) && ! doing_action( 'wp_footer' ) ) {
		aiprofile_inside_layout_seen( 'rendered', true );
	}
}

/**
 * The owner's choice: auto (the plugin decides), plugin (always the
 * plugin's layout) or theme (never).
 *
 * @return string
 */
function aiprofile_inside_layout_mode() {
	$mode = (string) aiprofile_inside_option( 'layout' );
	return in_array( $mode, array( 'plugin', 'theme' ), true ) ? $mode : 'auto';
}

/**
 * Is the active theme a block theme? There the plugin's layout is never used.
 *
 * @return bool
 */
function aiprofile_inside_layout_block_theme() {
	return function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();
}

/**
 * Can the plugin's layout be used with this theme? Not on a block theme, and
 * only when the theme has a header.php and footer.php of its own for
 * get_header() and get_footer() to load.
 *
 * @return bool
 */
function aiprofile_inside_layout_possible() {
	return ! aiprofile_inside_layout_block_theme() && '' !== locate_template( 'header.php' ) && '' !== locate_template( 'footer.php' );
}

/**
 * The connected answers page, when there is one.
 *
 * @return int Page id, or 0.
 */
function aiprofile_inside_layout_page_id() {
	$settings = aiprofile_inside_settings();
	return ! empty( $settings['key'] ) && ! empty( $settings['page_id'] ) ? (int) $settings['page_id'] : 0;
}

/**
 * What the detection recorded, for this answers page and this theme only;
 * an empty array for anything else.
 *
 * @return array { page_id, theme, misses, active, since, purged, template }.
 */
function aiprofile_inside_layout_state() {
	$state   = get_option( AIPROFILE_INSIDE_LAYOUT_OPTION, array() );
	$page_id = aiprofile_inside_layout_page_id();
	if ( ! is_array( $state ) || ! $page_id || ! isset( $state['page_id'], $state['theme'] ) ) {
		return array();
	}
	if ( (int) $state['page_id'] !== $page_id || (string) $state['theme'] !== get_stylesheet() ) {
		return array();
	}
	return $state;
}

/**
 * Did the plugin switch its layout on by itself, for this page and theme?
 *
 * @return bool
 */
function aiprofile_inside_layout_auto_active() {
	$state = aiprofile_inside_layout_state();
	return ! empty( $state['active'] );
}

/**
 * Does the answers page use the plugin's layout?
 *
 * @return bool
 */
function aiprofile_inside_use_own_layout() {
	if ( ! aiprofile_inside_layout_page_id() || ! aiprofile_inside_layout_possible() ) {
		return false;
	}
	$mode = aiprofile_inside_layout_mode();
	$use  = 'plugin' === $mode || ( 'auto' === $mode && aiprofile_inside_layout_auto_active() );
	/**
	 * Filters whether the answers page uses the plugin's own layout.
	 *
	 * @param bool $use Whether it does.
	 */
	return (bool) apply_filters( 'aiprofile_inside_use_own_layout', $use );
}

/**
 * Is a template file part of the active theme (or its parent)?
 *
 * @param string $template Path.
 * @return bool
 */
function aiprofile_inside_is_theme_file( $template ) {
	if ( ! is_string( $template ) || '' === $template ) {
		return false;
	}
	$template = wp_normalize_path( $template );
	foreach ( array_unique( array( get_stylesheet_directory(), get_template_directory() ) ) as $dir ) {
		$dir = trailingslashit( wp_normalize_path( $dir ) );
		if ( '/' !== $dir && 0 === strpos( $template, $dir ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Is this a normal view of the answers page, the kind where its content
 * should show? Not a feed, embed, preview, customizer, AMP view or a later
 * page of a split page, and not when a password hides the content.
 *
 * @return bool
 */
function aiprofile_inside_is_answers_view() {
	$page_id = aiprofile_inside_layout_page_id();
	if ( ! $page_id || is_admin() || ! is_page( $page_id ) ) {
		return false;
	}
	if ( is_feed() || is_embed() || is_preview() || is_customize_preview() || is_404() ) {
		return false;
	}
	if ( function_exists( 'amp_is_request' ) && amp_is_request() ) {
		return false;
	}
	if ( (int) get_query_var( 'page' ) > 1 || post_password_required( $page_id ) ) {
		return false;
	}
	return has_shortcode( (string) get_post_field( 'post_content', $page_id, 'raw' ), 'aiprofile' );
}

/**
 * template_include: the plugin's layout for the answers page, when it is on.
 * Only in place of a template of the theme itself, so a page builder or
 * another plugin that chose its own template keeps it.
 *
 * @param string $template The template WordPress is about to load.
 * @return string
 */
function aiprofile_inside_layout_template( $template ) {
	if ( ! aiprofile_inside_is_theme_file( $template ) || ! aiprofile_inside_is_answers_view() || ! aiprofile_inside_use_own_layout() ) {
		return $template;
	}
	// A theme can bring its own version: aiprofile-inside/answers-page.php.
	$own = locate_template( 'aiprofile-inside/answers-page.php' );
	if ( '' === $own ) {
		$own = plugin_dir_path( AIPROFILE_INSIDE_FILE ) . 'templates/answers-page.php';
	}
	return is_readable( $own ) ? $own : $template;
}
add_filter( 'template_include', 'aiprofile_inside_layout_template', 999 );

/**
 * template_include, last: note the template that is actually loaded.
 *
 * @param string $template The template.
 * @return string The same template.
 */
function aiprofile_inside_layout_note_template( $template ) {
	aiprofile_inside_layout_seen( 'template', is_string( $template ) ? $template : '' );
	return $template;
}
add_filter( 'template_include', 'aiprofile_inside_layout_note_template', PHP_INT_MAX );

/**
 * wp_footer on the answers page: did the theme show the answers? Counts the
 * misses; in auto mode the second one switches the plugin's layout on. In
 * theme mode the count is kept only for the warning on the settings screen.
 */
function aiprofile_inside_layout_check() {
	// Only anonymous views count: a logged-in user may see a page builder's
	// editor (Divi's ?et_fb=1 swaps the content for its app) or content a
	// membership plugin hides. Page caches only see anonymous views anyway.
	if ( is_user_logged_in() || 'plugin' === aiprofile_inside_layout_mode() || ! did_action( 'wp_head' ) ) {
		return;
	}
	$template = aiprofile_inside_layout_seen( 'template' );
	if ( aiprofile_inside_layout_seen( 'checked' ) || ! aiprofile_inside_is_theme_file( $template ) || ! aiprofile_inside_is_answers_view() || ! aiprofile_inside_layout_possible() ) {
		return;
	}
	// Once per request, also when a theme calls wp_footer() twice.
	aiprofile_inside_layout_seen( 'checked', true );
	$state = aiprofile_inside_layout_state();
	if ( empty( $state ) ) {
		$state = array(
			'page_id' => aiprofile_inside_layout_page_id(),
			'theme'   => get_stylesheet(),
			'misses'  => 0,
			'active'  => false,
		);
	}
	// Switch on by itself only in auto mode, and never on the front page: there
	// the plugin would replace the whole home page design. Otherwise the count
	// only feeds the warning on the settings screen.
	$auto = 'auto' === aiprofile_inside_layout_mode() && ! is_front_page();
	if ( $auto && ! empty( $state['active'] ) ) {
		return;
	}
	$misses = isset( $state['misses'] ) ? (int) $state['misses'] : 0;
	if ( aiprofile_inside_layout_seen( 'rendered' ) ) {
		if ( $misses > 0 ) {
			// The answers showed after all: start counting again.
			$state['misses'] = 0;
			update_option( AIPROFILE_INSIDE_LAYOUT_OPTION, $state, false );
		}
		return;
	}
	if ( ! $auto && $misses >= AIPROFILE_INSIDE_LAYOUT_MISSES ) {
		return; // No switch here: the warning is known, no need to write again.
	}
	$state['misses']   = $misses + 1;
	$state['template'] = str_replace( trailingslashit( wp_normalize_path( get_theme_root() ) ), '', wp_normalize_path( (string) $template ) );
	if ( $auto && $state['misses'] >= AIPROFILE_INSIDE_LAYOUT_MISSES ) {
		$state['active'] = true;
		$state['since']  = time();
		$state['purged'] = false;
	}
	update_option( AIPROFILE_INSIDE_LAYOUT_OPTION, $state, false );
	if ( $auto && ! empty( $state['active'] ) && ! wp_next_scheduled( AIPROFILE_INSIDE_LAYOUT_PURGE_EVENT ) ) {
		wp_schedule_single_event( time() + MINUTE_IN_SECONDS, AIPROFILE_INSIDE_LAYOUT_PURGE_EVENT );
	}

	if ( $auto ) {
		// This view lacks the answers: keep it out of the page caches, so the
		// next view renders again (and, after the switch, with the answers).
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- the constant page cache plugins read.
		}
		do_action( 'litespeed_control_set_nocache', 'AiProfile Inside: answers missing' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	}
}
add_action( 'wp_footer', 'aiprofile_inside_layout_check', 1 );

/**
 * After a first miss, before the second view renders: no-cache headers, so
 * an edge or server cache (Varnish, Nginx, Cloudflare, a host's cache) that
 * ignores DONOTCACHEPAGE does not keep the view without the answers either,
 * and the second view reaches WordPress. Headers are not sent yet here.
 */
function aiprofile_inside_layout_nocache() {
	if ( is_user_logged_in() || 'auto' !== aiprofile_inside_layout_mode() || is_front_page() || ! aiprofile_inside_is_answers_view() ) {
		return;
	}
	$state = aiprofile_inside_layout_state();
	if ( ! empty( $state['misses'] ) && empty( $state['active'] ) && ! headers_sent() ) {
		nocache_headers();
	}
}
add_action( 'template_redirect', 'aiprofile_inside_layout_nocache' );

/**
 * Shortly after the switch: purge the answers page from the page caches,
 * once, so a copy without the answers is not served any longer. Not in the
 * request that switched: a page cache stores that view at its very end. A
 * single WP-Cron event, so no other request pays for it.
 */
function aiprofile_inside_layout_purge() {
	$state = aiprofile_inside_layout_state();
	if ( empty( $state['active'] ) || ! empty( $state['purged'] ) ) {
		return;
	}
	$state['purged'] = true;
	update_option( AIPROFILE_INSIDE_LAYOUT_OPTION, $state, false );
	if ( function_exists( 'aiprofile_inside_purge_page' ) ) {
		aiprofile_inside_purge_page( (int) $state['page_id'] );
	}
}
add_action( AIPROFILE_INSIDE_LAYOUT_PURGE_EVENT, 'aiprofile_inside_layout_purge' );

/**
 * Another theme: start over, also with the owner's own choice, which was made
 * for the old theme.
 */
function aiprofile_inside_layout_reset() {
	delete_option( AIPROFILE_INSIDE_LAYOUT_OPTION );
	$settings = aiprofile_inside_settings();
	if ( isset( $settings['layout'] ) && 'auto' !== $settings['layout'] ) {
		$settings['layout'] = 'auto';
		update_option( AIPROFILE_INSIDE_SETTINGS_OPTION, $settings, false );
	}
}
add_action( 'switch_theme', 'aiprofile_inside_layout_reset' );

/**
 * body_class on the answers page in the plugin's layout.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function aiprofile_inside_layout_body_class( $classes ) {
	$classes[] = 'aiprofile-inside-layout';
	return $classes;
}
