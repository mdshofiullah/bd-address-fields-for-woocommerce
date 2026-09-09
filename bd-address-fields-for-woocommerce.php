<?php
/**
 * Plugin Name:       BD Address Fields for WooCommerce
 * Plugin URI:        https://github.com/mdshofiullah
 * Description:       Replaces the WooCommerce checkout city field with a cascading Thana/Upazila dropdown for Bangladesh, linked to the District field. Includes all 64 districts and 620 thanas and upazilas, with metropolitan thanas for Dhaka, Chattogram, Khulna, Rajshahi, Sylhet, Gazipur, Narayanganj, Barishal and Rangpur.
 * Version:           1.0.0
 * Author:            MD. SHOFIULLAH
 * Author URI:        https://github.com/mdshofiullah
 * Text Domain:       bd-address-fields-for-woocommerce
 * Domain Path:       /languages
 * Requires at least: 6.5
 * Requires PHP:      7.2
 * Requires Plugins:  woocommerce
 * WC requires at least: 5.0
 * WC tested up to:   11.1
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package BD_Address_Fields
 *
 * BD Address Fields for WooCommerce is free software: you can redistribute it
 * and/or modify it under the terms of the GNU General Public License as
 * published by the Free Software Foundation, either version 2 of the License,
 * or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for
 * more details.
 *
 * Derived from the WC City Select plugin
 * (https://wordpress.org/plugins/wc-city-select/) and its Bangladesh
 * adaptation by Md Rasel Khan
 * (https://github.com/immdraselkhan/Thana-Upazila-Dropdown-for-Woocommerce-Bangladesh),
 * both distributed under the GNU General Public License v2 or later.
 */

defined( 'ABSPATH' ) || exit;

define( 'BDAF_VERSION', '1.0.0' );
define( 'BDAF_PLUGIN_FILE', __FILE__ );

/**
 * Declares support for the WooCommerce feature flags this plugin is
 * compatible with. Must run before WooCommerce initialises.
 *
 * @since 1.0.0
 * @return void
 */
function bdaf_declare_wc_feature_support() {
	if ( ! class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		return;
	}

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', BDAF_PLUGIN_FILE, true );
	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', BDAF_PLUGIN_FILE, true );
}
add_action( 'before_woocommerce_init', 'bdaf_declare_wc_feature_support' );

/**
 * Shows an admin notice when WooCommerce is unavailable.
 *
 * @since 1.0.0
 * @return void
 */
function bdaf_missing_wc_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'BD Address Fields for WooCommerce requires WooCommerce to be installed and active.', 'bd-address-fields-for-woocommerce' )
	);
}

/**
 * Boots the plugin once WooCommerce is available.
 *
 * @since 1.0.0
 * @return void
 */
function bdaf_init() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'bdaf_missing_wc_notice' );

		return;
	}

	require_once plugin_dir_path( BDAF_PLUGIN_FILE ) . 'includes/class-bdaf-address-fields.php';

	$GLOBALS['bdaf_address_fields'] = new BDAF_Address_Fields();
}
add_action( 'plugins_loaded', 'bdaf_init' );
