<?php
/**
 * Order Status for WooCommerce - Options
 *
 * @version 2.1.0
 * @since   1.0.0
 *
 * @author WPFactory
 *
 * @package WPFactory\WC_Order_Status
 */

defined( 'ABSPATH' ) || exit;

return apply_filters(
	'wfwp_wc_order_status_options',
	array(
		'main_data'              => array(
			'title'   => __( 'Status Slug', 'order-status-for-woocommerce' ),
			'desc'    => __( 'Status slug cannot be edited.', 'order-status-for-woocommerce' ),
			'options' => array(
				'slug' => array(
					'id'       => 'slug',
					'type'     => 'text',
					'css'      => 'width:100%',
					'readonly' => true,
				),
			),
		),
		'styling_options'        => array(
			'title'   => __( 'Styling Options', 'order-status-for-woocommerce' ),
			'desc'    => __( 'Styling options are visible in "Status" column and on order preview page.', 'order-status-for-woocommerce' ) . ' %badge%',
			'options' => array(
				'text_color' => array(
					'title'   => __( 'Text color', 'order-status-for-woocommerce' ),
					'id'      => 'text_color',
					'type'    => 'color',
					'default' => '#000000',
				),
				'bg_color'   => array(
					'title'   => __( 'Background color', 'order-status-for-woocommerce' ),
					'id'      => 'bg_color',
					'type'    => 'color',
					'default' => '#999999',
				),
			),
		),
		'general_options'        => array(
			'title'   => __( 'General Options', 'order-status-for-woocommerce' ),
			'options' => array(
				'is_bulk_action' => array(
					'title'   => __( 'Add to order bulk actions', 'order-status-for-woocommerce' ),
					'id'      => 'is_bulk_action',
					'type'    => 'select',
					'default' => 'yes',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'is_report'      => array(
					'title'   => __( 'Add to reports', 'order-status-for-woocommerce' ),
					'id'      => 'is_report',
					'help'    => __( 'Count these orders in "WooCommerce > Reports". "Analytics" has its own list of statuses in its settings.', 'order-status-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'yes',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
			),
		),
		'action_buttons_options' => array(
			'title'   => __( 'Action Buttons Options', 'order-status-for-woocommerce' ),
			'desc'    => sprintf(
				/* Translators: %s: Settings link. */
				__( 'To show the "Processing" and "Complete" buttons for orders with this status, see %s.', 'order-status-for-woocommerce' ),
				'<a href="' . admin_url( 'admin.php?page=wc-settings&tab=wfwp_wc_order_status' ) . '">' . __( 'Settings', 'order-status-for-woocommerce' ) . '</a>'
			),
			'options' => array(
				'is_order_list_action'     => array(
					'title'   => __( 'Add to order list action buttons', 'order-status-for-woocommerce' ),
					'id'      => 'is_order_list_action',
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'order_list_icon'          => array(
					'title'   => (
						__( 'Order list icon', 'order-status-for-woocommerce' ) .
						' [<a target="_blank" href="' . wfwp_wc_order_status()->plugin_url() . '/assets/woocommerce-icons/demo.html">' .
							__( 'icon codes', 'order-status-for-woocommerce' ) .
						'</a>]' .
						' <span class="view %slug%"></span>'
					),
					'id'      => 'order_list_icon',
					'help'    => __( 'Open the icon list, and copy the code under the icon.', 'order-status-for-woocommerce' ),
					'type'    => 'text',
					'default' => 'e011',
				),
				'order_list_icon_color'    => array(
					'title'   => __( 'Order list icon color', 'order-status-for-woocommerce' ),
					'id'      => 'order_list_icon_color',
					'type'    => 'color',
					'default' => '#999999',
				),
				'order_list_icon_bg_color' => array(
					'title'   => __( 'Order list icon background color', 'order-status-for-woocommerce' ),
					'id'      => 'order_list_icon_bg_color',
					'type'    => 'color',
					'default' => '#ffffff',
				),
				'is_order_preview_action'  => array(
					'title'   => __( 'Add to admin order preview action buttons', 'order-status-for-woocommerce' ),
					'id'      => 'is_order_preview_action',
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
			),
		),
		'order_options'          => array(
			'title'   => __( 'Order Options', 'order-status-for-woocommerce' ),
			'options' => array(
				'is_order_editable'          => array(
					'title'   => __( 'Is order editable', 'order-status-for-woocommerce' ),
					'id'      => 'is_order_editable',
					'help'    => __( 'Items and prices can be changed in the order. WooCommerce allows it for "Pending payment" and "On hold" only.', 'order-status-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'is_order_paid'              => array(
					'title'   => __( 'Is order paid', 'order-status-for-woocommerce' ),
					'id'      => 'is_order_paid',
					'help'    => __( 'Use it for statuses after the payment, for example "Packed".', 'order-status-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'is_order_valid_for_payment' => array(
					'title'   => __( 'Is order valid for payment', 'order-status-for-woocommerce' ),
					'id'      => 'is_order_valid_for_payment',
					'help'    => __( 'Customers can pay for the order. After the payment, it changes to "Processing" or "Completed".', 'order-status-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'do_set_order_date_paid'     => array(
					'title'   => __( 'Set order "date paid" on status update', 'order-status-for-woocommerce' ),
					'id'      => 'do_set_order_date_paid',
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'do_download_permissions'    => array(
					'title'   => __( 'Download permissions', 'order-status-for-woocommerce' ),
					'id'      => 'do_download_permissions',
					'help'    => __( 'Customers can download the files they bought.', 'order-status-for-woocommerce' ),
					'type'    => 'select',
					'default' => 'no',
					'options' => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
				),
				'stock_action'               => array(
					'title'             => __( 'Stock', 'order-status-for-woocommerce' ),
					'id'                => 'stock_action',
					'help'              => __( 'What happens to the stock of the ordered products when an order gets this status. It is never taken twice.', 'order-status-for-woocommerce' ),
					'type'              => 'select',
					'default'           => 'none',
					'options'           => array(
						'none'     => __( 'No change', 'order-status-for-woocommerce' ),
						'reduce'   => __( 'Take from stock', 'order-status-for-woocommerce' ),
						'increase' => __( 'Give back to stock', 'order-status-for-woocommerce' ),
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
			),
		),
		'email_options'          => array(
			'title'   => __( 'Email Options', 'order-status-for-woocommerce' ),
			'desc'    =>
				apply_filters(
					'wfwp_wc_order_status_settings',
					'<div class="wfwp-wcos-pro-head"><span>' .
						__( 'Send your own email to the customer or to your team when an order gets this status.', 'order-status-for-woocommerce' ) .
					'</span> <a class="button" target="_blank" href="https://wpfactory.com/item/order-status-for-woocommerce/">' .
						__( 'Unlock with Pro', 'order-status-for-woocommerce' ) .
					'</a></div>'
				) .
				sprintf(
					/* Translators: %s: Placeholder list. */
					__( 'Placeholders in <strong>subject</strong>, <strong>heading</strong> and <strong>content</strong>: %s', 'order-status-for-woocommerce' ),
					'<code>' . implode(
						'</code>, <code>',
						array(
							'{order_id}',
							'{order_number}',
							'{order_date}',
							'{order_billing_first_name}',
							'{order_billing_last_name}',
							'{order_pay_url}',
							'{site_title}',
							'{status_to}',
							'{status_to_title}',
							'{status_from}',
							'{status_from_title}',
						)
					) . '</code>'
				) . '<br>' .
				sprintf(
					/* Translators: %s: Placeholder name. */
					__( 'Additional placeholder in <strong>heading</strong> and <strong>content</strong>: %s', 'order-status-for-woocommerce' ),
					'<code>' . implode( '</code>, <code>', array( '{order_details}' ) ) . '</code>'
				) . '<br>' .
				sprintf(
					/* Translators: %s: Placeholder list. */
					__( 'Placeholders in email <strong>address</strong>: %s', 'order-status-for-woocommerce' ),
					'<code>' . implode( '</code>, <code>', array( '%customer%', '%admin%' ) ) . '</code>'
				),
			'options' => array(
				'do_send_email' => array(
					'title'             => __( 'Send email on status change', 'order-status-for-woocommerce' ),
					'id'                => 'do_send_email',
					'type'              => 'select',
					'default'           => 'no',
					'options'           => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
				'email_address' => array(
					'title'             => __( 'Email address', 'order-status-for-woocommerce' ),
					'id'                => 'email_address',
					/* Translators: %customer% is a placeholder, please do not translate it. */
					'help'              => __( 'Use %customer% for the customer. If it is empty, the email goes to the shop admin only. Separate addresses with commas.', 'order-status-for-woocommerce' ),
					'type'              => 'text',
					'css'               => 'width:100%',
					'default'           => '',
					'placeholder'       => get_option( 'admin_email' ),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
				'email_subject' => array(
					'title'             => __( 'Subject', 'order-status-for-woocommerce' ),
					'id'                => 'email_subject',
					'type'              => 'text',
					'css'               => 'width:100%',
					'default'           => sprintf(
						/* Translators: %1$s: Site Title placeholder, %2$s: Order Number placeholder, %3$s: Status Title placeholder, %4$s: Order Date placeholder. */
						__( '%1$s Order %2$s status changed to %3$s - %4$s', 'order-status-for-woocommerce' ),
						'[{site_title}]',
						'#{order_number}',
						'{status_to_title}',
						'{order_date}'
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
				'do_wrap_email' => array(
					'title'             => __( 'Wrap in WooCommerce template', 'order-status-for-woocommerce' ),
					'id'                => 'do_wrap_email',
					'type'              => 'select',
					'default'           => 'yes',
					'options'           => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
				'email_heading' => array(
					'title'             => __( 'WooCommerce template heading', 'order-status-for-woocommerce' ),
					'id'                => 'email_heading',
					'type'              => 'text',
					'css'               => 'width:100%',
					'default'           => sprintf(
						/* Translators: %s: Status Title placeholder. */
						__( 'Order status changed to %s', 'order-status-for-woocommerce' ),
						'{status_to_title}'
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
				'email_content' => array(
					'title'             => __( 'Content', 'order-status-for-woocommerce' ),
					'id'                => 'email_content',
					'type'              => 'textarea',
					'css'               => 'width:100%;height:200px',
					'default'           => sprintf(
						/* Translators: %1$s: Order Number placeholder, %2$s: Status Title placeholder, %3$s: Status Title placeholder. */
						__( 'Order %1$s status changed from %2$s to %3$s.', 'order-status-for-woocommerce' ),
						'#{order_number}',
						'{status_from_title}',
						'{status_to_title}'
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
				'email_line_breaks' => array(
					'title'             => __( 'Keep line breaks in the content', 'order-status-for-woocommerce' ),
					'id'                => 'email_line_breaks',
					'help'              => __( 'Turn it on if you write plain text. Turn it off if your content is HTML.', 'order-status-for-woocommerce' ),
					'type'              => 'select',
					'default'           => 'no',
					'options'           => array(
						'no'  => __( 'No', 'order-status-for-woocommerce' ),
						'yes' => __( 'Yes', 'order-status-for-woocommerce' ),
					),
					'custom_attributes' => apply_filters( 'wfwp_wc_order_status_settings', 'disabled="disabled"' ),
				),
			),
		),
		'admin_note'             => array(
			'title'   => __( 'Admin Note', 'order-status-for-woocommerce' ),
			'desc'    => __( 'Admin note is visible on current page only.', 'order-status-for-woocommerce' ),
			'context' => 'side',
			'options' => array(
				'admin_note' => array(
					'id'      => 'admin_note',
					'type'    => 'textarea',
					'css'     => 'width:100%;height:100px',
					'default' => '',
				),
			),
		),
		'actions'                => array(
			'title'   => __( 'Actions', 'order-status-for-woocommerce' ),
			'desc'    => '<p>%orders% ' .
				'<a href="' . admin_url( 'edit.php?post_status=wc-%slug%&post_type=shop_order' ) . '" target="_blank">' .
					__( 'View orders', 'order-status-for-woocommerce' ) .
				'</a></p>' .
				'<p><a class="wfwp-wcos-delete"' .
					' href="' . admin_url( '?wfwp_wcos_delete=__wfwp_wcos_post_id__&wfwp_wcos_nonce=%delete_nonce%' ) . '"' .
					' onclick="return confirm(\'%delete_confirm%\')"' .
				'>' .
					__( 'Delete status', 'order-status-for-woocommerce' ) .
				'</a></p>',
			'fallback_desc' => '<p>%fallback%</p>' .
				'<p><a class="wfwp-wcos-delete" id="wfwp_wcos_delete_fallback"' .
					' href="' . admin_url( '?wfwp_wcos_delete_fallback=__wfwp_wcos_post_id__&wfwp_wcos_delete_fallback_status=on-hold&wfwp_wcos_nonce=%delete_fallback_nonce%' ) . '"' .
					' onclick="return confirm(\'' . esc_js( __( 'Are you sure?', 'order-status-for-woocommerce' ) ) . '\')"' .
				'>' .
					__( 'Delete status with fallback', 'order-status-for-woocommerce' ) .
				'</a></p>',
			'context' => 'side',
			'options' => array(),
		),
	)
);
