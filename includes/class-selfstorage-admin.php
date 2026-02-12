<?php
/**
 * Admin interface for Self Storage API plugin
 *
 * @package Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin class
 */
class SelfStorage_Admin {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_scripts' ) );
		add_action( 'admin_notices', array( $this, 'display_upgrade_notice' ) );
		add_action( 'wp_ajax_self_storage_api_test_connection', array( $this, 'ajax_test_connection' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_menu_page(
			__( 'Self Storage API', 'self-storage-api' ),
			__( 'Self Storage API', 'self-storage-api' ),
			'manage_options',
			'self-storage-api',
			array( $this, 'render_settings_page' ),
			'dashicons-building',
			30
		);
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		register_setting(
			'self_storage_api_settings',
			'self_storage_api_key',
			array(
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		register_setting(
			'self_storage_api_settings',
			'self_storage_entity_id',
			array(
				'sanitize_callback' => 'sanitize_text_field',
			)
		);

		add_settings_section(
			'self_storage_api_main_section',
			__( 'API Configuration', 'self-storage-api' ),
			array( $this, 'render_section_description' ),
			'self-storage-api'
		);

		add_settings_field(
			'self_storage_api_key',
			__( 'API Key', 'self-storage-api' ),
			array( $this, 'render_api_key_field' ),
			'self-storage-api',
			'self_storage_api_main_section'
		);

		add_settings_field(
			'self_storage_entity_id',
			__( 'Entity ID', 'self-storage-api' ),
			array( $this, 'render_entity_id_field' ),
			'self-storage-api',
			'self_storage_api_main_section'
		);
	}

	/**
	 * Render section description
	 */
	public function render_section_description() {
		/* translators: %s: Premium plugin URL */
		printf(
			'<p>%s</p>',
			esc_html__( 'Enter your WebSelfStorage API credentials below. You can obtain these from your U-Haul Self-Storage Affiliate Network account.', 'self-storage-api' )
		);
	}

	/**
	 * Render API key field
	 */
	public function render_api_key_field() {
		$api_key = get_option( 'self_storage_api_key', '' );
		?>
		<input type="text" 
			id="self_storage_api_key" 
			name="self_storage_api_key" 
			value="<?php echo esc_attr( $api_key ); ?>" 
			class="regular-text" 
			placeholder="<?php esc_attr_e( 'Enter your API key', 'self-storage-api' ); ?>" />
		<p class="description">
			<?php esc_html_e( 'Your WebSelfStorage API key. This is required to connect to the API.', 'self-storage-api' ); ?>
		</p>
		<?php
	}

	/**
	 * Render entity ID field
	 */
	public function render_entity_id_field() {
		$entity_id = get_option( 'self_storage_entity_id', '' );
		?>
		<input type="text" 
			id="self_storage_entity_id" 
			name="self_storage_entity_id" 
			value="<?php echo esc_attr( $entity_id ); ?>" 
			class="regular-text" 
			placeholder="<?php esc_attr_e( 'Enter your Entity ID (e.g., 019109)', 'self-storage-api' ); ?>" />
		<p class="description">
			<?php esc_html_e( 'Your facility Entity ID. This is typically a 6-digit number (e.g., 019109). If left empty, the plugin will attempt to retrieve it from the API.', 'self-storage-api' ); ?>
		</p>
		<?php
	}

	/**
	 * Enqueue admin scripts and styles
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_scripts( $hook ) {
		if ( 'toplevel_page_self-storage-api' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'self-storage-api-admin',
			SELFSTORAGE_API_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SELFSTORAGE_API_VERSION
		);

		wp_enqueue_script(
			'self-storage-api-admin',
			SELFSTORAGE_API_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			SELFSTORAGE_API_VERSION,
			true
		);

		// Add AJAX handler for test connection.
		add_action( 'wp_ajax_self_storage_api_test_connection', array( $this, 'ajax_test_connection' ) );

		wp_localize_script(
			'self-storage-api-admin',
			'selfStorageApiAdmin',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'self_storage_api_admin_nonce' ),
				'testing' => esc_html__( 'Testing connection...', 'self-storage-api' ),
				'error'   => esc_html__( 'An error occurred. Please try again.', 'self-storage-api' ),
			)
		);
	}

	/**
	 * Display upgrade notice
	 */
	public function display_upgrade_notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'toplevel_page_self-storage-api' !== $screen->id ) {
			return;
		}

		?>
		<div class="notice notice-info is-dismissible">
			<p>
				<strong><?php esc_html_e( 'Upgrade to Premium', 'self-storage-api' ); ?></strong>
				<?php
				printf(
					/* translators: %s: Premium plugin URL */
					wp_kses_post( __( 'Get access to advanced features like multi-facility support, reservation forms, waiting lists, analytics, and more. <a href="%s" target="_blank">Learn more about Premium</a>', 'self-storage-api' ) ),
					esc_url( SELFSTORAGE_API_PREMIUM_URL )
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
		if ( isset( $_POST['self_storage_api_test_nonce'] ) ) {
			check_admin_referer( 'self_storage_api_test_connection', 'self_storage_api_test_nonce' );
			$this->test_api_connection();
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			
			<div class="self-storage-api-upgrade-banner" style="background: #fff; border: 2px solid #2271b1; border-radius: 4px; padding: 20px; margin: 20px 0;">
				<h2 style="margin-top: 0;">
					<?php esc_html_e( 'Unlock Premium Features', 'self-storage-api' ); ?>
				</h2>
				<p>
					<?php
					printf(
						/* translators: %s: Premium plugin URL */
						wp_kses_post( __( 'The free version includes basic API connectivity and unit display. <a href="%s" target="_blank">Upgrade to Premium</a> for advanced features:', 'self-storage-api' ) ),
						esc_url( SELFSTORAGE_API_PREMIUM_URL )
					);
					?>
				</p>
				<ul style="list-style: disc; margin-left: 20px;">
					<li><?php esc_html_e( 'Multi-facility support', 'self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Reservation and rental forms', 'self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Waiting list management', 'self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Unit calculator and filters', 'self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Analytics and reporting', 'self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Custom styling options', 'self-storage-api' ); ?></li>
					<li><?php esc_html_e( 'Priority support', 'self-storage-api' ); ?></li>
				</ul>
				<p>
					<a href="<?php echo esc_url( SELFSTORAGE_API_PREMIUM_URL ); ?>" 
						target="_blank" 
						class="button button-primary button-large">
						<?php esc_html_e( 'View Premium Features & Pricing', 'self-storage-api' ); ?>
					</a>
				</p>
			</div>
			
			<form action="options.php" method="post">
				<?php
				settings_fields( 'self_storage_api_settings' );
				do_settings_sections( 'self-storage-api' );
				submit_button( __( 'Save Settings', 'self-storage-api' ) );
				?>
			</form>
			
			<hr>
			
			<h2><?php esc_html_e( 'Test API Connection', 'self-storage-api' ); ?></h2>
			<p>
				<?php esc_html_e( 'Test your API connection to ensure your credentials are working correctly.', 'self-storage-api' ); ?>
			</p>
			<form method="post" action="">
				<?php wp_nonce_field( 'self_storage_api_test_connection', 'self_storage_api_test_nonce' ); ?>
				<?php submit_button( __( 'Test Connection', 'self-storage-api' ), 'secondary', 'self_storage_api_test_connection', false ); ?>
			</form>
			<div id="self-storage-api-test-result"></div>
		</div>
		<?php
	}

	/**
	 * Test API connection
	 */
	private function test_api_connection() {
		$api_key   = get_option( 'self_storage_api_key', '' );
		$entity_id = get_option( 'self_storage_entity_id', '' );

		if ( empty( $api_key ) ) {
			add_settings_error(
				'self_storage_api_messages',
				'self_storage_api_error',
				__( 'Please enter an API key before testing the connection.', 'self-storage-api' ),
				'error'
			);
			return;
		}

		$api_client = new SelfStorage_API_Client( $api_key, $entity_id );
		$result     = $api_client->test_connection();

		if ( $result['success'] ) {
			add_settings_error(
				'self_storage_api_messages',
				'self_storage_api_success',
				__( 'API connection successful! Your credentials are working correctly.', 'self-storage-api' ),
				'success'
			);
		} else {
			$error_message = isset( $result['error'] ) ? $result['error'] : __( 'Unknown error occurred', 'self-storage-api' );
			add_settings_error(
				'self_storage_api_messages',
				'self_storage_api_error',
				/* translators: %s: Error message */
				sprintf( esc_html__( 'API connection failed: %s', 'self-storage-api' ), esc_html( $error_message ) ),
				'error'
			);
		}

		settings_errors( 'self_storage_api_messages' );
	}

	/**
	 * AJAX handler for test connection
	 */
	public function ajax_test_connection() {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'self_storage_api_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed.', 'self-storage-api' ) ) );
		}

		// Check user capability.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to perform this action.', 'self-storage-api' ) ) );
		}

		$api_key   = get_option( 'self_storage_api_key', '' );
		$entity_id = get_option( 'self_storage_entity_id', '' );

		if ( empty( $api_key ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Please enter an API key before testing the connection.', 'self-storage-api' ) ) );
		}

		$api_client = new SelfStorage_API_Client( $api_key, $entity_id );
		$result     = $api_client->test_connection();

		if ( $result['success'] ) {
			wp_send_json_success( array( 'message' => esc_html__( 'API connection successful! Your credentials are working correctly.', 'self-storage-api' ) ) );
		} else {
			$error_message = isset( $result['error'] ) ? $result['error'] : esc_html__( 'Unknown error occurred', 'self-storage-api' );
			/* translators: %s: Error message */
			wp_send_json_error( array( 'message' => sprintf( esc_html__( 'API connection failed: %s', 'self-storage-api' ), esc_html( $error_message ) ) ) );
		}
	}
}

