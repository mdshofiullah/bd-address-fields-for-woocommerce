<?php
/**
 * Uninstall handler. Removes the plugin's settings. Order and customer
 * addresses belong to WooCommerce and are left alone.
 *
 * @package BD_Address_Fields
 * @since   1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$bdaf_options = array(
	'bdaf_language',
	'bdaf_address_language',
	'bdaf_district_label',
	'bdaf_thana_label',
	'bdaf_field_order',
	'bdaf_hide_postcode',
	'bdaf_clear_default',
	'bdaf_instant_totals',
	'bdaf_block_checkout',
	'bdaf_validate_thana',
	'bdaf_validate_phone',
	'bdaf_locations',
);

foreach ( $bdaf_options as $bdaf_option ) {
	delete_option( $bdaf_option );
}
