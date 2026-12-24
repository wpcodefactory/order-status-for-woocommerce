<?php
/**
 * Order Status for WooCommerce - Admin Class
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WFWP_WC_Order_Status_Admin' ) ) :

	/**
	 * WFWP_WC_Order_Status_Admin class.
	 *
	 * @version 2.1.0
	 * @since   1.0.0
	 */
	class WFWP_WC_Order_Status_Admin {

		/**
		 * Options.
		 *
		 * @version 1.4.6
		 * @since   1.4.6
		 *
		 * @var array
		 */
		public $options;

		/**
		 * Constructor.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @todo (feature) editable slug - if slug is changed, change all orders to new status (or make it editable at least in draft)
		 * @todo (feature) [!] custom columns in "Statuses" list (slug, icon, options, etc.)
		 * @todo (feature) icon picker (JS?)
		 * @todo (feature) translations (for the custom status title)
		 * @todo (feature) add option to set which "options" to show in admin meta boxes
		 * @todo (feature) customizable default value for each "option"
		 */
		public function __construct() {

			add_action( 'admin_menu', array( $this, 'add_menu_link' ), 100 );

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );

			add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
			add_action( 'save_post_wfwp_wc_order_status', array( $this, 'save_meta_box' ), PHP_INT_MAX );

			add_filter( 'wp_insert_post_data', array( $this, 'on_insert_post_data' ), PHP_INT_MAX, 2 );

			add_filter( 'admin_init', array( $this, 'delete_status' ), PHP_INT_MAX );
			add_action( 'in_admin_header', array( $this, 'output_header' ) );
			add_filter( 'manage_wfwp_wc_order_status_posts_columns', array( $this, 'list_columns' ) );
			add_action( 'manage_wfwp_wc_order_status_posts_custom_column', array( $this, 'list_column' ), 10, 2 );
			add_filter( 'views_edit-wfwp_wc_order_status', array( $this, 'list_views' ) );
			add_filter( 'post_row_actions', array( $this, 'list_row_actions' ), PHP_INT_MAX, 2 );
			add_filter( 'bulk_actions-edit-wfwp_wc_order_status', '__return_empty_array', PHP_INT_MAX );

			add_filter( 'admin_notices', array( $this, 'delete_status_notices' ), PHP_INT_MAX );

			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
		}

		/**
		 * Filter options.
		 *
		 * @version 2.1.0
		 * @since   1.3.0
		 *
		 * @param array     $options Options.
		 * @param int|false $post_id Post ID.
		 *
		 * @todo (dev) [!] `is_override`: enable all options, e.g., `is_report`, `is_order_paid`, etc.
		 * @todo (dev) `draft`: better msg, e.g., check for duplicated slug
		 */
		public function filter_options( $options, $post_id = false ) {

			if ( ! $post_id ) {
				$post_id = get_the_ID();
			}

			$status = new WFWP_WC_Shop_Order_Status( $post_id );
			if ( $status ) {

				// Orders of the default WooCommerce statuses stay where they are when the changes to the status are deleted.
				if ( ! $status->is_override() && isset( $options['actions']['desc'], $options['actions']['fallback_desc'] ) ) {
					$options['actions']['desc'] .= $options['actions']['fallback_desc'];
				}

				// Override.
				if ( $status->is_override() ) {

					if ( isset( $options['main_data']['desc'] ) ) {
						$options['main_data']['desc'] .= '<br><strong>' .
						sprintf(
							/* Translators: %s: Status slug. */
							__( 'You are overriding the default %s WooCommerce status.', 'order-status-for-woocommerce' ),
							'<code>' . $status->wc_slug . '</code>'
						) .
						'</strong>';
					}

					if ( isset( $options['general_options']['options']['is_report'] ) ) {
						unset( $options['general_options']['options']['is_report'] );
					}

					if ( isset( $options['action_buttons_options'] ) ) {
						unset( $options['action_buttons_options'] );
					}

					if ( isset( $options['order_options']['options']['stock_action'] ) ) {
						unset( $options['order_options']['options']['stock_action'] );
					}

					if ( isset( $options['order_options']['options']['is_order_paid'] ) ) {
						unset( $options['order_options']['options']['is_order_paid'] );
					}

					if ( isset( $options['order_options']['options']['is_order_valid_for_payment'] ) ) {
						unset( $options['order_options']['options']['is_order_valid_for_payment'] );
					}

					if ( isset( $options['order_options']['options']['do_set_order_date_paid'] ) ) {
						unset( $options['order_options']['options']['do_set_order_date_paid'] );
					}

					if ( isset( $options['order_options']['options']['do_download_permissions'] ) ) {
						unset( $options['order_options']['options']['do_download_permissions'] );
					}

					if ( isset( $options['email_options']['options']['do_send_email']['title'] ) ) {
						$options['email_options']['options']['do_send_email']['title'] = __( 'Send an additional email on status change', 'order-status-for-woocommerce' );
					}
				}

				// New: nothing to delete yet.
				if ( 'auto-draft' === get_post_status( $post_id ) ) {
					unset( $options['actions'] );
				}

				// New.
				if (
					'auto-draft' === get_post_status( $post_id ) &&
					isset( $options['email_options']['options']['email_line_breaks'] )
				) {
					$options['email_options']['options']['email_line_breaks']['default'] = 'yes';
				}

				// Draft.
				if ( 'draft' === get_post_status( $post_id ) ) {
					if ( isset( $options['main_data']['desc'] ) ) {
						$options['main_data']['desc'] .= '<br><strong>' .
						__( 'This is a draft. The slug may change after you publish.', 'order-status-for-woocommerce' ) .
						'</strong>';
					}
				}
			}

			return $options;
		}

		/**
		 * Mark the sections that are available in the Pro version only.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array $options Options.
		 *
		 * @return array
		 */
		public function mark_pro_sections( $options ) {
			foreach ( $options as $section_id => $section ) {
				if ( empty( $section['options'] ) || array_filter( $section['options'], array( $this, 'is_unlocked' ) ) ) {
					continue;
				}
				$options[ $section_id ]['is_pro'] = true;
				$options[ $section_id ]['title'] .= ' <span class="wfwp-wcos-pro-badge">' . esc_html__( 'Pro', 'order-status-for-woocommerce' ) . '</span>';
			}
			return $options;
		}

		/**
		 * Is the option not locked.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array $option Option.
		 *
		 * @return bool
		 */
		public function is_unlocked( $option ) {
			return ! $this->is_locked( $option );
		}

		/**
		 * Get options.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param int|false $post_id Post ID.
		 *
		 * @todo (dev) recheck option descriptions
		 */
		public function get_options( $post_id = false ) {
			if ( ! isset( $this->options ) ) {
				$this->options = require_once plugin_dir_path( __FILE__ ) . 'wfwp-wc-order-status-options.php';
				$this->options = $this->filter_options( $this->options, $post_id );
				$this->options = $this->mark_pro_sections( $this->options );
			}
			return $this->options;
		}

		/**
		 * Enqueue scripts.
		 *
		 * @version 2.0.0
		 * @since   1.0.0
		 */
		public function enqueue_scripts() {
			global $pagenow, $typenow;
			if (
				( 'post-new.php' === $pagenow || 'post.php' === $pagenow ) &&
				'wfwp_wc_order_status' === $typenow
			) {
				$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );
				wp_enqueue_script(
					'wfwp-wcos-admin',
					wfwp_wc_order_status()->plugin_url() . '/assets/js/wfwp-wcos-admin' . $min . '.js',
					array( 'jquery' ),
					wfwp_wc_order_status()->version,
					true
				);
				wp_localize_script(
					'wfwp-wcos-admin',
					'wfwp_wcos_admin_object',
					array(
						'start_with_number_error_message' => __( 'Order status title cannot start with number.', 'order-status-for-woocommerce' ),
					)
				);
			}
		}

		/**
		 * Delete status notices.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 */
		public function delete_status_notices() {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended

			if ( isset( $_GET['wfwp_wcos_delete_finished'] ) ) {
				$status_title = sanitize_text_field( wp_unslash( $_GET['wfwp_wcos_delete_finished'] ) );
				echo '<div class="notice notice-success is-dismissible"><p>' .
					sprintf(
						/* Translators: %s: Status title. */
						esc_html__( '%s status deleted.', 'order-status-for-woocommerce' ),
						esc_html( $status_title )
					) .
				'</p></div>';
			}

			if ( isset(
				$_GET['wfwp_wcos_delete_fallback_finished'],
				$_GET['wfwp_wcos_delete_fallback_orders_updated'],
				$_GET['wfwp_wcos_delete_fallback_status']
			) ) {
				$status_title    = sanitize_text_field( wp_unslash( $_GET['wfwp_wcos_delete_fallback_finished'] ) );
				$orders_updated  = absint( $_GET['wfwp_wcos_delete_fallback_orders_updated'] );
				$fallback_status = sanitize_text_field( wp_unslash( $_GET['wfwp_wcos_delete_fallback_status'] ) );
				echo '<div class="notice notice-success is-dismissible"><p>' .
					sprintf(
						/* Translators: %s: Status title. */
						esc_html__( '%s status deleted.', 'order-status-for-woocommerce' ),
						esc_html( $status_title )
					) . ' ' .
					sprintf(
						/* Translators: %1$s: Number of orders, %2$s: Status. */
						esc_html( _n( '%1$s order moved to "%2$s".', '%1$s orders moved to "%2$s".', $orders_updated, 'order-status-for-woocommerce' ) ),
						esc_html( number_format_i18n( $orders_updated ) ),
						esc_html( wc_get_order_status_name( $fallback_status ) )
					) .
				'</p></div>';
			}

			// phpcs:enable WordPress.Security.NonceVerification.Recommended
		}

		/**
		 * Delete status.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @todo (feature) add option to temporary remove emails (and possibly other triggers) on fallback status
		 */
		public function delete_status() {
			if (
				isset( $_GET['wfwp_wcos_delete'] ) &&
				current_user_can( 'manage_woocommerce' ) // phpcs:ignore WordPress.WP.Capabilities.Unknown
			) {
				if (
					! isset( $_GET['wfwp_wcos_nonce'] ) ||
					! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wfwp_wcos_nonce'] ) ), 'delete_' . absint( $_GET['wfwp_wcos_delete'] ) )
				) {
					wp_die( esc_html__( 'Security check (nonce not verified).', 'order-status-for-woocommerce' ) );
				}
				$post_id = $this->get_deletable_post_id( absint( $_GET['wfwp_wcos_delete'] ) );
				$status  = new WFWP_WC_Shop_Order_Status( $post_id );
				wp_delete_post( $post_id, true );
				wp_safe_redirect( admin_url( 'edit.php?post_type=wfwp_wc_order_status&wfwp_wcos_delete_finished=' . rawurlencode( $status->title ) ) );
				exit;
			}
			if (
				isset( $_GET['wfwp_wcos_delete_fallback'], $_GET['wfwp_wcos_delete_fallback_status'] ) &&
				current_user_can( 'manage_woocommerce' ) // phpcs:ignore WordPress.WP.Capabilities.Unknown
			) {
				if (
					! isset( $_GET['wfwp_wcos_nonce'] ) ||
					! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['wfwp_wcos_nonce'] ) ), 'delete_fallback_' . absint( $_GET['wfwp_wcos_delete_fallback'] ) )
				) {
					wp_die( esc_html__( 'Security check (nonce not verified).', 'order-status-for-woocommerce' ) );
				}
				$post_id         = $this->get_deletable_post_id( absint( $_GET['wfwp_wcos_delete_fallback'] ) );
				$status          = new WFWP_WC_Shop_Order_Status( $post_id );
				$fallback_status = sanitize_text_field( wp_unslash( $_GET['wfwp_wcos_delete_fallback_status'] ) );
				if ( $fallback_status === $status->slug || ! wc_is_order_status( 'wc-' . $fallback_status ) ) {
					wp_die( esc_html__( 'Please choose another status for the orders.', 'order-status-for-woocommerce' ) );
				}

				// Orders are moved in small groups; the page reloads when there are many of them.
				$orders_updated = ( isset( $_GET['wfwp_wcos_orders_updated'] ) ? absint( $_GET['wfwp_wcos_orders_updated'] ) : 0 );
				$time_limit     = time() + 15;
				do {
					$moved  = 0;
					$orders = wc_get_orders(
						array(
							'limit'  => 25,
							'status' => $status->slug,
							'type'   => 'shop_order',
						)
					);
					foreach ( $orders as $order ) {
						if (
							$order->update_status(
								$fallback_status,
								sprintf(
									/* Translators: %s: Status title. */
									__( 'Custom order status (%s) deleted.', 'order-status-for-woocommerce' ),
									$status->title
								)
							)
						) {
							++$moved;
						}
					}
					$orders_updated += $moved;
				} while ( $moved && time() < $time_limit );

				if ( $orders ) {
					if ( ! $moved ) {
						wp_die( esc_html__( 'Some orders could not be moved, so the status was not deleted. Please check the WooCommerce logs.', 'order-status-for-woocommerce' ) );
					}
					wp_safe_redirect( add_query_arg( 'wfwp_wcos_orders_updated', $orders_updated ) );
					exit;
				}

				wp_delete_post( $post_id, true );
				wp_safe_redirect(
					admin_url(
						'edit.php' .
						'?post_type=wfwp_wc_order_status' .
						'&wfwp_wcos_delete_fallback_finished=' . rawurlencode( $status->title ) .
						'&wfwp_wcos_delete_fallback_orders_updated=' . $orders_updated .
						'&wfwp_wcos_delete_fallback_status=' . rawurlencode( $fallback_status )
					)
				);
				exit;
			}
		}

		/**
		 * Get ID of the status to delete. Stops when it is not an order status.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param int $post_id Post ID.
		 *
		 * @return int
		 */
		public function get_deletable_post_id( $post_id ) {
			if ( 'wfwp_wc_order_status' !== get_post_type( $post_id ) ) {
				wp_die( esc_html__( 'This order status does not exist anymore.', 'order-status-for-woocommerce' ) );
			}
			return $post_id;
		}

		/**
		 * On insert post data.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param array $data    Post data.
		 * @param array $postarr Sanitized post data, with the post ID.
		 *
		 * @todo (dev) re-check: publish at once (remove other post statuses)
		 */
		public function on_insert_post_data( $data, $postarr = array() ) {
			if (
				'wfwp_wc_order_status' === $data['post_type'] &&
				'trash' !== $data['post_status'] &&
				! empty( $data['post_name'] )
			) {
				$data['post_name']   = $this->get_status_slug(
					$data['post_name'],
					$data['post_title'],
					( ! empty( $postarr['ID'] ) ? (int) $postarr['ID'] : 0 )
				);
				$data['post_status'] = 'publish';
			}
			return $data;
		}

		/**
		 * Get status slug. WooCommerce allows 17 letters, and only Latin letters work everywhere.
		 *
		 * The slug of an existing status is never changed.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param string $slug    Slug made by WordPress.
		 * @param string $title   Status title.
		 * @param int    $post_id Post ID, zero for a new post.
		 *
		 * @return string
		 */
		public function get_status_slug( $slug, $title, $post_id ) {
			global $wpdb;

			$current = ( $post_id ? get_post( $post_id ) : null );
			if ( $current && ( $current->post_name === $slug || 'trash' === $current->post_status ) ) {
				return substr( $slug, 0, 17 );
			}
			if ( $current && 'publish' === $current->post_status && '' !== $current->post_name ) {
				return $current->post_name;
			}

			if ( false !== strpos( $slug, '%' ) ) {
				$slug = 'status-' . ( $post_id ? $post_id : substr( md5( $title ), 0, 6 ) );
			} elseif ( preg_match( '/^[0-9]/', $slug ) ) {
				$slug = 'status-' . $slug;
			}

			$base   = rtrim( substr( $slug, 0, 17 ), '-' );
			$slug   = $base;
			$number = 2;
			while (
				$wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'wfwp_wc_order_status' AND post_name = %s AND ID != %d LIMIT 1",
						$slug,
						$post_id
					)
				)
			) {
				$suffix = '-' . $number++;
				$slug   = substr( $base, 0, 17 - strlen( $suffix ) ) . $suffix;
			}
			return $slug;
		}

		/**
		 * Hide default options.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @todo (v2.0.0) screen: double-check?
		 * @todo (fix) re-do quick edit, trash, bulk edit, bulk move to trash (see https://wordpress.stackexchange.com/questions/295169/remove-trash-delete-option-for-custom-post-type-taxonomy)
		 * @todo (dev) remove "Move to Trash" / remove "Visibility" / remove "Publish" - i.e., use PHP instead of CSS
		 */
		public function enqueue_styles() {
			$screen = get_current_screen();

			if ( ! $screen ) {
				return;
			}

			$is_custom_status_screen = (
				'wfwp_wc_order_status' === $screen->post_type &&
				in_array( $screen->base, array( 'edit', 'post' ), true )
			);

			$is_order_screen = in_array(
				$screen->id,
				array(
					'edit-shop_order',                     // Legacy orders list.
					'shop_order',                          // Legacy order edit.
					wc_get_page_screen_id( 'shop-order' ), // HPOS orders.
				),
				true
			);

			if ( ! $is_custom_status_screen && ! $is_order_screen ) {
				return;
			}

			$min = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min' );
			wp_enqueue_style(
				'wfwp-wcos-admin',
				wfwp_wc_order_status()->plugin_url() . '/assets/css/wfwp-wcos-admin' . $min . '.css',
				array(),
				wfwp_wc_order_status()->version
			);

			if ( $is_custom_status_screen ) {
				wfwp_wc_order_status()->enqueue_light_style();
			}

			$style    = '';
			$statuses = wfwp_wc_order_status()->core->get_statuses();
			foreach ( $statuses as $status ) {
				// Status.
				$style .= 'mark.order-status.status-' . sanitize_html_class( $status->slug ) . ' {
					color: ' . sanitize_hex_color( $status->text_color ) . ' !important;
					background-color: ' . sanitize_hex_color( $status->bg_color ) . ' !important;
				}' . PHP_EOL;

				// Action.
				if ( $status->is_override() ) {
					continue;
				}
				$style .= '.view.' . sanitize_html_class( $status->slug ) . '::after {
					font-family: WooCommerce !important;
					color: ' . sanitize_hex_color( $status->order_list_icon_color ) . ' !important;
					background-color: ' . sanitize_hex_color( $status->order_list_icon_bg_color ) . ' !important;
					content: "\\' . preg_replace( '/[^a-fA-F0-9]/', '', $status->order_list_icon ) . '" !important;
				}' . PHP_EOL;
			}
			if ( ! empty( $style ) ) {
				wp_add_inline_style( 'wfwp-wcos-admin', $style );
			}
		}

		/**
		 * Add menu link.
		 *
		 * @version 1.0.0
		 * @since   1.0.0
		 */
		public function add_menu_link() {
			add_submenu_page(
				'woocommerce',
				__( 'Order Status', 'order-status-for-woocommerce' ),
				__( 'Order Status', 'order-status-for-woocommerce' ),
				'manage_woocommerce', // phpcs:ignore WordPress.WP.Capabilities.Unknown
				'edit.php?post_type=wfwp_wc_order_status'
			);
		}

		/**
		 * Add meta box.
		 *
		 * @version 1.8.0
		 * @since   1.0.0
		 */
		public function add_meta_box() {
			foreach ( $this->get_options() as $section_id => $section ) {
				add_meta_box(
					'wfwp-wc-order-status-data-' . $section_id,
					$section['title'],
					array( $this, 'meta_box_callback' ),
					'wfwp_wc_order_status',
					( $section['context'] ?? 'advanced' ),
					'default',
					array(
						'id'      => $section_id,
						'section' => $section,
					)
				);
			}
		}

		/**
		 * Meta box callback.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param WP_Post $post    Post object.
		 * @param array   $metabox Meta box array.
		 *
		 * @todo (dev) better solution for `__wfwp_wcos_post_id__` (why not `get_the_ID()`?) and `%slug%`
		 * @todo (dev) `wc_help_tip`
		 */
		public function meta_box_callback( $post, $metabox ) {

			$post_id = $post->ID;

			$html = '';

			// Description.
			if ( ! empty( $metabox['args']['section']['desc'] ) ) {
				$html .= '<div class="wfwp-wcos-desc">' . str_replace(
					array(
						'%slug%',
						'__wfwp_wcos_post_id__',
						'%badge%',
						'%orders%',
						'%fallback%',
						'%delete_nonce%',
						'%delete_fallback_nonce%',
						'%delete_confirm%',
					),
					array(
						(
							! empty( $post->post_name ) ?
							$post->post_name :
							sanitize_title( get_the_title() )
						),
						$post_id,
						$this->get_badge_html( new WFWP_WC_Shop_Order_Status( $post_id ) ),
						$this->get_orders_count_text( $post ),
						$this->get_fallback_html( $post ),
						wp_create_nonce( 'delete_' . $post_id ),
						wp_create_nonce( 'delete_fallback_' . $post_id ),
						esc_js( $this->get_delete_confirm_text( $post ) ),
					),
					$metabox['args']['section']['desc']
				) . '</div>';
			}

			// Options.
			$options = $this->get_options( $post_id );
			if ( ! empty( $options[ $metabox['args']['id'] ]['options'] ) ) {
				$html .= '<table class="wfwp-wcos-table">';
				foreach ( $options[ $metabox['args']['id'] ]['options'] as $option ) {

					if ( 'title' === $option['type'] ) {

						// Title.
						$html .= '<tr>';
						$html .= '<th colspan="3" style="text-align:left;font-weight:bold;">' .
						$option['title'] .
						'</th>';
						$html .= '</tr>';

					} else {

						// Option value.
						$meta_name = '_' . $option['id'];
						if ( 'slug' === $option['id'] ) {
							$option_value = 'wc-' . (
								! empty( $post->post_name ) ?
								$post->post_name :
								sanitize_title( get_the_title() )
							);
						} elseif ( get_post_meta( $post_id, $meta_name, false ) ) {
							$option_value = get_post_meta( $post_id, $meta_name, true );
						} else {
							$option_value = ( $option['default'] ?? '' );
						}

						// Custom attributes, CSS, input ending.
						$css               = ( $option['css'] ?? '' );
						$input_ending      = '';
						$custom_attributes = '';
						if ( ! empty( $option['readonly'] ) ) {
							if ( ! isset( $option['custom_attributes'] ) ) {
								$option['custom_attributes'] = '';
							}
							$option['custom_attributes'] .= ' readonly';
						}

						$aria_label = (
							empty( $option['title'] ) ?
							' aria-label="' . esc_attr( wp_strip_all_tags( $metabox['args']['section']['title'] ) ) . '"' :
							''
						);

						if ( 'select' === $option['type'] && array( 'no', 'yes' ) === array_keys( $option['options'] ) ) {

							// Yes or no: a switch. The hidden field sends "no" when it is off.
							$option['type'] = 'switch';
							$is_on          = ( 'yes' === $option_value );

						} elseif ( 'select' === $option['type'] ) {

							// Select.
							if ( isset( $option['multiple'] ) ) {
								$custom_attributes = ' multiple';
								$option_name       = $option['id'] . '[]';
							} else {
								$option_name = $option['id'];
							}
							if ( isset( $option['custom_attributes'] ) ) {
								$custom_attributes .= ' ' . $option['custom_attributes'];
							}
							$select_options = '';
							foreach ( $option['options'] as $select_option_key => $select_option_value ) {
								$selected = '';
								if ( is_array( $option_value ) ) {
									foreach ( $option_value as $single_option_value ) {
										$selected = selected( $single_option_value, $select_option_key, false );
										if ( '' !== $selected ) {
											break;
										}
									}
								} else {
									$selected = selected( $option_value, $select_option_key, false );
								}
								$select_options .= (
								'<option' .
									' value="' . $select_option_key . '"' .
									' ' . $selected .
								'>' .
									$select_option_value .
								'</option>'
								);
							}
						} elseif ( 'textarea' !== $option['type'] ) {

							// Input ending.
							$input_ending = (
								' id="' . $option['id'] . '"' . $aria_label .
								' name="' . $option['id'] . '"' .
								' value="' . esc_attr( $option_value ) . '"' .
							'>' );
							if ( isset( $option['custom_attributes'] ) ) {
								$input_ending = ' ' . $option['custom_attributes'] . $input_ending;
							}
							if ( isset( $option['placeholder'] ) ) {
								$input_ending = ' placeholder="' . $option['placeholder'] . '"' . $input_ending;
							}
						}

						// Field by type.
						switch ( $option['type'] ) {

							case 'switch':
								$field_html = (
									'<input type="hidden" name="' . $option['id'] . '" value="no"' .
										( $this->is_locked( $option ) ? ' disabled="disabled"' : '' ) .
									'>' .
									'<input type="checkbox" class="wfwp-wcos-switch"' .
										' id="' . $option['id'] . '"' .
										' name="' . $option['id'] . '"' .
										' value="yes"' .
										( $is_on ? ' checked="checked"' : '' ) .
										( $this->is_locked( $option ) ? ' disabled="disabled"' : '' ) .
									'>'
								);
								break;

							case 'price':
								$field_html = '<input' .
									' style="' . $css . '"' .
									' class="short wc_input_price"' .
									' type="number"' .
									' step="0.0001"' .
								$input_ending;
								break;

							case 'date':
								$field_html = '<input' .
									' style="' . $css . '"' .
									' class="input-text"' .
									' display="date"' .
									' type="text"' .
								$input_ending;
								break;

							case 'textarea':
								$field_html = (
									'<textarea' .
										' style="' . $css . '"' .
										' id="' . $option['id'] . '"' . $aria_label .
										' name="' . $option['id'] . '"' .
										( isset( $option['custom_attributes'] ) ? ' ' . $option['custom_attributes'] : '' ) .
									'>' .
										$this->escape_textarea( $option_value ) .
									'</textarea>'
								);
								break;

							case 'select':
								$field_html = (
									'<select' .
										$custom_attributes .
										' style="' . $css . '"' .
										' id="' . $option['id'] . '"' .
										' name="' . $option_name . '"' .
									'>' .
										$select_options .
									'</select>'
								);
								break;

							default:
								$field_html = '<input' .
									' style="' . $css . '"' .
									' class="short"' .
									' type="' . $option['type'] . '"' .
									$input_ending;

						}

						// Start row.
						$html .= '<tr>';

						// Title.
						if ( ! empty( $option['title'] ) ) {
							if ( 'order_list_icon' === $option['id'] ) {
								$option['title'] = str_replace(
									'%slug%',
									(
										! empty( $post->post_name ) ?
										$post->post_name :
										sanitize_title( get_the_title() )
									),
									$option['title']
								);
							}
							$maybe_desc_tip = (
								! empty( $option['desc_tip'] ) ?
								' <em style="font-size:small;">(' . $option['desc_tip'] . ')</em>' :
								''
							);
							// The icon title has a link in it, so only the text before the link is the label.
							$title_parts = explode( ' [<a', $option['title'], 2 );
							$html       .= '<th scope="row">' .
								'<label for="' . $option['id'] . '">' . $title_parts[0] . '</label>' .
								( isset( $title_parts[1] ) ? ' [<a' . $title_parts[1] : '' ) .
								$maybe_desc_tip .
								(
									$this->is_locked( $option ) && empty( $metabox['args']['section']['is_pro'] ) ?
									' <a class="wfwp-wcos-pro-badge" target="_blank" href="https://wpfactory.com/item/order-status-for-woocommerce/">' .
										esc_html__( 'Pro', 'order-status-for-woocommerce' ) .
									'</a>' :
									''
								) .
							'</th>';
						}

						// Desc.
						if ( ! empty( $option['desc'] ) ) {
							$html .= '<td style="font-style:italic;width:25%;">' .
							$option['desc'] .
							'</td>';
						}

						// Field.
						$html .= '<td>' . $field_html .
							( ! empty( $option['help'] ) ? '<p class="description">' . $option['help'] . '</p>' : '' ) .
						'</td>';

						// End row.
						$html .= '</tr>';

					}
				}
				$html .= '</table>';
			}

			echo wp_kses(
				$html,
				$this->get_meta_box_allowed_html()
			);

			if (
				isset( $metabox['args']['id'] ) &&
				'main_data' === $metabox['args']['id']
			) {
				wp_nonce_field(
					'wfwp_wc_order_status_save',
					'_wfwp_wc_order_status_save_nonce'
				);
			}
		}

		/**
		 * Get number of orders with the status.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param WP_Post $post Post.
		 *
		 * @return int
		 */
		public function get_orders_count( $post ) {
			return ( 'publish' === $post->post_status ? (int) wc_orders_count( $post->post_name, 'shop_order' ) : 0 );
		}

		/**
		 * Get orders count text.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param WP_Post $post Post.
		 *
		 * @return string
		 */
		public function get_orders_count_text( $post ) {
			$count = $this->get_orders_count( $post );
			return sprintf(
				/* Translators: %s: Number of orders. */
				_n( '%s order has this status.', '%s orders have this status.', $count, 'order-status-for-woocommerce' ),
				number_format_i18n( $count )
			);
		}

		/**
		 * Get delete confirm text.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param WP_Post $post Post.
		 *
		 * @return string
		 */
		public function get_delete_confirm_text( $post ) {
			$status = new WFWP_WC_Shop_Order_Status( $post->ID );
			$count  = $this->get_orders_count( $post );
			return (
				$count && ! $status->is_override() ?
				$this->get_orders_count_text( $post ) . ' ' .
					__( 'They will not be shown in the orders list after you delete it. Use "Delete status with fallback" to move them first. Delete anyway?', 'order-status-for-woocommerce' ) :
				__( 'Are you sure?', 'order-status-for-woocommerce' )
			);
		}

		/**
		 * Get fallback status select.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param WP_Post $post Post.
		 *
		 * @return string
		 */
		public function get_fallback_html( $post ) {
			$html = '';
			foreach ( wc_get_order_statuses() as $key => $title ) {
				$key = ( 0 === strpos( $key, 'wc-' ) ? substr( $key, 3 ) : $key );
				if ( $key !== $post->post_name ) {
					$html .= '<option value="' . esc_attr( $key ) . '"' . selected( $key, 'on-hold', false ) . '>' . esc_html( $title ) . '</option>';
				}
			}
			return '<label for="wfwp_wcos_fallback">' . esc_html__( 'Move its orders to', 'order-status-for-woocommerce' ) . '</label>' .
				'<select id="wfwp_wcos_fallback">' . $html . '</select>';
		}

		/**
		 * Is the option locked, i.e., available in the Pro version only.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array $option Option.
		 *
		 * @return bool
		 */
		public function is_locked( $option ) {
			return ( ! empty( $option['custom_attributes'] ) && false !== strpos( $option['custom_attributes'], 'disabled' ) );
		}

		/**
		 * Output header on the statuses list and the status page.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 */
		public function output_header() {
			$screen = get_current_screen();
			if ( $screen && 'wfwp_wc_order_status' === $screen->post_type ) {
				wfwp_wc_order_status()->output_header();
			}
		}

		/**
		 * List columns.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array $columns Columns.
		 *
		 * @return array
		 */
		public function list_columns( $columns ) {
			$result = array();
			unset( $columns['cb'] ); // There are no bulk actions.
			foreach ( $columns as $key => $title ) {
				$result[ $key ] = $title;
				if ( 'title' === $key ) {
					$result['wfwp_wcos_badge']  = __( 'Preview', 'order-status-for-woocommerce' );
					$result['wfwp_wcos_slug']   = __( 'Slug', 'order-status-for-woocommerce' );
					$result['wfwp_wcos_orders'] = __( 'Orders', 'order-status-for-woocommerce' );
				}
			}
			return $result;
		}

		/**
		 * List column.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param string $column  Column.
		 * @param int    $post_id Post ID.
		 */
		public function list_column( $column, $post_id ) {
			if ( 0 !== strpos( $column, 'wfwp_wcos_' ) ) {
				return;
			}
			$status = new WFWP_WC_Shop_Order_Status( $post_id );
			switch ( $column ) {
				case 'wfwp_wcos_badge':
					echo wp_kses_post( $this->get_badge_html( $status ) );
					break;
				case 'wfwp_wcos_slug':
					echo '<code>' . esc_html( $status->wc_slug ) . '</code>';
					break;
				case 'wfwp_wcos_orders':
					echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=shop_order&post_status=' . rawurlencode( $status->wc_slug ) ) ) . '">' .
						esc_html( number_format_i18n( wc_orders_count( $status->slug, 'shop_order' ) ) ) .
					'</a>';
					break;
			}
		}

		/**
		 * List views: link to the settings.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array $views Views.
		 *
		 * @return array
		 */
		public function list_views( $views ) {
			$views['wfwp_wcos_settings'] = '<a href="' . esc_url( admin_url( 'admin.php?page=wc-settings&tab=wfwp_wc_order_status' ) ) . '">' .
				esc_html__( 'Settings', 'order-status-for-woocommerce' ) .
			'</a>';
			return $views;
		}

		/**
		 * List row actions.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param array   $actions Actions.
		 * @param WP_Post $post    Post.
		 *
		 * @return array
		 */
		public function list_row_actions( $actions, $post ) {
			return ( 'wfwp_wc_order_status' === $post->post_type ? array_intersect_key( $actions, array( 'edit' => true ) ) : $actions );
		}

		/**
		 * Get badge html.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param WFWP_WC_Shop_Order_Status $status Status.
		 *
		 * @return string
		 */
		public function get_badge_html( $status ) {
			return '<span class="wfwp-wcos-badge" style="color:' . esc_attr( sanitize_hex_color( $status->text_color ) ) .
				';background-color:' . esc_attr( sanitize_hex_color( $status->bg_color ) ) . '">' .
				esc_html( '' !== $status->title && 'auto-draft' !== get_post_status( $status->post_id ) ? $status->title : __( 'Status', 'order-status-for-woocommerce' ) ) .
			'</span>';
		}

		/**
		 * Escape textarea.
		 *
		 * The value is saved as HTML, where "&" is kept as a code. It is shown as it was typed.
		 *
		 * @version 2.1.0
		 * @since   2.1.0
		 *
		 * @param string $value Value.
		 *
		 * @return string
		 */
		public function escape_textarea( $value ) {
			return htmlspecialchars( preg_replace( '/&amp;(?!#?[a-zA-Z0-9]+;)/', '&', $value ), ENT_QUOTES, 'UTF-8' );
		}

		/**
		 * Get meta box allowed html.
		 *
		 * @version 2.1.0
		 * @since   2.0.0
		 *
		 * @todo (v2.0.0) allowed html: double-check?
		 */
		public function get_meta_box_allowed_html() {
			$allowed_html = array(
				'input'  => array(
					'type'        => true,
					'id'          => true,
					'aria-label'  => true,
					'name'        => true,
					'style'       => true,
					'value'       => true,
					'class'       => true,
					'readonly'    => true,
					'placeholder' => true,
					'disabled'    => true,
					'checked'     => true,
				),
				'label'  => array(
					'for' => true,
				),
				'select' => array(
					'id'       => true,
					'name'     => true,
					'style'    => true,
					'class'    => true,
					'disabled' => true,
				),
				'option' => array(
					'value'    => true,
					'selected' => true,
				),
			);

			$allowed_post_html                 = wp_kses_allowed_html( 'post' );
			$allowed_post_html['a']['onclick'] = true;

			return array_merge(
				$allowed_post_html,
				$allowed_html
			);
		}

		/**
		 * Save meta box.
		 *
		 * @version 2.1.0
		 * @since   1.0.0
		 *
		 * @param int $post_id Post ID.
		 */
		public function save_meta_box( $post_id ) {
			if (
				! isset( $_POST['_wfwp_wc_order_status_save_nonce'] ) ||
				! wp_verify_nonce(
					sanitize_text_field( wp_unslash( $_POST['_wfwp_wc_order_status_save_nonce'] ) ),
					'wfwp_wc_order_status_save'
				)
			) {
				return;
			}

			// WooCommerce lets the shop edit "Pending payment" and "On hold" orders, so a new override starts the same way.
			$is_new_editable_override = (
				! metadata_exists( 'post', $post_id, '_is_order_editable' ) &&
				in_array( get_post_field( 'post_name', $post_id ), array( 'pending', 'on-hold' ), true )
			);

			foreach ( $this->get_options( $post_id ) as $section_id => $section ) {
				foreach ( $section['options'] as $option ) {
					if (
						'title' === $option['type'] ||
						! empty( $option['readonly'] ) ||
						$this->is_locked( $option )
					) {
						continue;
					}

					$value = (
						isset( $_POST[ $option['id'] ] ) ?
						wp_kses_post( wp_unslash( $_POST[ $option['id'] ] ) ) :
						( $option['default'] ?? '' )
					);
					if ( 'is_order_editable' === $option['id'] && $is_new_editable_override ) {
						$value = 'yes';
					}
					update_post_meta( $post_id, '_' . $option['id'], wp_slash( $value ) );
				}
			}
		}
	}

endif;

return new WFWP_WC_Order_Status_Admin();
