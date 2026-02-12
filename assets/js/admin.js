/**
 * Admin JavaScript for Self Storage API
 */
(function($) {
	'use strict';

	$(document).ready(function() {
		// Handle test connection button
		$('form').on('submit', function(e) {
			if ($(this).find('input[name="self_storage_api_test_connection"]').length) {
				e.preventDefault();
				testApiConnection();
			}
		});
	});

	/**
	 * Test API connection via AJAX
	 */
	function testApiConnection() {
		var $result = $('#self-storage-api-test-result');
		$result.html('<p>' + selfStorageApiAdmin.testing + '</p>').removeClass('success error').show();

		$.ajax({
			url: selfStorageApiAdmin.ajaxurl,
			type: 'POST',
			data: {
				action: 'self_storage_api_test_connection',
				nonce: selfStorageApiAdmin.nonce
			},
			success: function(response) {
				if (response.success) {
					$result.removeClass('error').addClass('success').html('<p>' + response.data.message + '</p>');
				} else {
					$result.removeClass('success').addClass('error').html('<p>' + response.data.message + '</p>');
				}
			},
			error: function() {
				$result.removeClass('success').addClass('error').html('<p>' + selfStorageApiAdmin.error + '</p>');
			}
		});
	}
})(jQuery);

