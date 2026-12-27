<?php
/**
 * Server-side checks for the thana and phone number.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks addresses posted by the classic checkout, block checkout and
 * My Account, and stores the current English thana name.
 *
 * @since 1.1.0
 */
class BDAF_Validation {

	/**
	 * Registers hooks.
	 *
	 * @since 1.1.0
	 */
	public function __construct() {
		add_filter( 'woocommerce_checkout_posted_data', array( $this, 'clean_posted_data' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_checkout' ), 10, 2 );
		add_action( 'woocommerce_after_save_address_validation', array( $this, 'validate_account_address' ), 10, 4 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_store_api' ), 10, 2 );
	}

	/**
	 * Stores the current thana name and a plain phone number.
	 *
	 * @since 1.1.0
	 * @param array $data Posted checkout data.
	 * @return array
	 */
	public function clean_posted_data( $data ) {
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			if ( ! isset( $data[ $type . '_country' ] ) || 'BD' !== $data[ $type . '_country' ] ) {
				continue;
			}

			if ( ! empty( $data[ $type . '_state' ] ) && ! empty( $data[ $type . '_city' ] ) ) {
				$thana = BDAF_Data::canonical( $data[ $type . '_state' ], $data[ $type . '_city' ] );

				if ( '' !== $thana ) {
					$data[ $type . '_city' ] = $thana;
				}
			}

			if ( ! empty( $data[ $type . '_phone' ] ) && BDAF_Data::enabled( 'validate_phone', false ) ) {
				$phone = self::mobile_number( $data[ $type . '_phone' ] );

				if ( '' !== $phone ) {
					$data[ $type . '_phone' ] = $phone;
				}
			}
		}

		return $data;
	}

	/**
	 * Validates the classic checkout.
	 *
	 * @since 1.1.0
	 * @param array    $data   Posted checkout data.
	 * @param WP_Error $errors Checkout errors.
	 * @return void
	 */
	public function validate_checkout( $data, $errors ) {
		$types = array( 'billing' );

		if ( ! empty( $data['ship_to_different_address'] ) ) {
			$types[] = 'shipping';
		}

		foreach ( $types as $type ) {
			$address = array();

			foreach ( array( 'country', 'state', 'city', 'phone' ) as $part ) {
				$address[ $part ] = isset( $data[ $type . '_' . $part ] ) ? $data[ $type . '_' . $part ] : '';
			}

			foreach ( $this->address_errors( $address, $type ) as $part => $message ) {
				$errors->add( $type . '_' . $part . '_validation', $message, array( 'id' => $type . '_' . $part ) );
			}
		}
	}

	/**
	 * Validates an address saved in My Account.
	 *
	 * @since 1.1.0
	 * @param int         $user_id  User ID.
	 * @param string      $type     billing or shipping.
	 * @param array       $fields   Address fields.
	 * @param WC_Customer $customer Customer being saved.
	 * @return void
	 */
	public function validate_account_address( $user_id, $type, $fields, $customer = null ) {
		if ( ! $customer instanceof WC_Customer || ! in_array( $type, array( 'billing', 'shipping' ), true ) ) {
			return;
		}

		$address = array();

		foreach ( array( 'country', 'state', 'city', 'phone' ) as $part ) {
			$getter           = array( $customer, "get_{$type}_{$part}" );
			$address[ $part ] = is_callable( $getter ) ? (string) call_user_func( $getter ) : '';
		}

		foreach ( $this->address_errors( $address, $type ) as $part => $message ) {
			wc_add_notice( $message, 'error', array( 'id' => $type . '_' . $part ) );
		}
	}

	/**
	 * Validates an order placed through the block checkout.
	 *
	 * @since 1.1.0
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When the address is not accepted.
	 * @param WC_Order        $order   Order being placed.
	 * @param WP_REST_Request $request Request.
	 * @return void
	 */
	public function validate_store_api( $order, $request ) {
		// PUT and PATCH requests save a draft while the customer is still typing.
		if ( 'POST' !== $request->get_method() ) {
			return;
		}

		foreach ( array( 'billing', 'shipping' ) as $type ) {
			if ( 'shipping' === $type && ! $order->needs_shipping_address() ) {
				continue;
			}

			$address = $order->get_address( $type );

			if ( empty( $address['country'] ) || 'BD' !== $address['country'] ) {
				continue;
			}

			$thana = BDAF_Data::canonical( $address['state'], $address['city'] );

			if ( '' !== $thana && $thana !== $address['city'] ) {
				$order->{"set_{$type}_city"}( $thana );

				$address['city'] = $thana;
			}

			$errors = $this->address_errors( $address, $type );

			if ( $errors ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'bdaf_invalid_address', esc_html( reset( $errors ) ), 400 );
			}

			if ( ! empty( $address['phone'] ) && BDAF_Data::enabled( 'validate_phone', false ) ) {
				$order->{"set_{$type}_phone"}( self::mobile_number( $address['phone'] ) );
			}
		}
	}

	/**
	 * Finds problems in one address.
	 *
	 * @since 1.1.0
	 * @param array  $address Country, state, city and phone.
	 * @param string $type    billing or shipping.
	 * @return array Field => message.
	 */
	private function address_errors( $address, $type ) {
		$errors = array();

		if ( 'BD' !== $address['country'] ) {
			return $errors;
		}

		$districts = BDAF_Data::districts();

		// Empty fields are left to WooCommerce, which knows which are required.
		if ( BDAF_Data::enabled( 'validate_thana', true ) && '' !== $address['city'] && isset( $districts[ $address['state'] ] ) ) {
			$thana    = BDAF_Data::canonical( $address['state'], $address['city'] );
			$accepted = BDAF_Data::is_available( $address['state'], $thana ) || ( '' === $thana && $this->is_saved_address( $address, $type ) );

			/**
			 * Filters whether a thana is accepted.
			 *
			 * @since 1.1.0
			 * @param bool   $accepted Whether the thana is accepted.
			 * @param array  $address  Country, state, city and phone.
			 * @param string $type     billing or shipping.
			 */
			if ( ! apply_filters( 'bdaf_accept_thana', $accepted, $address, $type ) ) {
				$errors['city'] = 'bn' === BDAF_Data::language()
					? 'অনুগ্রহ করে তালিকা থেকে আপনার থানা / উপজেলা নির্বাচন করুন।'
					: __( 'Please select your thana / upazila from the list.', 'bd-address-fields-for-woocommerce' );
			}
		}

		if ( BDAF_Data::enabled( 'validate_phone', false ) && ! empty( $address['phone'] ) && '' === self::mobile_number( $address['phone'] ) ) {
			$errors['phone'] = 'bn' === BDAF_Data::language()
				? 'অনুগ্রহ করে সঠিক ১১ সংখ্যার মোবাইল নম্বর দিন, যেমন 01712345678।'
				: __( 'Please enter a valid 11-digit Bangladeshi mobile number, for example 01712345678.', 'bd-address-fields-for-woocommerce' );
		}

		return $errors;
	}

	/**
	 * Whether a logged-in customer already had this address before the check
	 * existed. Returning customers can keep using it, provided the district is
	 * still served.
	 *
	 * @since 1.1.0
	 * @param array  $address Country, state, city and phone.
	 * @param string $type    billing or shipping.
	 * @return bool
	 */
	private function is_saved_address( $address, $type ) {
		$user_id = get_current_user_id();
		$thanas  = BDAF_Data::thanas();

		if ( ! $user_id || ! isset( $thanas[ $address['state'] ] ) ) {
			return false;
		}

		foreach ( array_unique( array( $type, 'billing', 'shipping' ) ) as $source ) {
			if ( get_user_meta( $user_id, $source . '_city', true ) === $address['city'] && get_user_meta( $user_id, $source . '_state', true ) === $address['state'] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Converts a Bangladeshi mobile number to 01XXXXXXXXX.
	 *
	 * Accepts Bangla digits, spaces, dashes and the +880 prefix.
	 *
	 * @since 1.1.0
	 * @param string $phone Number as entered.
	 * @return string Empty when it is not a mobile number.
	 */
	public static function mobile_number( $phone ) {
		$phone = str_replace( array( '০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯' ), range( 0, 9 ), (string) $phone );
		$phone = preg_replace( '/[\s\-().]+/', '', $phone );

		return preg_match( '/^(?:\+?88|0088)?(01[3-9]\d{8})$/', $phone, $match ) ? $match[1] : '';
	}
}
