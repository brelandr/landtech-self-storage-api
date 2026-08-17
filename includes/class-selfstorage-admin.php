<?php
/**
 * Admin interface for LandTech Self Storage API plugin
 *
 * @package LandTech_Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class
 */
class LandTech_SelfStorage_Admin {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Run after default priority 10 so Self Storage API Premium can register its top-level menu first.
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ), 20 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'admin_notices', array( $this, 'display_upgrade_notice' ) );
		add_action( 'wp_ajax_landtech_selfstorage_test_connection', array( $this, 'ajax_test_connection' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		$parent = apply_filters( 'landtech_selfstorage_parent_menu_slug', null );

		$page_title = __( 'LandTech Self Storage', 'landtech-self-storage-api' );
		$menu_title = is_string( $parent ) && '' !== $parent
			? __( 'Core API settings', 'landtech-self-storage-api' )
			: __( 'LandTech Storage', 'landtech-self-storage-api' );
		$capability = 'manage_options';
		$menu_slug  = 'landtech-self-storage-api';
		$callback   = array( $this, 'render_settings_page' );
		$icon       = 'dashicons-building';
		$position   = 30;

		if ( is_string( $parent ) && '' !== $parent ) {
			add_submenu_page( $parent, $page_title, $menu_title, $capability, $menu_slug, $callback );
		} else {
			add_menu_page( $page_title, $menu_title, $capability, $menu_slug, $callback, $icon, $position );
		}
	}

	/**
	 * Whether the current admin $hook is this plugin's API settings page (top-level or under another menu).
	 *
	 * @param string $hook Current admin page hook.
	 * @return bool
	 */
	private function is_landtech_settings_admin_hook( $hook ) {
		if ( 'toplevel_page_landtech-self-storage-api' === $hook ) {
			return true;
		}
		if ( is_string( $hook ) && false !== strpos( $hook, '_page_landtech-self-storage-api' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Whether the current screen is this plugin's API settings page.
	 *
	 * @param \WP_Screen $screen Admin screen.
	 * @return bool
	 */
	private function is_landtech_settings_screen( $screen ) {
		$id = $screen->id;
		if ( 'toplevel_page_landtech-self-storage-api' === $id ) {
			return true;
		}
		if ( is_string( $id ) && false !== strpos( $id, '_page_landtech-self-storage-api' ) ) {
			return true;
		}
		return false;
	}

	/**
	 * True when Self Storage API Premium is active (by plugin basename, no hard dependency on Premium classes).
	 *
	 * @return bool
	 */
	private function is_self_storage_premium_active() {
		return landtech_selfstorage_is_premium_active();
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting(
			'landtech_selfstorage_settings',
			'landtech_selfstorage_api_key',
			array(
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		register_setting(
			'landtech_selfstorage_settings',
			'landtech_selfstorage_entity_id',
			array(
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		add_settings_section(
			'landtech_selfstorage_main_section',
			__( 'API Configuration', 'landtech-self-storage-api' ),
			array( $this, 'render_section_description' ),
			'landtech-self-storage-api'
		);

		add_settings_field(
			'landtech_selfstorage_api_key',
			__( 'API Key', 'landtech-self-storage-api' ),
			array( $this, 'render_api_key_field' ),
			'landtech-self-storage-api',
			'landtech_selfstorage_main_section'
		);

		add_settings_field(
			'landtech_selfstorage_entity_id',
			__( 'Entity ID', 'landtech-self-storage-api' ),
			array( $this, 'render_entity_id_field' ),
			'landtech-self-storage-api',
			'landtech_selfstorage_main_section'
		);
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		printf(
			'<p>%s</p>',
			esc_html__( 'Enter your WebSelfStorage API credentials below. You can obtain these from your U-Haul Self-Storage Affiliate Network account.', 'landtech-self-storage-api' )
		);
	}

	/**
	 * Render API key field
	 */
	public function render_api_key_field() {
		$api_key = get_option( 'landtech_selfstorage_api_key', '' );
		?>
		<input type="text" 
			id="landtech_selfstorage_api_key" 
			name="landtech_selfstorage_api_key" 
			value="<?php echo esc_attr( $api_key ); ?>" 
			class="regular-text" 
			placeholder="<?php esc_attr_e( 'Enter your API key', 'landtech-self-storage-api' ); ?>" />
		<p class="description">
			<?php esc_html_e( 'Your WebSelfStorage API key. This is required to connect to the API.', 'landtech-self-storage-api' ); ?>
		</p>
		<?php
	}

	/**
	 * Render entity ID field
	 */
	public function render_entity_id_field() {
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );
		?>
		<input type="text" 
			id="landtech_selfstorage_entity_id" 
			name="landtech_selfstorage_entity_id" 
			value="<?php echo esc_attr( $entity_id ); ?>" 
			class="regular-text" 
			placeholder="<?php esc_attr_e( 'Enter your Entity ID (e.g., 019109)', 'landtech-self-storage-api' ); ?>" />
		<p class="description">
			<?php esc_html_e( 'Your facility Entity ID. This is typically a 6-digit number (e.g., 019109). If left empty, the plugin will attempt to retrieve it from the API.', 'landtech-self-storage-api' ); ?>
		</p>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( ! $this->is_landtech_settings_admin_hook( $hook ) ) {
			return;
		}

		wp_enqueue_style(
			'landtech-selfstorage-admin',
			LANDTECH_SELFSTORAGE_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			LANDTECH_SELFSTORAGE_VERSION
		);

		wp_enqueue_script(
			'landtech-selfstorage-admin',
			LANDTECH_SELFSTORAGE_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			LANDTECH_SELFSTORAGE_VERSION,
			true
		);

		// Add AJAX handler for test connection.
		add_action( 'wp_ajax_landtech_selfstorage_test_connection', array( $this, 'ajax_test_connection' ) );

		wp_localize_script(
			'landtech-selfstorage-admin',
			'landtechSelfStorageAdmin',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'landtech_selfstorage_admin_nonce' ),
				'testing' => esc_html__( 'Testing connection...', 'landtech-self-storage-api' ),
				'error'   => esc_html__( 'An error occurred. Please try again.', 'landtech-self-storage-api' ),
			)
		);
	}

	/**
	 * Display upgrade notice
	 */
	public function display_upgrade_notice() {
		$screen = get_current_screen();
		if ( ! $screen || ! $this->is_landtech_settings_screen( $screen ) ) {
			return;
		}
		if ( $this->is_self_storage_premium_active() ) {
			return;
		}

		?>
		<div class="notice notice-info is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Upgrade to Premium', 'landtech-self-storage-api' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Premium plugin URL */
					wp_kses_post( __( 'Get access to advanced features like multi-facility support, reservation forms, waiting lists, analytics, and more. <a href="%s" target="_blank">Learn more about Premium</a>', 'landtech-self-storage-api' ) ),
					esc_url( LANDTECH_SELFSTORAGE_PREMIUM_URL )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle form submission: verify nonce first (Golden Nonce pattern).
		if ( isset( $_POST['landtech_selfstorage_test_nonce'] ) ) {
			check_admin_referer( 'landtech_selfstorage_test_connection', 'landtech_selfstorage_test_nonce' );
			$this->test_api_connection();
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php if ( ! $this->is_self_storage_premium_active() ) { ?>
			<div class="landtech-selfstorage-upgrade-banner" style="background: #fff; border: 2px solid #2271b1; border-radius: 4px; padding: 20px; margin: 20px 0;">
				<h2 style="margin-top: 0;">
					<?php esc_html_e( 'Unlock Premium Features', 'landtech-self-storage-api' ); ?>
				</h2>
				<p>
					<?php
					printf(
						/* translators: %s: Premium plugin URL */
						wp_kses_post( __( 'The free version includes basic API connectivity and unit display. <a href="%s" target="_blank">Upgrade to Premium</a> for advanced features:', 'landtech-self-storage-api' ) ),
						esc_url( LANDTECH_SELFSTORAGE_PREMIUM_URL )
					);
					?>
				</p>
				<ul style="list-style: disc; margin-left: 20px;">
					<li><?php esc_html_e( 'Multi-facility support', 'landtech-self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Reservation and rental forms', 'landtech-self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Waiting list management', 'landtech-self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Unit calculator and filters', 'landtech-self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Analytics and reporting', 'landtech-self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Custom styling options', 'landtech-self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Priority support', 'landtech-self-storage-api' ); ?></li>
				</ul>
				<p>
					<a href="<?php echo esc_url( LANDTECH_SELFSTORAGE_PREMIUM_URL ); ?>"
						target="_blank"
						class="button button-primary button-large">
						<?php esc_html_e( 'View Premium Features & Pricing', 'landtech-self-storage-api' ); ?>
					</a>
				</p>
			</div>
			<?php } ?>
			<form action="options.php" method="post">
				<?php
				settings_fields( 'landtech_selfstorage_settings' );
				do_settings_sections( 'landtech-self-storage-api' );
				submit_button( __( 'Save Settings', 'landtech-self-storage-api' ) );
				?>
			</form>
			
			<hr>
			
			<h2><?php esc_html_e( 'Test API Connection', 'landtech-self-storage-api' ); ?></h2>
			<p>
				<?php esc_html_e( 'Test your API connection to ensure your credentials are working correctly. This also probes GET /v3/test and GET /v4/test so you can see whether WebSelfStorage API v4 is live for your key.', 'landtech-self-storage-api' ); ?>
			</p>
			<form method="post" action="">
				<?php wp_nonce_field( 'landtech_selfstorage_test_connection', 'landtech_selfstorage_test_nonce' ); ?>
				<?php submit_button( __( 'Test Connection', 'landtech-self-storage-api' ), 'secondary', 'landtech_selfstorage_test_connection', false ); ?>
			</form>
			<div id="landtech-selfstorage-test-result"></div>
		</div>
		<?php
	}

	/**
	 * Test API connection
	 */
	private function test_api_connection() {
		$api_key   = get_option( 'landtech_selfstorage_api_key', '' );
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );

		if ( empty( $api_key ) ) {
			add_settings_error(
				'landtech_selfstorage_messages',
				'landtech_selfstorage_error',
				__( 'Please enter an API key before testing the connection.', 'landtech-self-storage-api' ),
				'error'
			);
			return;
		}

		$api_client = new LandTech_SelfStorage_API_Client( $api_key, $entity_id );
		$probe      = $api_client->compare_api_version_connectivity();
		$detail     = function_exists( 'landtech_selfstorage_format_api_version_probe_admin_html' )
			? landtech_selfstorage_format_api_version_probe_admin_html( $probe )
			: '';

		if ( ! empty( $probe['v3_live'] ) ) {
			add_settings_error(
				'landtech_selfstorage_messages',
				'landtech_selfstorage_success',
				__( 'API connection successful! Your credentials are working correctly.', 'landtech-self-storage-api' ),
				'success'
			);
			if ( '' !== $detail ) {
				add_settings_error(
					'landtech_selfstorage_messages',
					'landtech_selfstorage_version_probe',
					wp_kses_post( $detail ),
					'info'
				);
			}
		} else {
			$error_message = ! empty( $probe['v3']['error'] )
				? (string) $probe['v3']['error']
				: __( 'Unknown error occurred', 'landtech-self-storage-api' );
			add_settings_error(
				'landtech_selfstorage_messages',
				'landtech_selfstorage_error',
				/* translators: %s: Error message */
				sprintf( esc_html__( 'API connection failed: %s', 'landtech-self-storage-api' ), esc_html( $error_message ) ),
				'error'
			);
		}

		settings_errors( 'landtech_selfstorage_messages' );
	}

	/**
	 * AJAX handler for test connection
	 */
	public function ajax_test_connection() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'landtech_selfstorage_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed.', 'landtech-self-storage-api' ) ) );
		}

		// Check user capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to perform this action.', 'landtech-self-storage-api' ) ) );
		}

		$api_key   = get_option( 'landtech_selfstorage_api_key', '' );
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter an API key before testing the connection.', 'landtech-self-storage-api' ) ) );
		}

		$api_client = new LandTech_SelfStorage_API_Client( $api_key, $entity_id );
		$probe      = $api_client->compare_api_version_connectivity();
		$detail     = function_exists( 'landtech_selfstorage_format_api_version_probe_admin_html' )
			? landtech_selfstorage_format_api_version_probe_admin_html( $probe )
			: '';

		if ( ! empty( $probe['v3_live'] ) ) {
			wp_send_json_success(
				array(
					'message' => esc_html__( 'API connection successful! Your credentials are working correctly.', 'landtech-self-storage-api' )
						. ( '' !== $detail ? $detail : '' ),
					'probe'   => $probe,
					'v4_live' => ! empty( $probe['v4_live'] ),
				)
			);
		} else {
			$error_message = ! empty( $probe['v3']['error'] )
				? (string) $probe['v3']['error']
				: esc_html__( 'Unknown error occurred', 'landtech-self-storage-api' );
			/* translators: %s: Error message */
			wp_send_json_error( array( 'message' => sprintf( esc_html__( 'API connection failed: %s', 'landtech-self-storage-api' ), esc_html( $error_message ) ) ) );
		}
	}
}

