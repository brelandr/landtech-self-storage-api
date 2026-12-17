<?php
/**
 * Access control for administrator-only WSS diagnostic shortcodes.
 *
 * Prevents lower-privilege authors from embedding [wss_api_*] or
 * [landtech_wss_location_sizes] in posts that an administrator later previews,
 * which would run API calls (including POST) with the site API key or leak
 * sensitive JSON into HTML contexts (e.g. attribute shortcode expansion).
 *
 * @package LandTech_Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether WSS admin diagnostic shortcodes may execute in this request.
 *
 * Requires:
 * - Logged-in viewer with manage_options.
 * - Post author also has manage_options (blocks Contributor/Author weaponized previews).
 *
 * When there is no current post (widgets, some block templates), defaults to deny.
 * Use filter landtech_selfstorage_wss_admin_shortcode_allow_without_post to opt in.
 *
 * @return bool
 */
function landtech_selfstorage_wss_admin_shortcode_allowed() {
	if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
		return false;
	}

	$post_id = (int) get_the_ID();
	if ( $post_id <= 0 ) {
		/**
		 * Allow diagnostic shortcodes outside a singular post context.
		 *
		 * Default false — widgets or FSE parts must not trigger API calls for any admin viewer.
		 *
		 * @param bool $allow Whether to allow execution without a post ID.
		 */
		return (bool) apply_filters( 'landtech_selfstorage_wss_admin_shortcode_allow_without_post', false );
	}

	$author_id = (int) get_post_field( 'post_author', $post_id );
	if ( $author_id <= 0 ) {
		return false;
	}

	return user_can( $author_id, 'manage_options' );
}