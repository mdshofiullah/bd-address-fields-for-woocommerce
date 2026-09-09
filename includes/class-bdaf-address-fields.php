<?php
/**
 * District and thana address fields for the WooCommerce checkout.
 *
 * @package BD_Address_Fields
 * @since   1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers Bangladesh districts as WooCommerce states and renders the
 * dependent thana field.
 *
 * @since 1.0.0
 */
class BDAF_Address_Fields {

	/**
	 * Place data keyed by country code.
	 *
	 * @var array
	 */
	private $places = array();

	/**
	 * Allowed country codes for the store.
	 *
	 * @var array|null
	 */
	private $allowed_countries = null;

	/**
	 * Registers hooks.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_states', array( $this, 'register_states' ) );
		add_filter( 'woocommerce_billing_fields', array( $this, 'set_billing_field_type' ) );
		add_filter( 'woocommerce_shipping_fields', array( $this, 'set_shipping_field_type' ) );
		add_filter( 'woocommerce_form_field_city', array( $this, 'render_city_field' ), 10, 4 );
		add_filter( 'woocommerce_form_field_state', array( $this, 'relabel_district_prompt' ), 10, 2 );
		add_filter( 'woocommerce_default_address_fields', array( $this, 'adjust_address_fields' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		foreach ( array( 'billing_state', 'shipping_state', 'billing_city', 'shipping_city' ) as $input ) {
			add_filter( 'default_checkout_' . $input, array( $this, 'clear_prefilled_value' ), 10, 2 );
		}
	}

	/**
	 * Merges the district list into WooCommerce states.
	 *
	 * WooCommerce core already ships a Bangladesh district list using the same
	 * BD-xx codes. The names bundled here replace the core labels so corrected
	 * spellings are shown. Only labels change and the codes are untouched, so
	 * existing shipping zones and saved orders are unaffected.
	 *
	 * Return false from the bdaf_override_core_states filter to keep the core
	 * labels instead.
	 *
	 * @since 1.0.0
	 * @param array $states Registered states.
	 * @return array
	 */
	public function register_states( $states ) {
		global $bdaf_states;

		$override = (bool) apply_filters( 'bdaf_override_core_states', true );

		foreach ( $this->get_allowed_countries() as $code => $country ) {
			$file = $this->get_path() . 'states/' . strtolower( $code ) . '.php';

			if ( ! file_exists( $file ) ) {
				continue;
			}

			if ( isset( $states[ $code ] ) && ! $override ) {
				continue;
			}

			$bdaf_states = array();

			require $file;

			if ( empty( $bdaf_states[ $code ] ) ) {
				continue;
			}

			$states[ $code ] = isset( $states[ $code ] )
				? array_merge( $states[ $code ], $bdaf_states[ $code ] )
				: $bdaf_states[ $code ];
		}

		return $states;
	}

	/**
	 * Switches the billing city field to the custom dropdown type.
	 *
	 * @since 1.0.0
	 * @param array $fields Billing fields.
	 * @return array
	 */
	public function set_billing_field_type( $fields ) {
		if ( isset( $fields['billing_city'] ) ) {
			$fields['billing_city']['type'] = 'city';
		}

		if ( isset( $fields['billing_state'] ) ) {
			$fields['billing_state']['placeholder'] = $this->district_placeholder();
		}

		return $fields;
	}

	/**
	 * Switches the shipping city field to the custom dropdown type.
	 *
	 * @since 1.0.0
	 * @param array $fields Shipping fields.
	 * @return array
	 */
	public function set_shipping_field_type( $fields ) {
		if ( isset( $fields['shipping_city'] ) ) {
			$fields['shipping_city']['type'] = 'city';
		}

		if ( isset( $fields['shipping_state'] ) ) {
			$fields['shipping_state']['placeholder'] = $this->district_placeholder();
		}

		return $fields;
	}

	/**
	 * Keeps the district field directly above the thana field and gives both a
	 * prompt rather than an empty label.
	 *
	 * @since 1.0.0
	 * @param array $fields Default address fields.
	 * @return array
	 */
	public function adjust_address_fields( $fields ) {
		if ( isset( $fields['state'] ) ) {
			$fields['state']['priority']    = 48;
			$fields['state']['placeholder'] = $this->district_placeholder();
		}

		if ( isset( $fields['city'] ) ) {
			$fields['city']['priority']    = 49;
			$fields['city']['placeholder'] = $this->thana_prompt();
		}

		return $fields;
	}

	/**
	 * Clears a district or thana value that WooCommerce prefilled from the
	 * store base address or IP geolocation, so both dropdowns open on their
	 * prompt instead of a guessed area.
	 *
	 * A value the customer saved themselves is left alone, so returning
	 * customers keep their own address. Return false from the
	 * bdaf_clear_prefilled_address filter to keep WooCommerce's guess.
	 *
	 * @since 1.0.0
	 * @param string $value Prefilled value.
	 * @param string $input Field key, for example billing_state.
	 * @return string
	 */
	public function clear_prefilled_value( $value, $input ) {
		if ( '' === $value || ! apply_filters( 'bdaf_clear_prefilled_address', true, $input ) ) {
			return $value;
		}

		if ( is_user_logged_in() ) {
			$saved = get_user_meta( get_current_user_id(), $input, true );

			if ( ! empty( $saved ) ) {
				return $value;
			}
		}

		return '';
	}

	/**
	 * Replaces the generic empty option in the district dropdown with a
	 * clearer prompt. WooCommerce hardcodes that label, so it is swapped here
	 * rather than passed in through the field arguments.
	 *
	 * @since 1.0.0
	 * @param string $field Rendered field markup.
	 * @param string $key   Field key.
	 * @return string
	 */
	public function relabel_district_prompt( $field, $key ) {
		$targets = array( 'billing_state', 'shipping_state', 'calc_shipping_state' );

		if ( ! in_array( $key, $targets, true ) || false === strpos( $field, '<option value="">' ) ) {
			return $field;
		}

		$replacement = preg_replace(
			'#<option value="">.*?</option>#s',
			'<option value="">' . esc_html( $this->district_placeholder() ) . '</option>',
			$field,
			1
		);

		return is_string( $replacement ) ? $replacement : $field;
	}

	/**
	 * Prompt shown when no district has been chosen.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function district_placeholder() {
		return __( 'Please select district', 'bd-address-fields-for-woocommerce' );
	}

	/**
	 * Prompt shown in the thana field before a district is chosen.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function thana_prompt() {
		return __( 'Please select district first', 'bd-address-fields-for-woocommerce' );
	}

	/**
	 * Prompt shown in the thana field once a district is chosen.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function thana_placeholder() {
		return __( 'Please select thana', 'bd-address-fields-for-woocommerce' );
	}

	/**
	 * Renders the thana field as a dropdown when place data is available, and
	 * as a text input otherwise.
	 *
	 * @since 1.0.0
	 * @param string $field Generated markup, replaced here.
	 * @param string $key   Field key.
	 * @param array  $args  Field arguments.
	 * @param string $value Current value.
	 * @return string
	 */
	public function render_city_field( $field, $key, $args, $value ) {
		$is_billing = ( 'billing_city' === $key );
		$after      = empty( $args['clear'] ) ? '' : '<div class="clear"></div>';
		$required   = '';

		if ( ! empty( $args['required'] ) ) {
			$args['class'][] = 'validate-required';
			$required        = ' <abbr class="required" title="' . esc_attr__( 'required', 'bd-address-fields-for-woocommerce' ) . '">*</abbr>';
		}

		if ( ! empty( $args['validate'] ) ) {
			foreach ( $args['validate'] as $rule ) {
				$args['class'][] = 'validate-' . $rule;
			}
		}

		$attributes = array();

		if ( ! empty( $args['custom_attributes'] ) && is_array( $args['custom_attributes'] ) ) {
			foreach ( $args['custom_attributes'] as $name => $attribute_value ) {
				$attributes[] = esc_attr( $name ) . '="' . esc_attr( $attribute_value ) . '"';
			}
		}

		$attributes = implode( ' ', $attributes );

		$field = '<p class="form-row ' . esc_attr( implode( ' ', $args['class'] ) ) . '" id="' . esc_attr( $args['id'] ) . '_field">';

		if ( ! empty( $args['label'] ) ) {
			$field .= '<label for="' . esc_attr( $args['id'] ) . '" class="' . esc_attr( implode( ' ', $args['label_class'] ) ) . '">' . wp_kses_post( $args['label'] ) . $required . '</label>';
		}

		$country = WC()->checkout->get_value( $is_billing ? 'billing_country' : 'shipping_country' );

		/*
		 * The country value is not always resolved on the first render, which
		 * would otherwise fall through to a plain text input. Single country
		 * stores can safely assume their own country.
		 */
		if ( empty( $country ) ) {
			$allowed = $this->get_allowed_countries();

			if ( 1 === count( $allowed ) ) {
				$country = key( $allowed );
			}
		}

		$district = WC()->checkout->get_value( $is_billing ? 'billing_state' : 'shipping_state' );
		$places   = $this->get_places( $country );

		if ( ! is_array( $places ) ) {
			$field .= '<input type="text" class="input-text ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" value="' . esc_attr( $value ) . '" placeholder="' . esc_attr( $args['placeholder'] ) . '" name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" ' . $attributes . ' />';

			return $this->close_field( $field, $args, $after );
		}

		$options = ( $district && isset( $places[ $district ] ) ) ? (array) $places[ $district ] : array();
		$prompt  = empty( $options ) ? $this->thana_prompt() : $this->thana_placeholder();

		$field .= '<select name="' . esc_attr( $key ) . '" id="' . esc_attr( $args['id'] ) . '" class="city_select ' . esc_attr( implode( ' ', $args['input_class'] ) ) . '" ' . $attributes . ' data-placeholder="' . esc_attr( $prompt ) . '">';

		$field .= '<option value="">' . esc_html( $prompt ) . '</option>';

		foreach ( $options as $name ) {
			if ( is_array( $name ) ) {
				continue;
			}

			$field .= '<option value="' . esc_attr( $name ) . '"' . selected( $value, $name, false ) . '>' . esc_html( $name ) . '</option>';
		}

		$field .= '</select>';

		return $this->close_field( $field, $args, $after );
	}

	/**
	 * Appends the description and closing markup to a field.
	 *
	 * @since 1.0.0
	 * @param string $field Field markup so far.
	 * @param array  $args  Field arguments.
	 * @param string $after Trailing markup.
	 * @return string
	 */
	private function close_field( $field, $args, $after ) {
		if ( ! empty( $args['description'] ) ) {
			$field .= '<span class="description">' . esc_html( $args['description'] ) . '</span>';
		}

		return $field . '</p>' . $after;
	}

	/**
	 * Returns place data for one country, or for every allowed country.
	 *
	 * @since 1.0.0
	 * @param string|null $country_code Country code, or null for all.
	 * @return array|false
	 */
	public function get_places( $country_code = null ) {
		if ( empty( $this->places ) ) {
			$this->load_places();
		}

		if ( is_null( $country_code ) ) {
			return $this->places;
		}

		return isset( $this->places[ $country_code ] ) ? $this->places[ $country_code ] : false;
	}

	/**
	 * Loads place data files for the allowed countries.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function load_places() {
		global $bdaf_places;

		$bdaf_places = array();

		foreach ( $this->get_allowed_countries() as $code => $country ) {
			$file = $this->get_path() . 'places/' . strtolower( $code ) . '.php';

			if ( ! isset( $bdaf_places[ $code ] ) && file_exists( $file ) ) {
				require $file;
			}
		}

		$this->places = is_array( $bdaf_places ) ? $bdaf_places : array();
	}

	/**
	 * Returns the countries the store sells or ships to.
	 *
	 * @since 1.0.0
	 * @return array
	 */
	private function get_allowed_countries() {
		if ( is_null( $this->allowed_countries ) ) {
			$this->allowed_countries = array_merge(
				WC()->countries->get_allowed_countries(),
				WC()->countries->get_shipping_countries()
			);
		}

		return $this->allowed_countries;
	}

	/**
	 * Enqueues the cascading dropdown script where address fields appear.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! is_checkout() && ! is_wc_endpoint_url( 'edit-address' ) && ! $this->cart_has_calculator() ) {
			return;
		}

		$places = $this->get_places();

		if ( empty( $places ) ) {
			return;
		}

		$allowed = $this->get_allowed_countries();

		/*
		 * Stores selling to a single country commonly hide the country field.
		 * The script falls back to this value when it cannot read one.
		 */
		$default_country = ( 1 === count( $allowed ) ) ? key( $allowed ) : '';

		wp_enqueue_script(
			'bdaf-thana-select',
			plugins_url( 'assets/js/thana-select.js', BDAF_PLUGIN_FILE ),
			array( 'jquery', 'woocommerce' ),
			BDAF_VERSION,
			true
		);

		wp_localize_script(
			'bdaf-thana-select',
			'bdafParams',
			array(
				'places'          => $places,
				'defaultCountry'  => $default_country,
				'i18nSelectThana' => $this->thana_placeholder(),
				'i18nSelectFirst' => $this->thana_prompt(),
			)
		);
	}

	/**
	 * Whether the cart page is showing the shipping calculator.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private function cart_has_calculator() {
		return is_cart() && 'yes' === get_option( 'woocommerce_enable_shipping_calc' );
	}

	/**
	 * Returns the plugin directory path with a trailing slash.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private function get_path() {
		return plugin_dir_path( BDAF_PLUGIN_FILE );
	}
}
