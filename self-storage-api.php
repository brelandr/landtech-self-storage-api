<?php
/**
 * Plugin Name: Self Storage API
 * Plugin URI: https://wordpress.org/plugins/self-storage-api/
 * Description: Integrate with U-Haul Self-Storage Affiliate Network (WebSelfStorage API) to display storage facility information and available units on your WordPress site. Perfect for U-Haul self storage facility website owners.
 * Version: 1.0.0
 * Author: Randy Breland (Land Tech Web Designs, Corp)
 * Author URI: https://landtechwebdesigns.com
 * Contributors: brelandr
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: self-storage-api
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * Tested up to: 6.9
 *
 * @package Self_Storage_API
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'SELFSTORAGE_API_VERSION', '1.0.0' );
define( 'SELFSTORAGE_API_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SELFSTORAGE_API_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SELFSTORAGE_API_PLUGIN_FILE', __FILE__ );
define( 'SELFSTORAGE_API_BASE_URL', 'https://api.webselfstorage.com' );
define( 'SELFSTORAGE_API_PREMIUM_URL', 'https://landtechwebdesigns.com/product/self-storage-api-premium/' );

// Include required files.
require_once SELFSTORAGE_API_PLUGIN_DIR . 'includes/class-selfstorage-api-client.php';
require_once SELFSTORAGE_API_PLUGIN_DIR . 'includes/class-selfstorage-admin.php';
require_once SELFSTORAGE_API_PLUGIN_DIR . 'includes/class-selfstorage-shortcodes.php';

/**
 * Main plugin class
 */
class Self_Storage_API {

	/**
	 * Instance of this class
	 *
	 * @var Self_Storage_API
	 */
	private static $instance = null;

	/**
	 * Get instance of this class
	 *
	 * @return Self_Storage_API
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
			new SelfStorage_Admin();
		}

		// Initialize shortcodes (frontend).
		new SelfStorage_Shortcodes();
	}
}

/**
 * Initialize the plugin
 *
 * @return Self_Storage_API
 */
function self_storage_api_init() {
	return Self_Storage_API::get_instance();
}

// Start the plugin.
self_storage_api_init();
