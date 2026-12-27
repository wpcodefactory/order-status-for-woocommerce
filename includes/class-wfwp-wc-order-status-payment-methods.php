<?php
/**
 * Order Status for WooCommerce - Payment Methods Class
 *
 * Status of a new order by payment method.
 *
 * @version 2.1.1
 * @since   2.1.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WFWP_WC_Order_Status_Payment_Methods' ) ) :

	/**
	 * WFWP_WC_Order_Status_Payment_Methods class.
	 *
	 * @version 2.1.1
	 * @since   2.1.0
	 */
	class WFWP_WC_Order_Status_Payment_Methods {

		/**
		 * By order ID: the status that WooCommerce would have used, and the one used instead.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @var array
		 */
		public $replaced = array();

		/**
		 * Orders that are being paid now, by order ID.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @var array
		 */
		public $paying = array();

		/**
		 * Constructor.
		 *
		 * @version 2.1.1
		 * @since   2.1.0
		 */
		public function __construct() {
			$methods = array_filter( (array) get_option( 'wfwp_wc_order_status_payment_methods', array() ) );
			if ( ! $methods ) {
				return;
			}

			// Paid later: bank transfer, check, cash on delivery, and gateways that work the same way.
			foreach ( array_keys( $methods ) as $method ) {
				add_filter( 'woocommerce_' . $method . '_process_payment_order_status', array( $this, 'offline_status' ), PHP_INT_MAX, 2 );
				add_filter( 'woocommerce_' . $method . '_email_instructions_order_status', array( $this, 'instructions_status' ), 10, 2 );
			}

			// Paid at once.
			add_action( 'woocommerce_pre_payment_complete', array( $this, 'start_payment' ) );
			add_filter( 'woocommerce_payment_complete_order_status', array( $this, 'paid_status' ), PHP_INT_MAX, 3 );

			// Do what WooCommerce does for its own statuses.
			add_action( 'woocommerce_order_status_changed', array( $this, 'after_status_change' ), 20, 4 );
		}

		/**
		 * Get status for order.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param string   $status Status that WooCommerce would use.
		 * @param WC_Order $order  Order.
		 *
		 * @return string
		 */
		public function get_status( $status, $order ) {
			$methods = (array) get_option( 'wfwp_wc_order_status_payment_methods', array() );
			$method  = $order->get_payment_method();
			if ( empty( $methods[ $method ] ) || ! wc_is_order_status( 'wc-' . $methods[ $method ] ) ) {
				return $status;
			}
			if ( $status !== $methods[ $method ] ) {
				$this->replaced[ $order->get_id() ] = array( $status, $methods[ $method ] );
			}
			return $methods[ $method ];
		}

		/**
		 * Offline status.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param string        $status Status.
		 * @param WC_Order|null $order  Order.
		 *
		 * @return string
		 */
		public function offline_status( $status, $order = null ) {
			return ( $order instanceof WC_Order ? $this->get_status( $status, $order ) : $status );
		}

		/**
		 * Instructions status.
		 *
		 * WooCommerce adds the bank details and the check instructions to the emails of "On hold" orders only.
		 * They are also needed when the order starts in a custom status.
		 *
		 * @version 2.1.1
		 * @since   2.1.1
		 *
		 * @param string|array  $statuses Status, or statuses, of the orders with instructions in the emails.
		 * @param WC_Order|null $order    Order.
		 *
		 * @return string|array
		 */
		public function instructions_status( $statuses, $order = null ) {
			if ( ! $order instanceof WC_Order ) {
				return $statuses;
			}
			$methods = (array) get_option( 'wfwp_wc_order_status_payment_methods', array() );
			$status  = ( $methods[ $order->get_payment_method() ] ?? '' );
			if ( ! $status || in_array( $status, array( 'pending', 'processing', 'on-hold', 'completed' ), true ) ) {
				return $statuses; // WooCommerce statuses work as usual.
			}
			return array_merge( (array) $statuses, array( $status ) );
		}

		/**
		 * Start payment.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param int $order_id Order ID.
		 */
		public function start_payment( $order_id ) {
			$this->paying[ $order_id ] = true;
		}

		/**
		 * Paid status.
		 *
		 * WooCommerce also asks for this status when it checks if an order is paid. The answer must stay as it is then,
		 * otherwise a "cash on delivery" order would be marked as paid too early.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param string        $status   Status.
		 * @param int           $order_id Order ID.
		 * @param WC_Order|null $order    Order.
		 *
		 * @return string
		 */
		public function paid_status( $status, $order_id, $order = null ) {
			if ( ! isset( $this->paying[ $order_id ] ) ) {
				return $status;
			}
			unset( $this->paying[ $order_id ] );
			$order = ( $order instanceof WC_Order ? $order : wc_get_order( $order_id ) );
			return ( $order instanceof WC_Order ? $this->get_status( $status, $order ) : $status );
		}

		/**
		 * After status change.
		 *
		 * WooCommerce takes stock and sends the new order emails for its own statuses only. Without this,
		 * a new order that starts in a custom status would have no emails and would not take stock.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param int      $order_id    Order ID.
		 * @param string   $status_from Status from.
		 * @param string   $status_to   Status to.
		 * @param WC_Order $order       Order.
		 */
		public function after_status_change( $order_id, $status_from, $status_to, $order ) {
			if ( ! isset( $this->replaced[ $order_id ] ) ) {
				return;
			}
			list( $replaced, $chosen ) = $this->replaced[ $order_id ];
			unset( $this->replaced[ $order_id ] );
			if ( $status_to !== $chosen || in_array( $status_to, array( 'processing', 'on-hold', 'completed' ), true ) ) {
				return;
			}

			// Stock.
			wc_maybe_reduce_stock_levels( $order_id );

			// Emails: "New order" to the shop, and the usual one to the customer.
			WC()->mailer();
			$status_from = ( in_array( $status_from, array( 'pending', 'failed', 'cancelled', 'on-hold' ), true ) ? $status_from : 'pending' );
			do_action( 'woocommerce_order_status_' . $status_from . '_to_' . $replaced . '_notification', $order_id, $order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			if ( 'completed' === $replaced ) {
				do_action( 'woocommerce_order_status_completed_notification', $order_id, $order ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			}
		}
	}

endif;

return new WFWP_WC_Order_Status_Payment_Methods();
