<?php
/**
 * Admin screens: settings tab, order list filter and address suggestions.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin integration.
 *
 * @since 1.1.0
 */
class BDAF_Admin {

	/**
	 * Registers hooks.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Order list: High-Performance Order Storage, then the older post list.
		add_action( 'woocommerce_order_list_table_restrict_manage_orders', array( $this, 'render_district_filter' ) );
		add_action( 'restrict_manage_posts', array( $this, 'render_district_filter' ) );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( $this, 'filter_orders' ) );
		add_filter( 'request', array( $this, 'filter_legacy_orders' ) );
	}

	/**
	 * Adds the BD Address tab to WooCommerce settings.
	 *
	 * @since 1.1.0
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public function add_settings_page( $pages ) {
		require_once BDAF_PLUGIN_DIR . 'includes/class-bdaf-settings-page.php';

		$pages[] = new BDAF_Settings_Page();

		return $pages;
	}

	/**
	 * Whether the current screen edits an order or a customer.
	 *
	 * @since 1.1.0
	 * @return bool
	 */
	private function is_address_screen() {
		$screen = get_current_screen();

		if ( ! $screen ) {
			return false;
		}

		$screens = array( 'shop_order', 'profile', 'user-edit' );

		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}

		return in_array( $screen->id, $screens, true );
	}

	/**
	 * Enqueues admin assets where they are used.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function enqueue_assets() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Only decides which assets load.
		$page    = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab     = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		$section = isset( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( 'wc-settings' === $page && 'bdaf' === $tab && 'locations' === $section ) {
			$this->enqueue_locations();
		}

		if ( ! $this->is_address_screen() ) {
			return;
		}

		wp_enqueue_script(
			'bdaf-admin-address',
			plugins_url( 'assets/js/admin-address.js', BDAF_PLUGIN_FILE ),
			array( 'jquery' ),
			BDAF_VERSION,
			true
		);

		wp_localize_script( 'bdaf-admin-address', 'bdafAdminAddress', array( 'thanas' => BDAF_Data::all_thanas() ) );
	}

	/**
	 * Enqueues the Locations screen.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	private function enqueue_locations() {
		wp_enqueue_style(
			'bdaf-admin',
			plugins_url( 'assets/css/admin.css', BDAF_PLUGIN_FILE ),
			array(),
			BDAF_VERSION
		);

		wp_enqueue_script(
			'bdaf-admin-locations',
			plugins_url( 'assets/js/admin-locations.js', BDAF_PLUGIN_FILE ),
			array(),
			BDAF_VERSION,
			true
		);

		wp_localize_script(
			'bdaf-admin-locations',
			'bdafLocations',
			array(
				'districts' => BDAF_Data::districts(),
				'thanas'    => BDAF_Data::all_thanas(),
				'saved'     => array_map(
					static function ( $value ) {
						return (object) $value;
					},
					BDAF_Data::customisations()
				),
				'i18n'      => array(
					/* translators: 1: number switched on, 2: total. */
					'count'   => __( '%1$s of %2$s on', 'bd-address-fields-for-woocommerce' ),
					'deliver' => __( 'Deliver to this district', 'bd-address-fields-for-woocommerce' ),
					'all'     => __( 'Turn all on', 'bd-address-fields-for-woocommerce' ),
					'none'    => __( 'Turn all off', 'bd-address-fields-for-woocommerce' ),
					'added'   => __( 'Added by you', 'bd-address-fields-for-woocommerce' ),
					'remove'  => __( 'Remove', 'bd-address-fields-for-woocommerce' ),
					'english' => __( 'Name in English', 'bd-address-fields-for-woocommerce' ),
					'bangla'  => __( 'Name in Bangla (optional)', 'bd-address-fields-for-woocommerce' ),
					'add'     => __( 'Add area', 'bd-address-fields-for-woocommerce' ),
					'exists'  => __( 'That name is already in this district.', 'bd-address-fields-for-woocommerce' ),
					'search'  => __( 'Search districts', 'bd-address-fields-for-woocommerce' ),
					'empty'   => __( 'No district matches your search.', 'bd-address-fields-for-woocommerce' ),
				),
			)
		);
	}

	/**
	 * District chosen in the order list filter.
	 *
	 * @since 1.1.0
	 * @return string District code, or an empty string.
	 */
	private function chosen_district() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
		$code      = isset( $_GET['bdaf_district'] ) ? sanitize_text_field( wp_unslash( $_GET['bdaf_district'] ) ) : '';
		$districts = BDAF_Data::districts();

		return isset( $districts[ $code ] ) ? $code : '';
	}

	/**
	 * Prints the district filter above the order list.
	 *
	 * @since 1.1.0
	 * @param string $order_type Order or post type.
	 * @return void
	 */
	public function render_district_filter( $order_type = '' ) {
		if ( 'shop_order' !== $order_type ) {
			return;
		}

		$chosen = $this->chosen_district();

		echo '<label class="screen-reader-text" for="bdaf_district">' . esc_html__( 'Filter by district', 'bd-address-fields-for-woocommerce' ) . '</label>';
		echo '<select name="bdaf_district" id="bdaf_district"><option value="">' . esc_html__( 'All districts', 'bd-address-fields-for-woocommerce' ) . '</option>';

		foreach ( BDAF_Data::districts() as $code => $names ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $code ), selected( $chosen, $code, false ), esc_html( $names[0] ) );
		}

		echo '</select>';
	}

	/**
	 * Query matching orders billed or shipped to a district.
	 *
	 * @since 1.1.0
	 * @param string $code   District code.
	 * @param string $prefix Key prefix: empty for order fields, _ for post meta.
	 * @return array
	 */
	private function district_query( $code, $prefix ) {
		return array(
			'relation' => 'OR',
			array(
				( $prefix ? 'key' : 'field' ) => $prefix . 'billing_state',
				'value' => $code,
			),
			array(
				( $prefix ? 'key' : 'field' ) => $prefix . 'shipping_state',
				'value' => $code,
			),
		);
	}

	/**
	 * Applies the filter to the order list.
	 *
	 * @since 1.1.0
	 * @param array $args Order query arguments.
	 * @return array
	 */
	public function filter_orders( $args ) {
		$code = $this->chosen_district();

		if ( '' !== $code ) {
			$args['field_query'] = isset( $args['field_query'] )
				? array( 'relation' => 'AND', $args['field_query'], $this->district_query( $code, '' ) )
				: $this->district_query( $code, '' );
		}

		return $args;
	}

	/**
	 * Applies the filter to the older, post-based order list.
	 *
	 * @since 1.1.0
	 * @param array $vars Query variables.
	 * @return array
	 */
	public function filter_legacy_orders( $vars ) {
		global $typenow;

		$code = 'shop_order' === $typenow ? $this->chosen_district() : '';

		if ( '' !== $code ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Address data is post meta in this storage mode.
			$vars['meta_query'] = isset( $vars['meta_query'] )
				? array( 'relation' => 'AND', $vars['meta_query'], $this->district_query( $code, '_' ) )
				: $this->district_query( $code, '_' );
		}

		return $vars;
	}
}
