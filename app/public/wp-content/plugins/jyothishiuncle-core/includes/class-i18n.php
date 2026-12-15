<?php
/**
 * Editable language copy for the public site.
 *
 * @package JyothishiUncleCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class JU_I18n {

	const OPTION_KEY = 'ju_i18n_strings';

	public static function page_fields() {
		return array(
			'site_tagline'   => array(
				'label' => 'Tagline',
				'type'  => 'text',
			),
			'hero_title'     => array(
				'label' => 'Hero title',
				'type'  => 'text',
			),
			'hero_subtitle'  => array(
				'label' => 'Hero subtitle',
				'type'  => 'textarea',
			),
			'about_excerpt'  => array(
				'label' => 'About excerpt',
				'type'  => 'textarea',
			),
			'footer_text'    => array(
				'label' => 'Footer text',
				'type'  => 'text',
			),
			'address'        => array(
				'label' => 'Address / location',
				'type'  => 'textarea',
			),
		);
	}

	public static function locales() {
		$catalog = self::catalog();
		return isset( $catalog['locales'] ) && is_array( $catalog['locales'] ) ? $catalog['locales'] : array();
	}

	public static function catalog() {
		static $catalog = null;
		if ( null !== $catalog ) {
			return $catalog;
		}

		$path = JU_CORE_DIR . 'includes/i18n-catalog.json';
		if ( ! is_readable( $path ) ) {
			$catalog = array(
				'locales'  => array(),
				'groups'   => array(),
				'messages' => array(),
			);
			return $catalog;
		}

		$raw     = file_get_contents( $path );
		$decoded = json_decode( $raw, true );
		$catalog = is_array( $decoded ) ? $decoded : array(
			'locales'  => array(),
			'groups'   => array(),
			'messages' => array(),
		);
		return $catalog;
	}

	public static function locale_ids() {
		$ids = array();
		foreach ( self::locales() as $locale ) {
			if ( ! empty( $locale['id'] ) ) {
				$ids[] = sanitize_key( $locale['id'] );
			}
		}
		return $ids ? $ids : array( 'en' );
	}

	public static function content_locales() {
		$out = array();
		foreach ( self::locales() as $locale ) {
			if ( empty( $locale['id'] ) || 'en' === $locale['id'] ) {
				continue;
			}
			$out[] = $locale;
		}
		return $out;
	}

	public static function get_all() {
		$stored = get_option( self::OPTION_KEY, array() );
		return is_array( $stored ) ? $stored : array();
	}

	public static function get_locale( $locale ) {
		$all = self::get_all();
		$locale = self::normalize_locale( $locale );
		return ( isset( $all[ $locale ] ) && is_array( $all[ $locale ] ) ) ? $all[ $locale ] : array();
	}

	public static function catalog_value( $locale, $key ) {
		$catalog = self::catalog();
		$locale  = self::normalize_locale( $locale );
		if ( isset( $catalog['messages'][ $locale ][ $key ] ) ) {
			return (string) $catalog['messages'][ $locale ][ $key ];
		}
		if ( isset( $catalog['messages']['en'][ $key ] ) ) {
			return (string) $catalog['messages']['en'][ $key ];
		}
		$settings = JU_Settings::get();
		if ( isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ) {
			return $settings[ $key ];
		}
		return '';
	}

	private static function plain_text( $value ) {
		$value = (string) $value;
		$previous = null;
		while ( $previous !== $value && false !== strpos( $value, '&' ) ) {
			$previous = $value;
			$value    = html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		}
		return $value;
	}

	public static function value( $locale, $key ) {
		$saved = self::get_locale( $locale );
		if ( isset( $saved[ $key ] ) && '' !== trim( (string) $saved[ $key ] ) ) {
			return self::plain_text( $saved[ $key ] );
		}
		if ( 'en' === self::normalize_locale( $locale ) ) {
			$settings = JU_Settings::get();
			if ( isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) && '' !== trim( $settings[ $key ] ) ) {
				return self::plain_text( $settings[ $key ] );
			}
		}
		return self::plain_text( self::catalog_value( $locale, $key ) );
	}

	public static function normalize_locale( $locale ) {
		$locale = sanitize_key( (string) $locale );
		$ids    = self::locale_ids();
		return in_array( $locale, $ids, true ) ? $locale : 'en';
	}

	public static function menu() {
		add_submenu_page(
			'ju-settings',
			'Language content',
			'Language content',
			'manage_options',
			'ju-language',
			array( __CLASS__, 'render' )
		);
	}

	public static function assets( $hook ) {
		$hook = (string) $hook;
		if ( false === strpos( $hook, 'ju-settings' ) && false === strpos( $hook, 'ju-language' ) ) {
			return;
		}

		wp_enqueue_style(
			'ju-i18n-admin',
			JU_CORE_URL . 'assets/admin-i18n.css',
			array(),
			JU_CORE_VERSION
		);
		wp_enqueue_script(
			'ju-i18n-admin',
			JU_CORE_URL . 'assets/admin-i18n.js',
			array(),
			JU_CORE_VERSION,
			true
		);
	}

	public static function handle_save() {
		if ( empty( $_POST['ju_i18n'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$from_language_page = isset( $_POST['ju_i18n_save'] );
		if ( $from_language_page ) {
			check_admin_referer( 'ju_save_i18n' );
		} elseif ( isset( $_POST['option_page'] ) && 'ju_site_settings_group' === $_POST['option_page'] ) {
			check_admin_referer( 'ju_site_settings_group-options' );
		} else {
			return;
		}

		$posted = wp_unslash( $_POST['ju_i18n'] );
		if ( ! is_array( $posted ) ) {
			return;
		}

		$mode   = isset( $_POST['ju_i18n_mode'] ) ? sanitize_key( wp_unslash( $_POST['ju_i18n_mode'] ) ) : 'home';
		$active = isset( $_POST['ju_i18n_lang'] ) ? self::normalize_locale( wp_unslash( $_POST['ju_i18n_lang'] ) ) : 'en';
		$all    = self::get_all();

		if ( 'full' === $mode ) {
			$all[ $active ] = self::sanitize_strings( isset( $posted[ $active ] ) ? $posted[ $active ] : array() );
			self::sync_english_settings( $all[ $active ] );
		} else {
			foreach ( self::locale_ids() as $locale ) {
				$chunk = isset( $posted[ $locale ] ) && is_array( $posted[ $locale ] ) ? $posted[ $locale ] : array();
				$clean = self::sanitize_strings( $chunk );
				$all[ $locale ] = array_merge( isset( $all[ $locale ] ) && is_array( $all[ $locale ] ) ? $all[ $locale ] : array(), $clean );
			}
			if ( isset( $all['en'] ) ) {
				self::sync_english_settings( $all['en'] );
			}
		}

		update_option( self::OPTION_KEY, $all, false );

		if ( $from_language_page ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'    => 'ju-language',
						'lang'    => $active,
						'updated' => '1',
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}
	}

	private static function sanitize_strings( $input ) {
		$out = array();
		if ( ! is_array( $input ) ) {
			return $out;
		}

		$page_keys = array_keys( self::page_fields() );
		$catalog   = self::catalog();
		$known     = array();
		if ( isset( $catalog['messages']['en'] ) && is_array( $catalog['messages']['en'] ) ) {
			$known = array_keys( $catalog['messages']['en'] );
		}
		$allowed = array_unique( array_merge( $page_keys, $known ) );

		foreach ( $allowed as $key ) {
			if ( ! isset( $input[ $key ] ) ) {
				continue;
			}
			$value = $input[ $key ];
			if ( ! is_string( $value ) ) {
				continue;
			}
			$value = self::plain_text( trim( wp_kses_post( $value ) ) );
			if ( '' === $value ) {
				continue;
			}
			$out[ $key ] = $value;
		}

		return $out;
	}

	private static function sync_english_settings( $strings ) {
		$settings = JU_Settings::get();
		$changed  = false;
		foreach ( array_keys( self::page_fields() ) as $key ) {
			if ( ! isset( $strings[ $key ] ) ) {
				continue;
			}
			$settings[ $key ] = $strings[ $key ];
			$changed          = true;
		}
		if ( $changed ) {
			update_option( JU_Settings::OPTION_KEY, $settings );
		}
	}

	public static function migrate_slide_three() {
		$all     = self::get_all();
		$current = isset( $all['en']['hero.title3'] ) ? self::plain_text( $all['en']['hero.title3'] ) : '';
		$old     = 'Your Destiny. Through Vedic Kundli.';
		if ( '' !== $current && $current !== $old ) {
			return;
		}

		$pack = array(
			'en' => array(
				'hero.kicker3'      => 'Priest-led pilgrimage & darshan',
				'hero.title3'       => 'Peaceful, Spiritual guided Temple Yatras',
				'hero.copy3'        => 'Join for unhurried darshan at Guruvayur, Sabarimala, Kashi, and Rameshwaram—with travel, Satvik food, and stay.',
				'hero.yatraWa'      => 'Get Yatra Details on WhatsApp →',
				'hero.familyYatra'  => 'Plan a Private Family Yatra',
				'hero.trustPace'    => 'Friendly Pace',
				'hero.trustMeals'   => 'Satvik Meals & Stay',
				'hero.trustRituals' => 'Guided Temple Rituals',
			),
			'hi' => array(
				'hero.kicker3'      => 'पुरोहित के साथ तीर्थ और दर्शन',
				'hero.title3'       => 'शांत, आध्यात्मिक निर्देशित मंदिर यात्राएँ',
				'hero.copy3'        => 'गुरुवायूर, सबरीमाला, काशी और रामेश्वरम में बिना जल्दबाजी दर्शन करें—यात्रा, सात्विक भोजन और ठहराव के साथ।',
				'hero.yatraWa'      => 'व्हाट्सऐप पर यात्रा विवरण पाएँ →',
				'hero.familyYatra'  => 'निजी पारिवारिक यात्रा की योजना बनाएँ',
				'hero.trustPace'    => 'सहज गति',
				'hero.trustMeals'   => 'सात्विक भोजन और ठहराव',
				'hero.trustRituals' => 'निर्देशित मंदिर अनुष्ठान',
			),
			'ta' => array(
				'hero.kicker3'      => 'அர்ச்சகர் தலைமையிலான யாத்திரை மற்றும் தரிசனம்',
				'hero.title3'       => 'அமைதியான, ஆன்மீக வழிகாட்டல் கோவில் யாத்திரைகள்',
				'hero.copy3'        => 'குருவாயூர், சபரிமலை, காசி, ராமேஸ்வரம் ஆகியவற்றில் அவசரமில்லாத தரிசனம்—பயணம், சாத்விக உணவு மற்றும் தங்குமிடத்துடன்.',
				'hero.yatraWa'      => 'வாட்ஸ்அப்பில் யாத்திரை விவரம் →',
				'hero.familyYatra'  => 'தனி குடும்ப யாத்திரையை திட்டமிடுங்கள்',
				'hero.trustPace'    => 'வசதியான வேகம்',
				'hero.trustMeals'   => 'சாத்விக உணவு மற்றும் தங்குமிடம்',
				'hero.trustRituals' => 'வழிகாட்டும் கோவில் சடங்குகள்',
			),
			'ml' => array(
				'hero.kicker3'      => 'പുരോഹിത നേതൃത്വത്തിലുള്ള തീർത്ഥാടനവും ദർശനവും',
				'hero.title3'       => 'ശാന്തവും ആത്മീയവുമായ വഴികാട്ടിയുള്ള ക്ഷേത്രയാത്രകൾ',
				'hero.copy3'        => 'ഗുരുവായൂർ, ശബരിമല, കാശി, രാമേശ്വരം എന്നിവിടങ്ങളിൽ തിരക്കില്ലാത്ത ദർശനം—യാത്ര, സാത്വിക ഭക്ഷണം, താമസം എന്നിവയോടെ.',
				'hero.yatraWa'      => 'വാട്ട്‌സ്ആപ്പിൽ യാത്ര വിവരം →',
				'hero.familyYatra'  => 'സ്വകാര്യ കുടുംബ യാത്ര ആസൂത്രണം ചെയ്യുക',
				'hero.trustPace'    => 'സൗകര്യപ്രദമായ വേഗം',
				'hero.trustMeals'   => 'സാത്വിക ഭക്ഷണവും താമസവും',
				'hero.trustRituals' => 'വഴികാട്ടിയുള്ള ക്ഷേത്ര കർമ്മങ്ങൾ',
			),
			'kn' => array(
				'hero.kicker3'      => 'ಪುರೋಹಿತ ನೇತೃತ್ವದ ಯಾತ್ರೆ ಮತ್ತು ದರ್ಶನ',
				'hero.title3'       => 'ಶಾಂತ, ಆಧ್ಯಾತ್ಮಿಕ ಮಾರ್ಗದರ್ಶಿತ ದೇವಾಲಯ ಯಾತ್ರೆಗಳು',
				'hero.copy3'        => 'ಗುರುವಾಯೂರು, ಶಬರಿಮಲೆ, ಕಾಶಿ ಮತ್ತು ರಾಮೇಶ್ವರದಲ್ಲಿ ಆತುರವಿಲ್ಲದ ದರ್ಶನ—ಪ್ರಯಾಣ, ಸಾತ್ವಿಕ ಆಹಾರ ಮತ್ತು ವಾಸ್ತವ್ಯದೊಂದಿಗೆ.',
				'hero.yatraWa'      => 'ವಾಟ್ಸಾಪ್‌ನಲ್ಲಿ ಯಾತ್ರೆ ವಿವರ →',
				'hero.familyYatra'  => 'ಖಾಸಗಿ ಕುಟುಂಬ ಯಾತ್ರೆಯನ್ನು ಯೋಜಿಸಿ',
				'hero.trustPace'    => 'ಸೌಕರ್ಯದ ವೇಗ',
				'hero.trustMeals'   => 'ಸಾತ್ವಿಕ ಊಟ ಮತ್ತು ವಾಸ್ತವ್ಯ',
				'hero.trustRituals' => 'ಮಾರ್ಗದರ್ಶಿತ ದೇವಾಲಯ ವಿಧಿಗಳು',
			),
			'te' => array(
				'hero.kicker3'      => 'పూజారి నేతృత్వంలోని యాత్ర మరియు దర్శనం',
				'hero.title3'       => 'ప్రశాంతమైన, ఆధ్యాత్మిక మార్గదర్శక ఆలయ యాత్రలు',
				'hero.copy3'        => 'గురువాయూరు, శబరిమల, కాశి, రామేశ్వరంలో తొందరలేని దర్శనం—ప్రయాణం, సాత్విక ఆహారం మరియు వసతితో.',
				'hero.yatraWa'      => 'వాట్సాప్‌లో యాత్ర వివరాలు →',
				'hero.familyYatra'  => 'ప్రైవేట్ కుటుంబ యాత్రను ప్లాన్ చేయండి',
				'hero.trustPace'    => 'సౌకర్యవంతమైన వేగం',
				'hero.trustMeals'   => 'సాత్విక భోజనం మరియు వసతి',
				'hero.trustRituals' => 'మార్గదర్శక ఆలయ కర్మలు',
			),
		);

		foreach ( $pack as $locale => $strings ) {
			if ( ! isset( $all[ $locale ] ) || ! is_array( $all[ $locale ] ) ) {
				$all[ $locale ] = array();
			}
			$all[ $locale ] = array_merge( $all[ $locale ], $strings );
		}

		update_option( self::OPTION_KEY, $all, false );
		update_option( 'ju_slide3_yatra', '1', false );
	}

	/**
	 * Rewrite saved English "Kundli/Kundali/Kundili" labels to "Horoscope".
	 */
	public static function migrate_kundli_to_horoscope() {
		if ( get_option( 'ju_kundli_to_horoscope_v2' ) ) {
			return;
		}

		$all = self::get_all();
		if ( empty( $all['en'] ) || ! is_array( $all['en'] ) ) {
			update_option( 'ju_kundli_to_horoscope_v2', '1', false );
			return;
		}

		$changed = false;
		foreach ( $all['en'] as $key => $value ) {
			if ( ! is_string( $value ) || '' === $value ) {
				continue;
			}
			$next = preg_replace( '/\bKundilis\b/', 'Horoscopes', $value );
			$next = preg_replace( '/\bKundili\b/', 'Horoscope', $next );
			$next = preg_replace( '/\bkundilis\b/', 'horoscopes', $next );
			$next = preg_replace( '/\bkundili\b/', 'horoscope', $next );
			$next = preg_replace( '/\bKundalis\b/', 'Horoscopes', $next );
			$next = preg_replace( '/\bKundali\b/', 'Horoscope', $next );
			$next = preg_replace( '/\bkundalis\b/', 'horoscopes', $next );
			$next = preg_replace( '/\bkundali\b/', 'horoscope', $next );
			$next = preg_replace( '/\bKundlis\b/', 'Horoscopes', $next );
			$next = preg_replace( '/\bKundli\b/', 'Horoscope', $next );
			$next = preg_replace( '/\bkundlis\b/', 'horoscopes', $next );
			$next = preg_replace( '/\bkundli\b/', 'horoscope', $next );
			$next = str_replace(
				'Free horoscope, matching, daily horoscope',
				'Free horoscope, matching, daily forecast',
				$next
			);
			$next = str_replace(
				'Free Horoscope, matching, daily Horoscope',
				'Free Horoscope, matching, daily forecast',
				$next
			);
			if ( $next !== $value ) {
				$all['en'][ $key ] = $next;
				$changed           = true;
			}
		}

		if ( $changed ) {
			update_option( self::OPTION_KEY, $all, false );
		}
		update_option( 'ju_kundli_to_horoscope_v2', '1', false );
	}

	/**
	 * Replace saved Tamil that still matches the previous built-in copy.
	 * A Language-content edit that already differs is left alone.
	 */
	public static function migrate_tamil_pdf() {
		if ( get_option( 'ju_tamil_pdf_v1' ) ) {
			return;
		}

		$path = JU_CORE_DIR . 'includes/ta-replaced.json';
		if ( ! is_readable( $path ) ) {
			return;
		}

		$previous = json_decode( (string) file_get_contents( $path ), true );
		$catalog  = self::catalog();
		$next_ta  = isset( $catalog['messages']['ta'] ) && is_array( $catalog['messages']['ta'] ) ? $catalog['messages']['ta'] : array();
		if ( ! is_array( $previous ) || ! $next_ta ) {
			return;
		}

		$all = self::get_all();
		if ( ! isset( $all['ta'] ) || ! is_array( $all['ta'] ) ) {
			$all['ta'] = array();
		}

		foreach ( $previous as $key => $old ) {
			if ( ! is_string( $key ) || ! isset( $next_ta[ $key ] ) ) {
				continue;
			}
			$current = isset( $all['ta'][ $key ] ) ? (string) $all['ta'][ $key ] : '';
			if ( '' === trim( $current ) || $current === (string) $old ) {
				$all['ta'][ $key ] = (string) $next_ta[ $key ];
			}
		}

		update_option( self::OPTION_KEY, $all, false );
		update_option( 'ju_tamil_pdf_v1', '1', false );
	}

	/**
	 * Store the services-menu English labels on each service, plus Hindi, Tamil,
	 * Malayalam, Kannada, and Telugu in the language boxes.
	 */
	public static function migrate_service_menu_copy() {
		if ( get_option( 'ju_service_menu_copy_v1' ) ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'      => 'astrology_service',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 100,
				'no_found_rows'  => true,
			)
		);
		$rows = self::service_menu_rows();
		foreach ( $posts as $post ) {
			$kind = self::service_menu_kind( $post->post_title );
			if ( ! $kind || empty( $rows[ $kind ] ) ) {
				continue;
			}
			$row = $rows[ $kind ];
			wp_update_post(
				array(
					'ID'           => $post->ID,
					'post_title'   => $row['en']['title'],
					'post_excerpt' => $row['en']['hint'],
				)
			);
			self::write_service_field( $post->ID, 'short_description', $row['en']['hint'] );
			foreach ( array( 'hi', 'ta', 'ml', 'kn', 'te' ) as $locale ) {
				if ( empty( $row[ $locale ] ) ) {
					continue;
				}
				self::fill_service_translation( $post->ID, 'title_' . $locale, $row[ $locale ]['title'], $row['en']['title'] );
				self::fill_service_translation( $post->ID, 'short_description_' . $locale, $row[ $locale ]['hint'], $row['en']['hint'] );
			}
		}

		update_option( 'ju_service_menu_copy_v1', '1', false );
	}

	/**
	 * Copy the card deity, duration, and note onto each pooja so editors can translate them.
	 */
	public static function migrate_pooja_card_lines() {
		if ( get_option( 'ju_pooja_card_lines_v1' ) ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'      => 'pooja',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 100,
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post ) {
			$look = self::pooja_card_look( $post->post_title . ' ' . $post->post_name );
			$deity = function_exists( 'get_field' ) ? get_field( 'deity', $post->ID ) : get_post_meta( $post->ID, 'deity', true );
			$note  = function_exists( 'get_field' ) ? get_field( 'card_note', $post->ID ) : get_post_meta( $post->ID, 'card_note', true );
			$mins  = function_exists( 'get_field' ) ? get_field( 'duration_minutes', $post->ID ) : get_post_meta( $post->ID, 'duration_minutes', true );
			if ( ! is_string( $deity ) || '' === trim( $deity ) ) {
				self::write_service_field( $post->ID, 'deity', $look['deity'] );
			}
			if ( ! is_string( $note ) || '' === trim( wp_strip_all_tags( $note ) ) ) {
				self::write_service_field( $post->ID, 'card_note', $look['note'] );
			}
			if ( '' === $mins || null === $mins || false === $mins || 0 === (int) $mins ) {
				self::write_service_field( $post->ID, 'duration_minutes', $look['mins'] );
			}
		}

		update_option( 'ju_pooja_card_lines_v1', '1', false );
	}

	private static function pooja_card_look( $title ) {
		$key = strtolower( (string) $title );
		if ( preg_match( '/ganapathi|ganesha|ganesh/', $key ) ) {
			return array( 'deity' => 'Lord Ganesha', 'mins' => 45, 'note' => 'Samagri included' );
		}
		if ( preg_match( '/sudarshan/', $key ) ) {
			return array( 'deity' => 'Lord Vishnu', 'mins' => 75, 'note' => 'Priest + Samagri' );
		}
		if ( preg_match( '/mrityunjaya|mrityunjay/', $key ) ) {
			return array( 'deity' => 'Lord Shiva', 'mins' => 60, 'note' => 'Sankalpa included' );
		}
		if ( preg_match( '/aghora/', $key ) ) {
			return array( 'deity' => 'Aghora Bhairava', 'mins' => 90, 'note' => 'Temple fire kund' );
		}
		return array( 'deity' => 'Temple rite', 'mins' => 60, 'note' => 'Samagri included' );
	}

	/**
	 * Store the product card label so editors can translate Rudraksha, Mala, and the other labels.
	 */
	public static function migrate_product_card_labels() {
		if ( get_option( 'ju_product_card_label_v1' ) ) {
			return;
		}

		$posts = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 100,
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $post ) {
			$current = function_exists( 'get_field' ) ? get_field( 'card_label', $post->ID ) : get_post_meta( $post->ID, 'card_label', true );
			if ( is_string( $current ) && '' !== trim( $current ) ) {
				continue;
			}
			self::write_service_field( $post->ID, 'card_label', self::product_card_label( $post->post_title . ' ' . $post->post_name ) );
		}

		update_option( 'ju_product_card_label_v1', '1', false );
	}

	private static function product_card_label( $title ) {
		$key = strtolower( (string) $title );
		if ( preg_match( '/rudraksha/', $key ) ) {
			return 'Rudraksha';
		}
		if ( preg_match( '/yantra/', $key ) ) {
			return 'Yantra';
		}
		if ( preg_match( '/ghee/', $key ) ) {
			return 'Puja samagri';
		}
		if ( preg_match( '/incense|agarbatti|dhoop/', $key ) ) {
			return 'Incense';
		}
		if ( preg_match( '/mala|bead/', $key ) ) {
			return 'Mala';
		}
		if ( preg_match( '/stone|gem|navratna/', $key ) ) {
			return 'Gem';
		}
		return 'Spiritual item';
	}

	private static function service_menu_kind( $title ) {
		$key = strtolower( trim( wp_strip_all_tags( (string) $title ) ) );
		// Ashtamangala Prasnam is its own service. Do not rename it to Prashna.
		if ( preg_match( '/ashtamangala|thamboola/', $key ) ) {
			return '';
		}
		if ( preg_match( '/match|porutham|guna/', $key ) ) {
			return 'match';
		}
		if ( preg_match( '/jathak|kundli|kundali|birth|horoscope/', $key ) ) {
			return 'kundli';
		}
		if ( preg_match( '/prashna|prasna|ashtamangala/', $key ) ) {
			return 'prashna';
		}
		if ( preg_match( '/family/', $key ) ) {
			return 'family';
		}
		if ( preg_match( '/remed|parihara/', $key ) ) {
			return 'remedies';
		}
		return '';
	}

	private static function write_service_field( $post_id, $key, $value ) {
		if ( function_exists( 'update_field' ) ) {
			update_field( $key, $value, $post_id );
			return;
		}
		update_post_meta( $post_id, $key, $value );
	}

	private static function fill_service_translation( $post_id, $key, $value, $english ) {
		$current = function_exists( 'get_field' ) ? get_field( $key, $post_id ) : get_post_meta( $post_id, $key, true );
		$current = is_string( $current ) ? trim( wp_strip_all_tags( $current ) ) : '';
		if ( '' !== $current && $current !== $english ) {
			return;
		}
		self::write_service_field( $post_id, $key, $value );
	}

	private static function service_menu_rows() {
		return array(
			'kundli'   => array(
				'en' => array( 'title' => 'Jathakam', 'hint' => 'Birth-chart reading' ),
				'hi' => array( 'title' => 'कुंडली', 'hint' => 'जन्म कुंडली पठन' ),
				'ta' => array( 'title' => 'குண்டலி', 'hint' => 'பிறப்பு ஜாதகப் பலன்கள்' ),
				'ml' => array( 'title' => 'ജാതകം', 'hint' => 'ജനന ജാതക ഫലം' ),
				'kn' => array( 'title' => 'ಕುಂಡಲಿ', 'hint' => 'ಜನ್ಮ ಜಾತಕ ಓದು' ),
				'te' => array( 'title' => 'కుండలి', 'hint' => 'జన్మ జాతక ఫలితాలు' ),
			),
			'prashna'  => array(
				'en' => array( 'title' => 'Prashna', 'hint' => 'Question-based predictions' ),
				'hi' => array( 'title' => 'प्रश्न', 'hint' => 'प्रश्न आधारित गणना' ),
				'ta' => array( 'title' => 'பிரசன்னம்', 'hint' => 'கேள்வி அடிப்படையிலான கணிப்புகள்' ),
				'ml' => array( 'title' => 'പ്രശ്നം', 'hint' => 'ചോദ്യാധിഷ്ഠിത ഗണനം' ),
				'kn' => array( 'title' => 'ಪ್ರಶ್ನೆ', 'hint' => 'ಪ್ರಶ್ನೆ ಆಧಾರಿತ ಗಣನೆ' ),
				'te' => array( 'title' => 'ప్రశ్న', 'hint' => 'ప్రశ్న ఆధారిత గణన' ),
			),
			'match'    => array(
				'en' => array( 'title' => 'Matchmaking', 'hint' => 'Guna milan' ),
				'hi' => array( 'title' => 'विवाह मिलान', 'hint' => 'गुण मिलान' ),
				'ta' => array( 'title' => 'திருமணப் பொருத்தம்', 'hint' => 'குணப் பொருத்தம்' ),
				'ml' => array( 'title' => 'വിവാഹപ്പൊരുത്തം', 'hint' => 'ഗുണമേളനം' ),
				'kn' => array( 'title' => 'ವಿವಾಹ ಹೊಂದಾಣಿಕೆ', 'hint' => 'ಗುಣ ಮಿಲನ' ),
				'te' => array( 'title' => 'వివాహ పొంతన', 'hint' => 'గుణ మిలనం' ),
			),
			'family'   => array(
				'en' => array( 'title' => 'Family guidance', 'hint' => 'Finance, career & marriage' ),
				'hi' => array( 'title' => 'परिवार मार्गदर्शन', 'hint' => 'वित्त, करियर और विवाह' ),
				'ta' => array( 'title' => 'குடும்ப வழிகாட்டுதல்', 'hint' => 'நிதி, தொழில் மற்றும் திருமணம்' ),
				'ml' => array( 'title' => 'കുടുംബ മാർഗനിർദേശം', 'hint' => 'ധനം, തൊഴിൽ, വിവാഹം' ),
				'kn' => array( 'title' => 'ಕುಟುಂಬ ಮಾರ್ಗದರ್ಶನ', 'hint' => 'ಹಣಕಾಸು, ವೃತ್ತಿ ಮತ್ತು ವಿವಾಹ' ),
				'te' => array( 'title' => 'కుటుంబ మార్గదర్శకం', 'hint' => 'ఆర్థికం, వృత్తి మరియు వివాహం' ),
			),
			'remedies' => array(
				'en' => array( 'title' => 'Remedies', 'hint' => 'Planetary doshas & obstacles' ),
				'hi' => array( 'title' => 'उपाय', 'hint' => 'ग्रह दोष और बाधाएँ' ),
				'ta' => array( 'title' => 'பரிகாரங்கள்', 'hint' => 'கிரக தோஷங்கள் மற்றும் தடைகள்' ),
				'ml' => array( 'title' => 'പ്രതിവിധികൾ', 'hint' => 'ഗ്രഹദോഷങ്ങളും തടസ്സങ്ങളും' ),
				'kn' => array( 'title' => 'ಪರಿಹಾರಗಳು', 'hint' => 'ಗ್ರಹ ದೋಷ ಮತ್ತು ಅಡೆತಡೆಗಳು' ),
				'te' => array( 'title' => 'పరిహారాలు', 'hint' => 'గ్రహ దోషాలు మరియు అడ్డంకులు' ),
			),
		);
	}

	public static function rest() {
		$out = array();
		foreach ( self::locale_ids() as $locale ) {
			$saved = self::get_locale( $locale );
			if ( $saved ) {
				$clean = array();
				foreach ( $saved as $key => $text ) {
					$clean[ $key ] = is_string( $text ) ? self::plain_text( $text ) : $text;
				}
				$out[ $locale ] = $clean;
			}
		}
		return rest_ensure_response(
			array(
				'locales' => self::locale_ids(),
				'strings' => $out,
			)
		);
	}

	public static function home_fields( $locale ) {
		$locale = self::normalize_locale( $locale );
		foreach ( self::page_fields() as $key => $field ) {
			$name  = 'ju_i18n[' . $locale . '][' . $key . ']';
			$id    = 'ju_i18n_' . $locale . '_' . $key;
			$value = self::value( $locale, $key );
			$help  = 'en' === $locale ? '' : 'English: ' . self::value( 'en', $key );
			echo '<tr class="ju-i18n-home-row">';
			echo '<th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
			if ( 'textarea' === $field['type'] ) {
				echo '<textarea name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" class="large-text" rows="4">' . esc_textarea( $value ) . '</textarea>';
			} else {
				echo '<input name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" type="text" class="large-text" value="' . esc_attr( $value ) . '">';
			}
			if ( $help ) {
				echo '<p class="description">' . esc_html( $help ) . '</p>';
			}
			echo '</td></tr>';
		}
	}

	/**
	 * Homepage editor sections. short_label is the eyebrow-style tab name (English admin UI).
	 * images: shared media keys shown inside that section tab (English panel only).
	 */
	public static function home_blocks() {
		return array(
			array(
				'id'          => 'banner-1',
				'short_label' => 'Connect with Vedic astrologers',
				'help'        => 'First banner slide text and wide photo.',
				'images'      => array(
					array( 'hero_slide_1_id', 'Banner photo', 'Wide photo behind this slide. Leave empty to keep the built-in picture.' ),
				),
				'fields'      => array(
					array( 'hero.kicker1', 'Eyebrow', 'text' ),
					array( 'hero.title1', 'Headline', 'text' ),
					array( 'hero.copy1', 'Sub-headline', 'textarea' ),
					array( 'hero.consultWa', 'Primary button text', 'text' ),
					array( 'hero.acharyas', 'Secondary button text', 'text' ),
					array( 'hero.trustSessions', 'Trust line — part 1', 'text' ),
					array( 'hero.trustModes', 'Trust line — part 2', 'text' ),
					array( 'hero.trustLangs', 'Trust line — part 3', 'text' ),
				),
			),
			array(
				'id'          => 'banner-2',
				'short_label' => 'Homam, poojas and remedies',
				'help'        => 'Second banner slide text and wide photo.',
				'images'      => array(
					array( 'hero_slide_2_id', 'Banner photo', 'Wide photo behind this slide.' ),
				),
				'fields'      => array(
					array( 'hero.kicker2', 'Eyebrow', 'text' ),
					array( 'hero.title2', 'Headline', 'text' ),
					array( 'hero.copy2', 'Sub-headline', 'textarea' ),
					array( 'hero.bookPoojaWa', 'Primary button text', 'text' ),
					array( 'hero.remedies', 'Secondary button text', 'text' ),
					array( 'hero.trustSankalpa', 'Trust line — part 1', 'text' ),
					array( 'hero.trustStream', 'Trust line — part 2', 'text' ),
					array( 'hero.trustPrasad', 'Trust line — part 3', 'text' ),
				),
			),
			array(
				'id'          => 'banner-3',
				'short_label' => 'Temple yatra',
				'help'        => 'Third banner slide text and wide photo.',
				'images'      => array(
					array( 'hero_slide_3_id', 'Banner photo', 'Wide photo behind this slide.' ),
				),
				'fields'      => array(
					array( 'hero.kicker3', 'Eyebrow', 'text' ),
					array( 'hero.title3', 'Headline', 'text' ),
					array( 'hero.copy3', 'Sub-headline', 'textarea' ),
					array( 'hero.yatraWa', 'Primary button text', 'text' ),
					array( 'hero.familyYatra', 'Secondary button text', 'text' ),
					array( 'hero.video', 'Video button text (shown on every slide)', 'text' ),
					array( 'hero.trustPace', 'Trust line — part 1', 'text' ),
					array( 'hero.trustMeals', 'Trust line — part 2', 'text' ),
					array( 'hero.trustRituals', 'Trust line — part 3', 'text' ),
				),
			),
			array(
				'id'          => 'service-line',
				'short_label' => 'Service line & oval portraits',
				'help'        => 'Service line under the banner, plus the four oval astrologer photos on the right of the banner.',
				'images'      => array(
					array( 'hero_astro_1_id', 'Oval 1', 'First oval. Leave empty to use an Astrologers portrait.' ),
					array( 'hero_astro_2_id', 'Oval 2', 'Second oval.' ),
					array( 'hero_astro_3_id', 'Oval 3', 'Third oval.' ),
					array( 'hero_astro_4_id', 'Oval 4', 'Fourth oval.' ),
				),
				'fields'      => array(
					array( 'hero.serviceLine', 'Service line', 'text' ),
					array( 'hero.trustOne', 'Trust box 1', 'text' ),
					array( 'hero.trustMoola', 'Trust box 2', 'text' ),
					array( 'hero.trustReach', 'Trust box 3', 'text' ),
				),
			),
			array(
				'id'          => 'about',
				'short_label' => 'About us',
				'help'        => 'Homepage about teaser under the banner.',
				'images'      => array(
					array( 'about_teaser_image_id', 'Section photo', 'Shown in the about teaser circle. Leave empty to keep the built-in heritage graphic.' ),
				),
				'fields'      => array(
					array( 'about.kicker', 'Eyebrow', 'text' ),
					array( 'about.lead', 'Heading start', 'text' ),
					array( 'about.accent', 'Heading highlight', 'text' ),
					array( 'about.rest', 'Heading end', 'text' ),
					array( 'about.body', 'Paragraph', 'textarea' ),
					array( 'about_excerpt', 'Longer about text', 'textarea' ),
					array( 'about.read', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'how',
				'short_label' => 'How It Works',
				'help'        => 'Three-step guidance strip (no separate photo).',
				'images'      => array(),
				'fields'      => array(
					array( 'how.kicker', 'Eyebrow', 'text' ),
					array( 'how.lead', 'Heading start', 'text' ),
					array( 'how.accent', 'Heading highlight', 'text' ),
					array( 'how.step1', 'Step 1', 'text' ),
					array( 'how.step2', 'Step 2', 'text' ),
					array( 'how.step3', 'Step 3', 'text' ),
					array( 'how.cta', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'guidance',
				'short_label' => 'Vedic Astrology guidance',
				'help'        => 'Guidance topics grid and circular photo.',
				'images'      => array(
					array( 'guidance_image_id', 'Section photo', 'Circular photo beside the guidance topics. Leave empty to keep the built-in temple/homam picture.' ),
				),
				'fields'      => array(
					array( 'consult.lead', 'Heading start', 'text' ),
					array( 'consult.accent', 'Heading highlight', 'text' ),
					array( 'consult.copy', 'Paragraph', 'textarea' ),
					array( 'consult.quote', 'Quote', 'textarea' ),
					array( 'consult.ctaTitle', 'Side heading', 'text' ),
					array( 'consult.ctaCopy', 'Side text', 'textarea' ),
					array( 'consult.book', 'Topic card button text', 'text', 'Example: View Astrologers' ),
				),
			),
			array(
				'id'          => 'astrologers',
				'short_label' => 'Talk to an Astrologer',
				'help'        => 'Headings only. Each astrologer card is edited under Astrologers in the left menu.',
				'images'      => array(),
				'fields'      => array(
					array( 'astro.kicker', 'Eyebrow', 'text' ),
					array( 'astro.lead', 'Heading start', 'text' ),
					array( 'astro.accent', 'Heading highlight', 'text' ),
					array( 'astro.copy', 'Paragraph', 'textarea' ),
					array( 'astro.view', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'join',
				'short_label' => 'Are You an Astrologer?',
				'help'        => 'Join-as-astrologer section text and studio photo.',
				'images'      => array(
					array( 'join_image_id', 'Section photo', 'Large photo on the right. Leave empty to keep the built-in studio picture.' ),
				),
				'fields'      => array(
					array( 'join.kicker', 'Eyebrow', 'text' ),
					array( 'join.lead', 'Heading start', 'text' ),
					array( 'join.accent', 'Heading highlight', 'text' ),
					array( 'join.copy', 'Paragraph', 'textarea' ),
					array( 'join.cta', 'Primary button text', 'text' ),
					array( 'join.login', 'Secondary button text', 'text', 'Example: Already registered? Login' ),
				),
			),
			array(
				'id'          => 'daily',
				'short_label' => 'Free astrology tools',
				'help'        => 'Daily horoscope / free tools headings (no separate photo).',
				'images'      => array(),
				'fields'      => array(
					array( 'daily.kicker', 'Eyebrow', 'text' ),
					array( 'daily.lead', 'Heading start', 'text' ),
					array( 'daily.accent', 'Heading highlight', 'text' ),
					array( 'daily.copy', 'Paragraph', 'textarea' ),
					array( 'daily.cta', 'Button text', 'text', 'Example: Get video horoscope' ),
				),
			),
			array(
				'id'          => 'pooja',
				'short_label' => 'Pooja & Homam',
				'help'        => 'Headings only. Each pooja card is edited under Poojas.',
				'images'      => array(),
				'fields'      => array(
					array( 'pooja.badge', 'Eyebrow', 'text' ),
					array( 'pooja.lead', 'Heading start', 'text' ),
					array( 'pooja.accent', 'Heading highlight', 'text' ),
					array( 'pooja.copy', 'Paragraph', 'textarea' ),
					array( 'pooja.view', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'products',
				'short_label' => 'Holy products',
				'help'        => 'Headings only. Each product card is edited under Products.',
				'images'      => array(),
				'fields'      => array(
					array( 'store.badge', 'Eyebrow', 'text' ),
					array( 'store.lead', 'Heading start', 'text' ),
					array( 'store.accent', 'Heading highlight', 'text' ),
					array( 'store.copy', 'Paragraph', 'textarea' ),
					array( 'store.view', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'yatra',
				'short_label' => 'Temple yatra',
				'help'        => 'Headings only. Each yatra card is edited under Religious Travel.',
				'images'      => array(),
				'fields'      => array(
					array( 'yatra.badge', 'Eyebrow', 'text' ),
					array( 'yatra.lead', 'Heading start', 'text' ),
					array( 'yatra.accent', 'Heading highlight', 'text' ),
					array( 'yatra.copy', 'Paragraph', 'textarea' ),
					array( 'yatra.view', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'reviews',
				'short_label' => 'Verified Reviews',
				'help'        => 'Headings only. Each review is edited under Testimonials.',
				'images'      => array(),
				'fields'      => array(
					array( 'review.kicker', 'Eyebrow', 'text' ),
					array( 'review.lead', 'Heading start', 'text' ),
					array( 'review.accent', 'Heading highlight', 'text' ),
					array( 'review.copy', 'Paragraph', 'textarea' ),
				),
			),
			array(
				'id'          => 'articles',
				'short_label' => 'Articles',
				'help'        => 'Headings only. Article cards use Featured images under Articles. YouTube link is under Social links below.',
				'images'      => array(),
				'fields'      => array(
					array( 'articles.kicker', 'Eyebrow', 'text' ),
					array( 'articles.lead', 'Heading start', 'text' ),
					array( 'articles.accent', 'Heading highlight', 'text' ),
					array( 'articles.copy', 'Paragraph', 'textarea' ),
					array( 'articles.view', 'Button text', 'text' ),
				),
			),
			array(
				'id'          => 'enquiry',
				'short_label' => 'Sanctuary inquiries',
				'help'        => 'Enquiry form headings (no separate photo).',
				'images'      => array(),
				'fields'      => array(
					array( 'enquiry.kicker', 'Eyebrow', 'text' ),
					array( 'enquiry.lead', 'Heading start', 'text' ),
					array( 'enquiry.accent', 'Heading highlight', 'text' ),
					array( 'enquiry.copy', 'Paragraph', 'textarea' ),
					array( 'enquiry.submit', 'Submit button text', 'text' ),
					array( 'enquiry.chat', 'WhatsApp button text', 'text' ),
					array( 'enquiry.contactSubmit', 'Contact-page submit button text', 'text' ),
				),
			),
			array(
				'id'          => 'cta',
				'short_label' => 'Personalized Guidance',
				'help'        => 'Closing call-to-action block.',
				'images'      => array(
					array( 'cta_image_id', 'Background photo', 'Optional soft background behind the closing block. Leave empty to keep the gold glow only.' ),
				),
				'fields'      => array(
					array( 'cta.lead', 'Heading start', 'text' ),
					array( 'cta.accent', 'Heading highlight', 'text' ),
					array( 'cta.copy', 'Paragraph', 'textarea' ),
					array( 'cta.book', 'Primary button text', 'text', 'Example: Book your 1-on-1 consultation →' ),
					array( 'cta.pooja', 'Secondary button text', 'text', 'Example: Explore sacred pooja & homams' ),
					array( 'cta.whatsapp', 'WhatsApp button text', 'text', 'Example: WhatsApp' ),
				),
			),
			array(
				'id'          => 'footer',
				'short_label' => 'Footer',
				'help'        => 'Site-wide tagline and footer line.',
				'images'      => array(),
				'fields'      => array(
					array( 'site_tagline', 'Tagline', 'text' ),
					array( 'footer_text', 'Footer text', 'text' ),
					array( 'address', 'Address', 'textarea' ),
				),
			),
		);
	}

	public static function home_section_tab_label( $index, $block ) {
		$n     = (int) $index + 1;
		$label = isset( $block['short_label'] ) ? trim( (string) $block['short_label'] ) : '';
		if ( '' === $label ) {
			return (string) $n;
		}
		return $n . ' · ' . $label;
	}

	private static function editor_field( $locale, $key, $label, $type, $help = '' ) {
		$name  = 'ju_i18n[' . $locale . '][' . $key . ']';
		$id    = 'ju_i18n_' . $locale . '_' . sanitize_html_class( str_replace( '.', '_', $key ) );
		$value = self::value( $locale, $key );
		echo '<tr class="ju-i18n-home-row">';
		echo '<th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			echo '<textarea name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" class="large-text" rows="3">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input name="' . esc_attr( $name ) . '" id="' . esc_attr( $id ) . '" type="text" class="large-text" value="' . esc_attr( $value ) . '">';
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		if ( 'en' !== $locale ) {
			echo '<p class="description">English: ' . esc_html( self::value( 'en', $key ) ) . '</p>';
		}
		echo '</td></tr>';
	}

	public static function render_home_tabs() {
		$locales = self::locales();
		$blocks  = self::home_blocks();
		$settings = class_exists( 'JU_Settings' ) ? JU_Settings::get() : array();
		?>
		<input type="hidden" name="ju_i18n_mode" value="home">
		<h2>Homepage sections</h2>
		<p>1) Choose a <strong>language</strong>. 2) Choose a <strong>section tab</strong> (named like the gold eyebrow on the website). 3) Edit text and photos. 4) Click <strong>Save home page</strong>. English fills in when another language is left blank. Photos are shared for every language — edit them under English.</p>
		<nav class="nav-tab-wrapper ju-i18n-tabs" data-ju-tabs="home">
			<?php foreach ( $locales as $index => $locale ) : ?>
				<a href="#ju-home-lang-<?php echo esc_attr( $locale['id'] ); ?>" class="nav-tab<?php echo 0 === $index ? ' nav-tab-active' : ''; ?>" data-lang="<?php echo esc_attr( $locale['id'] ); ?>">
					<?php echo esc_html( $locale['native'] ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php foreach ( $locales as $index => $locale ) : ?>
			<div class="ju-i18n-panel" data-lang="<?php echo esc_attr( $locale['id'] ); ?>" <?php echo 0 === $index ? '' : 'hidden'; ?>>
				<nav class="nav-tab-wrapper ju-section-tabs" data-ju-section-tabs="<?php echo esc_attr( $locale['id'] ); ?>">
					<?php foreach ( $blocks as $b_index => $block ) : ?>
						<?php
						$section_id = isset( $block['id'] ) ? $block['id'] : ( 'section-' . $b_index );
						$tab_label  = self::home_section_tab_label( $b_index, $block );
						?>
						<a href="#ju-home-<?php echo esc_attr( $locale['id'] . '-' . $section_id ); ?>" class="nav-tab<?php echo 0 === $b_index ? ' nav-tab-active' : ''; ?>" data-section="<?php echo esc_attr( $section_id ); ?>">
							<?php echo esc_html( $tab_label ); ?>
						</a>
					<?php endforeach; ?>
				</nav>
				<?php foreach ( $blocks as $b_index => $block ) : ?>
					<?php
					$section_id = isset( $block['id'] ) ? $block['id'] : ( 'section-' . $b_index );
					$tab_label  = self::home_section_tab_label( $b_index, $block );
					?>
					<div class="ju-home-block ju-section-panel" data-section="<?php echo esc_attr( $section_id ); ?>" <?php echo 0 === $b_index ? '' : 'hidden'; ?>>
						<h3><?php echo esc_html( $tab_label ); ?></h3>
						<?php if ( ! empty( $block['help'] ) ) : ?>
							<p class="description"><?php echo esc_html( $block['help'] ); ?></p>
						<?php endif; ?>
						<?php if ( ! empty( $block['images'] ) ) : ?>
							<?php if ( 'en' === $locale['id'] ) : ?>
								<table class="form-table" role="presentation">
									<?php foreach ( $block['images'] as $image ) : ?>
										<?php
										$key  = $image[0];
										$val  = isset( $settings[ $key ] ) ? $settings[ $key ] : '0';
										$help = isset( $image[2] ) ? $image[2] : '';
										?>
										<tr>
											<th scope="row"><?php echo esc_html( $image[1] ); ?></th>
											<td><?php JU_Settings::render_media_field( $key, $val, $help ); ?></td>
										</tr>
									<?php endforeach; ?>
								</table>
							<?php else : ?>
								<p class="description ju-section-photo-note">Section photos are edited under the <strong>English</strong> language tab for this same section.</p>
							<?php endif; ?>
						<?php endif; ?>
						<table class="form-table" role="presentation">
							<?php foreach ( $block['fields'] as $field ) : ?>
								<?php self::editor_field( $locale['id'], $field[0], $field[1], $field[2], isset( $field[3] ) ? $field[3] : '' ); ?>
							<?php endforeach; ?>
						</table>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
		<?php
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$active  = isset( $_GET['lang'] ) ? self::normalize_locale( wp_unslash( $_GET['lang'] ) ) : 'en';
		$locales = self::locales();
		$groups  = self::catalog()['groups'];
		?>
		<div class="wrap ju-settings-wrap ju-i18n-wrap">
			<h1>Language content</h1>
			<p>Edit menu, banner, buttons, and footer text for each language. Leave a box blank to keep the built-in default. Photos, phone numbers, and WhatsApp stay on the <a href="<?php echo esc_url( admin_url( 'admin.php?page=ju-settings' ) ); ?>">Home page</a>. About, Contact, legal pages, poojas, products, astrologers, travel, temples, and articles each have their own language bar — open the item and switch English / Hindi / Tamil / Malayalam / Kannada / Telugu.</p>

			<?php if ( ! empty( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p>Language content saved.</p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper">
				<?php foreach ( $locales as $locale ) : ?>
					<a class="nav-tab<?php echo $active === $locale['id'] ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=ju-language&lang=' . $locale['id'] ) ); ?>">
						<?php echo esc_html( $locale['native'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=ju-language&lang=' . $active ) ); ?>">
				<input type="hidden" name="ju_i18n_save" value="1">
				<input type="hidden" name="ju_i18n_mode" value="full">
				<input type="hidden" name="ju_i18n_lang" value="<?php echo esc_attr( $active ); ?>">
				<?php wp_nonce_field( 'ju_save_i18n' ); ?>

				<details open>
					<summary>Homepage text</summary>
					<table class="form-table" role="presentation">
						<?php self::home_fields( $active ); ?>
					</table>
				</details>

				<?php foreach ( $groups as $group ) : ?>
					<details>
						<summary><?php echo esc_html( $group['label'] ); ?></summary>
						<table class="form-table" role="presentation">
							<?php foreach ( $group['keys'] as $key ) : ?>
								<?php
								$id    = 'ju_i18n_full_' . $active . '_' . sanitize_html_class( $key );
								$name  = 'ju_i18n[' . $active . '][' . $key . ']';
								$value = self::value( $active, $key );
								$en    = self::value( 'en', $key );
								$long  = strlen( $value ) > 90 || strlen( $en ) > 90;
								?>
								<tr>
									<th scope="row">
										<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $en ? $en : $key ); ?></label>
										<p class="description"><code><?php echo esc_html( $key ); ?></code></p>
									</th>
									<td>
										<?php if ( $long ) : ?>
											<textarea name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id ); ?>" class="large-text" rows="3"><?php echo esc_textarea( $value ); ?></textarea>
										<?php else : ?>
											<input name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id ); ?>" type="text" class="large-text" value="<?php echo esc_attr( $value ); ?>">
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</table>
					</details>
				<?php endforeach; ?>

				<?php submit_button( 'Save ' . $active . ' content' ); ?>
			</form>
		</div>
		<?php
	}
}
