<?php
/**
 * AiProfile Inside: what Settings, AiProfile shows. The handlers are in
 * includes/admin.php.
 *
 * Steps: the one field (form), what we found (found), and once connected the
 * page, the one question about the AiProfile link, the settings and the AI
 * access check (connected). Since 1.3.3 the screen first looks for the
 * profile by the site's own address: one match goes straight to found, more
 * matches to a short list (choose), none to the field. Since 1.3.7 "none"
 * (or a failed lookup) puts "No AiProfile yet?" above the field, with a
 * button to make one on AiProfile and a link to look again.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** A notice for ?msg= or ?saved=. */
function aiprofile_inside_render_message() {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- display only.
	$msg   = isset( $_GET['msg'] ) ? sanitize_key( wp_unslash( $_GET['msg'] ) ) : '';
	$saved = isset( $_GET['saved'] );
	$done  = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	// phpcs:enable
	$dones = array(
		'footer_added'   => __( 'The link is now in your footer.', 'aiprofile-inside' ),
		'footer_moved'   => __( 'Moved: the link is now in your footer, and no longer in your main menu.', 'aiprofile-inside' ),
		'footer_removed' => __( 'The link is no longer in your footer.', 'aiprofile-inside' ),
		'auto_update_on' => __( 'Automatic updates are on. New versions of AiProfile Inside now arrive by themselves.', 'aiprofile-inside' ),
	);
	if ( isset( $dones[ $done ] ) ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $dones[ $done ] ) . '</p></div>';
	}
	$messages = array(
		'empty'       => __( 'Paste your AiProfile link first.', 'aiprofile-inside' ),
		'notfound'    => __( 'We could not find an AiProfile with this link. Check the link and try again.', 'aiprofile-inside' ),
		'unreachable' => __( 'AiProfile could not be reached. Try again in a minute.', 'aiprofile-inside' ),
	);
	if ( isset( $messages[ $msg ] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $messages[ $msg ] ) . '</p></div>';
	}
	if ( 'stillnone' === $msg ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'We did not find an AiProfile with the address of your site yet. When yours is ready, look again.', 'aiprofile-inside' ) . '</p></div>';
	}
	if ( $saved ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'aiprofile-inside' ) . '</p></div>';
		// Since 1.6.0: a contact button whose value did not pass was not saved.
		aiprofile_inside_render_contact_errors();
	}
}

/** The screen. */
function aiprofile_inside_render_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$settings = aiprofile_inside_settings();
	$pending  = get_transient( aiprofile_inside_pending_key() );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$change = isset( $_GET['change'] );

	echo '<div class="wrap aiprofile-inside-admin">';
	echo '<h1>' . esc_html__( 'Connect your AiProfile', 'aiprofile-inside' ) . '</h1>';
	aiprofile_inside_render_message();

	if ( is_array( $pending ) && ! empty( $pending['key'] ) ) {
		aiprofile_inside_render_found( $pending );
	} elseif ( ! empty( $settings['key'] ) && ! $change ) {
		aiprofile_inside_render_connected( $settings );
	} else {
		// Not connected, nothing checked, and the owner did not ask for the
		// paste field (?change=1): look for the profile by this site's address.
		$first   = empty( $settings['key'] ) && ! $change;
		$matches = $first ? aiprofile_inside_detect() : array();
		if ( 1 === count( $matches ) ) {
			aiprofile_inside_render_found( $matches[0], true );
		} elseif ( count( $matches ) > 1 ) {
			aiprofile_inside_render_choose( $matches );
		} else {
			// None found (or the lookup failed): offer to make one first. Not
			// on ?change=1, where the owner chose to paste another link.
			$make = $first && aiprofile_inside_render_make();
			aiprofile_inside_render_form( $make );
		}
	}
	echo '</div>';
}

/**
 * Whether this site's address can be a business website: not a local or test
 * address (localhost, an IP, .local, .test and the like, WordPress
 * Playground), where a build has nothing public to read.
 *
 * @param string $host The site's host.
 * @return bool
 */
function aiprofile_inside_public_host( $host ) {
	$host = strtolower( $host );
	if ( '' === $host || false === strpos( $host, '.' ) || filter_var( $host, FILTER_VALIDATE_IP ) || false !== strpos( $host, ':' ) ) {
		return false;
	}
	if ( 'playground.wordpress.net' === $host ) {
		return false;
	}
	return ! preg_match( '/\.(local|localhost|test|invalid|example|internal|lan|home\.arpa)$/', $host );
}

/**
 * The link that makes an AiProfile from this site (since 1.3.7): the build on
 * AiProfile with the site's own address, so it starts straight away. Empty
 * when the origin or the address is not usable, or the site is a local one.
 *
 * @return string
 */
function aiprofile_inside_build_url() {
	$origin = aiprofile_inside_origin();
	$host   = aiprofile_inside_site_host();
	if ( '' === $origin || ! aiprofile_inside_public_host( $host ) || in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
		return '';
	}
	return $origin . '/build?url=' . rawurlencode( $host ) . '&src=wp-plugin';
}

/**
 * "No AiProfile yet?" (since 1.3.7), above the paste field when no profile
 * has this site's address: a button that makes one on AiProfile (new tab),
 * and a link that looks again once it is made.
 *
 * @return bool Whether the card was shown.
 */
function aiprofile_inside_render_make() {
	$url = aiprofile_inside_build_url();
	if ( '' === $url ) {
		return false;
	}
	$again = wp_nonce_url( add_query_arg( 'action', 'aiprofile_inside_look_again', admin_url( 'admin-post.php' ) ), 'aiprofile_inside_look_again' );
	?>
	<div class="card" id="aiprofile-make" style="max-width:640px;border-left:4px solid #2E5A8F">
		<h2><?php esc_html_e( 'No AiProfile yet?', 'aiprofile-inside' ); ?></h2>
		<p><?php esc_html_e( 'Make one for free from your website. It takes about a minute.', 'aiprofile-inside' ); ?></p>
		<p>
			<a class="button button-primary button-large" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'Make my AiProfile', 'aiprofile-inside' ); ?>
				<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'aiprofile-inside' ); ?></span>
			</a>
		</p>
		<p class="description"><a href="<?php echo esc_url( $again ); ?>"><?php esc_html_e( 'I made it, look again', 'aiprofile-inside' ); ?></a></p>
	</div>
	<?php
	return true;
}

/**
 * Step 1: the one field.
 *
 * @param bool $after_make Under "No AiProfile yet?": a small line instead of the bold label.
 */
function aiprofile_inside_render_form( $after_make = false ) {
	?>
	<div class="card" style="max-width:640px">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_check">
			<?php wp_nonce_field( 'aiprofile_inside_check' ); ?>
			<?php if ( $after_make ) : ?>
				<p><label for="aiprofile_link"><?php esc_html_e( 'Already have one? Paste your link here.', 'aiprofile-inside' ); ?></label></p>
			<?php else : ?>
				<p><label for="aiprofile_link"><strong><?php esc_html_e( 'Paste your AiProfile link here', 'aiprofile-inside' ); ?></strong></label></p>
			<?php endif; ?>
			<p><input type="text" class="large-text" id="aiprofile_link" name="aiprofile_link" placeholder="aiprofile.com/..." autocomplete="off" required></p>
			<p class="description"><?php esc_html_e( 'Your short link (aiprofile.com/yourname), the link to your profile, or your business id.', 'aiprofile-inside' ); ?></p>
			<?php submit_button( __( 'Check', 'aiprofile-inside' ), 'primary', 'submit', true ); ?>
		</form>
	</div>
	<?php
}

/** The explanation under the instant updates switch: what is sent, and why. */
function aiprofile_inside_instant_help() {
	esc_html_e( 'When you change an answer on AiProfile, AiProfile lets this site know, and your page shows the new answer straight away instead of within ten minutes. For this the plugin sends your site\'s address and a secret key to AiProfile once. Nothing about your visitors is sent.', 'aiprofile-inside' );
}

/**
 * The number of answered questions, one line.
 *
 * @param int $count Questions with an answer.
 * @return string
 */
function aiprofile_inside_count_text( $count ) {
	/* translators: %d: number of questions */
	return sprintf( _n( '%d question answered.', '%d questions answered.', (int) $count, 'aiprofile-inside' ), (int) $count );
}

/** The site's own address, as the owner knows it (www.example.com). */
function aiprofile_inside_site_host() {
	return (string) wp_parse_url( home_url(), PHP_URL_HOST );
}

/**
 * Whether the instant updates box on the Connect form starts ticked (since
 * 1.4.2): yes, unless the site was connected before and has a stored choice,
 * which it then shows.
 *
 * @return bool
 */
function aiprofile_inside_connect_instant() {
	$settings = aiprofile_inside_settings();
	return array_key_exists( 'instant', $settings ) ? (bool) $settings['instant'] : true;
}

/**
 * Whether the AI assistant box on the Connect form starts ticked (since
 * 1.5.1): no, unless the site was connected before and has a stored choice,
 * which it then shows. Unticked, unlike instant updates: the assistant runs
 * in every visitor's browser and sends from there to AiProfile, so it waits
 * for the owner's own tick (wordpress.org guideline 7: opt-in, and the
 * readme's promise "off by default").
 *
 * @return bool
 */
function aiprofile_inside_connect_assistant() {
	$settings = aiprofile_inside_settings();
	return array_key_exists( 'assistant', $settings ) ? (bool) $settings['assistant'] : false;
}

/**
 * The instant updates switch, the visits switch (since 1.4.0), the AI
 * assistant switch (since 1.5.1), the link to the AiProfile (since 1.4.1)
 * and the Connect button, inside a connect form. The link box is unticked
 * unless the owner switched the link on before (wordpress.org guideline 10:
 * a credit link is opt-in). Since 1.4.2 the instant updates box starts
 * ticked, and shows the stored choice when the site was connected before;
 * the visits, assistant and link boxes stay unticked unless switched on
 * before. The assistant's corner, distance from the bottom, privacy page and
 * its own "Powered by AiProfile" stay on the settings screen only.
 */
function aiprofile_inside_render_connect_fields() {
	?>
	<p>
		<label>
			<input type="checkbox" name="aiprofile_instant" value="1" <?php checked( aiprofile_inside_connect_instant() ); ?>>
			<strong><?php esc_html_e( 'Update this site automatically (recommended)', 'aiprofile-inside' ); ?></strong>
		</label>
	</p>
	<p class="description" style="margin:-6px 0 14px 24px"><?php aiprofile_inside_instant_help(); ?></p>
	<p>
		<label>
			<input type="checkbox" name="aiprofile_visits" value="1" <?php checked( (bool) aiprofile_inside_option( 'visits' ) ); ?>>
			<strong><?php esc_html_e( 'See how often ChatGPT and other AI read your page', 'aiprofile-inside' ); ?></strong>
		</label>
	</p>
	<p class="description" style="margin:-6px 0 14px 24px"><?php aiprofile_inside_visits_help(); ?></p>
	<p>
		<label>
			<input type="checkbox" name="aiprofile_assistant" value="1" <?php checked( aiprofile_inside_connect_assistant() ); ?>>
			<strong><?php esc_html_e( 'Show the AI assistant on my site', 'aiprofile-inside' ); ?></strong>
		</label>
	</p>
	<p class="description" style="margin:-6px 0 14px 24px"><?php aiprofile_inside_assistant_help(); ?></p>
	<p>
		<label>
			<input type="checkbox" name="aiprofile_credit" value="1" <?php checked( (bool) aiprofile_inside_option( 'credit' ) ); ?>>
			<strong><?php esc_html_e( 'Link to my AiProfile (recommended)', 'aiprofile-inside' ); ?></strong>
		</label>
	</p>
	<p class="description" style="margin:-6px 0 14px 24px"><?php esc_html_e( 'A small "Powered by AiProfile" link above your answers shows search engines and AI assistants that your site and your verified AiProfile belong together.', 'aiprofile-inside' ); ?></p>
	<?php
	submit_button( __( 'Connect', 'aiprofile-inside' ), 'primary large', 'submit', false );
}

/**
 * The way out of a found profile that is not the owner's: the paste field.
 *
 * @param string $question "Not your business?" or "None of these?".
 */
function aiprofile_inside_render_other_link( $question ) {
	?>
	<p style="margin-top:16px">
		<?php echo esc_html( $question ); ?>
		<a href="<?php echo esc_url( aiprofile_inside_admin_url( array( 'change' => 1 ) ) ); ?>"><?php esc_html_e( 'Use another link', 'aiprofile-inside' ); ?></a>
	</p>
	<?php
}

/**
 * Step 2: what we found, with the Connect button. Either the profile the
 * owner checked with a pasted link, or (since 1.3.3) the one profile that
 * has this site's address: then the form names it, and the way out is a
 * plain link to the paste field, since nothing was stored.
 *
 * @param array $pending  The profile: key, name, count, and url when found by address.
 * @param bool  $detected Found by the site's address rather than checked.
 */
function aiprofile_inside_render_found( $pending, $detected = false ) {
	$name = '' !== $pending['name'] ? $pending['name'] : $pending['key'];
	$url  = $detected && ! empty( $pending['url'] ) ? $pending['url'] : '';
	?>
	<div class="card" id="aiprofile-found" style="max-width:640px">
		<h2>
			<?php
			/* translators: %s: business name */
			echo esc_html( sprintf( __( 'Found: %s', 'aiprofile-inside' ), $name ) );
			?>
		</h2>
		<p>
			<?php echo esc_html( aiprofile_inside_count_text( $pending['count'] ) ); ?>
			<?php if ( '' !== $url ) : ?>
				<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View on AiProfile', 'aiprofile-inside' ); ?></a>
			<?php endif; ?>
		</p>
		<?php if ( $detected ) : ?>
			<p class="description">
				<?php
				/* translators: %s: the site's address, such as www.example.com */
				echo esc_html( sprintf( __( 'Found by the address of your site, %s.', 'aiprofile-inside' ), aiprofile_inside_site_host() ) );
				?>
			</p>
		<?php endif; ?>
		<p><?php esc_html_e( 'Connect makes a page with your answers, and puts a small AiProfile logo linking to that page in the footer of your site. You can remove the link again on the next screen.', 'aiprofile-inside' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:12px">
			<input type="hidden" name="action" value="aiprofile_inside_connect">
			<?php wp_nonce_field( 'aiprofile_inside_connect' ); ?>
			<?php if ( $detected ) : ?>
				<input type="hidden" name="aiprofile_key" value="<?php echo esc_attr( $pending['key'] ); ?>">
			<?php endif; ?>
			<?php aiprofile_inside_render_connect_fields(); ?>
		</form>
		<?php if ( $detected ) : ?>
			<?php aiprofile_inside_render_other_link( __( 'Not your business?', 'aiprofile-inside' ) ); ?>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block">
				<input type="hidden" name="action" value="aiprofile_inside_cancel">
				<?php wp_nonce_field( 'aiprofile_inside_cancel' ); ?>
				<?php submit_button( __( 'Use another link', 'aiprofile-inside' ), 'link', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Since 1.3.3: more than one profile has this site's address (a group with
 * several businesses on one site). The owner picks one; Connect goes the
 * same way as with one.
 *
 * @param array $matches The profiles: key, name, count, url.
 */
function aiprofile_inside_render_choose( $matches ) {
	?>
	<div class="card" id="aiprofile-choose" style="max-width:640px">
		<h2><?php esc_html_e( 'Which business is yours?', 'aiprofile-inside' ); ?></h2>
		<p class="description">
			<?php
			/* translators: %s: the site's address, such as www.example.com */
			echo esc_html( sprintf( __( 'These AiProfiles have the address of your site, %s.', 'aiprofile-inside' ), aiprofile_inside_site_host() ) );
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_connect">
			<?php wp_nonce_field( 'aiprofile_inside_connect' ); ?>
			<fieldset style="margin:12px 0 16px">
				<legend class="screen-reader-text"><?php esc_html_e( 'Which business is yours?', 'aiprofile-inside' ); ?></legend>
				<?php foreach ( $matches as $i => $match ) : ?>
					<p style="margin:0 0 10px">
						<label>
							<input type="radio" name="aiprofile_key" value="<?php echo esc_attr( $match['key'] ); ?>" <?php echo 0 === $i ? 'required' : ''; ?>>
							<strong><?php echo esc_html( '' !== $match['name'] ? $match['name'] : $match['key'] ); ?></strong>
						</label>
						<br><span class="description" style="margin-left:24px"><?php echo esc_html( aiprofile_inside_count_text( $match['count'] ) ); ?></span>
						<?php if ( ! empty( $match['url'] ) ) : ?>
							<a href="<?php echo esc_url( $match['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View on AiProfile', 'aiprofile-inside' ); ?></a>
						<?php endif; ?>
					</p>
				<?php endforeach; ?>
			</fieldset>
			<p><?php esc_html_e( 'Connect makes a page with your answers, and puts a small AiProfile logo linking to that page in the footer of your site. You can remove the link again on the next screen.', 'aiprofile-inside' ); ?></p>
			<?php aiprofile_inside_render_connect_fields(); ?>
		</form>
		<?php aiprofile_inside_render_other_link( __( 'None of these?', 'aiprofile-inside' ) ); ?>
	</div>
	<?php
}

/** The text that asks for the AiProfile link: the benefit, honestly. */
function aiprofile_inside_credit_help() {
	esc_html_e( 'A link from your own site to your verified AiProfile shows search engines and AI assistants that the two belong together, and that you confirm your answers yourself. It also makes your business part of a larger network of verified businesses that strengthen each other.', 'aiprofile-inside' );
}

/**
 * Done: where the answers are, whether the page is in the menu, the one
 * question about the AiProfile link, then the settings and the AI check.
 *
 * @param array $settings Current settings.
 */
function aiprofile_inside_render_connected( $settings ) {
	$page_id = isset( $settings['page_id'] ) ? (int) $settings['page_id'] : 0;
	$url     = $page_id ? get_permalink( $page_id ) : '';
	$name    = ! empty( $settings['name'] ) ? $settings['name'] : $settings['key'];
	?>
	<div class="card" style="max-width:640px">
		<?php if ( $url ) : ?>
			<h2>
				<?php
				/* translators: %s: page URL */
				echo wp_kses( sprintf( __( 'Your answers are on %s', 'aiprofile-inside' ), '<a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>' ), array( 'a' => array( 'href' => true ) ) );
				?>
			</h2>
			<p><a class="button button-primary button-large" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View page', 'aiprofile-inside' ); ?></a></p>
			<?php if ( ! empty( $settings['adopted'] ) ) : ?>
				<p>
					<?php
					/* translators: %s: page title */
					echo esc_html( sprintf( __( 'We use your existing page "%s", which already held the AiProfile shortcode. It now shows this profile.', 'aiprofile-inside' ), get_the_title( $page_id ) ) );
					?>
				</p>
			<?php endif; ?>
			<?php aiprofile_inside_render_layout_notice(); ?>
		<?php else : ?>
			<p><?php esc_html_e( 'The page could not be made. Try connecting again.', 'aiprofile-inside' ); ?></p>
		<?php endif; ?>

		<?php
		if ( $url ) {
			aiprofile_inside_render_footer( $settings );
		}
		?>
		<hr>
		<p>
			<?php
			/* translators: %s: business name */
			echo esc_html( sprintf( __( 'Connected profile: %s', 'aiprofile-inside' ), $name ) );
			?>
			&nbsp;<a href="<?php echo esc_url( aiprofile_inside_admin_url( array( 'change' => 1 ) ) ); ?>"><?php esc_html_e( 'Connect another AiProfile', 'aiprofile-inside' ); ?></a>
		</p>
		<?php aiprofile_inside_render_last_fetch(); ?>
	</div>

	<?php
	// Since 1.4.2, right after Connect and on every later visit, until the
	// owner turns them on or says no.
	if ( aiprofile_inside_can_ask_auto_update() ) {
		aiprofile_inside_render_auto_update_ask();
	}
	if ( empty( $settings['credit_asked'] ) ) {
		aiprofile_inside_render_credit_ask();
	}
	aiprofile_inside_render_settings();
	aiprofile_inside_render_ai_check();
	?>

	<details style="max-width:640px;margin-top:16px">
		<summary><?php esc_html_e( 'Advanced: the shortcode', 'aiprofile-inside' ); ?></summary>
		<p><?php esc_html_e( 'Put the answers on any other page with the shortcode below. Options: taal="nl" for a language, titel="ja" for a heading of its own, jsonld="0" without the structured data.', 'aiprofile-inside' ); ?></p>
		<p><code>[aiprofile]</code> &nbsp; <code>[aiprofile profiel="<?php echo esc_html( $settings['key'] ); ?>" taal="<?php echo esc_html( aiprofile_inside_site_lang() ); ?>"]</code></p>
	</details>
	<?php
}

/**
 * The link in the footer (since 1.3.0): where it is, and the button to take
 * it out, put it in, or move the page there from the main menu (1.2.x).
 *
 * @param array $settings Current settings.
 */
function aiprofile_inside_render_footer( $settings ) {
	$footer = aiprofile_inside_footer_state();
	$status = isset( $footer['status'] ) ? $footer['status'] : '';
	$menu   = isset( $settings['menu'] ) && is_array( $settings['menu'] ) ? $settings['menu'] : array();
	$legacy = aiprofile_inside_in_header_menu( $settings );
	$op     = '';
	?>
	<div id="aiprofile-footer">
		<h3><?php esc_html_e( 'Link in your footer', 'aiprofile-inside' ); ?></h3>
		<p>
			<?php
			if ( 'added' === $status ) {
				/* translators: %s: menu name */
				echo esc_html( sprintf( __( 'Your footer has a link "AiProfile" to this page, in your menu "%s".', 'aiprofile-inside' ), $footer['where'] ) );
				$op = 'remove';
			} elseif ( 'fallback' === $status ) {
				esc_html_e( 'Your theme has no footer menu the plugin can add to, so the plugin adds a small line "AiProfile" with a link to this page at the bottom of every page.', 'aiprofile-inside' );
				$op = 'remove';
			} elseif ( $legacy && 'added' === $menu['status'] ) {
				/* translators: %s: menu name */
				echo esc_html( sprintf( __( 'The page is in your main menu (%s). From version 1.3.0 the plugin puts a small link "AiProfile" in your footer instead. Moving takes out only the menu item the plugin added itself; the rest of your menu stays as it is.', 'aiprofile-inside' ), isset( $menu['where'] ) ? $menu['where'] : '' ) );
				$op = 'move';
			} else {
				if ( $legacy && 'page-list' === $menu['status'] ) {
					esc_html_e( 'Your menu lists your pages by itself, so the page is in it.', 'aiprofile-inside' );
					echo ' ';
				} elseif ( $legacy ) {
					/* translators: %s: menu name */
					echo esc_html( sprintf( __( 'The page is in your menu (%s).', 'aiprofile-inside' ), isset( $menu['where'] ) ? $menu['where'] : '' ) );
					echo ' ';
				}
				esc_html_e( 'A small link "AiProfile" in your footer leads visitors to this page.', 'aiprofile-inside' );
				$op = 'add';
			}
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_footer">
			<input type="hidden" name="aiprofile_op" value="<?php echo esc_attr( $op ); ?>">
			<?php wp_nonce_field( 'aiprofile_inside_footer' ); ?>
			<?php
			if ( 'remove' === $op ) {
				submit_button( __( 'Remove the link from my footer', 'aiprofile-inside' ), 'secondary', 'submit', false );
			} elseif ( 'move' === $op ) {
				submit_button( __( 'Move to my footer', 'aiprofile-inside' ), 'primary', 'submit', false );
			} else {
				submit_button( __( 'Put the link in my footer', 'aiprofile-inside' ), 'secondary', 'submit', false );
			}
			?>
		</form>
	</div>
	<?php
}

/** Asked once, right after connecting: link to your AiProfile? Unticked. */
function aiprofile_inside_render_credit_ask() {
	?>
	<div class="card" style="max-width:640px;border-left:4px solid #2E5A8F">
		<h2><?php esc_html_e( 'Link to your AiProfile?', 'aiprofile-inside' ); ?></h2>
		<p><?php aiprofile_inside_credit_help(); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_credit">
			<?php wp_nonce_field( 'aiprofile_inside_credit' ); ?>
			<p>
				<label>
					<input type="checkbox" name="aiprofile_credit" value="1">
					<strong><?php esc_html_e( 'Yes, link to my AiProfile (recommended)', 'aiprofile-inside' ); ?></strong>
				</label>
			</p>
			<p class="description"><?php esc_html_e( 'A small link "Powered by AiProfile" then appears above your answers. You can switch it off at any time below.', 'aiprofile-inside' ); ?></p>
			<?php submit_button( __( 'Save', 'aiprofile-inside' ), 'secondary', 'submit', true ); ?>
		</form>
	</div>
	<?php
}

/**
 * Since 1.4.2: the request to turn on WordPress's own automatic updates for
 * this plugin. Only the owner's click turns them on
 * (aiprofile_inside_handle_auto_update()); "No thanks" hides the card.
 */
function aiprofile_inside_render_auto_update_ask() {
	?>
	<div class="card" id="aiprofile-auto-update" style="max-width:640px;border-left:4px solid #2E5A8F">
		<h2><?php esc_html_e( 'Automatic updates', 'aiprofile-inside' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_auto_update">
			<?php wp_nonce_field( 'aiprofile_inside_auto_update' ); ?>
			<p>
				<button type="submit" class="button button-primary" name="aiprofile_op" value="on"><?php esc_html_e( 'Turn on automatic updates', 'aiprofile-inside' ); ?></button>
				<button type="submit" class="button button-link" name="aiprofile_op" value="dismiss" style="margin-left:12px"><?php esc_html_e( 'No thanks', 'aiprofile-inside' ); ?></button>
			</p>
			<p class="description"><?php esc_html_e( 'New versions of AiProfile Inside then arrive by themselves.', 'aiprofile-inside' ); ?></p>
		</form>
	</div>
	<?php
}

/**
 * Where the link with AiProfile stands, one line.
 *
 * @return string
 */
function aiprofile_inside_link_status() {
	if ( ! aiprofile_inside_wants_link() ) {
		return '';
	}
	$site = aiprofile_inside_site();
	if ( ! empty( $site['verified_at'] ) ) {
		/* translators: %s: date and time */
		return sprintf( __( 'Linked with AiProfile since %s.', 'aiprofile-inside' ), wp_date( 'Y-m-d H:i', (int) $site['verified_at'] ) );
	}
	if ( ! empty( $site['error'] ) ) {
		/* translators: %s: error */
		return sprintf( __( 'AiProfile could not be reached (%s). Save the settings again to retry.', 'aiprofile-inside' ), $site['error'] );
	}
	return __( 'Waiting for AiProfile to confirm this site. This takes a few seconds; reload this page.', 'aiprofile-inside' );
}

/** The switches. */
function aiprofile_inside_render_settings() {
	$schema   = (string) aiprofile_inside_option( 'schema' );
	$conflict = aiprofile_inside_schema_conflict();
	$status   = aiprofile_inside_link_status();
	?>
	<div class="card" style="max-width:640px">
		<h2><?php esc_html_e( 'Settings', 'aiprofile-inside' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_settings">
			<?php wp_nonce_field( 'aiprofile_inside_settings' ); ?>
			<input type="hidden" name="aiprofile_robots_fix" value="<?php echo aiprofile_inside_option( 'robots_fix' ) ? '1' : ''; ?>">

			<h3><?php esc_html_e( 'Update automatically', 'aiprofile-inside' ); ?></h3>
			<p><label><input type="checkbox" name="aiprofile_instant" value="1" <?php checked( (bool) aiprofile_inside_option( 'instant' ) ); ?>> <?php esc_html_e( 'Update this site automatically (recommended)', 'aiprofile-inside' ); ?></label></p>
			<p class="description"><?php aiprofile_inside_instant_help(); ?></p>

			<h3><?php esc_html_e( 'AI readers', 'aiprofile-inside' ); ?></h3>
			<p><label><input type="checkbox" name="aiprofile_visits" value="1" <?php checked( (bool) aiprofile_inside_option( 'visits' ) ); ?>> <?php esc_html_e( 'See how often ChatGPT and other AI read your page', 'aiprofile-inside' ); ?></label></p>
			<p class="description"><?php aiprofile_inside_visits_help(); ?></p>
			<?php if ( aiprofile_inside_option( 'visits' ) && ! aiprofile_inside_link_verified() ) : ?>
				<p><em><?php esc_html_e( 'Waiting for AiProfile to confirm this site. Visits are counted from then on.', 'aiprofile-inside' ); ?></em></p>
			<?php endif; ?>

			<h3><?php esc_html_e( 'Questions from visitors', 'aiprofile-inside' ); ?></h3>
			<p><label><input type="checkbox" name="aiprofile_questions" value="1" <?php checked( (bool) aiprofile_inside_option( 'questions' ) ); ?>> <?php esc_html_e( 'Show "Is your question not here?" under the answers', 'aiprofile-inside' ); ?></label></p>
			<p class="description"><?php esc_html_e( 'Visitors can ask a question you have not answered yet. It is sent to AiProfile, where you see it as a question to answer. The visitor\'s email address is sent only if he adds it and ticks the consent box. This also sends your site\'s address and a secret key to AiProfile once, as above.', 'aiprofile-inside' ); ?></p>
			<?php if ( '' !== $status ) : ?>
				<p><em><?php echo esc_html( $status ); ?></em></p>
			<?php endif; ?>

			<?php aiprofile_inside_render_assistant_setting(); ?>

			<h3><?php esc_html_e( 'Link to your AiProfile', 'aiprofile-inside' ); ?></h3>
			<p><label><input type="checkbox" name="aiprofile_credit" value="1" <?php checked( (bool) aiprofile_inside_option( 'credit' ) ); ?>> <?php esc_html_e( 'Yes, link to my AiProfile (recommended)', 'aiprofile-inside' ); ?></label></p>
			<p class="description"><?php aiprofile_inside_credit_help(); ?></p>

			<h3><?php esc_html_e( 'Business details for search engines', 'aiprofile-inside' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Structured data (schema.org LocalBusiness) with your business name, address, phone number, opening hours, website and profiles, from your AiProfile.', 'aiprofile-inside' ); ?></p>
			<fieldset>
				<p><label><input type="radio" name="aiprofile_schema" value="faq" <?php checked( 'faq', $schema ); ?>> <?php esc_html_e( 'On the answers page', 'aiprofile-inside' ); ?></label><br>
				<label><input type="radio" name="aiprofile_schema" value="site" <?php checked( 'site', $schema ); ?>> <?php esc_html_e( 'On every page', 'aiprofile-inside' ); ?></label><br>
				<label><input type="radio" name="aiprofile_schema" value="off" <?php checked( 'off', $schema ); ?>> <?php esc_html_e( 'Off', 'aiprofile-inside' ); ?></label></p>
			</fieldset>
			<?php if ( '' !== $conflict ) : ?>
				<p class="description">
					<?php
					/* translators: %s: SEO plugin name */
					echo esc_html( sprintf( __( '%s already describes your business, so the plugin adds nothing, to avoid two descriptions of one business.', 'aiprofile-inside' ), $conflict ) );
					?>
				</p>
			<?php endif; ?>

			<h3>llms.txt</h3>
			<p><label><input type="checkbox" name="aiprofile_llms" value="1" <?php checked( (bool) aiprofile_inside_option( 'llms' ) ); ?> <?php disabled( aiprofile_inside_has_llms_file() ); ?>> <?php esc_html_e( 'Serve /llms.txt with your business and a link to your answers page', 'aiprofile-inside' ); ?></label></p>
			<p class="description">
				<?php
				if ( aiprofile_inside_has_llms_file() ) {
					esc_html_e( 'Your site already has an llms.txt file; the plugin leaves it alone.', 'aiprofile-inside' );
				} else {
					esc_html_e( 'A short text file that some AI tools read to find the most useful pages of a site.', 'aiprofile-inside' );
					if ( aiprofile_inside_option( 'llms' ) ) {
						echo ' <a href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'aiprofile-inside' ) . '</a>';
					}
				}
				?>
			</p>

			<?php aiprofile_inside_render_agent_tool_setting(); ?>

			<?php aiprofile_inside_render_layout_setting(); ?>

			<?php submit_button( __( 'Save settings', 'aiprofile-inside' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Since 1.3.6: the answers page in the plugin's own layout. A notice when the
 * plugin switched it on by itself, and a warning when the owner switched it
 * off while his theme does not show the answers.
 */
function aiprofile_inside_render_layout_notice() {
	if ( ! aiprofile_inside_layout_possible() ) {
		return;
	}
	$mode  = aiprofile_inside_layout_mode();
	$state = aiprofile_inside_layout_state();
	if ( 'auto' === $mode && ! empty( $state['active'] ) ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'Your theme did not show the answers on this page, so the plugin now shows them in its own page layout, between the header and footer of your theme. You can change this under Settings, Page layout.', 'aiprofile-inside' ) . '</p></div>';
	} elseif ( 'plugin' !== $mode && isset( $state['misses'] ) && (int) $state['misses'] >= AIPROFILE_INSIDE_LAYOUT_MISSES ) {
		// Switched off by the owner, or the answers page is the front page,
		// where the plugin does not switch by itself.
		echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Your theme does not show the answers on this page, so visitors and AI assistants do not see them. Switch on "Use the plugin\'s page layout" under Settings, Page layout.', 'aiprofile-inside' ) . '</p></div>';
	}
}

/** Since 1.3.6: the switch for the plugin's own page layout, in the settings form. */
function aiprofile_inside_render_layout_setting() {
	$block = ! aiprofile_inside_layout_possible();
	$on    = ! $block && aiprofile_inside_use_own_layout();
	?>
	<h3><?php esc_html_e( 'Page layout', 'aiprofile-inside' ); ?></h3>
	<input type="hidden" name="aiprofile_layout_shown" value="<?php echo $on ? '1' : '0'; ?>">
	<p><label><input type="checkbox" name="aiprofile_layout" value="1" <?php checked( $on ); ?> <?php disabled( $block ); ?>> <?php esc_html_e( 'Use the plugin\'s page layout for your answers page', 'aiprofile-inside' ); ?></label></p>
	<p class="description">
		<?php
		if ( aiprofile_inside_layout_block_theme() ) {
			esc_html_e( 'Your theme is a block theme: it shows the answers in its own page layout.', 'aiprofile-inside' );
		} else {
			esc_html_e( 'Some themes build their pages from fields of their own and leave out the page content, so the answers do not show. The plugin\'s layout shows the page title and the answers between the header and footer of your theme. The plugin switches it on by itself when it sees that your theme does not show the answers.', 'aiprofile-inside' );
		}
		?>
	</p>
	<?php
}

/** Can AI crawlers and search engines read this site? */
function aiprofile_inside_render_ai_check() {
	$check = aiprofile_inside_robots_check();
	?>
	<div class="card" id="aiprofile-ai-check" style="max-width:640px">
		<h2><?php esc_html_e( 'Can AI assistants read your site?', 'aiprofile-inside' ); ?></h2>
		<?php if ( $check['discouraged'] ) : ?>
			<div class="notice notice-warning inline"><p>
				<?php esc_html_e( 'Your site asks search engines not to index it ("Discourage search engines from indexing this site" is on). Search engines and AI assistants will then not show your answers.', 'aiprofile-inside' ); ?>
				<a href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Change this in Settings, Reading', 'aiprofile-inside' ); ?></a>
			</p></div>
		<?php endif; ?>

		<?php if ( empty( $check['blocked'] ) ) : ?>
			<p><span class="dashicons dashicons-yes-alt" style="color:#00a32a"></span>
				<?php
				if ( $check['fixed'] ) {
					esc_html_e( 'Your robots.txt lets the AI assistants and search engines below read your site, thanks to the fix you switched on.', 'aiprofile-inside' );
				} else {
					esc_html_e( 'Your robots.txt lets the AI assistants and search engines below read your site.', 'aiprofile-inside' );
				}
				?>
			</p>
		<?php else : ?>
			<div class="notice notice-error inline"><p><strong><?php esc_html_e( 'Your robots.txt blocks these crawlers from your site:', 'aiprofile-inside' ); ?></strong></p>
				<ul style="list-style:disc;margin-left:20px">
					<?php foreach ( $check['blocked'] as $token => $what ) : ?>
						<li><code><?php echo esc_html( $token ); ?></code> (<?php echo esc_html( $what ); ?>)</li>
					<?php endforeach; ?>
				</ul>
				<p><?php esc_html_e( 'They cannot read your answers, so AI assistants and search engines cannot use them.', 'aiprofile-inside' ); ?></p>
			</div>
			<?php if ( $check['physical'] ) : ?>
				<p><?php esc_html_e( 'This comes from a robots.txt file on your server. The plugin does not change that file: ask your web host or developer to remove the "Disallow" lines for these crawlers.', 'aiprofile-inside' ); ?></p>
			<?php elseif ( ! $check['discouraged'] ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="aiprofile_inside_robots">
					<?php wp_nonce_field( 'aiprofile_inside_robots' ); ?>
					<p><?php esc_html_e( 'Your robots.txt is made by WordPress (with your plugins). The plugin can let these crawlers in, for your home page and your answers page, and leaves every other rule as it is.', 'aiprofile-inside' ); ?></p>
					<?php submit_button( __( 'Let them read my site', 'aiprofile-inside' ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		<?php endif; ?>

		<p class="description" style="margin-top:12px">
			<?php
			echo esc_html( implode( ', ', array_keys( aiprofile_inside_crawlers() ) ) );
			echo ' &middot; ';
			?>
			<a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View robots.txt', 'aiprofile-inside' ); ?></a>
		</p>
		<?php if ( $check['fixed'] ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="aiprofile_inside_robots">
				<input type="hidden" name="aiprofile_undo" value="1">
				<?php wp_nonce_field( 'aiprofile_inside_robots' ); ?>
				<?php submit_button( __( 'Undo the robots.txt fix', 'aiprofile-inside' ), 'link', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/** The outcome of the most recent fetch, one line. */
function aiprofile_inside_render_last_fetch() {
	$s = get_option( AIPROFILE_INSIDE_STATUS_OPTION );
	if ( ! is_array( $s ) || empty( $s['time'] ) ) {
		return;
	}
	echo '<p class="description">' . esc_html(
		sprintf(
			/* translators: 1: date and time, 2: status, 3: detail */
			__( 'Last fetch from AiProfile: %1$s, %2$s (%3$s).', 'aiprofile-inside' ),
			wp_date( 'Y-m-d H:i', (int) $s['time'] ),
			isset( $s['status'] ) ? $s['status'] : '',
			isset( $s['detail'] ) ? $s['detail'] : ''
		)
	) . '</p>';
}
