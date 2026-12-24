/**
 * Order Status for WooCommerce - Admin JS
 *
 * @version 1.0.0
 * @since   1.0.0
 *
 * @author WPFactory
 */

jQuery(document).ready(function () {
	/**
	 * Make title required.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	jQuery('[id^="titlediv"]').find("#title").prop("required", true);
});

jQuery("#publish, #save-post").click(function () {
	/**
	 * Validate title.
	 *
	 * @version 1.0.0
	 * @since   1.0.0
	 */
	var value = jQuery('[id^="titlediv"]').find("#title").val();
	if (value.length < 1) {
		return false;
	} else if (jQuery.isNumeric(value.charAt(0))) {
		alert(wfwp_wcos_admin_object.start_with_number_error_message);
		return false;
	}
});

jQuery(document).ready(function ($) {
	/**
	 * Send the chosen status with the "Delete status with fallback" link.
	 *
	 * @version 2.1.0
	 * @since   2.1.0
	 */
	$("#wfwp_wcos_fallback").on("change", function () {
		var link = $("#wfwp_wcos_delete_fallback");
		link.attr("href", link.attr("href").replace(/(delete_fallback_status=)[^&]*/, "$1" + encodeURIComponent($(this).val())));
	}).trigger("change");

	/**
	 * Show the colors and the title in the preview.
	 *
	 * @version 2.1.0
	 * @since   2.1.0
	 */
	$("#text_color, #bg_color").on("input", function () {
		$(".wfwp-wcos-badge").css("text_color" === this.id ? "color" : "background-color", $(this).val());
	});
	$("#title").on("input", function () {
		if ($(this).val()) {
			$(".wfwp-wcos-badge").text($(this).val());
		}
	});
});
