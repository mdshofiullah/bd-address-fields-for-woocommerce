<?php
/**
 * District and thana fields on the classic checkout, My Account and cart.
 *
 * @package BD_Address_Fields
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adapts WooCommerce's address fields for Bangladesh. Other countries keep
 * WooCommerce's own labels, order and values.
 *
 * @since 1.0.0
 */
class BDAF_Address_Fields {

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_states', array( $this, 'correct_state_names' ) );
		add_filter( 'woocommerce_get_country_locale', array( $this, 'adjust_locale' ) );
		add_filter( 'woocommerce_billing_fields', array( $this, 'billing_fields' ), 20, 2 );
		add_filter( 'woocommerce_shipping_fields', array( $this, 'shipping_fields' ), 20, 2 );
		add_filter( 'woocommerce_form_field_state', array( $this, 'localise_state_options' ), 10, 4 );
		add_filter( 'woocommerce_get_script_data', array( $this, 'localise_script_states' ), 10, 2 );
		add_filter( 'woocommerce_customer_default_location_array', array( $this, 'clear_default_district' ) );
		add_filter( 'woocommerce_formatted_address_replacements', array( $this, 'localise_formatted_address' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Corrects five English district names in WooCommerce core.
	 *
	 * Only the exact core spelling is replaced, so names translated by a
	 * language pack stay translated. Codes never change, so shipping zones and
	 * saved orders are unaffected.
	 *
	 * @since 1.1.0
	 * @param array $states Registered states.
	 * @return array
	 */
	public function correct_state_names( $states ) {
		if ( empty( $states['BD'] ) || ! apply_filters( 'bdaf_override_core_states', true ) ) {
			return $states;
		}

		$core = array(
			'BD-15' => 'Faridpur ',
			'BD-25' => 'Jhalokati',
			'BD-33' => 'Manikganj ',
			'BD-41' => 'Netrakona',
			'BD-45' => 'Nawabganj',
		);

		$districts = BDAF_Data::districts();

		foreach ( $core as $code => $name ) {
			if ( isset( $states['BD'][ $code ] ) && $states['BD'][ $code ] === $name ) {
				$states['BD'][ $code ] = $districts[ $code ][0];
			}
		}

		return $states;
	}

	/**
	 * Sets labels, order and postcode visibility for Bangladesh only. The block
	 * checkout reads the same locale.
	 *
	 * @since 1.1.0
	 * @param array $locale Locale rules by country.
	 * @return array
	 */
	public function adjust_locale( $locale ) {
		$rules = array(
			'state' => array(
				'label'       => BDAF_Data::text( 'district' ),
				'placeholder' => BDAF_Data::text( 'select_district' ),
			),
			'city'  => array(
				'label' => BDAF_Data::text( 'thana' ),
			),
		);

		if ( 'after' === get_option( 'bdaf_field_order', 'before' ) ) {
			// WooCommerce puts the street address at 50 and 60.
			$rules['state']['priority'] = 68;
			$rules['city']['priority']  = 70;
		} else {
			$rules['state']['priority'] = 46;
			$rules['city']['priority']  = 48;
		}

		if ( BDAF_Data::enabled( 'hide_postcode', false ) ) {
			$rules['postcode'] = array(
				'required' => false,
				'hidden'   => true,
			);
		}

		$locale['BD'] = array_replace_recursive( isset( $locale['BD'] ) ? $locale['BD'] : array(), $rules );

		return $locale;
	}

	/**
	 * Turns the billing city into a dropdown.
	 *
	 * @since 1.1.0
	 * @param array  $fields  Billing fields.
	 * @param string $country Country the fields are for.
	 * @return array
	 */
	public function billing_fields( $fields, $country = '' ) {
		return $this->city_dropdown( $fields, 'billing', $country );
	}

	/**
	 * Turns the shipping city into a dropdown.
	 *
	 * @since 1.1.0
	 * @param array  $fields  Shipping fields.
	 * @param string $country Country the fields are for.
	 * @return array
	 */
	public function shipping_fields( $fields, $country = '' ) {
		return $this->city_dropdown( $fields, 'shipping', $country );
	}

	/**
	 * Renders the thana list on the server so the form works before scripts run.
	 *
	 * @since 1.1.0
	 * @param array  $fields  Address fields.
	 * @param string $type    billing or shipping.
	 * @param string $country Country the fields are for.
	 * @return array
	 */
	private function city_dropdown( $fields, $type, $country ) {
		$key = $type . '_city';

		if ( 'BD' !== $country || ! isset( $fields[ $key ] ) || ! did_action( 'wp' ) || ! WC()->customer ) {
			return $fields;
		}

		if ( ! is_checkout() && ! is_account_page() ) {
			return $fields;
		}

		$district = $this->field_value( $type . '_state' );
		$saved    = $this->field_value( $key );
		$thanas   = BDAF_Data::sorted_thanas();
		$language = BDAF_Data::language();
		$options  = array();

		if ( isset( $thanas[ $district ] ) ) {
			foreach ( $thanas[ $district ] as $english => $bangla ) {
				$options[ $english ] = BDAF_Data::label( $english, $bangla, $language );
			}
		}

		$fields[ $key ]['type']    = 'select';
		$fields[ $key ]['options'] = array( '' => BDAF_Data::text( $options ? 'select_thana' : 'select_first' ) ) + $options;

		$fields[ $key ]['input_class'][] = 'bdaf-thana';

		/*
		 * A thana saved before this plugin, or under an older spelling. The
		 * script maps it to the current name, or keeps it as an extra choice.
		 */
		if ( '' !== $saved && ! isset( $options[ $saved ] ) ) {
			$fields[ $key ]['custom_attributes']['data-bdaf-saved'] = $saved;
			$fields[ $key ]['options'][ $saved ]                    = $saved;
		}

		return $fields;
	}

	/**
	 * Reads the value WooCommerce is about to show in a field.
	 *
	 * My Account shows the saved address, while the checkout shows the session,
	 * and the two can differ.
	 *
	 * @since 1.1.0
	 * @param string $key Field key.
	 * @return string
	 */
	private function field_value( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Redisplays a form WooCommerce handles.
		if ( is_checkout() || ! empty( $_POST[ $key ] ) ) {
			return (string) WC()->checkout()->get_value( $key );
		}

		return (string) get_user_meta( get_current_user_id(), $key, true );
	}

	/**
	 * Shows the chosen language and enabled districts in the district dropdown.
	 *
	 * @since 1.1.0
	 * @param string $field Field markup.
	 * @param string $key   Field key.
	 * @param array  $args  Field arguments.
	 * @param string $value Current value.
	 * @return string
	 */
	public function localise_state_options( $field, $key, $args = array(), $value = '' ) {
		if ( false === strpos( $field, 'value="BD-' ) ) {
			return $field;
		}

		$options = '<option value="">' . esc_html( BDAF_Data::text( 'select_district' ) ) . '</option>';

		foreach ( BDAF_Data::district_labels() as $code => $label ) {
			$options .= '<option value="' . esc_attr( $code ) . '"' . selected( $value, $code, false ) . '>' . esc_html( $label ) . '</option>';
		}

		$result = preg_replace_callback(
			'#(<select[^>]*>).*(</select>)#s',
			static function ( $parts ) use ( $options ) {
				return $parts[1] . $options . $parts[2];
			},
			$field,
			1
		);

		return is_string( $result ) ? $result : $field;
	}

	/**
	 * Gives WooCommerce's country script the same district list.
	 *
	 * @since 1.1.0
	 * @param array|false $params Script parameters.
	 * @param string      $handle Script handle.
	 * @return array|false
	 */
	public function localise_script_states( $params, $handle ) {
		if ( 'wc-country-select' !== $handle || is_admin() || empty( $params['countries'] ) ) {
			return $params;
		}

		$countries = json_decode( $params['countries'], true );

		if ( ! empty( $countries['BD'] ) ) {
			$countries['BD']     = BDAF_Data::district_labels();
			$params['countries'] = wp_json_encode( $countries, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES );
		}

		return $params;
	}

	/**
	 * Stops WooCommerce from guessing the customer's district.
	 *
	 * The guess comes from the shop address or IP location. Clearing it at the
	 * source, before a customer session exists, means a district the customer
	 * picks is never lost.
	 *
	 * @since 1.1.0
	 * @param array $location Country and state.
	 * @return array
	 */
	public function clear_default_district( $location ) {
		if ( ! isset( $location['country'] ) || 'BD' !== $location['country'] || ! BDAF_Data::enabled( 'clear_default', true ) ) {
			return $location;
		}

		if ( apply_filters( 'bdaf_clear_prefilled_address', true, 'billing_state' ) ) {
			$location['state'] = '';
		}

		return $location;
	}

	/**
	 * Shows Bangla names in formatted addresses when the store asks for them.
	 * The stored address stays in English.
	 *
	 * @since 1.1.0
	 * @param array $replacements Address placeholders.
	 * @param array $args         Address parts.
	 * @return array
	 */
	public function localise_formatted_address( $replacements, $args ) {
		$language = get_option( 'bdaf_address_language', 'en' );

		if ( ! in_array( $language, array( 'bn', 'both' ), true ) || empty( $args['country'] ) || 'BD' !== $args['country'] || empty( $args['state'] ) ) {
			return $replacements;
		}

		$code      = $args['state'];
		$districts = BDAF_Data::districts();

		if ( ! isset( $districts[ $code ] ) ) {
			return $replacements;
		}

		$label = BDAF_Data::label( $districts[ $code ][0], $districts[ $code ][1], $language );

		$replacements['{state}']       = $label;
		$replacements['{state_upper}'] = $label;

		$thana = BDAF_Data::canonical( $code, isset( $args['city'] ) ? $args['city'] : '' );

		if ( '' !== $thana ) {
			$all   = BDAF_Data::all_thanas();
			$label = BDAF_Data::label( $thana, $all[ $code ][ $thana ], $language );

			$replacements['{city}']       = $label;
			$replacements['{city_upper}'] = $label;
		}

		return $replacements;
	}

	/**
	 * Enqueues the dropdown script on pages with classic address forms.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_assets() {
		$is_checkout = is_checkout() && ! is_order_received_page() && ! is_checkout_pay_page() && ! has_block( 'woocommerce/checkout' );
		$is_cart     = is_cart() && 'yes' === get_option( 'woocommerce_enable_shipping_calc' ) && ! has_block( 'woocommerce/cart' );

		if ( ! $is_checkout && ! $is_cart && ! is_wc_endpoint_url( 'edit-address' ) ) {
			return;
		}

		wp_register_script(
			'bdaf-core',
			plugins_url( 'assets/js/core.js', BDAF_PLUGIN_FILE ),
			array(),
			BDAF_VERSION,
			true
		);

		wp_enqueue_script(
			'bdaf-thana-select',
			plugins_url( 'assets/js/thana-select.js', BDAF_PLUGIN_FILE ),
			array( 'jquery', 'woocommerce', 'bdaf-core' ),
			BDAF_VERSION,
			true
		);

		wp_localize_script( 'bdaf-thana-select', 'bdafParams', array( 'data' => BDAF_Data::script_data() ) );
	}
}
