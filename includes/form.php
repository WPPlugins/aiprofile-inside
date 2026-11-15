<?php
/**
 * AiProfile Inside: "Is your question not here?" under the answers (since 1.2.0).
 *
 * Off until the owner switches it on, and only once AiProfile confirmed the
 * site (includes/site-link.php). A visitor types a question and, if he wants,
 * his email address with an explicit consent checkbox. The plugin sends the
 * question (and the email only with that consent) to AiProfile, where it
 * reaches the owner as a question to answer. Nothing else about the visitor is
 * sent: not his IP address, not his browser.
 *
 * Guards: a nonce, a honeypot field, at most 3 questions per visitor per 10
 * minutes and 30 per site per day (counted here, with a hash of the IP that
 * never leaves the site), and AiProfile's own limits. Everything is sanitized
 * before it is sent.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The form's stylesheet: scoped to .aiprofile-inside-form, theme fonts and colours. */
function aiprofile_inside_register_form_style() {
	wp_register_style( 'aiprofile-inside-form', plugins_url( 'assets/form.css', AIPROFILE_INSIDE_FILE ), array(), AIPROFILE_INSIDE_VERSION );
}
add_action( 'init', 'aiprofile_inside_register_form_style' );

/** Load the stylesheet (also called while the form renders). */
function aiprofile_inside_enqueue_form_style() {
	if ( ! wp_style_is( 'aiprofile-inside-form', 'registered' ) ) {
		aiprofile_inside_register_form_style();
	}
	wp_enqueue_style( 'aiprofile-inside-form' );
}

/**
 * Load it in the head already on a page whose content holds the shortcode,
 * so a classic theme does not print it late in the footer. Nowhere else.
 */
function aiprofile_inside_maybe_enqueue_form_style() {
	if ( ! is_singular() || ! aiprofile_inside_form_enabled() ) {
		return;
	}
	$post = get_post();
	if ( $post && has_shortcode( (string) $post->post_content, 'aiprofile' ) ) {
		aiprofile_inside_enqueue_form_style();
	}
}
add_action( 'wp_enqueue_scripts', 'aiprofile_inside_maybe_enqueue_form_style' );

/** Is the form on? */
function aiprofile_inside_form_enabled() {
	return (bool) aiprofile_inside_option( 'questions' ) && aiprofile_inside_link_verified();
}

/**
 * The form, under the answers on the connected profile's page.
 *
 * @param string $name The business name.
 * @return string HTML.
 */
function aiprofile_inside_question_form( $name ) {
	if ( ! aiprofile_inside_form_enabled() ) {
		return '';
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which message to show after the redirect.
	$state    = isset( $_GET['aiprofile_vraag'] ) ? sanitize_key( wp_unslash( $_GET['aiprofile_vraag'] ) ) : '';
	$messages = array(
		'ok'      => __( 'Thank you. Your question has been sent.', 'aiprofile-inside' ),
		'invalid' => __( 'Please write your question in 8 to 300 characters, without web addresses.', 'aiprofile-inside' ),
		'consent' => __( 'Tick the box if you add your email address, or leave the address empty.', 'aiprofile-inside' ),
		'limit'   => __( 'You just sent a question. Please try again later.', 'aiprofile-inside' ),
		'error'   => __( 'That did not work. Please try again later.', 'aiprofile-inside' ),
	);
	$page_id = (int) get_queried_object_id();
	$name    = '' !== $name ? $name : get_bloginfo( 'name' );
	aiprofile_inside_enqueue_form_style();
	// A block theme styles .wp-element-button from theme.json. A classic
	// theme gets our fallback, which yields to any button style it has.
	$button = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ? 'wp-element-button' : 'aiprofile-ask-button--classic';
	$tone   = 'ok' === $state ? 'ok' : 'error';

	ob_start();
	?>
	<section class="aiprofile-ask aiprofile-inside-form" id="aiprofile-vraag">
		<h2 class="aiprofile-ask-title"><?php esc_html_e( 'Is your question not here?', 'aiprofile-inside' ); ?></h2>
		<?php if ( isset( $messages[ $state ] ) ) : ?>
			<p class="aiprofile-ask-message aiprofile-ask-message--<?php echo esc_attr( $tone ); ?>" role="status"><?php echo esc_html( $messages[ $state ] ); ?></p>
		<?php endif; ?>
		<?php if ( 'ok' !== $state ) : ?>
		<p class="aiprofile-ask-intro">
			<?php
			/* translators: %s: business name */
			echo esc_html( sprintf( __( 'Ask it here. %s will see your question and can add the answer to this page.', 'aiprofile-inside' ), $name ) );
			?>
		</p>
		<form class="aiprofile-ask-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="aiprofile_inside_question">
			<input type="hidden" name="aiprofile_page" value="<?php echo esc_attr( (string) $page_id ); ?>">
			<?php wp_nonce_field( 'aiprofile_inside_question', 'aiprofile_nonce' ); ?>
			<div class="aiprofile-ask-field">
				<label class="aiprofile-ask-label" for="aiprofile-question"><?php esc_html_e( 'Your question', 'aiprofile-inside' ); ?></label>
				<textarea class="aiprofile-ask-input" id="aiprofile-question" name="aiprofile_question" rows="4" maxlength="300" minlength="8" required></textarea>
			</div>
			<div class="aiprofile-ask-field">
				<label class="aiprofile-ask-label" for="aiprofile-email"><?php esc_html_e( 'Your email address (optional)', 'aiprofile-inside' ); ?></label>
				<input class="aiprofile-ask-input" type="email" id="aiprofile-email" name="aiprofile_email" maxlength="254" autocomplete="email">
			</div>
			<div class="aiprofile-ask-field">
				<label class="aiprofile-ask-consent">
					<input type="checkbox" name="aiprofile_consent" value="1">
					<span>
						<?php esc_html_e( 'I agree that my email address is sent to AiProfile with my question, so I can be contacted about it.', 'aiprofile-inside' ); ?>
						<a href="https://www.aiprofile.com/privacy" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'aiprofile-inside' ); ?></a>
					</span>
				</label>
			</div>
			<div class="aiprofile-ask-hp" aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden">
				<label for="aiprofile-website"><?php esc_html_e( 'Leave this field empty', 'aiprofile-inside' ); ?></label>
				<input type="text" id="aiprofile-website" name="aiprofile_website" value="" tabindex="-1" autocomplete="off">
			</div>
			<div class="aiprofile-ask-actions">
				<button type="submit" class="aiprofile-ask-button <?php echo esc_attr( $button ); ?>"><span><?php esc_html_e( 'Send question', 'aiprofile-inside' ); ?></span></button>
			</div>
		</form>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Back to the page the form was on, with the outcome.
 *
 * @param int    $page_id The page.
 * @param string $state   ok, invalid, consent, limit or error.
 */
function aiprofile_inside_question_redirect( $page_id, $state ) {
	$url = $page_id ? get_permalink( $page_id ) : '';
	if ( ! $url ) {
		$settings = aiprofile_inside_settings();
		$url      = ! empty( $settings['page_id'] ) ? get_permalink( (int) $settings['page_id'] ) : home_url( '/' );
	}
	wp_safe_redirect( add_query_arg( 'aiprofile_vraag', $state, $url ) . '#aiprofile-vraag' );
	exit;
}

/**
 * Count one question against a limit kept in a transient.
 *
 * @param string $name   Transient name.
 * @param int    $limit  Allowed questions in the window.
 * @param int    $window Seconds.
 * @return bool Whether this one is still allowed.
 */
function aiprofile_inside_question_allowed( $name, $limit, $window ) {
	$count = (int) get_transient( $name );
	if ( $count >= $limit ) {
		return false;
	}
	set_transient( $name, $count + 1, $window );
	return true;
}

/** The form's handler, for visitors and logged-in users alike. */
function aiprofile_inside_handle_question() {
	$page_id = isset( $_POST['aiprofile_page'] ) ? absint( wp_unslash( $_POST['aiprofile_page'] ) ) : 0;
	$nonce   = isset( $_POST['aiprofile_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['aiprofile_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'aiprofile_inside_question' ) || ! aiprofile_inside_form_enabled() ) {
		aiprofile_inside_question_redirect( $page_id, 'error' );
	}
	// The honeypot: a person never sees this field, so a filled one is a bot.
	// It gets the same "thank you" so it learns nothing.
	if ( ! empty( $_POST['aiprofile_website'] ) ) {
		aiprofile_inside_question_redirect( $page_id, 'ok' );
	}

	$question = isset( $_POST['aiprofile_question'] ) ? sanitize_textarea_field( wp_unslash( $_POST['aiprofile_question'] ) ) : '';
	$question = trim( (string) preg_replace( '/\s+/', ' ', $question ) );
	$length   = function_exists( 'mb_strlen' ) ? mb_strlen( $question ) : strlen( $question );
	if ( $length < 8 || $length > 300 || preg_match( '#https?://|\bwww\.#i', $question ) ) {
		aiprofile_inside_question_redirect( $page_id, 'invalid' );
	}
	$email   = isset( $_POST['aiprofile_email'] ) ? sanitize_email( wp_unslash( $_POST['aiprofile_email'] ) ) : '';
	$consent = ! empty( $_POST['aiprofile_consent'] );
	if ( '' !== $email && ( ! is_email( $email ) || ! $consent ) ) {
		aiprofile_inside_question_redirect( $page_id, 'consent' );
	}
	if ( ! $consent ) {
		$email = '';
	}

	$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$visitor = 'aiprofile_inside_q_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 20 );
	if ( ! aiprofile_inside_question_allowed( $visitor, 3, 10 * MINUTE_IN_SECONDS ) || ! aiprofile_inside_question_allowed( 'aiprofile_inside_q_site_' . gmdate( 'Ymd' ), 30, DAY_IN_SECONDS ) ) {
		aiprofile_inside_question_redirect( $page_id, 'limit' );
	}

	$page_url = $page_id ? (string) get_permalink( $page_id ) : home_url( '/' );
	aiprofile_inside_question_redirect( $page_id, aiprofile_inside_send_question( $question, $email, $page_url ) );
}
add_action( 'admin_post_nopriv_aiprofile_inside_question', 'aiprofile_inside_handle_question' );
add_action( 'admin_post_aiprofile_inside_question', 'aiprofile_inside_handle_question' );
