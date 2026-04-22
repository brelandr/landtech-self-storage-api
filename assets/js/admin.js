/**
 * Admin JavaScript for LandTech Self Storage API
 */
(function($) {
	'use strict';

	$(document).ready(function() {
		// Handle test connection button
		$('form').on('submit', function(e) {
			if ($(this).find('input[name="landtech_selfstorage_test_connection"]').length) {
				e.preventDefault();
				testApiConnection();
			}
		});
	});

	/**
	 * Test API connection via AJAX
	 */
	function testApiConnection() {
		var $result = $('#landtech-selfstorage-test-result');
		$result.html('<p>' + landtechSelfStorageAdmin.testing + '</p>').removeClass('success error').show();

		$.ajax({
			url: landtechSelfStorageAdmin.ajaxurl,
			type: 'POST',
			data: {
				action: 'landtech_selfstorage_test_connection',
				nonce: landtechSelfStorageAdmin.nonce
			},
			success: function(response) {
				if (response.success) {
					$result.removeClass('error').addClass('success').html('<p>' + response.data.message + '</p>');
				} else {
					$result.removeClass('success').addClass('error').html('<p>' + response.data.message + '</p>');
				}
			},
			error: function() {
				$result.removeClass('success').addClass('error').html('<p>' + landtechSelfStorageAdmin.error + '</p>');
			}
		});
	}
})(jQuery);

