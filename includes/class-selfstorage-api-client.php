<?php
/**
 * API Client for WebSelfStorage API
 *
 * API Version: v3 (API 2.7)
 * All endpoints use /v3/ in the URL path
 *
 * @package Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API Client class
 */
class SelfStorage_API_Client {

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
		$this->api_base_url = SELFSTORAGE_API_BASE_URL;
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
			$result['error'] = __( 'API request failed', 'self-storage-api' );
			if ( $response_data && isset( $response_data['message'] ) ) {
				$result['error'] = $response_data['message'];
			} elseif ( $response_data && isset( $response_data['error'] ) ) {
				$result['error'] = $response_data['error'];
			} elseif ( ! empty( $response_body ) ) {
				$result['error'] = sprintf(
					/* translators: %1$s: HTTP response code, %2$s: Response body excerpt */
					__( 'HTTP %1$s: %2$s', 'self-storage-api' ),
					(string) $response_code,
					substr( wp_strip_all_tags( $response_body ), 0, 200 )
				);
			}
		}

		return $result;
	}

	/**
	 * Test API connection
	 *
	 * @return array Response data.
	 */
	public function test_connection() {
		return $this->make_request( '/v3/test' );
	}

	/**
	 * Get all locations
	 *
	 * @return array Response data.
	 */
	public function get_locations() {
		return $this->make_request( '/v3/locations' );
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
					'error'   => __( 'Entity ID is required. Please set the Entity ID in settings, or ensure /v3/locations returns a location ID.', 'self-storage-api' ),
				);
			}
		}

		return $this->make_request( '/v3/location/' . rawurlencode( $entity ) );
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
					'error'   => __( 'Entity ID is required', 'self-storage-api' ),
				);
			}
		}

		return $this->make_request( '/v3/movein/' . rawurlencode( $entity ) );
	}
}
