<?php
/**
 * Shortcodes for LandTech Self Storage API plugin
 *
 * @package LandTech_Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes class
 */
class LandTech_SelfStorage_Shortcodes {

	/**
	 * Tracks empty move-in output per entity in this request (avoids duplicate blocks when
	 * both [landtech_self_storage] and [landtech_wss_movein] are on the same page).
	 *
	 * @var array<string, true>
	 */
	private static $movein_empty_already_rendered = array();

	/**
	 * Constructor
	 */
	public function __construct() {
		// Register basic shortcode.
		add_shortcode( 'landtech_self_storage', array( $this, 'display_storage_info' ) );

		// GET https://api.webselfstorage.com/v3/movein/{entity} — available units only.
		add_shortcode( 'landtech_wss_movein', array( $this, 'display_movein_units' ) );

		// GET /v3/location/{entity} — size codes (unitId + vacantUnits) for comparison to reservation inventory.
		add_shortcode( 'landtech_wss_location_sizes', array( $this, 'display_location_size_codes_table' ) );

		// Enqueue frontend assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	/**
	 * Enqueue frontend assets
	 */
	public function enqueue_frontend_assets() {
		wp_enqueue_style(
			'landtech-selfstorage-frontend',
			LANDTECH_SELFSTORAGE_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			LANDTECH_SELFSTORAGE_VERSION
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
			'landtech_self_storage'
		);

		$api_key   = get_option( 'landtech_selfstorage_api_key', '' );
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );

		if ( empty( $api_key ) ) {
			return '<div class="landtech-selfstorage-error">' . esc_html__( 'Please configure your API key in the WordPress admin settings.', 'landtech-self-storage-api' ) . '</div>';
		}

		$api_client = new LandTech_SelfStorage_API_Client( $api_key, $entity_id );
		$output     = '';

		// Display location information.
		if ( 'true' === $atts['show_location'] ) {
			$location_data = $api_client->get_location();
			$output       .= $this->render_location_info( $location_data );
		}

		// Display available units.
		if ( 'true' === $atts['show_units'] ) {
			$units_data = $api_client->get_movein_units();
			$output    .= $this->render_available_units(
				$units_data,
				array(
					'entity'        => $entity_id,
					'empty_subtext' => $this->get_movein_empty_list_subtext(),
				)
			);
		}

		if ( ! landtech_selfstorage_is_premium_active() ) {
			$output .= $this->render_upgrade_notice();
		}

		return $output;
	}

	/**
	 * Shortcode: available units from GET /v3/movein/{entity} (WebSelfStorage API v3).
	 *
	 * Usage: [landtech_wss_movein] or [landtech_wss_movein entity="042323" show_upgrade="true"]
	 *
	 * If you also use [landtech_self_storage], set show_units="false" there to avoid duplicate unit lists.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML.
	 */
	public function display_movein_units( $atts ) {
		$atts = shortcode_atts(
			array(
				'entity'       => '',
				'show_upgrade' => 'false',
			),
			$atts,
			'landtech_wss_movein'
		);

		$api_key   = get_option( 'landtech_selfstorage_api_key', '' );
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );

		if ( '' !== $atts['entity'] ) {
			$entity_id = sanitize_text_field( wp_unslash( $atts['entity'] ) );
		}

		if ( empty( $api_key ) ) {
			return '<div class="landtech-selfstorage-error">' . esc_html__( 'Please configure your API key in the WordPress admin settings.', 'landtech-self-storage-api' ) . '</div>';
		}

		if ( '' === $entity_id ) {
			return '<div class="landtech-selfstorage-error">' . esc_html__( 'Please set a facility Entity ID in settings or pass entity="…" on the shortcode.', 'landtech-self-storage-api' ) . '</div>';
		}

		$api_client = new LandTech_SelfStorage_API_Client( $api_key, $entity_id );
		$units_data = $api_client->get_movein_units( $entity_id );

		$output = $this->render_available_units(
			$units_data,
			array(
				'entity'        => $entity_id,
				'empty_subtext' => $this->get_movein_empty_list_subtext(),
			)
		);

		if ( 'true' === $atts['show_upgrade'] && ! landtech_selfstorage_is_premium_active() ) {
			$output .= $this->render_upgrade_notice();
		}

		return $output;
	}

	/**
	 * Helper text when GET /v3/movein/{entity} returns no available units.
	 *
	 * @return string
	 */
	private function get_movein_empty_list_subtext() {
		return __( 'An empty online move-in list is returned by WebSelfStorage when no units are published for web rental at this facility. Your rent roll or in-store inventory can still show other units.', 'landtech-self-storage-api' );
	}

	/**
	 * Admin-only: HTML table of size codes from GET /v3/location/{entity} (reservation-style inventory).
	 *
	 * Maps API `vacantUnits` to "Total Available" per size on the Rooms Available report; individual
	 * door numbers are not returned on this endpoint—only one unitId per size code.
	 *
	 * Usage: [landtech_wss_location_sizes] or [landtech_wss_location_sizes entity="042323"]
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string HTML.
	 */
	public function display_location_size_codes_table( $atts ) {
		if ( ! function_exists( 'landtech_selfstorage_wss_admin_shortcode_allowed' )
			|| ! landtech_selfstorage_wss_admin_shortcode_allowed() ) {
			return '';
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'landtech_wss_location_sizes'
		);

		$api_key   = get_option( 'landtech_selfstorage_api_key', '' );
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );

		if ( '' !== $atts['entity'] ) {
			$entity_id = sanitize_text_field( wp_unslash( $atts['entity'] ) );
		}

		if ( empty( $api_key ) ) {
			return '<div class="landtech-selfstorage-error">' . esc_html__( 'Configure API key in LandTech Self Storage API settings.', 'landtech-self-storage-api' ) . '</div>';
		}

		if ( '' === $entity_id ) {
			return '<div class="landtech-selfstorage-error">' . esc_html__( 'Set a facility Entity ID in settings or pass entity="…".', 'landtech-self-storage-api' ) . '</div>';
		}

		$api_client     = new LandTech_SelfStorage_API_Client( $api_key, $entity_id );
		$location_data  = $api_client->get_location( $entity_id );
		$size_code_rows = $this->parse_location_size_code_units( $location_data );

		if ( is_wp_error( $size_code_rows ) ) {
			return '<div class="landtech-selfstorage-error">' . esc_html( $size_code_rows->get_error_message() ) . '</div>';
		}

		if ( empty( $size_code_rows ) ) {
			return '<div class="landtech-selfstorage-units landtech-selfstorage-units-empty"><p>' . esc_html__( 'No size-code rows found under location.units (or equivalent). Use [wss_api_location] to inspect raw JSON.', 'landtech-self-storage-api' ) . '</p></div>';
		}

		$sum_vacant = 0;
		foreach ( $size_code_rows as $row ) {
			if ( isset( $row['vacantUnits'] ) ) {
				$sum_vacant += (int) $row['vacantUnits'];
			}
		}

		$output  = '<div class="landtech-wss-location-sizes">';
		$output .= '<p class="landtech-wss-location-sizes-intro">' . esc_html__( 'Data from GET /v3/location/{entity} — size codes for reservations. vacantUnits is the count per size (compare to Total Available per row on the Rooms Available report). Individual unit numbers are not listed here.', 'landtech-self-storage-api' ) . '</p>';
		$output .= '<div class="landtech-wss-location-sizes-scroll"><table class="landtech-wss-location-sizes-table"><thead><tr>';
		$output .= '<th scope="col">' . esc_html__( 'unitId (size code)', 'landtech-self-storage-api' ) . '</th>';
		$output .= '<th scope="col">' . esc_html__( 'unitSize', 'landtech-self-storage-api' ) . '</th>';
		$output .= '<th scope="col">' . esc_html__( 'Description', 'landtech-self-storage-api' ) . '</th>';
		$output .= '<th scope="col">' . esc_html__( 'vacantUnits', 'landtech-self-storage-api' ) . '</th>';
		$output .= '<th scope="col">' . esc_html__( 'totalUnits', 'landtech-self-storage-api' ) . '</th>';
		$output .= '<th scope="col">' . esc_html__( 'monthly', 'landtech-self-storage-api' ) . '</th>';
		$output .= '</tr></thead><tbody>';

		foreach ( $size_code_rows as $row ) {
			$uid   = isset( $row['unitId'] ) ? (string) $row['unitId'] : '';
			$usize = isset( $row['unitSize'] ) ? (string) $row['unitSize'] : '';
			$desc  = $this->format_size_code_description( $row );
			$vac   = isset( $row['vacantUnits'] ) ? (string) (int) $row['vacantUnits'] : '—';
			$tot   = isset( $row['totalUnits'] ) ? (string) (int) $row['totalUnits'] : '—';
			$mon   = '—';
			if ( isset( $row['monthly'] ) ) {
				$mon = number_format( floatval( $row['monthly'] ), 2 );
			} elseif ( isset( $row['monthlyRate'] ) ) {
				$mon = number_format( floatval( $row['monthlyRate'] ), 2 );
			}

			$output .= '<tr>';
			$output .= '<td><code>' . esc_html( $uid ) . '</code></td>';
			$output .= '<td>' . esc_html( $usize ) . '</td>';
			$output .= '<td>' . esc_html( $desc ) . '</td>';
			$output .= '<td>' . esc_html( $vac ) . '</td>';
			$output .= '<td>' . esc_html( $tot ) . '</td>';
			$output .= '<td>' . esc_html( $mon ) . '</td>';
			$output .= '</tr>';
		}

		$output .= '</tbody></table></div>';
		/* translators: %d: sum of vacantUnits across size codes */
		$output .= '<p class="landtech-wss-location-sizes-footnote">' . sprintf( esc_html__( 'Sum of vacantUnits in this response: %d (report totals may differ if definitions differ).', 'landtech-self-storage-api' ), (int) $sum_vacant ) . '</p>';
		$output .= '</div>';

		/**
		 * Filter HTML for the location size-codes admin table shortcode.
		 *
		 * @param string $output        HTML.
		 * @param array  $location_data Full API client result from get_location().
		 * @param array  $size_code_rows Parsed rows.
		 */
		return apply_filters( 'landtech_selfstorage_location_sizes_table_html', $output, $location_data, $size_code_rows );
	}

	/**
	 * Extract size-code rows from GET /v3/location/{entity} payload.
	 *
	 * @param array $location_data Result from LandTech_SelfStorage_API_Client::get_location().
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	private function parse_location_size_code_units( $location_data ) {
		if ( ! isset( $location_data['success'] ) || ! $location_data['success'] || ! isset( $location_data['data'] ) ) {
			$err = isset( $location_data['error'] ) ? $location_data['error'] : __( 'Location request failed.', 'landtech-self-storage-api' );
			return new WP_Error( 'location_failed', $err );
		}

		$response_data = $location_data['data'];
		$location      = isset( $response_data['location'] ) ? $response_data['location'] : $response_data;

		if ( isset( $location['units'] ) && is_array( $location['units'] ) ) {
			return $location['units'];
		}
		if ( isset( $response_data['units'] ) && is_array( $response_data['units'] ) ) {
			return $response_data['units'];
		}
		if ( isset( $location['unitTypes'] ) && is_array( $location['unitTypes'] ) ) {
			return $location['unitTypes'];
		}
		if ( isset( $response_data['unitTypes'] ) && is_array( $response_data['unitTypes'] ) ) {
			return $response_data['unitTypes'];
		}

		return array();
	}

	/**
	 * Flatten sizeDescriptionsField for table display.
	 *
	 * @param array<string,mixed> $row Size code row.
	 * @return string
	 */
	private function format_size_code_description( $row ) {
		if ( isset( $row['sizeDescriptionsField'] ) ) {
			if ( is_array( $row['sizeDescriptionsField'] ) ) {
				$filtered = array_filter( array_map( 'trim', $row['sizeDescriptionsField'] ) );
				return implode( ', ', $filtered );
			}
			return trim( (string) $row['sizeDescriptionsField'] );
		}
		if ( isset( $row['sizeDescription'] ) ) {
			return trim( (string) $row['sizeDescription'] );
		}
		return '';
	}

	/**
	 * Render location information
	 *
	 * @param array $location_data Location data from API.
	 * @return string HTML output.
	 */
	private function render_location_info( $location_data ) {
		if ( ! $location_data['success'] || ! isset( $location_data['data'] ) ) {
			$error = isset( $location_data['error'] ) ? $location_data['error'] : __( 'Unable to retrieve location information', 'landtech-self-storage-api' );
			return '<div class="landtech-selfstorage-error">' . esc_html( $error ) . '</div>';
		}

		$location = $location_data['data'];

		// Handle different response structures.
		if ( isset( $location['location'] ) ) {
			$location = $location['location'];
		}

		$output  = '<div class="landtech-selfstorage-location">';
		$output .= '<h2 class="landtech-selfstorage-location-title">' . esc_html__( 'Facility Information', 'landtech-self-storage-api' ) . '</h2>';

		// Facility name.
		if ( isset( $location['name'] ) ) {
			$output .= '<h3>' . esc_html( $location['name'] ) . '</h3>';
		}

		// Address.
		if ( isset( $location['address'] ) || isset( $location['street'] ) ) {
			$output .= '<div class="landtech-selfstorage-address">';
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
			$output .= '<p class="landtech-selfstorage-phone">' . esc_html__( 'Phone:', 'landtech-self-storage-api' ) . ' <a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . $phone . '</a></p>';
		}

		// Hours of operation.
		if ( isset( $location['hours'] ) && is_array( $location['hours'] ) ) {
			$output .= '<div class="landtech-selfstorage-hours">';
			$output .= '<h4>' . esc_html__( 'Hours of Operation', 'landtech-self-storage-api' ) . '</h4>';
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
	 * @param array $context    Optional. `entity` — facility id (dedupes empty blocks per request). `empty_subtext` — extra paragraph when empty.
	 * @return string HTML output.
	 */
	private function render_available_units( $units_data, $context = array() ) {
		if ( ! $units_data['success'] || ! isset( $units_data['data'] ) ) {
			$error = isset( $units_data['error'] ) ? $units_data['error'] : __( 'Unable to retrieve available units', 'landtech-self-storage-api' );
			return '<div class="landtech-selfstorage-error">' . esc_html( $error ) . '</div>';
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
			$entity_key = isset( $context['entity'] ) ? (string) $context['entity'] : '';
			if ( '' !== $entity_key && isset( self::$movein_empty_already_rendered[ $entity_key ] ) ) {
				return '';
			}
			if ( '' !== $entity_key ) {
				self::$movein_empty_already_rendered[ $entity_key ] = true;
			}

			$empty_subtext = '';
			if ( isset( $context['empty_subtext'] ) && '' !== $context['empty_subtext'] ) {
				$empty_subtext = '<p class="landtech-selfstorage-units-empty-hint">' . esc_html( $context['empty_subtext'] ) . '</p>';
			}
			return '<div class="landtech-selfstorage-units landtech-selfstorage-units-empty"><p>' . esc_html__( 'No units are currently available.', 'landtech-self-storage-api' ) . '</p>' . $empty_subtext . '</div>';
		}

		$output  = '<div class="landtech-selfstorage-units">';
		$output .= '<h2 class="landtech-selfstorage-units-title">' . esc_html__( 'Available Units', 'landtech-self-storage-api' ) . '</h2>';
		$output .= '<div class="landtech-selfstorage-units-grid">';

		foreach ( $units as $unit ) {
			$output .= '<div class="landtech-selfstorage-unit-card">';

			// Unit number (API v3 move-in often exposes "unit").
			$unit_label = '';
			if ( isset( $unit['unit'] ) ) {
				$unit_label = is_string( $unit['unit'] ) ? $unit['unit'] : '';
			}
			if ( '' !== $unit_label ) {
				$output .= '<p class="landtech-selfstorage-unit-number"><strong>' . esc_html__( 'Unit', 'landtech-self-storage-api' ) . ':</strong> ' . esc_html( $unit_label ) . '</p>';
			}

			// Unit size/type.
			if ( isset( $unit['sizeDescriptionField'] ) ) {
				$output .= '<h3 class="landtech-selfstorage-unit-size">' . esc_html( $unit['sizeDescriptionField'] ) . '</h3>';
			} elseif ( isset( $unit['sizeDescription'] ) ) {
				$output .= '<h3 class="landtech-selfstorage-unit-size">' . esc_html( $unit['sizeDescription'] ) . '</h3>';
			} elseif ( isset( $unit['unitSize'] ) ) {
				$output .= '<h3 class="landtech-selfstorage-unit-size">' . esc_html( $unit['unitSize'] ) . '</h3>';
			}

			// Square footage.
			if ( isset( $unit['squareFootage'] ) ) {
				/* translators: %s: Square footage */
				$output .= '<p class="landtech-selfstorage-unit-sqft">' . sprintf( esc_html__( '%s sq ft', 'landtech-self-storage-api' ), esc_html( $unit['squareFootage'] ) ) . '</p>';
			}

			// Monthly rate (v3 move-in commonly uses "monthly").
			if ( isset( $unit['monthly'] ) ) {
				/* translators: %s: Monthly rate */
				$output .= '<p class="landtech-selfstorage-unit-price"><strong>' . sprintf( esc_html__( '$%s/month', 'landtech-self-storage-api' ), esc_html( number_format( floatval( $unit['monthly'] ), 2 ) ) ) . '</strong></p>';
			} elseif ( isset( $unit['monthlyRate'] ) ) {
				/* translators: %s: Monthly rate */
				$output .= '<p class="landtech-selfstorage-unit-price"><strong>' . sprintf( esc_html__( '$%s/month', 'landtech-self-storage-api' ), esc_html( number_format( floatval( $unit['monthlyRate'] ), 2 ) ) ) . '</strong></p>';
			} elseif ( isset( $unit['price'] ) ) {
				/* translators: %s: Monthly rate */
				$output .= '<p class="landtech-selfstorage-unit-price"><strong>' . sprintf( esc_html__( '$%s/month', 'landtech-self-storage-api' ), esc_html( number_format( floatval( $unit['price'] ), 2 ) ) ) . '</strong></p>';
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
		$output  = '<div class="landtech-selfstorage-upgrade-notice" style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 4px; padding: 15px; margin: 20px 0;">';
		$output .= '<p style="margin: 0 0 10px 0;"><strong>' . esc_html__( 'Want More Features?', 'landtech-self-storage-api' ) . '</strong></p>';
		$output .= '<p style="margin: 0 0 10px 0;">';
		$output .= sprintf(
			/* translators: %s: Premium plugin URL */
			wp_kses_post( __( 'Upgrade to <a href="%s" target="_blank">LandTech Self Storage API Premium</a> for reservation forms, multi-facility support, waiting lists, analytics, and more!', 'landtech-self-storage-api' ) ),
			esc_url( LANDTECH_SELFSTORAGE_PREMIUM_URL )
		);
		$output .= '</p>';
		$output .= '</div>';

		return $output;
	}
}
