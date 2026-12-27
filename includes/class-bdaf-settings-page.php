<?php
/**
 * WooCommerce > Settings > BD Address.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab with a general section and a location manager.
 *
 * @since 1.1.0
 */
class BDAF_Settings_Page extends WC_Settings_Page {

	/**
	 * Sets up the tab.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		$this->id    = 'bdaf';
		$this->label = __( 'BD Address', 'bd-address-fields-for-woocommerce' );

		parent::__construct();
	}

	/**
	 * Section names.
	 *
	 * @since 1.1.0
	 * @return array
	 */
	protected function get_own_sections() {
		return array(
			''          => __( 'General', 'bd-address-fields-for-woocommerce' ),
			'locations' => __( 'Locations', 'bd-address-fields-for-woocommerce' ),
		);
	}

	/**
	 * General settings.
	 *
	 * @since 1.1.0
	 * @return array
	 */
	protected function get_settings_for_default_section() {
		return array(
			array(
				'title' => __( 'Language and labels', 'bd-address-fields-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'bdaf_language_options',
			),
			array(
				'title'    => __( 'Dropdown language', 'bd-address-fields-for-woocommerce' ),
				'desc'     => __( 'Customers can search in Bangla or English, whichever you show.', 'bd-address-fields-for-woocommerce' ),
				'id'       => 'bdaf_language',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'auto',
				'options'  => array(
					'auto' => __( 'Same as the site language', 'bd-address-fields-for-woocommerce' ),
					'en'   => __( 'English: Dhaka', 'bd-address-fields-for-woocommerce' ),
					'bn'   => __( 'Bangla: ঢাকা', 'bd-address-fields-for-woocommerce' ),
					'both' => __( 'Both: Dhaka (ঢাকা)', 'bd-address-fields-for-woocommerce' ),
				),
				'desc_tip' => false,
			),
			array(
				'title'    => __( 'Language in orders and emails', 'bd-address-fields-for-woocommerce' ),
				'desc'     => __( 'Changes how addresses are shown. They are always stored in English, so courier plugins and exports keep working.', 'bd-address-fields-for-woocommerce' ),
				'id'       => 'bdaf_address_language',
				'type'     => 'select',
				'class'    => 'wc-enhanced-select',
				'default'  => 'en',
				'options'  => array(
					'en'   => __( 'As stored', 'bd-address-fields-for-woocommerce' ),
					'bn'   => __( 'Bangla', 'bd-address-fields-for-woocommerce' ),
					'both' => __( 'English and Bangla', 'bd-address-fields-for-woocommerce' ),
				),
				'desc_tip' => false,
			),
			array(
				'title'       => __( 'District label', 'bd-address-fields-for-woocommerce' ),
				'id'          => 'bdaf_district_label',
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'District / জেলা', 'bd-address-fields-for-woocommerce' ),
			),
			array(
				'title'       => __( 'Thana label', 'bd-address-fields-for-woocommerce' ),
				'id'          => 'bdaf_thana_label',
				'type'        => 'text',
				'default'     => '',
				'placeholder' => __( 'Thana / Upazila', 'bd-address-fields-for-woocommerce' ),
				'desc'        => __( 'Leave a label empty to use the default for the chosen language.', 'bd-address-fields-for-woocommerce' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'bdaf_language_options',
			),
			array(
				'title' => __( 'Checkout form', 'bd-address-fields-for-woocommerce' ),
				'desc'  => __( 'These settings apply to Bangladeshi addresses. Other countries keep the standard WooCommerce form.', 'bd-address-fields-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'bdaf_form_options',
			),
			array(
				'title'   => __( 'Field order', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Classic checkout and My Account. The block checkout sets its own order.', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_field_order',
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => 'before',
				'options' => array(
					'before' => __( 'District and thana, then street address', 'bd-address-fields-for-woocommerce' ),
					'after'  => __( 'Street address, then district and thana', 'bd-address-fields-for-woocommerce' ),
				),
			),
			array(
				'title'   => __( 'Block checkout', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Show the thana dropdown in the Checkout block', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_block_checkout',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Postcode', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Hide the postcode field', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_hide_postcode',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'   => __( 'Preselected district', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Start with no district, instead of guessing from the shop address or visitor location', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_clear_default',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Delivery charge', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Update the total as soon as the customer picks a district or thana (classic checkout)', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_instant_totals',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'bdaf_form_options',
			),
			array(
				'title' => __( 'Order checks', 'bd-address-fields-for-woocommerce' ),
				'type'  => 'title',
				'id'    => 'bdaf_check_options',
			),
			array(
				'title'   => __( 'Thana', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Only accept orders with a thana from the list', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_validate_thana',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'title'   => __( 'Phone number', 'bd-address-fields-for-woocommerce' ),
				'desc'    => __( 'Only accept Bangladeshi mobile numbers (01XXXXXXXXX)', 'bd-address-fields-for-woocommerce' ),
				'id'      => 'bdaf_validate_phone',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'bdaf_check_options',
			),
		);
	}

	/**
	 * Prints the current section.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function output() {
		global $current_section;

		if ( 'locations' !== $current_section ) {
			parent::output();

			return;
		}

		?>
		<h2><?php esc_html_e( 'Locations', 'bd-address-fields-for-woocommerce' ); ?></h2>
		<p><?php esc_html_e( 'Choose where you deliver. Pick a district, then switch its thanas on or off, or add areas of your own.', 'bd-address-fields-for-woocommerce' ); ?></p>
		<div id="bdaf-locations"><noscript><?php esc_html_e( 'This screen needs JavaScript.', 'bd-address-fields-for-woocommerce' ); ?></noscript></div>
		<input type="hidden" name="bdaf_locations_json" id="bdaf_locations_json" value="" />
		<?php
	}

	/**
	 * Saves the current section.
	 *
	 * WooCommerce checks the nonce and the manage_woocommerce capability before
	 * this runs.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function save() {
		global $current_section;

		if ( 'locations' !== $current_section ) {
			parent::save();
			BDAF_Data::flush();

			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce checked by WC_Admin_Settings::save(). JSON is decoded here and every value is sanitised in sanitise_locations().
		$json = isset( $_POST['bdaf_locations_json'] ) ? wp_unslash( $_POST['bdaf_locations_json'] ) : '';
		$data = json_decode( (string) $json, true );

		// An empty field means the screen's script never ran. Keep what is saved.
		if ( is_array( $data ) ) {
			update_option( 'bdaf_locations', $this->sanitise_locations( $data ), false );

			BDAF_Data::flush();
			WC_Cache_Helper::get_transient_version( 'shipping', true );
		}
	}

	/**
	 * Keeps only known codes and names from submitted location data.
	 *
	 * @since 1.1.0
	 * @param array $data Decoded data.
	 * @return array
	 */
	private function sanitise_locations( $data ) {
		$districts = BDAF_Data::districts();
		$builtin   = require BDAF_PLUGIN_DIR . 'places/bd.php';
		$clean     = array(
			'districts' => array(),
			'thanas'    => array(),
			'custom'    => array(),
		);

		foreach ( $districts as $code => $names ) {
			if ( isset( $data['districts'] ) && in_array( $code, (array) $data['districts'], true ) ) {
				$clean['districts'][] = $code;
			}

			$known = $builtin[ $code ];

			if ( isset( $data['custom'][ $code ] ) && is_array( $data['custom'][ $code ] ) ) {
				foreach ( $data['custom'][ $code ] as $english => $bangla ) {
					$english = sanitize_text_field( (string) $english );
					$bangla  = is_string( $bangla ) ? sanitize_text_field( $bangla ) : '';

					if ( '' !== $english && ! isset( $known[ $english ] ) ) {
						$clean['custom'][ $code ][ $english ] = $bangla;
						$known[ $english ]                    = $bangla;
					}
				}
			}

			if ( isset( $data['thanas'][ $code ] ) && is_array( $data['thanas'][ $code ] ) ) {
				$off = array_values( array_intersect( array_map( 'strval', array_keys( $known ) ), array_filter( $data['thanas'][ $code ], 'is_string' ) ) );

				if ( $off ) {
					$clean['thanas'][ $code ] = $off;
				}
			}
		}

		return $clean;
	}
}
