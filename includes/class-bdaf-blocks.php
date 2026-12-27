<?php
/**
 * Cart and Checkout block support.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the thana dropdown for the block cart and checkout.
 *
 * @since 1.1.0
 */
class BDAF_Blocks {

	/**
	 * Registers hooks.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		add_action( 'woocommerce_blocks_enqueue_checkout_block_scripts_after', array( $this, 'enqueue' ) );
		add_action( 'woocommerce_blocks_enqueue_cart_block_scripts_after', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues the block script.
	 *
	 * @since 1.1.0
	 * @return void
	 */
	public function enqueue() {
		if ( is_admin() || ! BDAF_Data::enabled( 'block_checkout', true ) || wp_script_is( 'bdaf-block-checkout', 'enqueued' ) ) {
			return;
		}

		$labels = wp_json_encode( BDAF_Data::district_labels(), JSON_HEX_TAG );

		// The blocks read their district list from these shared settings.
		wp_add_inline_script(
			'wc-settings',
			'(function(){var s=window.wc&&window.wc.wcSettings,c=s&&s.getSetting("countryData",{});if(c&&c.BD){c.BD.states=' . $labels . ';}}());',
			'after'
		);

		wp_enqueue_style(
			'bdaf-block-checkout',
			plugins_url( 'assets/css/block-checkout.css', BDAF_PLUGIN_FILE ),
			array(),
			BDAF_VERSION
		);

		wp_register_script(
			'bdaf-core',
			plugins_url( 'assets/js/core.js', BDAF_PLUGIN_FILE ),
			array(),
			BDAF_VERSION,
			true
		);

		wp_enqueue_script(
			'bdaf-block-checkout',
			plugins_url( 'assets/js/block-checkout.js', BDAF_PLUGIN_FILE ),
			array( 'wp-data', 'wc-settings', 'bdaf-core' ),
			BDAF_VERSION,
			true
		);

		wp_localize_script( 'bdaf-block-checkout', 'bdafBlockParams', array( 'data' => BDAF_Data::script_data() ) );
	}
}
