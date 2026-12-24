<?php
/**
 * Order Status for WooCommerce - Payment Methods Section Settings
 *
 * @version 2.1.0
 * @since   2.1.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WFWP_WC_Order_Status_Settings_Payment_Methods' ) ) :

	/**
	 * WFWP_WC_Order_Status_Settings_Payment_Methods class.
	 *
	 * @version 2.1.0
	 * @since   2.1.0
	 */
	class WFWP_WC_Order_Status_Settings_Payment_Methods extends WFWP_WC_Order_Status_Settings_Section {

		/**
		 * Constructor.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function __construct() {
			$this->id   = 'payment_methods';
			$this->desc = __( 'Payment Methods', 'order-status-for-woocommerce' );
			parent::__construct();
		}

		/**
		 * Get settings.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function get_settings() {

			$settings = array(
				array(
					'title' => __( 'Status of New Orders', 'order-status-for-woocommerce' ),
					'desc'  => (
						__( 'Choose the first status of an order by payment method. For online payments it is set after the payment.', 'order-status-for-woocommerce' ) . ' ' .
						__( 'Stock and the "New order" emails work as usual.', 'order-status-for-woocommerce' ) . '<br>' .
						__( 'For online payments, turn on "Is order paid" in your custom status. If you sell downloads, turn on "Download permissions" as well.', 'order-status-for-woocommerce' )
					),
					'type'  => 'title',
					'id'    => 'wfwp_wc_order_status_payment_methods_options',
				),
			);

			// Statuses that make sense for a new order.
			$statuses = array( '' => __( 'Default', 'order-status-for-woocommerce' ) );
			foreach ( wc_get_order_statuses() as $key => $title ) {
				$key = ( 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key );
				if ( ! in_array( $key, array( 'pending', 'cancelled', 'refunded', 'failed', 'checkout-draft' ), true ) ) {
					$statuses[ $key ] = $title;
				}
			}

			// Payment methods: the active ones, and those that have a status already.
			$saved = array_filter( (array) get_option( 'wfwp_wc_order_status_payment_methods', array() ) );
			$count = 0;
			foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
				if ( 'yes' !== $gateway->enabled && ! isset( $saved[ $gateway->id ] ) ) {
					continue;
				}
				$settings[] = array(
					'title'   => wp_strip_all_tags( $gateway->get_method_title() ? $gateway->get_method_title() : $gateway->get_title() ),
					'type'    => 'select',
					'class'   => 'chosen_select',
					'id'      => 'wfwp_wc_order_status_payment_methods[' . $gateway->id . ']',
					'default' => '',
					'options' => $statuses,
				);
				++$count;
			}
			if ( ! $count ) {
				$settings[0]['desc'] = __( 'You have no active payment methods yet. Turn one on in "WooCommerce > Settings > Payments".', 'order-status-for-woocommerce' );
			}

			$settings[] = array(
				'type' => 'sectionend',
				'id'   => 'wfwp_wc_order_status_payment_methods_options',
			);

			return $settings;
		}
	}

endif;

return new WFWP_WC_Order_Status_Settings_Payment_Methods();
