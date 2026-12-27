<?php
/**
 * Location data, store customisations and language handling.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read access to districts and thanas.
 *
 * English names are the stored values everywhere. Bangla is display only, so
 * orders, exports and courier integrations always see one consistent spelling.
 *
 * @since 1.1.0
 */
class BDAF_Data {

	const COUNTRY = 'BD';

	/**
	 * Runtime cache.
	 *
	 * @var array
	 */
	private static $cache = array();

	/**
	 * Reads a bundled data file once.
	 *
	 * @since 1.1.0
	 * @param string $file File path relative to the plugin folder.
	 * @return array
	 */
	private static function file( $file ) {
		if ( ! isset( self::$cache[ $file ] ) ) {
			$data = require BDAF_PLUGIN_DIR . $file;

			self::$cache[ $file ] = is_array( $data ) ? $data : array();
		}

		return self::$cache[ $file ];
	}

	/**
	 * Clears the runtime cache after settings change.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public static function flush() {
		self::$cache = array();
	}

	/**
	 * Reads a yes/no option.
	 *
	 * @since 1.1.0
	 * @param string $name          Option name without the bdaf_ prefix.
	 * @param bool   $default_value Value when the option was never saved.
	 * @return bool
	 */
	public static function enabled( $name, $default_value ) {
		return 'yes' === get_option( 'bdaf_' . $name, $default_value ? 'yes' : 'no' );
	}

	/**
	 * All 64 districts: code => array( English, Bangla ).
	 *
	 * @since 1.1.0
	 * @return array
	 */
	public static function districts() {
		return self::file( 'states/bd.php' );
	}

	/**
	 * Store customisations saved on the Locations screen.
	 *
	 * @since 1.1.0
	 * @return array {
	 *     @type string[] $districts Disabled district codes.
	 *     @type array    $thanas    District code => disabled English names.
	 *     @type array    $custom    District code => ( English => Bangla ) additions.
	 * }
	 */
	public static function customisations() {
		$saved = get_option( 'bdaf_locations', array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array_merge(
			array(
				'districts' => array(),
				'thanas'    => array(),
				'custom'    => array(),
			),
			$saved
		);
	}

	/**
	 * Every thana including store additions, whether enabled or not.
	 *
	 * @since 1.1.0
	 * @return array District code => ( English => Bangla ).
	 */
	public static function all_thanas() {
		if ( isset( self::$cache['all'] ) ) {
			return self::$cache['all'];
		}

		$places = self::file( 'places/bd.php' );
		$custom = self::customisations();

		foreach ( $custom['custom'] as $code => $names ) {
			if ( isset( $places[ $code ] ) && is_array( $names ) ) {
				$places[ $code ] = $places[ $code ] + $names;

				ksort( $places[ $code ], SORT_NATURAL | SORT_FLAG_CASE );
			}
		}

		/**
		 * Filters the thana list.
		 *
		 * @since 1.1.0
		 * @param array $places District code => ( English => Bangla ).
		 */
		$places = apply_filters( 'bdaf_places', $places );

		self::$cache['all'] = is_array( $places ) ? $places : array();

		return self::$cache['all'];
	}

	/**
	 * Thanas customers can choose. Districts that are switched off, or that
	 * have no thana left, are absent.
	 *
	 * @since 1.1.0
	 * @return array District code => ( English => Bangla ).
	 */
	public static function thanas() {
		if ( isset( self::$cache['enabled'] ) ) {
			return self::$cache['enabled'];
		}

		$custom = self::customisations();
		$places = array_diff_key( self::all_thanas(), array_flip( $custom['districts'] ) );

		foreach ( $custom['thanas'] as $code => $names ) {
			if ( isset( $places[ $code ] ) ) {
				$places[ $code ] = array_diff_key( $places[ $code ], array_flip( (array) $names ) );
			}
		}

		self::$cache['enabled'] = array_filter( $places );

		return self::$cache['enabled'];
	}

	/**
	 * Thanas customers can choose, in alphabetical order of the shown language.
	 *
	 * @since 1.1.0
	 * @return array District code => ( English => Bangla ).
	 */
	public static function sorted_thanas() {
		$places = self::thanas();

		if ( 'bn' === self::language() ) {
			foreach ( $places as $code => $names ) {
				asort( $names );

				$places[ $code ] = $names;
			}
		}

		return $places;
	}

	/**
	 * Language used in the dropdowns: en, bn or both.
	 *
	 * @since 1.1.0
	 * @return string
	 */
	public static function language() {
		$language = get_option( 'bdaf_language', 'auto' );

		if ( ! in_array( $language, array( 'en', 'bn', 'both' ), true ) ) {
			$language = 0 === strpos( determine_locale(), 'bn' ) ? 'bn' : 'en';
		}

		/**
		 * Filters the dropdown language, for example to follow a language switcher.
		 *
		 * @since 1.1.0
		 * @param string $language en, bn or both.
		 */
		$filtered = apply_filters( 'bdaf_language', $language );

		return in_array( $filtered, array( 'en', 'bn', 'both' ), true ) ? $filtered : $language;
	}

	/**
	 * Builds a display label.
	 *
	 * @since 1.1.0
	 * @param string $english  English name.
	 * @param string $bangla   Bangla name.
	 * @param string $language en, bn or both.
	 * @return string
	 */
	public static function label( $english, $bangla, $language ) {
		if ( 'en' === $language || '' === (string) $bangla ) {
			return $english;
		}

		return 'bn' === $language ? $bangla : $english . ' (' . $bangla . ')';
	}

	/**
	 * Labels of the districts customers can choose.
	 *
	 * @since 1.1.0
	 * @return array Code => label.
	 */
	public static function district_labels() {
		$labels   = array();
		$language = self::language();

		foreach ( array_intersect_key( self::districts(), self::thanas() ) as $code => $names ) {
			$labels[ $code ] = self::label( $names[0], $names[1], $language );
		}

		if ( 'bn' === $language ) {
			asort( $labels );
		}

		return $labels;
	}

	/**
	 * Interface text in the dropdown language.
	 *
	 * The dropdown language can differ from the site language, so the Bangla
	 * text ships with the plugin.
	 *
	 * @since 1.1.0
	 * @param string $key Text key.
	 * @return string
	 */
	public static function text( $key ) {
		$custom = array(
			'district' => get_option( 'bdaf_district_label', '' ),
			'thana'    => get_option( 'bdaf_thana_label', '' ),
		);

		if ( ! empty( $custom[ $key ] ) ) {
			return $custom[ $key ];
		}

		$bangla = array(
			'district'        => 'জেলা',
			'thana'           => 'থানা / উপজেলা',
			'select_district' => 'জেলা নির্বাচন করুন',
			'select_first'    => 'প্রথমে জেলা নির্বাচন করুন',
			'select_thana'    => 'থানা নির্বাচন করুন',
		);

		if ( 'bn' === self::language() ) {
			return isset( $bangla[ $key ] ) ? $bangla[ $key ] : '';
		}

		switch ( $key ) {
			case 'district':
				return __( 'District', 'bd-address-fields-for-woocommerce' );
			case 'thana':
				return __( 'Thana / Upazila', 'bd-address-fields-for-woocommerce' );
			case 'select_district':
				return __( 'Please select district', 'bd-address-fields-for-woocommerce' );
			case 'select_first':
				return __( 'Please select district first', 'bd-address-fields-for-woocommerce' );
			case 'select_thana':
				return __( 'Please select thana', 'bd-address-fields-for-woocommerce' );
		}

		return '';
	}

	/**
	 * Reduces a name to a comparable form.
	 *
	 * @since 1.1.0
	 * @param string $name Name.
	 * @return string
	 */
	private static function normalise( $name ) {
		$name = html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' );
		$name = str_replace( array( "\xE2\x80\x99", "\xE2\x80\x98" ), "'", $name );
		// Bangla letters that have a composed and a decomposed form.
		$name = str_replace( array( "\xE0\xA7\x9C", "\xE0\xA7\x9D", "\xE0\xA7\x9F" ), array( "\xE0\xA6\xA1\xE0\xA6\xBC", "\xE0\xA6\xA2\xE0\xA6\xBC", "\xE0\xA6\xAF\xE0\xA6\xBC" ), $name );

		return strtolower( trim( preg_replace( '/\s+/', ' ', $name ) ) );
	}

	/**
	 * Resolves a typed, translated or outdated thana name to the current one.
	 *
	 * @since 1.1.0
	 * @param string $code  District code.
	 * @param string $value Thana as entered or saved.
	 * @return string Current English name, or an empty string when unknown.
	 */
	public static function canonical( $code, $value ) {
		$all = self::all_thanas();

		if ( '' === (string) $value || ! isset( $all[ $code ] ) ) {
			return '';
		}

		if ( isset( $all[ $code ][ $value ] ) ) {
			return $value;
		}

		$needle = self::normalise( $value );

		foreach ( $all[ $code ] as $english => $bangla ) {
			$forms = array( $english, $bangla, self::label( $english, $bangla, 'both' ) );

			if ( in_array( $needle, array_map( array( __CLASS__, 'normalise' ), $forms ), true ) ) {
				return (string) $english;
			}
		}

		$aliases = self::file( 'places/bd-aliases.php' );

		if ( isset( $aliases[ $code ] ) ) {
			foreach ( $aliases[ $code ] as $alias => $english ) {
				if ( self::normalise( $alias ) === $needle && isset( $all[ $code ][ $english ] ) ) {
					return $english;
				}
			}
		}

		return '';
	}

	/**
	 * Whether customers can choose this thana.
	 *
	 * @since 1.1.0
	 * @param string $code  District code.
	 * @param string $value Current English name.
	 * @return bool
	 */
	public static function is_available( $code, $value ) {
		$thanas = self::thanas();

		return isset( $thanas[ $code ][ $value ] );
	}

	/**
	 * Data handed to the checkout scripts.
	 *
	 * @since 1.1.0
	 * @return array
	 */
	public static function script_data() {
		$thanas = array();

		foreach ( self::sorted_thanas() as $code => $names ) {
			foreach ( $names as $english => $bangla ) {
				$thanas[ $code ][] = array( (string) $english, (string) $bangla );
			}
		}

		$aliases   = array_intersect_key( self::file( 'places/bd-aliases.php' ), $thanas );
		$countries = array_keys( WC()->countries->get_allowed_countries() + WC()->countries->get_shipping_countries() );

		return array(
			'country'        => self::COUNTRY,
			// Stores selling to one country often hide the country field.
			'defaultCountry' => 1 === count( $countries ) ? $countries[0] : '',
			'language'       => self::language(),
			'districts'      => array_intersect_key( self::districts(), $thanas ),
			'thanas'         => $thanas,
			'aliases'        => $aliases,
			'instantTotals'  => self::enabled( 'instant_totals', true ),
			'keepUnknown'    => is_user_logged_in() || ! self::enabled( 'validate_thana', true ),
			'i18n'           => array(
				'thana'          => self::text( 'thana' ),
				'selectDistrict' => self::text( 'select_district' ),
				'selectThana'    => self::text( 'select_thana' ),
				'selectFirst'    => self::text( 'select_first' ),
			),
		);
	}
}
