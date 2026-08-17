<?php
/**
 * Plugin Name: LandTech Self Storage API
 * Plugin URI: https://wordpress.org/plugins/landtech-self-storage-api/
 * Description: Integrate with the WebSelfStorage API (U-Haul Self-Storage Affiliate Network) to display storage facility information and available units on your WordPress site. Perfect for self storage facility website owners.
 * Version: 1.0.5
 * Author: Randy Breland (Land Tech Web Designs, Corp)
 * Author URI: https://landtechwebdesigns.com
 * Contributors: brelandr
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: landtech-self-storage-api
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Tested up to: 7.1
 *
 * @package LandTech_Self_Storage_API
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'LANDTECH_SELFSTORAGE_VERSION', '1.0.5' );
define( 'LANDTECH_SELFSTORAGE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LANDTECH_SELFSTORAGE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'LANDTECH_SELFSTORAGE_PLUGIN_FILE', __FILE__ );
define( 'LANDTECH_SELFSTORAGE_API_BASE_URL', 'https://api.webselfstorage.com' );
define( 'LANDTECH_SELFSTORAGE_PREMIUM_URL', 'https://landtechwebdesigns.com/product/self-storage-api-premium/' );

/**
 * Load translations from wp-content/languages/plugins/ or the plugin languages/ directory.
 *
 * @return void
 */
function landtech_selfstorage_load_textdomain() {
	load_plugin_textdomain(
		'landtech-self-storage-api',
		false,
		dirname( plugin_basename( LANDTECH_SELFSTORAGE_PLUGIN_FILE ) ) . '/languages'
	);
}
add_action( 'plugins_loaded', 'landtech_selfstorage_load_textdomain', 1 );

// Include required files.
require_once LANDTECH_SELFSTORAGE_PLUGIN_DIR . 'includes/landtech-wss-api-version.php';
require_once LANDTECH_SELFSTORAGE_PLUGIN_DIR . 'includes/class-selfstorage-api-client.php';
require_once LANDTECH_SELFSTORAGE_PLUGIN_DIR . 'includes/class-selfstorage-admin.php';
require_once LANDTECH_SELFSTORAGE_PLUGIN_DIR . 'includes/class-selfstorage-shortcodes.php';
require_once LANDTECH_SELFSTORAGE_PLUGIN_DIR . 'includes/class-landtech-wss-api-shortcodes.php';

/**
 * Main plugin class
 */
class LandTech_Self_Storage_API {

	/**
	 * Instance of this class
	 *
	 * @var LandTech_Self_Storage_API
	 */
	private static $instance = null;

	/**
	 * Get instance of this class
	 *
	 * @return LandTech_Self_Storage_API
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize hooks
	 */
	private function init_hooks() {
		// Initialize admin.
		if ( is_admin() ) {
			new LandTech_SelfStorage_Admin();
		}

		// Initialize shortcodes (frontend).
		new LandTech_SelfStorage_Shortcodes();
		new LandTech_WSS_API_Shortcodes();
	}
}

/**
 * Whether Self Storage API Premium is active (no hard dependency on Premium classes).
 *
 * @return bool
 */
function landtech_selfstorage_is_premium_active() {
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	return is_plugin_active( 'self-storage-api-premium/self-storage-api-premium.php' );
}

/**
 * Format admin HTML for v3/v4 API version connectivity probe.
 *
 * @param array<string,mixed> $probe From compare_api_version_connectivity().
 * @return string Safe HTML for admin notices / AJAX.
 */
function landtech_selfstorage_format_api_version_probe_admin_html( $probe ) {
	if ( ! is_array( $probe ) ) {
		return '';
	}

	$items = array();
	foreach ( array( 'v3', 'v4' ) as $ver ) {
		if ( empty( $probe[ $ver ] ) || ! is_array( $probe[ $ver ] ) ) {
			continue;
		}
		$row = $probe[ $ver ];
		if ( ! empty( $row['live'] ) ) {
			$items[] = sprintf(
				/* translators: 1: API version label (V3 or V4), 2: HTTP status code */
				__( 'API %1$s: reachable (HTTP %2$d).', 'landtech-self-storage-api' ),
				strtoupper( $ver ),
				(int) ( $row['http_code'] ?? 0 )
			);
		} else {
			$err = ( isset( $row['error'] ) && '' !== trim( (string) $row['error'] ) )
				? (string) $row['error']
				: __( 'not reachable', 'landtech-self-storage-api' );
			$items[] = sprintf(
				/* translators: 1: API version label, 2: error text, 3: HTTP status code */
				__( 'API %1$s: %2$s (HTTP %3$d).', 'landtech-self-storage-api' ),
				strtoupper( $ver ),
				$err,
				(int) ( $row['http_code'] ?? 0 )
			);
		}
	}

	if ( ! empty( $probe['v4_live'] ) ) {
		$active = function_exists( 'landtech_selfstorage_get_wss_api_version' ) ? landtech_selfstorage_get_wss_api_version() : 'v3';
		if ( 'v4' === $active ) {
			$items[] = __( 'WebSelfStorage API v4 is live and selected for production requests.', 'landtech-self-storage-api' );
		} else {
			$items[] = __( 'WebSelfStorage API v4 is live for your API key. Set v4 in Premium Reservation settings or define LANDTECH_SELFSTORAGE_WSS_API_VERSION in wp-config.php.', 'landtech-self-storage-api' );
		}
	} elseif ( ! empty( $probe['v3_live'] ) ) {
		$items[] = __( 'API v3 works; v4 did not return success. Continue using v3.', 'landtech-self-storage-api' );
	}

	if ( empty( $items ) ) {
		return '';
	}

	$html = '<p><strong>' . esc_html__( 'API version probe', 'landtech-self-storage-api' ) . '</strong></p><ul>';
	foreach ( $items as $line ) {
		$html .= '<li>' . esc_html( $line ) . '</li>';
	}
	$html .= '</ul>';

	return $html;
}

/**
 * Initialize the plugin
 *
 * @return LandTech_Self_Storage_API
 */
function landtech_selfstorage_init() {
	return LandTech_Self_Storage_API::get_instance();
}

// Start the plugin.
landtech_selfstorage_init();
