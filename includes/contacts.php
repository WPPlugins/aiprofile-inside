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
 *   phone      E.164, "+31301234567", typed with "+" or "00", or (since
 *              1.7.0) as a national number ("030 123 4567") that takes the
 *              calling code of the site's country, see
 *              aiprofile_inside_contact_country()
 *   email      one plain address, lower case: nothing that could add
 *              ?subject= or a second recipient to the mailto: link
 *   whatsapp   the number's digits with the country code, "31612345678",
 *              typed as a number (national ones as for phone) or pasted as
 *              a wa.me link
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
 * Since 1.7.0 a value that is refused keeps what the owner typed in its
 * field after the save, with a red line under it saying why (a transient per
 * user for ten minutes, read only with ?contacts= in the address), and any
 * change of a button purges every cached page, since the buttons are on every
 * page (aiprofile_inside_contacts_purge_if_changed()).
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
 * Calling codes by ISO country, the same countries as CALLING_CODES in
 * src/lib/site-assistant/lead-check.ts (since 1.7.0).
 *
 * @return array ISO 3166 alpha-2 => calling code.
 */
function aiprofile_inside_contact_calling_codes() {
	return array(
		'NL' => '31',
		'BE' => '32',
		'DE' => '49',
		'FR' => '33',
		'ES' => '34',
		'IT' => '39',
		'GB' => '44',
		'IE' => '353',
		'AT' => '43',
		'CH' => '41',
		'LU' => '352',
		'DK' => '45',
		'SE' => '46',
		'NO' => '47',
		'PT' => '351',
		'US' => '1',
		'CA' => '1',
	);
}

/**
 * A country as AiProfile writes it (the slug in a profile address, such as
 * "netherlands", or the addressCountry of its JSON-LD, such as "Nederland" or
 * "NL") as an ISO code we have a calling code for, or ''.
 *
 * @param mixed $text The country.
 * @return string
 */
function aiprofile_inside_contact_country_code( $text ) {
	if ( ! is_string( $text ) ) {
		return '';
	}
	$t = strtolower( trim( str_replace( '-', ' ', $text ) ) );
	if ( '' === $t ) {
		return '';
	}
	$codes = aiprofile_inside_contact_calling_codes();
	if ( 2 === strlen( $t ) && isset( $codes[ strtoupper( $t ) ] ) ) {
		return strtoupper( $t );
	}
	if ( 'uk' === $t ) {
		return 'GB';
	}
	$names = array(
		'NL' => array( 'netherlands', 'the netherlands', 'nederland', 'holland', 'pays bas', 'niederlande' ),
		'BE' => array( 'belgium', 'belgie', 'belgië', 'belgique', 'belgien' ),
		'DE' => array( 'germany', 'deutschland', 'duitsland', 'allemagne' ),
		'FR' => array( 'france', 'frankrijk', 'frankreich' ),
		'ES' => array( 'spain', 'espana', 'españa', 'spanje', 'espagne', 'spanien' ),
		'IT' => array( 'italy', 'italia', 'italie', 'italië', 'italien' ),
		'GB' => array( 'united kingdom', 'great britain', 'england', 'scotland', 'wales', 'verenigd koninkrijk', 'royaume uni' ),
		'IE' => array( 'ireland', 'ierland', 'irlande', 'irland', 'eire' ),
		'AT' => array( 'austria', 'osterreich', 'österreich', 'oostenrijk', 'autriche' ),
		'CH' => array( 'switzerland', 'schweiz', 'suisse', 'svizzera', 'zwitserland' ),
		'LU' => array( 'luxembourg', 'luxemburg', 'letzebuerg' ),
		'DK' => array( 'denmark', 'danmark', 'denemarken' ),
		'SE' => array( 'sweden', 'sverige', 'zweden' ),
		'NO' => array( 'norway', 'norge', 'noorwegen' ),
		'PT' => array( 'portugal' ),
		'US' => array( 'united states', 'united states of america', 'usa', 'verenigde staten' ),
		'CA' => array( 'canada' ),
	);
	foreach ( $names as $iso => $list ) {
		if ( in_array( $t, $list, true ) ) {
			return $iso;
		}
	}
	return '';
}

/**
 * The country of the connected business, from the facts the plugin keeps
 * (includes/schema.php): the country in its AiProfile address
 * (/{lang}/{country}/{city}/{slug}), else the addressCountry of its JSON-LD.
 *
 * @param array $business aiprofile_inside_business_kept(), or another such array.
 * @return string ISO code, or ''.
 */
function aiprofile_inside_contact_country_of_business( $business ) {
	if ( ! is_array( $business ) ) {
		return '';
	}
	if ( isset( $business['profileUrl'] ) && is_string( $business['profileUrl'] ) ) {
		$path  = (string) wp_parse_url( $business['profileUrl'], PHP_URL_PATH );
		$parts = array_values( array_filter( explode( '/', $path ), 'strlen' ) );
		if ( count( $parts ) >= 4 ) {
			$iso = aiprofile_inside_contact_country_code( $parts[1] );
			if ( '' !== $iso ) {
				return $iso;
			}
		}
	}
	$address = isset( $business['jsonld']['address'] ) ? $business['jsonld']['address'] : null;
	if ( is_array( $address ) && isset( $address[0] ) && is_array( $address[0] ) ) {
		$address = $address[0];
	}
	$country = is_array( $address ) && isset( $address['addressCountry'] ) ? $address['addressCountry'] : null;
	if ( is_array( $country ) && isset( $country['name'] ) ) {
		$country = $country['name'];
	}
	return aiprofile_inside_contact_country_code( $country );
}

/**
 * The country of a WordPress time zone such as "Europe/Amsterdam", or ''. A
 * UTC offset ("+01:00") names no country.
 *
 * @param string $timezone The time zone.
 * @return string ISO code, or ''.
 */
function aiprofile_inside_contact_country_of_timezone( $timezone ) {
	$zones = array(
		'Europe/Amsterdam'    => 'NL',
		'Europe/Brussels'     => 'BE',
		'Europe/Berlin'       => 'DE',
		'Europe/Paris'        => 'FR',
		'Europe/Madrid'       => 'ES',
		'Europe/Rome'         => 'IT',
		'Europe/London'       => 'GB',
		'Europe/Dublin'       => 'IE',
		'Europe/Vienna'       => 'AT',
		'Europe/Zurich'       => 'CH',
		'Europe/Luxembourg'   => 'LU',
		'Europe/Copenhagen'   => 'DK',
		'Europe/Stockholm'    => 'SE',
		'Europe/Oslo'         => 'NO',
		'Europe/Lisbon'       => 'PT',
		'America/New_York'    => 'US',
		'America/Chicago'     => 'US',
		'America/Denver'      => 'US',
		'America/Phoenix'     => 'US',
		'America/Los_Angeles' => 'US',
		'America/Toronto'     => 'CA',
		'America/Vancouver'   => 'CA',
	);
	return is_string( $timezone ) && isset( $zones[ $timezone ] ) ? $zones[ $timezone ] : '';
}

/**
 * The site's country, for a phone or WhatsApp number typed without its
 * country code (since 1.7.0), as an ISO code with a calling code, or ''.
 * First the connected business's own country (its kept facts). Without one,
 * the region of the site's language (nl_NL is NL, nl_BE and fr_BE are BE) and
 * the site's time zone (Europe/Brussels is BE) must not disagree: a Flemish
 * site in nl_NL with Europe/Brussels, an Irish one in en_GB with Europe/Dublin
 * or a Dutch one in nl_NL with America/Paramaribo gets no country, since a
 * wrong guess turns a number silently into another one ("0475 12 34 56" in
 * NL is a Roermond landline), and the owner is asked for the country code.
 * One of the two is enough when the other names nothing (a UTC offset, a
 * locale without a region). en_US is WordPress's default everywhere, so it
 * names no country: there only a North American time zone gives the US.
 *
 * @param array|null $business The kept business facts; null reads them.
 * @param string     $locale   The site's language; null reads it.
 * @param string     $timezone The site's time zone; null reads it.
 * @return string
 */
function aiprofile_inside_contact_country( $business = null, $locale = null, $timezone = null ) {
	if ( null === $business ) {
		$business = function_exists( 'aiprofile_inside_business_kept' ) ? aiprofile_inside_business_kept() : array();
	}
	if ( null === $locale ) {
		$locale = function_exists( 'get_locale' ) ? get_locale() : '';
	}
	if ( null === $timezone ) {
		$timezone = function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : '';
	}
	$country = aiprofile_inside_contact_country_of_business( $business );
	if ( '' === $country ) {
		$codes = aiprofile_inside_contact_calling_codes();
		// A locale's region we have no calling code for names a country too: a conflict with any zone.
		$locale_region = ( 'en_US' !== $locale && preg_match( '/^[a-z]{2,3}_([A-Z]{2})(?:_|$)/', (string) $locale, $m ) ) ? $m[1] : '';
		$from_locale   = aiprofile_inside_contact_country_code( $locale_region );
		$from_zone     = aiprofile_inside_contact_country_of_timezone( $timezone );
		// A zone like "Asia/Kolkata" names a place outside the table: a conflict with any locale.
		$zone_named = is_string( $timezone ) && false !== strpos( $timezone, '/' ) && 0 !== strpos( $timezone, 'Etc/' );
		if ( '' !== $from_zone ) {
			$country = ( '' === $locale_region || ( '' !== $from_locale && $codes[ $from_locale ] === $codes[ $from_zone ] ) ) ? $from_zone : '';
		} elseif ( ! $zone_named ) {
			$country = $from_locale;
		}
	}
	/**
	 * Filters the country whose calling code a phone or WhatsApp number
	 * without one gets on the settings screen.
	 *
	 * @param string $country ISO 3166 alpha-2 code, or ''.
	 */
	$country = apply_filters( 'aiprofile_inside_contact_country', $country );
	$codes   = aiprofile_inside_contact_calling_codes();
	return is_string( $country ) && isset( $codes[ strtoupper( $country ) ] ) ? strtoupper( $country ) : '';
}

/**
 * The national part of a number typed without "+" or "00", as it follows the
 * calling code, or null when it cannot be one there (since 1.7.0), as
 * nationalDigits() in src/lib/site-assistant/lead-check.ts:
 * - North America (1): no trunk 0, and no area code starts with 0 or 1 (so a
 *   Dutch "06 12345678" on an en_US site is no US number); ten digits, or
 *   eleven starting with 1.
 * - Italy (39): no trunk 0 either, but its landlines start with a 0 that is
 *   dialled after +39 too ("06 1234 5678" is +39 06 1234 5678) and its mobiles
 *   with a 3; nothing else is taken, and only 6 to 12 digits for a landline
 *   (Brindisi has 12), 6 to 11 for a mobile.
 * - Spain, Portugal, Denmark, Norway, Luxembourg: no trunk 0, the digits as
 *   typed, never starting with 0, and only as many as a national number there
 *   has (9 in Spain and Portugal, 8 in Denmark and Norway, 4 to 11 in
 *   Luxembourg, never starting with its own 352). So a number typed with its
 *   country code but no "+" ("34 612 34 56 78") is refused, not doubled.
 * - Everywhere else in the table the single trunk 0 is required and goes.
 *
 * @param string $cc     The calling code.
 * @param string $digits The typed digits.
 * @return string|null
 */
function aiprofile_inside_contact_national_digits( $cc, $digits ) {
	if ( '1' === $cc ) {
		$d = ( 11 === strlen( $digits ) && 0 === strpos( $digits, '1' ) ) ? substr( $digits, 1 ) : $digits;
		return preg_match( '/^[2-9][0-9]{9}$/', $d ) ? $d : null;
	}
	if ( '39' === $cc ) {
		return preg_match( '/^(?:0[0-9]{5,11}|3[0-9]{5,10})$/', $digits ) ? $digits : null;
	}
	$no_trunk = array(
		'34'  => '/^[1-9][0-9]{8}$/',
		'351' => '/^[1-9][0-9]{8}$/',
		'45'  => '/^[1-9][0-9]{7}$/',
		'47'  => '/^[1-9][0-9]{7}$/',
		'352' => '/^(?!352)[1-9][0-9]{3,10}$/',
	);
	if ( isset( $no_trunk[ $cc ] ) ) {
		return preg_match( $no_trunk[ $cc ], $digits ) ? $digits : null;
	}
	return 0 === strpos( $digits, '0' ) ? substr( $digits, 1 ) : null;
}

/**
 * A phone number as E.164 digits without the "+", or ''. With "+" or "00" it
 * is international already. "+31 (0)20 530 6266": the national 0 in brackets
 * after the country code is not dialled from abroad, so it goes (not after
 * +39, where it is dialled: there only the brackets go). Since 1.7.0 a
 * national number takes the calling code of $country, as normalizePhone in
 * src/lib/site-assistant/lead-check.ts, see
 * aiprofile_inside_contact_national_digits(): "06 1234 5678" in NL is
 * 31612345678. Without a country a national number is refused.
 *
 * @param string $raw     What the owner typed.
 * @param string $country ISO code from aiprofile_inside_contact_country(), or ''.
 * @return string
 */
function aiprofile_inside_contact_phone_digits( $raw, $country = '' ) {
	$v = trim( (string) preg_replace( '/^(\+|00)\s*(?!39\s*\()([1-9][0-9]{0,2})\s*\(\s*0\s*\)\s*/', '$1$2 ', trim( $raw ) ) );
	if ( '' === $v || strlen( $v ) > 40 || ! preg_match( '/^\+?[0-9 ()\-.\/]+$/', $v ) || false !== strpos( $v, '+', 1 ) ) {
		return '';
	}
	$digits = (string) preg_replace( '/[^0-9]/', '', $v );
	if ( '+' === $v[0] ) {
		$international = $digits;
	} elseif ( 0 === strpos( $digits, '00' ) ) {
		$international = substr( $digits, 2 );
	} else {
		$codes = aiprofile_inside_contact_calling_codes();
		$cc    = is_string( $country ) && isset( $codes[ $country ] ) ? $codes[ $country ] : '';
		$national = '' === $cc ? null : aiprofile_inside_contact_national_digits( $cc, $digits );
		if ( null === $national ) {
			return '';
		}
		$international = $cc . $national;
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
 * @param string $country For a national phone or WhatsApp number (since 1.7.0): aiprofile_inside_contact_country(), or '' for none.
 * @return string
 */
function aiprofile_inside_contact_clean( $channel, $raw, $country = '' ) {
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
			$digits = aiprofile_inside_contact_phone_digits( $v, $country );
			$out    = '' !== $digits ? '+' . $digits : '';
			break;
		case 'email':
			$out = strtolower( $v );
			break;
		case 'whatsapp':
			if ( preg_match( '#^(?:https?://)?(?:wa\.me/|(?:api\.|web\.)?whatsapp\.com/send/?\?(?:.*&)?phone=)\+?([0-9]+)#i', $v, $m ) ) {
				$v = '+' . $m[1];
			}
			$out = aiprofile_inside_contact_phone_digits( $v, $country );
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
 * Why a value was refused, for the line under its field (since 1.7.0):
 * 'empty' (ticked without a value), 'country' (a national phone or WhatsApp
 * number while the site's country is unknown) or 'invalid'.
 *
 * @param string $channel One of aiprofile_inside_contact_channels().
 * @param string $raw     What the owner typed.
 * @param string $country aiprofile_inside_contact_country(), or ''.
 * @return string
 */
function aiprofile_inside_contact_refusal( $channel, $raw, $country ) {
	if ( '' === $raw ) {
		return 'empty';
	}
	if ( in_array( $channel, array( 'phone', 'whatsapp' ), true ) && '' === $country ) {
		$compact = (string) preg_replace( '/[\s.\-\/()]/', '', $raw );
		// Digits without "+" or "00" (a trunk 0 or none, as in Spain or Italy).
		if ( preg_match( '/^(?!00)[0-9]{6,15}$/', $compact ) ) {
			return 'country';
		}
	}
	return 'invalid';
}

/**
 * Read the buttons from the settings form. A value that does not pass, or a
 * ticked box without a value, is not saved: the button keeps the value it had
 * and its name is returned, so the screen can say so. An unticked box always
 * switches the button off, also when its new value did not pass. An empty
 * field with the box unticked removes the button. The caller checked the
 * capability and the nonce.
 *
 * Since 1.7.0 a national phone or WhatsApp number takes the calling code of
 * $country, and `refused` says per refused button what was typed, whether
 * its box was ticked and why, so the screen can show it again.
 *
 * @param array  $post    The form fields: `aiprofile_contact` (channel => value) and `aiprofile_contact_on` (channel => "1").
 * @param mixed  $kept    The buttons as stored before this save.
 * @param string $country aiprofile_inside_contact_country(), or '' for none.
 * @return array array( 'contacts' => the setting to store, 'errors' => channel names not saved, 'refused' => channel => array( value, on, reason ) )
 */
function aiprofile_inside_contacts_from_form( $post, $kept, $country = '' ) {
	$values  = isset( $post['aiprofile_contact'] ) && is_array( $post['aiprofile_contact'] ) ? $post['aiprofile_contact'] : array();
	$ons     = isset( $post['aiprofile_contact_on'] ) && is_array( $post['aiprofile_contact_on'] ) ? $post['aiprofile_contact_on'] : array();
	$kept    = aiprofile_inside_contacts( is_array( $kept ) ? $kept : array() );
	$out     = array();
	$errors  = array();
	$refused = array();
	foreach ( aiprofile_inside_contact_channels() as $channel ) {
		$raw = isset( $values[ $channel ] ) && is_string( $values[ $channel ] ) ? trim( sanitize_text_field( $values[ $channel ] ) ) : '';
		$on  = ! empty( $ons[ $channel ] );
		if ( '' === $raw ) {
			if ( $on ) {
				$errors[]            = $channel;
				$refused[ $channel ] = array(
					'value'  => '',
					'on'     => true,
					'reason' => 'empty',
				);
				if ( isset( $kept[ $channel ] ) ) {
					$out[ $channel ] = $kept[ $channel ];
				}
			}
			continue;
		}
		$value = aiprofile_inside_contact_clean( $channel, $raw, $country );
		if ( '' === $value ) {
			$errors[]            = $channel;
			$refused[ $channel ] = array(
				'value'  => function_exists( 'mb_substr' ) ? mb_substr( $raw, 0, 200, 'UTF-8' ) : substr( $raw, 0, 200 ),
				'on'     => $on,
				'reason' => aiprofile_inside_contact_refusal( $channel, $raw, $country ),
			);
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
		'refused'  => $refused,
	);
}

/**
 * The transient that keeps, for ten minutes, what the current user typed in
 * the buttons that were refused (since 1.7.0): the redirect after saving
 * carries only their names, never what was typed.
 *
 * @return string
 */
function aiprofile_inside_contacts_typed_key() {
	return 'aiprofile_inside_contacts_typed_' . (int) get_current_user_id();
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
	$read                           = aiprofile_inside_contacts_from_form( $post, isset( $settings['assistant_contacts'] ) ? $settings['assistant_contacts'] : array(), aiprofile_inside_contact_country() );
	$settings['assistant_contacts'] = $read['contacts'];
	aiprofile_inside_contacts_errors( $read['errors'] );
	// Since 1.7.0: what was typed in a refused field shows again after the redirect.
	if ( empty( $read['refused'] ) ) {
		delete_transient( aiprofile_inside_contacts_typed_key() );
	} else {
		set_transient( aiprofile_inside_contacts_typed_key(), $read['refused'], 10 * MINUTE_IN_SECONDS );
	}
	return $settings;
}

/**
 * Has what the pages show of the buttons changed in this save (since 1.7.0):
 * the AI assistant's own switch, or, while it is on, a ticked button's value,
 * a box, a button added or removed? Compared as cleaned, so a save that
 * changes nothing is no change. A button that is unticked before and after,
 * or any button while the assistant is off before and after, is on no page:
 * changing it purges nothing (a purge of every page is costly on a big site).
 *
 * @param mixed $contacts_before The `assistant_contacts` setting before the save.
 * @param bool  $on_before       Whether the assistant was on before the save.
 * @return bool
 */
function aiprofile_inside_contacts_changed( $contacts_before, $on_before ) {
	$on_now = aiprofile_inside_assistant_on();
	if ( (bool) $on_before !== $on_now ) {
		return true;
	}
	if ( ! $on_now ) {
		return false;
	}
	$before = aiprofile_inside_contacts_public( is_array( $contacts_before ) ? $contacts_before : array() );
	return aiprofile_inside_contacts_public( aiprofile_inside_option( 'assistant_contacts' ) ) !== $before;
}

/**
 * After a settings save: when anything of the buttons or the assistant's
 * switch changed, purge every cached page (since 1.7.0). The buttons are on
 * every page, not only the answers page, so a page cache would otherwise keep
 * serving the old number until it expires. Nothing is purged when nothing
 * changed.
 *
 * @param mixed $contacts_before The `assistant_contacts` setting before the save.
 * @param bool  $on_before       Whether the assistant was on before the save.
 * @return bool Whether it purged.
 */
function aiprofile_inside_contacts_purge_if_changed( $contacts_before, $on_before ) {
	if ( ! aiprofile_inside_contacts_changed( $contacts_before, $on_before ) ) {
		return false;
	}
	aiprofile_inside_assistant_purge_pages();
	return true;
}

/**
 * Suggestions for the fields before the owner ever saved the buttons: the
 * phone number, and an Instagram or WhatsApp link among the profiles, of his
 * AiProfile, from the business facts the plugin keeps. Only what passes; a
 * phone number is never assumed to be on WhatsApp, and there is no email
 * address in those facts.
 *
 * @param array  $business aiprofile_inside_business_kept(), or another such array.
 * @param string $country  For a national phone number (since 1.7.0): aiprofile_inside_contact_country(), or ''.
 * @return array channel => value
 */
function aiprofile_inside_contacts_suggestions( $business, $country = '' ) {
	$out    = array();
	$jsonld = isset( $business['jsonld'] ) && is_array( $business['jsonld'] ) ? $business['jsonld'] : array();
	if ( isset( $jsonld['telephone'] ) && is_string( $jsonld['telephone'] ) ) {
		$phone = aiprofile_inside_contact_clean( 'phone', $jsonld['telephone'], $country );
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
 * The screen's words per button: the box, the field's label, an example, the
 * notice when a value was not saved and (since 1.7.0) the line under the
 * field per reason (aiprofile_inside_contact_refusal()).
 *
 * @return array channel => array( label, field, example, error, country, invalid, type, mode )
 */
function aiprofile_inside_contact_texts() {
	return array(
		'phone'     => array(
			'label'   => __( 'Call', 'aiprofile-inside' ),
			'field'   => __( 'Phone number', 'aiprofile-inside' ),
			'example' => '+31 20 123 4567',
			'error'   => __( 'Call was not saved: write the phone number with the country code, such as +31 20 123 4567.', 'aiprofile-inside' ),
			'country' => __( 'Add the country code, for example +31 20 123 4567.', 'aiprofile-inside' ),
			'invalid' => __( 'This is not a complete phone number. Write it with the country code, for example +31 20 123 4567.', 'aiprofile-inside' ),
			'type'    => 'tel',
			'mode'    => 'tel',
		),
		'email'     => array(
			'label'   => __( 'Email', 'aiprofile-inside' ),
			'field'   => __( 'Email address', 'aiprofile-inside' ),
			'example' => __( 'info@example.com', 'aiprofile-inside' ),
			'error'   => __( 'Email was not saved: write one plain email address, such as info@example.com.', 'aiprofile-inside' ),
			'country' => '',
			'invalid' => __( 'Write one plain email address, for example info@example.com.', 'aiprofile-inside' ),
			'type'    => 'text',
			'mode'    => 'email',
		),
		'whatsapp'  => array(
			'label'   => __( 'WhatsApp', 'aiprofile-inside' ),
			'field'   => __( 'WhatsApp number', 'aiprofile-inside' ),
			'example' => '+31 6 1234 5678',
			'error'   => __( 'WhatsApp was not saved: write the number with the country code, such as +31 6 1234 5678, or paste your wa.me link.', 'aiprofile-inside' ),
			'country' => __( 'Add the country code, for example +31 6 12345678.', 'aiprofile-inside' ),
			'invalid' => __( 'This is not a complete WhatsApp number. Write it with the country code, for example +31 6 12345678, or paste your wa.me link.', 'aiprofile-inside' ),
			'type'    => 'tel',
			'mode'    => 'tel',
		),
		'instagram' => array(
			'label'   => __( 'Instagram', 'aiprofile-inside' ),
			'field'   => __( 'Instagram username', 'aiprofile-inside' ),
			'example' => __( '@yourbusiness', 'aiprofile-inside' ),
			'error'   => __( 'Instagram was not saved: write your username, such as @yourbusiness, with only letters, numbers, dots and underscores (at most 30).', 'aiprofile-inside' ),
			'country' => '',
			'invalid' => __( 'Write your username, for example @yourbusiness: only letters, numbers, dots and underscores, at most 30.', 'aiprofile-inside' ),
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

/**
 * The buttons refused by the last save, as the screen shows them again
 * (since 1.7.0): only those named in ?contacts= (the redirect after that
 * save), with what was typed from the user's transient when it is still
 * there, else only the reason "invalid".
 *
 * @return array channel => array( value|null, on|null, reason )
 */
function aiprofile_inside_contacts_refused_now() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
	$raw = isset( $_GET['contacts'] ) ? sanitize_text_field( wp_unslash( $_GET['contacts'] ) ) : '';
	if ( '' === $raw ) {
		return array();
	}
	$typed = get_transient( aiprofile_inside_contacts_typed_key() );
	$typed = is_array( $typed ) ? $typed : array();
	$out   = array();
	foreach ( array_intersect( aiprofile_inside_contact_channels(), explode( ',', $raw ) ) as $channel ) {
		$t               = isset( $typed[ $channel ] ) && is_array( $typed[ $channel ] ) ? $typed[ $channel ] : array();
		$reason          = isset( $t['reason'] ) && in_array( $t['reason'], array( 'empty', 'country', 'invalid' ), true ) ? $t['reason'] : 'invalid';
		$out[ $channel ] = array(
			'value'  => isset( $t['value'] ) && is_string( $t['value'] ) ? $t['value'] : null,
			'on'     => isset( $t['on'] ) ? (bool) $t['on'] : null,
			'reason' => $reason,
		);
	}
	return $out;
}

/**
 * The line under a refused field (since 1.7.0).
 *
 * @param string $channel One of aiprofile_inside_contact_channels().
 * @param string $reason  'empty', 'country' or 'invalid'.
 * @return string
 */
function aiprofile_inside_contact_refusal_text( $channel, $reason ) {
	if ( 'empty' === $reason ) {
		return __( 'Fill this in to show the button, or untick it.', 'aiprofile-inside' );
	}
	$texts = aiprofile_inside_contact_texts();
	if ( 'country' === $reason && '' !== $texts[ $channel ]['country'] ) {
		return $texts[ $channel ]['country'];
	}
	return $texts[ $channel ]['invalid'];
}

/** The block "Contact buttons" under the AI assistant on the settings screen. */
function aiprofile_inside_render_contact_settings() {
	$stored    = aiprofile_inside_option( 'assistant_contacts' );
	$contacts  = aiprofile_inside_contacts( $stored );
	$country   = aiprofile_inside_contact_country();
	$suggested = is_array( $stored ) ? array() : aiprofile_inside_contacts_suggestions( aiprofile_inside_business_kept(), $country );
	$texts     = aiprofile_inside_contact_texts();
	$refused   = aiprofile_inside_contacts_refused_now();
	$codes     = aiprofile_inside_contact_calling_codes();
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
			$on  = ! empty( $contacts[ $channel ]['on'] );
			$id  = 'aiprofile-contact-' . $channel;
			$bad = isset( $refused[ $channel ] ) ? $refused[ $channel ] : null;
			if ( $bad ) {
				// Since 1.7.0: what the owner typed stays in the field, so he can fix it.
				if ( null !== $bad['value'] ) {
					$value = $bad['value'];
				}
				if ( null !== $bad['on'] ) {
					$on = $bad['on'];
				}
			}
			?>
			<tr>
				<td style="padding:4px 12px 4px 0;white-space:nowrap;vertical-align:top"><label><input type="checkbox" name="aiprofile_contact_on[<?php echo esc_attr( $channel ); ?>]" value="1" <?php checked( $on ); ?>> <?php echo esc_html( $t['label'] ); ?></label></td>
				<td style="padding:4px 0">
					<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $t['field'] ); ?></label>
					<input type="<?php echo esc_attr( $t['type'] ); ?>" id="<?php echo esc_attr( $id ); ?>" name="aiprofile_contact[<?php echo esc_attr( $channel ); ?>]" class="regular-text" maxlength="200" inputmode="<?php echo esc_attr( $t['mode'] ); ?>" autocomplete="off" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $t['example'] ); ?>"<?php echo $bad ? ' aria-invalid="true" aria-describedby="' . esc_attr( $id . '-error' ) . '" style="border-color:#d63638;box-shadow:0 0 0 1px #d63638"' : ''; ?>>
					<?php if ( $bad ) : ?>
						<p id="<?php echo esc_attr( $id . '-error' ); ?>" class="aiprofile-contact-error" style="color:#d63638;margin:4px 0 0"><?php echo esc_html( aiprofile_inside_contact_refusal_text( $channel, $bad['reason'] ) ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php if ( ! empty( $suggested ) ) : ?>
		<p class="description"><?php esc_html_e( 'Filled in from your AiProfile. Check them, then tick the buttons you want.', 'aiprofile-inside' ); ?></p>
	<?php endif; ?>
	<p class="description"><?php esc_html_e( 'Phone and WhatsApp numbers with the country code. Each button is a plain link that opens the visitor\'s own phone, mail app, WhatsApp or Instagram. When a visitor clicks one, his browser tells AiProfile which button it was (as with the chat\'s page views: no cookie and no identifier), to count how often each is used. AiProfile learns which buttons are on, never your numbers or addresses.', 'aiprofile-inside' ); ?></p>
	<?php if ( '' !== $country ) : ?>
		<?php /* translators: %s: a country calling code, such as 31. */ ?>
		<p class="description"><?php echo esc_html( sprintf( __( 'A number without the country code gets +%s, the country code of this site.', 'aiprofile-inside' ), $codes[ $country ] ) ); ?></p>
	<?php endif; ?>
	<?php
}
