<?php
/**
 * Order Status for WooCommerce - Settings
 *
 * @version 2.1.0
 * @since   1.4.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status\Settings
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WFWP_WC_Order_Status_Settings' ) ) :

	/**
	 * WFWP_WC_Order_Status_Settings class.
	 *
	 * @version 2.1.0
	 * @since   1.4.0
	 */
	class WFWP_WC_Order_Status_Settings extends WC_Settings_Page {

		/**
		 * Constructor.
		 *
		 * @version 2.1.0
		 * @since   1.4.0
		 */
		public function __construct() {

			$this->id    = 'wfwp_wc_order_status';
			$this->label = __( 'Order Status', 'order-status-for-woocommerce' );
			parent::__construct();

			// Style.
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_style' ) );
			add_action( 'in_admin_header', array( $this, 'output_header' ) );
			add_action( 'woocommerce_admin_field_wfwp_wc_order_status_card_start', array( $this, 'output_card_start' ) );
			add_action( 'woocommerce_admin_field_wfwp_wc_order_status_card_end', array( $this, 'output_card_end' ) );

			// Sections.
			require_once plugin_dir_path( __FILE__ ) . 'class-wfwp-wc-order-status-settings-section.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-wfwp-wc-order-status-settings-general.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-wfwp-wc-order-status-settings-sorting.php';
			require_once plugin_dir_path( __FILE__ ) . 'class-wfwp-wc-order-status-settings-payment-methods.php';
		}

		/**
		 * Enqueue style.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function enqueue_style() {
			if ( $this->is_own_tab() ) {
				wfwp_wc_order_status()->enqueue_light_style();
			}
		}

		/**
		 * Is it the settings tab of the plugin.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @return bool
		 */
		public function is_own_tab() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return ( isset( $_GET['page'], $_GET['tab'] ) && 'wc-settings' === $_GET['page'] && $this->id === $_GET['tab'] );
		}

		/**
		 * Output header.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function output_header() {
			global $current_section;
			if ( ! $this->is_own_tab() ) {
				return;
			}
			$this->remove_old_title();
			wfwp_wc_order_status()->output_header( $this->get_sections(), (string) $current_section );
		}

		/**
		 * Remove the logo and the title that the "WPFactory" menu library prints. The header has them.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function remove_old_title() {
			global $wp_filter;
			if ( ! isset( $wp_filter['all_admin_notices'] ) ) {
				return;
			}
			foreach ( $wp_filter['all_admin_notices']->callbacks as $priority => $callbacks ) {
				foreach ( $callbacks as $callback ) {
					if (
						is_array( $callback['function'] ) &&
						'add_page_title' === $callback['function'][1] &&
						is_a( $callback['function'][0], 'WPFactory\WPFactory_Admin_Menu\WC_Settings_Menu_Item_Swapper' )
					) {
						remove_action( 'all_admin_notices', $callback['function'], $priority );
					}
				}
			}
		}

		/**
		 * Output sections. They are tabs in the header.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function output_sections() {}

		/**
		 * Output.
		 *
		 * Each settings section is printed as a card. The settings themselves are not changed.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function output() {
			$fields = array();
			foreach ( $this->get_settings() as $field ) {
				if ( 'title' === $field['type'] ) {
					$fields[] = array( 'type' => 'wfwp_wc_order_status_card_start' );
				}
				$fields[] = $field;
				if ( 'sectionend' === $field['type'] ) {
					$fields[] = array( 'type' => 'wfwp_wc_order_status_card_end' );
				}
			}
			$pro_box = apply_filters( 'wfwp_wc_order_status_settings', $this->get_pro_box_html() );
			echo '<div class="wfwp-wcos' . ( '' !== $pro_box ? ' has-pro-box' : '' ) . '">' . wp_kses_post( $pro_box ) . '<div class="wfwp-wcos-main">';
			WC_Admin_Settings::output_fields( $fields );
			echo '</div></div>';
		}

		/**
		 * Output card start.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function output_card_start() {
			echo '<div class="wfwp-wcos-card">';
		}

		/**
		 * Output card end.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function output_card_end() {
			echo '</div>';
		}

		/**
		 * Get "Do more with Pro" box HTML.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @return string
		 */
		public function get_pro_box_html() {
			$features = array(
				__( 'An email for each status, to the customer or your team', 'order-status-for-woocommerce' ),
				__( 'Your own subject, heading and text', 'order-status-for-woocommerce' ),
				__( 'Order details and a payment link in the email', 'order-status-for-woocommerce' ),
				__( 'Emails in your WooCommerce design', 'order-status-for-woocommerce' ),
				__( 'Take or give back stock when an order gets a status', 'order-status-for-woocommerce' ),
				__( 'An additional email for WooCommerce statuses', 'order-status-for-woocommerce' ),
			);
			return '<div class="wfwp-wcos-card wfwp-wcos-pro-box">' .
				'<h2>' . esc_html__( 'Do more with Pro', 'order-status-for-woocommerce' ) . '</h2>' .
				'<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $features ) ) . '</li></ul>' .
				'<a class="button button-primary" target="_blank" href="https://wpfactory.com/item/order-status-for-woocommerce/">' . esc_html__( 'Get the Pro version', 'order-status-for-woocommerce' ) . '</a>' .
			'</div>';
		}

		/**
		 * Get settings.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 */
		public function get_settings() {
			global $current_section;
			return array_merge(
				apply_filters( 'woocommerce_get_settings_' . $this->id . '_' . $current_section, array() ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
				array(
					array(
						'title' => __( 'Reset Settings', 'order-status-for-woocommerce' ),
						'type'  => 'title',
						'id'    => $this->id . '_' . $current_section . '_reset_options',
					),
					array(
						'title'    => __( 'Reset section settings', 'order-status-for-woocommerce' ),
						'desc'     => '<strong>' . __( 'Reset', 'order-status-for-woocommerce' ) . '</strong>',
						'desc_tip' => __( 'Check the box and save changes to reset.', 'order-status-for-woocommerce' ),
						'id'       => $this->id . '_' . $current_section . '_reset',
						'default'  => 'no',
						'type'     => 'checkbox',
					),
					array(
						'type' => 'sectionend',
						'id'   => $this->id . '_' . $current_section . '_reset_options',
					),
				)
			);
		}

		/**
		 * Maybe reset settings.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 */
		public function maybe_reset_settings() {
			global $current_section;
			if ( 'yes' === get_option( $this->id . '_' . $current_section . '_reset', 'no' ) ) {
				foreach ( $this->get_settings() as $value ) {
					if ( isset( $value['id'] ) ) {
						$id = explode( '[', $value['id'] );
						delete_option( $id[0] );
					}
				}
				add_action(
					'admin_notices',
					array( $this, 'admin_notices_settings_reset_success' ),
					PHP_INT_MAX
				);
			}
		}

		/**
		 * Admin notices settings reset success.
		 *
		 * @version 1.8.0
		 * @since   1.4.0
		 */
		public function admin_notices_settings_reset_success() {
			echo '<div class="notice notice-warning is-dismissible"><p><strong>' .
				esc_html__( 'Your settings have been reset.', 'order-status-for-woocommerce' ) .
			'</strong></p></div>';
		}

		/**
		 * Save.
		 *
		 * @version 1.4.0
		 * @since   1.4.0
		 */
		public function save() {
			global $current_section;
			parent::save();
			$this->maybe_reset_settings();
			do_action( 'wfwp_wc_order_status_settings_saved', $current_section );
		}
	}

endif;

return new WFWP_WC_Order_Status_Settings();
