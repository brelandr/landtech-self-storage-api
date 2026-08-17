<?php
/**
 * WebSelfStorage API path version (v3 or v4) for the free plugin client.
 *
 * @package LandTech_Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Active WSS API path version for production requests.
 *
 * Override in wp-config.php: define( 'LANDTECH_SELFSTORAGE_WSS_API_VERSION', 'v4' );
 * When Premium is active, the shared option `selfstorage_wss_api_version` is used.
 *
 * @return string `v3` or `v4`.
 */
function landtech_selfstorage_get_wss_api_version() {
	if ( defined( 'LANDTECH_SELFSTORAGE_WSS_API_VERSION' ) ) {
		return ( 'v4' === (string) LANDTECH_SELFSTORAGE_WSS_API_VERSION ) ? 'v4' : 'v3';
	}

	if ( function_exists( 'selfstorage_get_wss_api_version' ) ) {
		return selfstorage_get_wss_api_version();
	}

	$saved = get_option( 'selfstorage_wss_api_version', 'v3' );

	/**
	 * Filter the WebSelfStorage API path version used for live requests.
	 *
	 * @param string $version `v3` or `v4`.
	 */
	$filtered = apply_filters( 'landtech_selfstorage_wss_api_version', $saved );

	return ( 'v4' === (string) $filtered ) ? 'v4' : 'v3';
}
