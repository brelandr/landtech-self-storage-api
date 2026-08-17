<?php
/**
 * API Client for WebSelfStorage API
 *
 * API Version: v3 or v4 (configurable via landtech_selfstorage_get_wss_api_version()).
 *
 * @package LandTech_Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API Client class
 */
class LandTech_SelfStorage_API_Client {

	/**
	 * API Base URL
	 *
	 * @var string
	 */
	private $api_base_url;

	/**
	 * API Key
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Entity ID (facility identifier)
	 *
	 * @var string|null
	 */
	private $entity_id;

	/**
	 * Constructor
	 *
	 * @param string      $api_key  API key.
	 * @param string|null $entity_id Entity ID.
	 */
	public function __construct( $api_key, $entity_id = null ) {
		$this->api_base_url = LANDTECH_SELFSTORAGE_API_BASE_URL;
		$this->api_key      = $api_key;
		$this->entity_id    = $entity_id;
	}

	/**
	 * Make API request
	 *
	 * @param string $endpoint API endpoint.
	 * @param string $method   HTTP method.
	 * @param array  $data     Request data.
	 * @return array Response data.
	 */
	private function make_request( $endpoint, $method = 'GET', $data = null ) {
		$url = $this->api_base_url . $endpoint;

		// API requires API key in Authorization header.
		$args = array(
			'method'  => $method,
			'headers' => array(
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
				'Authorization' => 'Bearer ' . $this->api_key,
			),
			'timeout' => 30,
		);

		if ( $data && in_array( $method, array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			$args['body'] = wp_json_encode( $data );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'error'   => $response->get_error_message(),
				'url'     => $url,
				'method'  => $method,
			);
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );
		$response_data = json_decode( $response_body, true );

		$result = array(
			'success' => ( $response_code >= 200 && $response_code < 300 ),
			'code'    => $response_code,
			'data'    => $response_data,
			'raw'     => $response_body,
			'url'     => $url,
			'method'  => $method,
		);

		// If request failed, add more debug info.
		if ( ! $result['success'] ) {
			$result['error'] = __( 'API request failed', 'landtech-self-storage-api' );
			if ( $response_data && isset( $response_data['message'] ) ) {
				$result['error'] = $response_data['message'];
			} elseif ( $response_data && isset( $response_data['errorMessage'] ) ) {
				$result['error'] = $response_data['errorMessage'];
			} elseif ( $response_data && isset( $response_data['error'] ) ) {
				$result['error'] = $response_data['error'];
			} elseif ( ! empty( $response_body ) ) {
				$result['error'] = sprintf(
					/* translators: %1$s: HTTP response code, %2$s: Response body excerpt */
					__( 'HTTP %1$s: %2$s', 'landtech-self-storage-api' ),
					(string) $response_code,
					substr( wp_strip_all_tags( $response_body ), 0, 200 )
				);
			}
		}

		return $result;
	}

	/**
	 * Active WSS path version for non-probe requests.
	 *
	 * @return string `v3` or `v4`.
	 */
	private function get_wss_api_version_for_request() {
		if ( function_exists( 'landtech_selfstorage_get_wss_api_version' ) ) {
			return landtech_selfstorage_get_wss_api_version();
		}
		return 'v3';
	}

	/**
	 * Build a versioned API path (e.g. `/v4/location/123`).
	 *
	 * @param string $relative Path after version segment.
	 * @return string
	 */
	private function api_path( $relative ) {
		$relative = ltrim( (string) $relative, '/' );
		return '/' . $this->get_wss_api_version_for_request() . '/' . $relative;
	}

	/**
	 * Test API connection (uses configured WSS API version).
	 *
	 * @return array Response data.
	 */
	public function test_connection() {
		return $this->test_api_version( $this->get_wss_api_version_for_request() );
	}

	/**
	 * Test connectivity for a specific WSS API path version.
	 *
	 * @param string $version `v3` or `v4`.
	 * @return array Response data from GET /{version}/test.
	 */
	public function test_api_version( $version = 'v3' ) {
		$version = ( 'v4' === $version ) ? 'v4' : 'v3';
		return $this->make_request( '/' . $version . '/test' );
	}

	/**
	 * Probe v3 and v4 test endpoints to determine whether v4 is live for this API key.
	 *
	 * @return array{v3:array<string,mixed>,v4:array<string,mixed>,v3_live:bool,v4_live:bool,both_live:bool}
	 */
	public function compare_api_version_connectivity() {
		$v3_result = $this->test_api_version( 'v3' );
		$v4_result = $this->test_api_version( 'v4' );

		$v3_live = ! empty( $v3_result['success'] );
		$v4_live = ! empty( $v4_result['success'] );

		return array(
			'v3'        => array(
				'live'      => $v3_live,
				'http_code' => isset( $v3_result['code'] ) ? (int) $v3_result['code'] : 0,
				'error'     => isset( $v3_result['error'] ) ? (string) $v3_result['error'] : '',
				'url'       => isset( $v3_result['url'] ) ? (string) $v3_result['url'] : '',
			),
			'v4'        => array(
				'live'      => $v4_live,
				'http_code' => isset( $v4_result['code'] ) ? (int) $v4_result['code'] : 0,
				'error'     => isset( $v4_result['error'] ) ? (string) $v4_result['error'] : '',
				'url'       => isset( $v4_result['url'] ) ? (string) $v4_result['url'] : '',
			),
			'v3_live'   => $v3_live,
			'v4_live'   => $v4_live,
			'both_live' => $v3_live && $v4_live,
		);
	}

	/**
	 * Get all locations
	 *
	 * @return array Response data.
	 */
	public function get_locations() {
		return $this->make_request( $this->api_path( 'locations' ) );
	}

	/**
	 * Get location ID from locations list (if entity_id not set)
	 * Returns the first location ID found
	 *
	 * @return string|null Location ID.
	 */
	public function get_location_id() {
		$locations_response = $this->get_locations();

		if ( ! $locations_response['success'] || ! isset( $locations_response['data'] ) ) {
			return null;
		}

		$locations = $locations_response['data'];

		// Handle different response structures.
		if ( is_array( $locations ) ) {
			// Check for entities array in response (entities key contains array of entity IDs).
			if ( isset( $locations['entities'] ) && is_array( $locations['entities'] ) && ! empty( $locations['entities'] ) ) {
				// Return first entity ID, pad with leading zero if needed (019109 format).
				$entity_id = $locations['entities'][0];
				// Convert to string and pad with leading zero to match API format.
				return str_pad( $entity_id, 6, '0', STR_PAD_LEFT );
			}

			// If it's an array of locations.
			if ( isset( $locations[0] ) ) {
				$first_location = $locations[0];
				// Try different possible keys for location ID.
				if ( isset( $first_location['locationId'] ) ) {
					return $first_location['locationId'];
				} elseif ( isset( $first_location['id'] ) ) {
					return $first_location['id'];
				} elseif ( isset( $first_location['entityId'] ) ) {
					return $first_location['entityId'];
				} elseif ( isset( $first_location['entity'] ) ) {
					return $first_location['entity'];
				}
			}
			// If it's an associative array with location data.
			if ( isset( $locations['locationId'] ) ) {
				return $locations['locationId'];
			} elseif ( isset( $locations['id'] ) ) {
				return $locations['id'];
			} elseif ( isset( $locations['entityId'] ) ) {
				return $locations['entityId'];
			}
		}

		return null;
	}

	/**
	 * Get location information
	 * If entity_id is not provided, will attempt to get it from /v3/locations
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_location( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		// If no entity ID, try to get it from locations endpoint.
		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required. Please set the Entity ID in settings, or ensure /v3/locations returns a location ID.', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'location/' . rawurlencode( $entity ) ) );
	}

	/**
	 * Get available move-in units
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_movein_units( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'movein/' . rawurlencode( $entity ) ) );
	}

	/**
	 * Get rent roll (GET /v3/location/{entity}/rentroll).
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_rentroll( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'location/' . rawurlencode( $entity ) . '/rentroll' ) );
	}

	/**
	 * Get waiting list (GET /v3/location/{entity}/waitinglist).
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_waitinglist( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'location/' . rawurlencode( $entity ) . '/waitinglist' ) );
	}

	/**
	 * Get reviews (GET /v3/location/{entity}/reviews).
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_reviews( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'location/' . rawurlencode( $entity ) . '/reviews' ) );
	}

	/**
	 * Get images (GET /v3/location/{entity}/images).
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_images( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'location/' . rawurlencode( $entity ) . '/images' ) );
	}

	/**
	 * Create reservation (POST /v3/reservation/{entity}).
	 *
	 * @param array       $reservation_data Request body.
	 * @param string|null $entity           Entity ID.
	 * @return array Response data.
	 */
	public function create_reservation( $reservation_data, $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			return array(
				'success' => false,
				'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
			);
		}

		return $this->make_request( $this->api_path( 'reservation/' . rawurlencode( $entity ) ), 'POST', $reservation_data );
	}

	/**
	 * Payment portal URL (GET /v3/paymentPortalUrl/{entity}).
	 *
	 * @param string|null $entity Entity ID.
	 * @return array Response data.
	 */
	public function get_payment_portal_url( $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		return $this->make_request( $this->api_path( 'paymentPortalUrl/' . rawurlencode( $entity ) ) );
	}

	/**
	 * Move in a unit (POST /v3/movein/{entity}).
	 *
	 * @param array       $movein_data Request body.
	 * @param string|null $entity      Entity ID.
	 * @return array Response data.
	 */
	public function movein_unit( $movein_data, $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			return array(
				'success' => false,
				'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
			);
		}

		return $this->make_request( $this->api_path( 'movein/' . rawurlencode( $entity ) ), 'POST', $movein_data );
	}

	/**
	 * First insuranceId for a unit from move-in payload (group match, else first in inventory).
	 *
	 * @param string|int $entity  Location entity.
	 * @param string     $unit_id Rentable / unit UUID.
	 * @return string|null
	 */
	private function get_insurance_id_for_movein_unit( $entity, $unit_id ) {
		if ( ! $entity || ! $unit_id ) {
			return null;
		}
		$movein = $this->get_movein_units( $entity );
		if ( empty( $movein['success'] ) || empty( $movein['data'] ) || ! is_array( $movein['data'] ) ) {
			return null;
		}
		$root   = $movein['data'];
		$groups = isset( $root['availableUnits'] ) && is_array( $root['availableUnits'] ) ? $root['availableUnits'] : array();
		$want   = strtolower( (string) $unit_id );
		$fallback_ins = null;
		foreach ( $groups as $group ) {
			if ( ! is_array( $group ) ) {
				continue;
			}
			$opts = isset( $group['insuranceOptions'] ) && is_array( $group['insuranceOptions'] ) ? $group['insuranceOptions'] : array();
			if ( null === $fallback_ins && ! empty( $opts[0]['insuranceId'] ) ) {
				$fallback_ins = (string) $opts[0]['insuranceId'];
			}
			$rows = isset( $group['units'] ) && is_array( $group['units'] ) ? $group['units'] : array();
			foreach ( $rows as $u ) {
				if ( ! is_array( $u ) ) {
					continue;
				}
				$rid = '';
				if ( ! empty( $u['rentableObjectId'] ) ) {
					$rid = strtolower( (string) $u['rentableObjectId'] );
				} elseif ( ! empty( $u['unitId'] ) ) {
					$rid = strtolower( (string) $u['unitId'] );
				}
				if ( $rid && $rid === $want && ! empty( $opts[0]['insuranceId'] ) ) {
					return (string) $opts[0]['insuranceId'];
				}
			}
		}
		return $fallback_ins;
	}

	/**
	 * Move-in cost (GET /v3/movein/{entity}/cost?unitId=...).
	 *
	 * @param string      $unit_id Unit ID (vendor).
	 * @param string|null $entity  Entity ID.
	 * @return array Response data.
	 */
	public function get_movein_cost( $unit_id, $entity = null ) {
		$entity = $entity ? $entity : $this->entity_id;

		if ( ! $entity ) {
			$entity = $this->get_location_id();
			if ( ! $entity ) {
				return array(
					'success' => false,
					'error'   => __( 'Entity ID is required', 'landtech-self-storage-api' ),
				);
			}
		}

		$endpoint = $this->api_path( 'movein/' . rawurlencode( $entity ) . '/cost' );
		$query_args = array(
			'IsTaxExempt'          => 'false',
			'TaxExemptNumber'      => 'N/A',
			'OneMonthFreeDiscount' => 'false',
			'ExpectedMoveInDate'   => gmdate( 'c', time() + DAY_IN_SECONDS ),
		);
		if ( $unit_id ) {
			$query_args = array_merge(
				array( 'UnitId' => (string) $unit_id ),
				$query_args
			);
			$ins_id = $this->get_insurance_id_for_movein_unit( $entity, (string) $unit_id );
			if ( is_string( $ins_id ) && $ins_id !== '' ) {
				$query_args['InsuranceId'] = $ins_id;
			}
		}
		/**
		 * Filter query string args for GET /v3/movein/{entity}/cost.
		 *
		 * @param array<string,string>  $query_args Key/value; PascalCase keys match WSS.
		 * @param string|int            $entity     Location entity id.
		 * @param string                  $unit_id  Unit UUID.
		 */
		$query_args = apply_filters( 'landtech_selfstorage_movein_cost_query_args', $query_args, $entity, $unit_id );
		if ( is_array( $query_args ) && ! empty( $query_args ) ) {
			$endpoint .= '?' . http_build_query( $query_args, '', '&', PHP_QUERY_RFC3986 );
		}

		return $this->make_request( $endpoint );
	}
}
