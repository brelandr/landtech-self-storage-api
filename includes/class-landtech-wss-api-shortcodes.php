<?php
/**
 * Thin shortcodes: one per WebSelfStorage v3 endpoint (raw JSON for administrators).
 *
 * These are diagnostic wrappers only. Do not expose to public visitors.
 *
 * @package LandTech_Self_Storage_API
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers [wss_api_*] shortcodes mapped to GET/POST endpoints.
 */
class LandTech_WSS_API_Shortcodes {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$map = array(
			'wss_api_test'               => 'shortcode_test',
			'wss_api_locations'          => 'shortcode_locations',
			'wss_api_location'           => 'shortcode_location',
			'wss_api_rentroll'           => 'shortcode_rentroll',
			'wss_api_waitinglist'        => 'shortcode_waitinglist',
			'wss_api_reviews'            => 'shortcode_reviews',
			'wss_api_images'             => 'shortcode_images',
			'wss_api_movein'             => 'shortcode_movein',
			// Alias: GET /v3/movein/{entity} (see https://api.webselfstorage.com ).
			'wss_v3_movein'              => 'shortcode_movein',
			'wss_api_movein_cost'        => 'shortcode_movein_cost',
			'wss_api_payment_portal_url' => 'shortcode_payment_portal_url',
			'wss_api_reservation'        => 'shortcode_reservation_post',
			'wss_api_movein_post'        => 'shortcode_movein_post',
		);

		foreach ( $map as $tag => $method ) {
			add_shortcode( $tag, array( $this, $method ) );
		}
	}

	/**
	 * Resolve API client from settings; optional entity override.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return LandTech_SelfStorage_API_Client|WP_Error
	 */
	private function get_client( $atts ) {
		$api_key   = get_option( 'landtech_selfstorage_api_key', '' );
		$entity_id = get_option( 'landtech_selfstorage_entity_id', '' );

		if ( '' === $api_key ) {
			return new WP_Error( 'no_key', __( 'Configure API key in LandTech Self Storage API settings.', 'landtech-self-storage-api' ) );
		}

		if ( isset( $atts['entity'] ) && '' !== $atts['entity'] ) {
			$entity_id = sanitize_text_field( wp_unslash( $atts['entity'] ) );
		}

		return new LandTech_SelfStorage_API_Client( $api_key, $entity_id );
	}

	/**
	 * Whether current user may see raw API output in this post context.
	 *
	 * Viewer and post author must both have manage_options.
	 *
	 * @return bool
	 */
	private function user_can_view() {
		return function_exists( 'landtech_selfstorage_wss_admin_shortcode_allowed' )
			&& landtech_selfstorage_wss_admin_shortcode_allowed();
	}

	/**
	 * Render JSON result or error.
	 *
	 * @param array|WP_Error $result API result or error.
	 * @return string
	 */
	private function render_json( $result ) {
		if ( is_wp_error( $result ) ) {
			return '<pre class="landtech-wss-api-raw landtech-wss-api-error">' . esc_html( $result->get_error_message() ) . '</pre>';
		}

		/**
		 * Filter raw shortcode payload before encoding.
		 *
		 * @param array $result Full API client response array.
		 */
		$result = apply_filters( 'landtech_selfstorage_wss_api_shortcode_output', $result );

		$json = wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			return '<pre class="landtech-wss-api-raw landtech-wss-api-error">' . esc_html__( 'Could not encode response.', 'landtech-self-storage-api' ) . '</pre>';
		}

		return '<pre class="landtech-wss-api-raw">' . esc_html( $json ) . '</pre>';
	}

	/**
	 * Gate: administrators only.
	 *
	 * @return string Empty string if denied.
	 */
	private function gate() {
		if ( ! $this->user_can_view() ) {
			return '';
		}
		return null;
	}

	/**
	 * GET /v3/test
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_test( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts   = shortcode_atts( array(), $atts, 'wss_api_test' );
		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->test_connection() );
	}

	/**
	 * GET /v3/locations
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_locations( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts   = shortcode_atts( array(), $atts, 'wss_api_locations' );
		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_locations() );
	}

	/**
	 * GET /v3/location/{entity}
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_location( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_location'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_location( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/location/{entity}/rentroll
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_rentroll( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_rentroll'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_rentroll( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/location/{entity}/waitinglist
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_waitinglist( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_waitinglist'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_waitinglist( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/location/{entity}/reviews
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_reviews( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_reviews'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_reviews( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/location/{entity}/images
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_images( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_images'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_images( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/movein/{entity}
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_movein( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_movein'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_movein_units( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/movein/{entity}/cost?unitId=
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_movein_cost( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity'  => '',
				'unit_id' => '',
			),
			$atts,
			'wss_api_movein_cost'
		);

		$unit_id = sanitize_text_field( wp_unslash( $atts['unit_id'] ) );

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_movein_cost( $unit_id, $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * GET /v3/paymentPortalUrl/{entity}
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_payment_portal_url( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
			),
			$atts,
			'wss_api_payment_portal_url'
		);

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->get_payment_portal_url( $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * POST /v3/reservation/{entity}
	 *
	 * Requires run="1" and valid JSON in body="..." (admin only). Repeats on every page load.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_reservation_post( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
				'body'   => '',
				'run'    => '0',
			),
			$atts,
			'wss_api_reservation'
		);

		if ( '1' !== (string) $atts['run'] && 'true' !== (string) $atts['run'] ) {
			return '<pre class="landtech-wss-api-raw">' . esc_html__( 'POST /v3/reservation/{entity}: add run="1" and body="{...JSON...}" to execute. Warning: runs on every page view.', 'landtech-self-storage-api' ) . '</pre>';
		}

		$body = json_decode( wp_unslash( $atts['body'] ), true );
		if ( null === $body || ! is_array( $body ) ) {
			return '<pre class="landtech-wss-api-raw landtech-wss-api-error">' . esc_html__( 'Invalid JSON in body attribute.', 'landtech-self-storage-api' ) . '</pre>';
		}

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->create_reservation( $body, $atts['entity'] ? $atts['entity'] : null ) );
	}

	/**
	 * POST /v3/movein/{entity}
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode_movein_post( $atts ) {
		$denied = $this->gate();
		if ( null !== $denied ) {
			return $denied;
		}

		$atts = shortcode_atts(
			array(
				'entity' => '',
				'body'   => '',
				'run'    => '0',
			),
			$atts,
			'wss_api_movein_post'
		);

		if ( '1' !== (string) $atts['run'] && 'true' !== (string) $atts['run'] ) {
			return '<pre class="landtech-wss-api-raw">' . esc_html__( 'POST /v3/movein/{entity}: add run="1" and body="{...JSON...}" to execute. Warning: runs on every page view.', 'landtech-self-storage-api' ) . '</pre>';
		}

		$body = json_decode( wp_unslash( $atts['body'] ), true );
		if ( null === $body || ! is_array( $body ) ) {
			return '<pre class="landtech-wss-api-raw landtech-wss-api-error">' . esc_html__( 'Invalid JSON in body attribute.', 'landtech-self-storage-api' ) . '</pre>';
		}

		$client = $this->get_client( $atts );
		if ( is_wp_error( $client ) ) {
			return $this->render_json( $client );
		}

		return $this->render_json( $client->movein_unit( $body, $atts['entity'] ? $atts['entity'] : null ) );
	}
}
