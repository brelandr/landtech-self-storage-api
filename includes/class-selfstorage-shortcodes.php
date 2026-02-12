<?php
/**
 * Shortcodes for Self Storage API plugin
 *
 * @package Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes class
 */
class SelfStorage_Shortcodes {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Register basic shortcode.
		add_shortcode( 'self_storage_api', array( $this, 'display_storage_info' ) );

		// Enqueue frontend assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style(
			'self-storage-api-frontend',
			SELFSTORAGE_API_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			SELFSTORAGE_API_VERSION
		);
	}

	/**
	 * Display storage information shortcode
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Shortcode output.
	 */
	public function display_storage_info( $atts ) {
		$atts = shortcode_atts(
			array(
				'show_location' => 'true',
				'show_units'    => 'true',
			),
			$atts,
			'self_storage_api'
		);

		$api_key   = get_option( 'self_storage_api_key', '' );
		$entity_id = get_option( 'self_storage_entity_id', '' );

		if ( empty( $api_key ) ) {
			return '<div class="self-storage-api-error">' . esc_html__( 'Please configure your API key in the WordPress admin settings.', 'self-storage-api' ) . '</div>';
		}

		$api_client = new SelfStorage_API_Client( $api_key, $entity_id );
		$output     = '';

		// Display location information.
		if ( 'true' === $atts['show_location'] ) {
			$location_data = $api_client->get_location();
			$output       .= $this->render_location_info( $location_data );
		}

		// Display available units.
		if ( 'true' === $atts['show_units'] ) {
			$units_data = $api_client->get_movein_units();
			$output    .= $this->render_available_units( $units_data );
		}

		// Add upgrade notice.
		$output .= $this->render_upgrade_notice();

		return $output;
	}

	/**
	 * Render location information
	 *
	 * @param array $location_data Location data from API.
	 * @return string HTML output.
	 */
	private function render_location_info( $location_data ) {
		if ( ! $location_data['success'] || ! isset( $location_data['data'] ) ) {
			$error = isset( $location_data['error'] ) ? $location_data['error'] : __( 'Unable to retrieve location information', 'self-storage-api' );
			return '<div class="self-storage-api-error">' . esc_html( $error ) . '</div>';
		}

		$location = $location_data['data'];

		// Handle different response structures.
		if ( isset( $location['location'] ) ) {
			$location = $location['location'];
		}

		$output  = '<div class="self-storage-api-location">';
		$output .= '<h2 class="self-storage-api-location-title">' . esc_html__( 'Facility Information', 'self-storage-api' ) . '</h2>';

		// Facility name.
		if ( isset( $location['name'] ) ) {
			$output .= '<h3>' . esc_html( $location['name'] ) . '</h3>';
		}

		// Address.
		if ( isset( $location['address'] ) || isset( $location['street'] ) ) {
			$output .= '<div class="self-storage-api-address">';
			if ( isset( $location['street'] ) ) {
				$output .= '<p>' . esc_html( $location['street'] ) . '</p>';
			}
			if ( isset( $location['city'] ) && isset( $location['state'] ) && isset( $location['zip'] ) ) {
				$output .= '<p>' . esc_html( $location['city'] . ', ' . $location['state'] . ' ' . $location['zip'] ) . '</p>';
			}
			$output .= '</div>';
		}

		// Phone.
		if ( isset( $location['phone'] ) ) {
			$phone   = esc_html( $location['phone'] );
			$output .= '<p class="self-storage-api-phone">' . esc_html__( 'Phone:', 'self-storage-api' ) . ' <a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . $phone . '</a></p>';
		}

		// Hours of operation.
		if ( isset( $location['hours'] ) && is_array( $location['hours'] ) ) {
			$output .= '<div class="self-storage-api-hours">';
			$output .= '<h4>' . esc_html__( 'Hours of Operation', 'self-storage-api' ) . '</h4>';
			$output .= '<ul>';
			foreach ( $location['hours'] as $day => $hours ) {
				$output .= '<li><strong>' . esc_html( ucfirst( $day ) ) . ':</strong> ' . esc_html( $hours ) . '</li>';
			}
			$output .= '</ul>';
			$output .= '</div>';
		}

		$output .= '</div>';

		return $output;
	}

	/**
	 * Render available units
	 *
	 * @param array $units_data Units data from API.
	 * @return string HTML output.
	 */
	private function render_available_units( $units_data ) {
		if ( ! $units_data['success'] || ! isset( $units_data['data'] ) ) {
			$error = isset( $units_data['error'] ) ? $units_data['error'] : __( 'Unable to retrieve available units', 'self-storage-api' );
			return '<div class="self-storage-api-error">' . esc_html( $error ) . '</div>';
		}

		$data = $units_data['data'];

		// Handle different response structures.
		$units = array();
		if ( isset( $data['availableUnits'] ) && is_array( $data['availableUnits'] ) ) {
			$units = $data['availableUnits'];
		} elseif ( isset( $data['units'] ) && is_array( $data['units'] ) ) {
			$units = $data['units'];
		} elseif ( is_array( $data ) && isset( $data[0] ) ) {
			$units = $data;
		}

		if ( empty( $units ) ) {
			return '<div class="self-storage-api-units">' . esc_html__( 'No units are currently available.', 'self-storage-api' ) . '</div>';
		}

		$output  = '<div class="self-storage-api-units">';
		$output .= '<h2 class="self-storage-api-units-title">' . esc_html__( 'Available Units', 'self-storage-api' ) . '</h2>';
		$output .= '<div class="self-storage-api-units-grid">';

		foreach ( $units as $unit ) {
			$output .= '<div class="self-storage-api-unit-card">';

			// Unit size/type.
			if ( isset( $unit['sizeDescription'] ) ) {
				$output .= '<h3 class="self-storage-api-unit-size">' . esc_html( $unit['sizeDescription'] ) . '</h3>';
			} elseif ( isset( $unit['unitSize'] ) ) {
				$output .= '<h3 class="self-storage-api-unit-size">' . esc_html( $unit['unitSize'] ) . '</h3>';
			}

			// Square footage.
			if ( isset( $unit['squareFootage'] ) ) {
				/* translators: %s: Square footage */
				$output .= '<p class="self-storage-api-unit-sqft">' . sprintf( esc_html__( '%s sq ft', 'self-storage-api' ), esc_html( $unit['squareFootage'] ) ) . '</p>';
			}

			// Monthly rate.
			if ( isset( $unit['monthlyRate'] ) ) {
				/* translators: %s: Monthly rate */
				$output .= '<p class="self-storage-api-unit-price"><strong>' . sprintf( esc_html__( '$%s/month', 'self-storage-api' ), esc_html( number_format( floatval( $unit['monthlyRate'] ), 2 ) ) ) . '</strong></p>';
			} elseif ( isset( $unit['price'] ) ) {
				/* translators: %s: Monthly rate */
				$output .= '<p class="self-storage-api-unit-price"><strong>' . sprintf( esc_html__( '$%s/month', 'self-storage-api' ), esc_html( number_format( floatval( $unit['price'] ), 2 ) ) ) . '</strong></p>';
			}

			$output .= '</div>';
		}

		$output .= '</div>';
		$output .= '</div>';

		return $output;
	}

	/**
	 * Render upgrade notice
	 *
	 * @return string HTML output.
	 */
	private function render_upgrade_notice() {
		$output  = '<div class="self-storage-api-upgrade-notice" style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; padding: 15px; margin: 20px 0;">';
		$output .= '<p style="margin: 0 0 10px 0;"><strong>' . esc_html__( 'Want More Features?', 'self-storage-api' ) . '</strong></p>';
		$output .= '<p style="margin: 0 0 10px 0;">';
		$output .= sprintf(
			/* translators: %s: Premium plugin URL */
			wp_kses_post( __( 'Upgrade to <a href="%s" target="_blank">Self Storage API Premium</a> for reservation forms, multi-facility support, waiting lists, analytics, and more!', 'self-storage-api' ) ),
			esc_url( SELFSTORAGE_API_PREMIUM_URL )
		);
		$output .= '</p>';
		$output .= '</div>';

		return $output;
	}
}
