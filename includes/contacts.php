<?php
/**
 * AiProfile Inside: contact buttons next to the AI assistant (since 1.6.0,
 * AIP-798).
 *
 * Next to the chat button, the owner may show call, email, WhatsApp and
 * Instagram buttons in one floating stack (the stack's script is the
 * plugin's own assets/assistant-contacts.js, built from the same source as
 * the chat). He fills them in himself, under the assistant on the settings
 * screen: per button a box and a field. Nothing shows until he ticks a box
 * with a value that passes, and only while the assistant itself shows.
 *
 * Stored in the plugin's settings as `assistant_contacts`:
 *   array( 'phone' => array( 'value' => '+31301234567', 'on' => true ), ... )
 *
 * Values as stored, the same rules as AiProfile's script line
 * (src/lib/site-assistant/script-contacts.ts and CONTACT_PATTERNS in
 * src/widgets/assistant/contract.ts):
 *   phone      E.164, "+31301234567", typed with "+" or "00" (the plugin
 *              does not guess a country)
 *   email      one plain address, lower case: nothing that could add
 *              ?subject= or a second recipient to the mailto: link
 *   whatsapp   the number's digits with the country code, "31612345678",
 *              typed as a number or pasted as a wa.me link
 *   instagram  the username, [A-Za-z0-9._]{1,30}, typed as @name, name or
 *              an instagram.com link
 *
 * On the page the buttons go into the existing config block (`contacts` and
 * `contactsUrl`, only the ones ticked with a value that passes); the widget
 * checks each value again. The buttons are plain links (tel:, mailto:,
 * https://wa.me/, https://ig.me/m/). A click sends AiProfile one count with
 * the button's name (contact_click). The status call tells AiProfile which
 * buttons are on (`c`, names only), so a click on any other is not counted.
 *
 * Before the owner ever saved the buttons, the fields suggest the phone
 * number and the Instagram and WhatsApp links of his AiProfile, from the
 * business facts the plugin already keeps (includes/schema.php), never
 * asking AiProfile from the settings screen. The boxes stay unticked.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The four buttons, in the order of the settings screen and of the config.
 *
 * @return string[]
 */
function aiprofile_inside_contact_channels() {
	return array( 'phone', 'email', 'whatsapp', 'instagram' );
}

/**
 * The value checks, as CONTACT_PATTERNS in src/widgets/assistant/contract.ts.
 *
 * @return array
 */
function aiprofile_inside_contact_patterns() {
	return array(
		'phone'     => '/^\+[1-9][0-9]{7,14}$/',
		'email'     => '/^[A-Za-z0-9._+-]{1,64}@[A-Za-z0-9-]{1,63}(\.[A-Za-z0-9-]{1,63})*\.[A-Za-z]{2,24}$/',
		'whatsapp'  => '/^[1-9][0-9]{7,14}$/',
		'instagram' => '/^[A-Za-z0-9._]{1,30}$/',
	);
}

/**
 * Does a stored value pass its channel's check?
 *
 * @param string $channel One of aiprofile_inside_contact_channels().
 * @param mixed  $value   The value.
 * @return bool
 */
function aiprofile_inside_contact_valid( $channel, $value ) {
	$patterns = aiprofile_inside_contact_patterns();
	return isset( $patterns[ $channel ] ) && is_string( $value ) && 1 === preg_match( $patterns[ $channel ], $value );
}

/**
 * A phone number with "+" or "00" as E.164 digits without the "+", or ''.
 * "+31 (0)20 530 6266": the national 0 in brackets after the country code is
 * not dialled from abroad, so it goes. A national number without a country
 * code is refused: the plugin does not guess the country.
 *
 * @param string $raw What the owner typed.
 * @return string
 */
function aiprofile_inside_contact_phone_digits( $raw ) {
	$v = trim( (string) preg_replace( '/^(\+|00)\s*([1-9][0-9]{0,2})\s*\(\s*0\s*\)\s*/', '$1$2 ', trim( $raw ) ) );
	if ( '' === $v || strlen( $v ) > 40 || ! preg_match( '/^\+?[0-9 ()\-.\/]+$/', $v ) || false !== strpos( $v, '+', 1 ) ) {
		return '';
	}
	$digits = (string) preg_replace( '/[^0-9]/', '', $v );
	if ( '+' === $v[0] ) {
		$international = $digits;
	} elseif ( 0 === strpos( $digits, '00' ) ) {
		$international = substr( $digits, 2 );
	} else {
		return '';
	}
	if ( ! preg_match( '/^[1-9][0-9]{7,14}$/', $international ) ) {
		return '';
	}
	// A Dutch mobile or landline is always nine digits after +31.
	if ( 0 === strpos( $international, '31' ) && 11 !== strlen( $international ) ) {
		return '';
	}
	return $international;
}

/**
 * One value as the owner typed it, cleaned to how it is stored, or '' when
 * it cannot be one.
 *
 * @param string $channel One of aiprofile_inside_contact_channels().
 * @param mixed  $raw     What the owner typed.
 * @return string
 */
function aiprofile_inside_contact_clean( $channel, $raw ) {
	if ( ! is_string( $raw ) ) {
		return '';
	}
	$v = trim( $raw );
	if ( '' === $v || strlen( $v ) > 200 ) {
		return '';
	}
	$out = '';
	switch ( $channel ) {
		case 'phone':
			$digits = aiprofile_inside_contact_phone_digits( $v );
			$out    = '' !== $digits ? '+' . $digits : '';
			break;
		case 'email':
			$out = strtolower( $v );
			break;
		case 'whatsapp':
			if ( preg_match( '#^(?:https?://)?(?:wa\.me/|(?:api\.|web\.)?whatsapp\.com/send/?\?(?:.*&)?phone=)\+?([0-9]+)#i', $v, $m ) ) {
				$v = '+' . $m[1];
			}
			$out = aiprofile_inside_contact_phone_digits( $v );
			break;
		case 'instagram':
			if ( preg_match( '#^(?:https?://)?(?:www\.)?(?:instagram\.com|instagr\.am|ig\.me/m)/([A-Za-z0-9._]+)/?(?:[?\#].*)?$#i', $v, $m ) ) {
				$out = $m[1];
			} else {
				$out = (string) preg_replace( '/^@/', '', $v );
			}
			$out = strtolower( $out );
			break;
	}
	return aiprofile_inside_contact_valid( $channel, $out ) ? $out : '';
}

/**
 * The stored buttons, dropping anything that does not pass (never trusts the
 * option as stored).
 *
 * @param mixed $stored The `assistant_contacts` setting; null reads it.
 * @return array channel => array( 'value' => string, 'on' => bool )
 */
function aiprofile_inside_contacts( $stored = null ) {
	if ( null === $stored ) {
		$stored = aiprofile_inside_option( 'assistant_contacts' );
	}
	$out = array();
	if ( ! is_array( $stored ) ) {
		return $out;
	}
	foreach ( aiprofile_inside_contact_channels() as $channel ) {
		if ( ! isset( $stored[ $channel ] ) || ! is_array( $stored[ $channel ] ) ) {
			continue;
		}
		$value = isset( $stored[ $channel ]['value'] ) ? $stored[ $channel ]['value'] : '';
		if ( ! aiprofile_inside_contact_valid( $channel, $value ) ) {
			continue;
		}
		$out[ $channel ] = array(
			'value' => $value,
			'on'    => ! empty( $stored[ $channel ]['on'] ),
		);
	}
	return $out;
}

/**
 * What the config block carries: the ticked buttons with a value that
 * passes, in channel order. Empty when there are none, so a site without
 * buttons gets exactly the config of 1.5.
 *
 * @param mixed $stored The `assistant_contacts` setting; null reads it.
 * @return array[] Each array( 'channel' => string, 'value' => string ).
 */
function aiprofile_inside_contacts_public( $stored = null ) {
	$out = array();
	foreach ( aiprofile_inside_contacts( $stored ) as $channel => $c ) {
		if ( $c['on'] ) {
			$out[] = array(
				'channel' => $channel,
				'value'   => $c['value'],
			);
		}
	}
	return $out;
}

/**
 * The names of the ticked buttons, for the status call's `c`: names only,
 * never a number or an address.
 *
 * @return string Such as "phone,whatsapp", or ''.
 */
function aiprofile_inside_contacts_param() {
	return implode( ',', wp_list_pluck( aiprofile_inside_contacts_public(), 'channel' ) );
}

/**
 * Read the buttons from the settings form. A value that does not pass, or a
 * ticked box without a value, is not saved: the button keeps the value it had
 * and its name is returned, so the screen can say so. An unticked box always
 * switches the button off, also when its new value did not pass. An empty
 * field with the box unticked removes the button. The caller checked the
 * capability and the nonce.
 *
 * @param array $post  The form fields: `aiprofile_contact` (channel => value) and `aiprofile_contact_on` (channel => "1").
 * @param mixed $kept  The buttons as stored before this save.
 * @return array array( 'contacts' => the setting to store, 'errors' => channel names not saved )
 */
function aiprofile_inside_contacts_from_form( $post, $kept ) {
	$values = isset( $post['aiprofile_contact'] ) && is_array( $post['aiprofile_contact'] ) ? $post['aiprofile_contact'] : array();
	$ons    = isset( $post['aiprofile_contact_on'] ) && is_array( $post['aiprofile_contact_on'] ) ? $post['aiprofile_contact_on'] : array();
	$kept   = aiprofile_inside_contacts( is_array( $kept ) ? $kept : array() );
	$out    = array();
	$errors = array();
	foreach ( aiprofile_inside_contact_channels() as $channel ) {
		$raw = isset( $values[ $channel ] ) && is_string( $values[ $channel ] ) ? trim( sanitize_text_field( $values[ $channel ] ) ) : '';
		$on  = ! empty( $ons[ $channel ] );
		if ( '' === $raw ) {
			if ( $on ) {
				$errors[] = $channel;
				if ( isset( $kept[ $channel ] ) ) {
					$out[ $channel ] = $kept[ $channel ];
				}
			}
			continue;
		}
		$value = aiprofile_inside_contact_clean( $channel, $raw );
		if ( '' === $value ) {
			$errors[] = $channel;
			if ( isset( $kept[ $channel ] ) ) {
				// The old value stays, but an unticked box is obeyed: the owner
				// switched the button off, whatever he typed next to it.
				$out[ $channel ] = array(
					'value' => $kept[ $channel ]['value'],
					'on'    => $on && $kept[ $channel ]['on'],
				);
			}
			continue;
		}
		$out[ $channel ] = array(
			'value' => $value,
			'on'    => $on,
		);
	}
	return array(
		'contacts' => $out,
		'errors'   => $errors,
	);
}

/**
 * The buttons that were not saved by this request's form, for the redirect
 * after saving: names only, never what was typed (an address in a URL ends
 * up in logs).
 *
 * @param string[]|null $set The names to keep; null only reads.
 * @return string[]
 */
function aiprofile_inside_contacts_errors( $set = null ) {
	static $errors = array();
	if ( is_array( $set ) ) {
		$errors = array_values( array_intersect( aiprofile_inside_contact_channels(), $set ) );
	}
	return $errors;
}

/**
 * Read the buttons into $settings, from the settings form.
 *
 * @param array $settings The settings being saved.
 * @return array
 */
function aiprofile_inside_contacts_read_form( $settings ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- aiprofile_inside_handle_settings() checked the nonce.
	$post = array(
		'aiprofile_contact'    => isset( $_POST['aiprofile_contact'] ) && is_array( $_POST['aiprofile_contact'] ) ? map_deep( wp_unslash( $_POST['aiprofile_contact'] ), 'sanitize_text_field' ) : array(),
		'aiprofile_contact_on' => isset( $_POST['aiprofile_contact_on'] ) && is_array( $_POST['aiprofile_contact_on'] ) ? map_deep( wp_unslash( $_POST['aiprofile_contact_on'] ), 'sanitize_key' ) : array(),
	);
	// phpcs:enable
	$read                           = aiprofile_inside_contacts_from_form( $post, isset( $settings['assistant_contacts'] ) ? $settings['assistant_contacts'] : array() );
	$settings['assistant_contacts'] = $read['contacts'];
	aiprofile_inside_contacts_errors( $read['errors'] );
	return $settings;
}

/**
 * Suggestions for the fields before the owner ever saved the buttons: the
 * phone number, and an Instagram or WhatsApp link among the profiles, of his
 * AiProfile, from the business facts the plugin keeps. Only what passes; a
 * phone number is never assumed to be on WhatsApp, and there is no email
 * address in those facts.
 *
 * @param array $business aiprofile_inside_business_kept(), or another such array.
 * @return array channel => value
 */
function aiprofile_inside_contacts_suggestions( $business ) {
	$out    = array();
	$jsonld = isset( $business['jsonld'] ) && is_array( $business['jsonld'] ) ? $business['jsonld'] : array();
	if ( isset( $jsonld['telephone'] ) && is_string( $jsonld['telephone'] ) ) {
		$phone = aiprofile_inside_contact_clean( 'phone', $jsonld['telephone'] );
		if ( '' !== $phone ) {
			$out['phone'] = $phone;
		}
	}
	$same = isset( $jsonld['sameAs'] ) ? (array) $jsonld['sameAs'] : array();
	foreach ( $same as $url ) {
		if ( ! is_string( $url ) ) {
			continue;
		}
		if ( ! isset( $out['whatsapp'] ) && preg_match( '#^(?:https?://)?(?:wa\.me/|(?:api\.|web\.)?whatsapp\.com/send)#i', $url ) ) {
			$v = aiprofile_inside_contact_clean( 'whatsapp', $url );
			if ( '' !== $v ) {
				$out['whatsapp'] = $v;
			}
		}
		if ( ! isset( $out['instagram'] ) && preg_match( '#^(?:https?://)?(?:www\.)?(?:instagram\.com|instagr\.am)/#i', $url ) ) {
			$v = aiprofile_inside_contact_clean( 'instagram', $url );
			if ( '' !== $v ) {
				$out['instagram'] = $v;
			}
		}
	}
	return $out;
}

/**
 * The screen's words per button: the box, the field's label, an example and
 * the line when a value was not saved.
 *
 * @return array channel => array( label, field, example, error, type, mode )
 */
function aiprofile_inside_contact_texts() {
	return array(
		'phone'     => array(
			'label'   => __( 'Call', 'aiprofile-inside' ),
			'field'   => __( 'Phone number', 'aiprofile-inside' ),
			'example' => '+31 20 123 4567',
			'error'   => __( 'Call was not saved: write the phone number with the country code, such as +31 20 123 4567.', 'aiprofile-inside' ),
			'type'    => 'tel',
			'mode'    => 'tel',
		),
		'email'     => array(
			'label'   => __( 'Email', 'aiprofile-inside' ),
			'field'   => __( 'Email address', 'aiprofile-inside' ),
			'example' => __( 'info@example.com', 'aiprofile-inside' ),
			'error'   => __( 'Email was not saved: write one plain email address, such as info@example.com.', 'aiprofile-inside' ),
			'type'    => 'text',
			'mode'    => 'email',
		),
		'whatsapp'  => array(
			'label'   => __( 'WhatsApp', 'aiprofile-inside' ),
			'field'   => __( 'WhatsApp number', 'aiprofile-inside' ),
			'example' => '+31 6 1234 5678',
			'error'   => __( 'WhatsApp was not saved: write the number with the country code, such as +31 6 1234 5678, or paste your wa.me link.', 'aiprofile-inside' ),
			'type'    => 'tel',
			'mode'    => 'tel',
		),
		'instagram' => array(
			'label'   => __( 'Instagram', 'aiprofile-inside' ),
			'field'   => __( 'Instagram username', 'aiprofile-inside' ),
			'example' => __( '@yourbusiness', 'aiprofile-inside' ),
			'error'   => __( 'Instagram was not saved: write your username, such as @yourbusiness, with only letters, numbers, dots and underscores (at most 30).', 'aiprofile-inside' ),
			'type'    => 'text',
			'mode'    => 'text',
		),
	);
}

/**
 * The notices after a save that left a button unsaved (?contacts=phone,email).
 */
function aiprofile_inside_render_contact_errors() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$raw = isset( $_GET['contacts'] ) ? sanitize_text_field( wp_unslash( $_GET['contacts'] ) ) : '';
	if ( '' === $raw ) {
		return;
	}
	$texts = aiprofile_inside_contact_texts();
	foreach ( array_intersect( aiprofile_inside_contact_channels(), explode( ',', $raw ) ) as $channel ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $texts[ $channel ]['error'] ) . '</p></div>';
	}
}

/** The block "Contact buttons" under the AI assistant on the settings screen. */
function aiprofile_inside_render_contact_settings() {
	$stored    = aiprofile_inside_option( 'assistant_contacts' );
	$contacts  = aiprofile_inside_contacts( $stored );
	$suggested = is_array( $stored ) ? array() : aiprofile_inside_contacts_suggestions( aiprofile_inside_business_kept() );
	$texts     = aiprofile_inside_contact_texts();
	?>
	<h4 id="aiprofile-contacts"><?php esc_html_e( 'Contact buttons', 'aiprofile-inside' ); ?></h4>
	<p class="description"><?php esc_html_e( 'Next to the chat button, visitors can also call you, email you, or send you a message on WhatsApp or Instagram. Tick the buttons you want and fill them in. They show only while the AI assistant shows.', 'aiprofile-inside' ); ?></p>
	<table class="aiprofile-contacts" role="presentation">
		<tbody>
		<?php foreach ( aiprofile_inside_contact_channels() as $channel ) : ?>
			<?php
			$t     = $texts[ $channel ];
			$value = isset( $contacts[ $channel ] ) ? $contacts[ $channel ]['value'] : ( isset( $suggested[ $channel ] ) ? $suggested[ $channel ] : '' );
			if ( '' !== $value && 'instagram' === $channel ) {
				$value = '@' . $value;
			} elseif ( '' !== $value && 'whatsapp' === $channel ) {
				$value = '+' . $value;
			}
			$on = ! empty( $contacts[ $channel ]['on'] );
			$id = 'aiprofile-contact-' . $channel;
			?>
			<tr>
				<td style="padding:4px 12px 4px 0;white-space:nowrap"><label><input type="checkbox" name="aiprofile_contact_on[<?php echo esc_attr( $channel ); ?>]" value="1" <?php checked( $on ); ?>> <?php echo esc_html( $t['label'] ); ?></label></td>
				<td style="padding:4px 0">
					<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $t['field'] ); ?></label>
					<input type="<?php echo esc_attr( $t['type'] ); ?>" id="<?php echo esc_attr( $id ); ?>" name="aiprofile_contact[<?php echo esc_attr( $channel ); ?>]" class="regular-text" maxlength="200" inputmode="<?php echo esc_attr( $t['mode'] ); ?>" autocomplete="off" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $t['example'] ); ?>">
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( ! empty( $suggested ) ) : ?>
		<p class="description"><?php esc_html_e( 'Filled in from your AiProfile. Check them, then tick the buttons you want.', 'aiprofile-inside' ); ?></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'Phone and WhatsApp numbers with the country code. Each button is a plain link that opens the visitor\'s own phone, mail app, WhatsApp or Instagram. When a visitor clicks one, his browser tells AiProfile which button it was (as with the chat\'s page views: no cookie and no identifier), to count how often each is used. AiProfile learns which buttons are on, never your numbers or addresses.', 'aiprofile-inside' ); ?></p>
	<?php
}
