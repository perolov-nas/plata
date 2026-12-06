<?php
/**
 * Hämtning av väderdata via Open-Meteo.
 *
 * @package Vader
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API-klient med transient-cache.
 */
class Vader_Api {

	const CACHE_TTL = HOUR_IN_SECONDS;

	/**
	 * Hämta aktuellt väder för en plats.
	 *
	 * @param string     $location  Platsnamn, t.ex. "Stockholm".
	 * @param float|null $lat       Valfri latitud.
	 * @param float|null $lon       Valfri longitud.
	 * @param int|null   $cache_ttl Cache i sekunder.
	 * @return array{temperature: float, weather_code: int, location_name: string, is_day: bool}|WP_Error
	 */
	public function get_current_weather( $location = '', $lat = null, $lon = null, $cache_ttl = null ) {
		$location = is_string( $location ) ? trim( $location ) : '';

		if ( null !== $lat && null !== $lon ) {
			$coords = array(
				'latitude'  => (float) $lat,
				'longitude' => (float) $lon,
				'name'      => $location !== '' ? $location : __( 'Vald plats', 'vader' ),
			);
		} else {
			$coords = $this->geocode( $location );

			if ( is_wp_error( $coords ) ) {
				return $coords;
			}
		}

		$ttl       = null !== $cache_ttl ? max( 60, (int) $cache_ttl ) : self::CACHE_TTL;
		$cache_key = 'vader_weather_' . md5( wp_json_encode( $coords ) );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$url = add_query_arg(
			array(
				'latitude'  => $coords['latitude'],
				'longitude' => $coords['longitude'],
				'current'   => 'temperature_2m,weather_code,is_day',
				'timezone'  => 'auto',
			),
			'https://api.open-meteo.com/v1/forecast'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== (int) $code ) {
			return new WP_Error( 'vader_http', __( 'Kunde inte hämta väderdata.', 'vader' ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) || ! isset( $body['current']['temperature_2m'], $body['current']['weather_code'] ) ) {
			return new WP_Error( 'vader_parse', __( 'Ogiltigt svar från vädertjänsten.', 'vader' ) );
		}

		$data = array(
			'temperature'  => (float) $body['current']['temperature_2m'],
			'weather_code' => (int) $body['current']['weather_code'],
			'location_name'=> $coords['name'],
			'is_day'       => ! empty( $body['current']['is_day'] ),
		);

		set_transient( $cache_key, $data, $ttl );

		return $data;
	}

	/**
	 * Geokoda platsnamn till koordinater.
	 *
	 * @param string $location Platsnamn.
	 * @return array{latitude: float, longitude: float, name: string}|WP_Error
	 */
	public function geocode( $location ) {
		$location = trim( (string) $location );

		if ( '' === $location ) {
			return new WP_Error( 'vader_location', __( 'Ingen plats angiven.', 'vader' ) );
		}

		$cache_key = 'vader_geo_' . md5( strtolower( $location ) );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$url = add_query_arg(
			array(
				'name'     => $location,
				'count'    => 1,
				'language' => 'sv',
				'format'   => 'json',
			),
			'https://geocoding-api.open-meteo.com/v1/search'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );

		if ( 200 !== (int) $code ) {
			return new WP_Error( 'vader_geo_http', __( 'Kunde inte hitta platsen.', 'vader' ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( empty( $body['results'][0]['latitude'] ) || empty( $body['results'][0]['longitude'] ) ) {
			return new WP_Error( 'vader_geo_empty', __( 'Platsen hittades inte.', 'vader' ) );
		}

		$result = $body['results'][0];
		$data   = array(
			'latitude'  => (float) $result['latitude'],
			'longitude' => (float) $result['longitude'],
			'name'      => isset( $result['name'] ) ? (string) $result['name'] : $location,
		);

		set_transient( $cache_key, $data, DAY_IN_SECONDS );

		return $data;
	}
}
