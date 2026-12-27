<?php
/**
 * Delivery charge by district or thana.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shipping method with one default charge and different charges per area.
 *
 * @since 1.1.0
 */
class BDAF_Area_Rate extends WC_Shipping_Method {

	/**
	 * Default charge.
	 *
	 * @var string
	 */
	public $cost = '';

	/**
	 * Sets up the method.
	 *
	 * @since 1.1.0
	 * @param int $instance_id Zone instance ID.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'bdaf_area_rate';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'BD area rate', 'bd-address-fields-for-woocommerce' );
		$this->method_description = __( 'One delivery charge for the zone, with different charges for the districts or thanas you list.', 'bd-address-fields-for-woocommerce' );
		$this->supports           = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );

		$this->instance_form_fields = array(
			'title'      => array(
				'title'   => __( 'Name', 'bd-address-fields-for-woocommerce' ),
				'type'    => 'text',
				'default' => __( 'Home delivery', 'bd-address-fields-for-woocommerce' ),
			),
			'tax_status' => array(
				'title'   => __( 'Tax status', 'bd-address-fields-for-woocommerce' ),
				'type'    => 'select',
				'default' => 'none',
				'options' => array(
					'none'    => __( 'None', 'bd-address-fields-for-woocommerce' ),
					'taxable' => __( 'Taxable', 'bd-address-fields-for-woocommerce' ),
				),
			),
			'cost'       => array(
				'title'             => __( 'Default charge', 'bd-address-fields-for-woocommerce' ),
				'type'              => 'text',
				'class'             => 'wc-shipping-modal-price',
				'default'           => '120',
				'sanitize_callback' => array( $this, 'sanitize_amount' ),
			),
			'area_costs' => array(
				'title'             => __( 'Charges for specific areas', 'bd-address-fields-for-woocommerce' ),
				'type'              => 'textarea',
				'css'               => 'min-height:140px',
				'default'           => '',
				'placeholder'       => "Dhaka = 60\nDhaka > Savar = 100",
				'description'       => __( 'One area per line, for example "Dhaka = 60" or "Dhaka > Savar = 100". A thana charge wins over its district charge.', 'bd-address-fields-for-woocommerce' ),
				'sanitize_callback' => array( $this, 'sanitize_area_costs' ),
			),
			'free_over'  => array(
				'title'             => __( 'Free delivery from', 'bd-address-fields-for-woocommerce' ),
				'type'              => 'text',
				'class'             => 'wc-shipping-modal-price',
				'default'           => '',
				'description'       => __( 'Order amount after discounts. Leave empty to always charge.', 'bd-address-fields-for-woocommerce' ),
				'sanitize_callback' => array( $this, 'sanitize_amount' ),
			),
		);

		$this->title      = $this->get_option( 'title' );
		$this->tax_status = $this->get_option( 'tax_status' );
		$this->cost       = $this->get_option( 'cost' );

		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	/**
	 * Validates an amount.
	 *
	 * @since 1.1.0
	 * @throws Exception When the amount is not a number.
	 * @param string $value Entered amount.
	 * @return string
	 */
	public function sanitize_amount( $value ) {
		$value = trim( wp_unslash( (string) $value ) );

		if ( '' === $value ) {
			return '';
		}

		$amount = wc_format_decimal( $value );

		if ( ! is_numeric( $amount ) || $amount < 0 ) {
			throw new Exception( esc_html__( 'Please enter the charge as a number.', 'bd-address-fields-for-woocommerce' ) );
		}

		return $amount;
	}

	/**
	 * Finds a district by its English name, Bangla name or code.
	 *
	 * @since 1.1.0
	 * @param string $name Name.
	 * @return string District code, or an empty string.
	 */
	private static function district_code( $name ) {
		foreach ( BDAF_Data::districts() as $code => $names ) {
			if ( 0 === strcasecmp( $name, $names[0] ) || $name === $names[1] || 0 === strcasecmp( $name, $code ) ) {
				return $code;
			}
		}

		return '';
	}

	/**
	 * Reads one "District > Thana = charge" line.
	 *
	 * @since 1.1.0
	 * @param string $line Line of text.
	 * @return array|false District code, thana (may be empty) and charge.
	 */
	private static function parse_line( $line ) {
		if ( ! preg_match( '/^([^=>]+?)(?:\s*>\s*([^=>]+?))?\s*=\s*(\d+(?:\.\d+)?)$/u', trim( $line ), $match ) ) {
			return false;
		}

		$code  = self::district_code( trim( $match[1] ) );
		$thana = '';

		if ( '' === $code ) {
			return false;
		}

		if ( '' !== trim( $match[2] ) ) {
			$thana = BDAF_Data::canonical( $code, trim( $match[2] ) );

			if ( '' === $thana ) {
				return false;
			}
		}

		return array( $code, $thana, $match[3] );
	}

	/**
	 * Validates the area list and rewrites it with current names.
	 *
	 * @since 1.1.0
	 * @throws Exception When a line cannot be read.
	 * @param string $value Entered text.
	 * @return string
	 */
	public function sanitize_area_costs( $value ) {
		$lines     = array();
		$districts = BDAF_Data::districts();
		$value     = html_entity_decode( wp_unslash( (string) $value ), ENT_QUOTES, 'UTF-8' );

		foreach ( preg_split( '/\R/', $value ) as $number => $line ) {
			$line = trim( $line );

			if ( '' === $line ) {
				continue;
			}

			$rule = self::parse_line( $line );

			if ( ! $rule ) {
				throw new Exception(
					esc_html(
						sprintf(
							/* translators: %d: line number. */
							__( 'Line %d of the area charges was not understood. Check the spelling and follow the example under the box.', 'bd-address-fields-for-woocommerce' ),
							$number + 1
						)
					)
				);
			}

			$lines[] = $districts[ $rule[0] ][0] . ( '' !== $rule[1] ? ' > ' . $rule[1] : '' ) . ' = ' . $rule[2];
		}

		return implode( "\n", $lines );
	}

	/**
	 * Charge for a destination.
	 *
	 * @since 1.1.0
	 * @param array $destination Package destination.
	 * @return string
	 */
	private function charge_for( $destination ) {
		$charge = $this->cost;

		if ( empty( $destination['country'] ) || 'BD' !== $destination['country'] || empty( $destination['state'] ) ) {
			return $charge;
		}

		$thana  = BDAF_Data::canonical( $destination['state'], isset( $destination['city'] ) ? $destination['city'] : '' );
		$stored = html_entity_decode( (string) $this->get_option( 'area_costs' ), ENT_QUOTES, 'UTF-8' );

		foreach ( preg_split( '/\R/', $stored ) as $line ) {
			$rule = self::parse_line( $line );

			if ( ! $rule || $rule[0] !== $destination['state'] ) {
				continue;
			}

			if ( '' === $rule[1] ) {
				$charge = $rule[2];
			} elseif ( $rule[1] === $thana ) {
				return $rule[2];
			}
		}

		return $charge;
	}

	/**
	 * Adds the rate.
	 *
	 * @since 1.1.0
	 * @param array $package Shipping package.
	 * @return void
	 */
	public function calculate_shipping( $package = array() ) {
		$charge    = $this->charge_for( isset( $package['destination'] ) ? $package['destination'] : array() );
		$free_over = $this->get_option( 'free_over' );

		if ( '' !== $free_over && isset( $package['contents_cost'] ) && $package['contents_cost'] >= (float) $free_over ) {
			$charge = 0;
		}

		if ( '' === $charge ) {
			return;
		}

		$this->add_rate(
			array(
				'id'      => $this->get_rate_id(),
				'label'   => $this->title,
				'cost'    => $charge,
				'package' => $package,
			)
		);
	}
}
