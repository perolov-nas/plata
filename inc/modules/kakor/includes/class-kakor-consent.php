<?php
/**
 * Consent-logik och kategorier.
 *
 * @package Kakor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hanterar cookie-kategorier och sparat samtycke.
 */
class Kakor_Consent {

	const COOKIE_NAME = 'kakor_consent';

	/**
	 * Tillgängliga kategorier.
	 *
	 * @return array<string, array{label: string, description: string, required: bool}>
	 */
	public static function categories() {
		$settings = Kakor_Settings::get();

		return array(
			'necessary'   => array(
				'label'       => __( 'Nödvändiga', 'kakor' ),
				'description' => $settings['categories']['necessary']['description'],
				'required'    => true,
			),
			'preferences' => array(
				'label'       => __( 'Preferenser', 'kakor' ),
				'description' => $settings['categories']['preferences']['description'],
				'required'    => false,
			),
			'statistics'  => array(
				'label'       => __( 'Statistik', 'kakor' ),
				'description' => $settings['categories']['statistics']['description'],
				'required'    => false,
			),
			'marketing'   => array(
				'label'       => __( 'Marknadsföring', 'kakor' ),
				'description' => $settings['categories']['marketing']['description'],
				'required'    => false,
			),
		);
	}

	/**
	 * Aktiva kategori-nycklar som får aktiveras av användaren.
	 *
	 * @return string[]
	 */
	public static function optional_keys() {
		$keys = array();

		foreach ( self::categories() as $key => $category ) {
			if ( empty( $category['required'] ) ) {
				$keys[] = $key;
			}
		}

		return $keys;
	}

	/**
	 * Läs samtycke från cookien.
	 *
	 * @return array{version: int, timestamp: int, categories: array<string, bool>}|null
	 */
	public static function get() {
		if ( empty( $_COOKIE[ self::COOKIE_NAME ] ) ) {
			return null;
		}

		$raw = wp_unslash( $_COOKIE[ self::COOKIE_NAME ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) || empty( $data['categories'] ) || ! is_array( $data['categories'] ) ) {
			return null;
		}

		$settings = Kakor_Settings::get();
		$version  = isset( $data['version'] ) ? (int) $data['version'] : 0;

		// Ny policyversion = nytt samtycke krävs.
		if ( $version !== (int) $settings['consent_version'] ) {
			return null;
		}

		$categories = array( 'necessary' => true );

		foreach ( self::optional_keys() as $key ) {
			$categories[ $key ] = ! empty( $data['categories'][ $key ] );
		}

		return array(
			'version'    => $version,
			'timestamp'  => isset( $data['timestamp'] ) ? (int) $data['timestamp'] : 0,
			'categories' => $categories,
		);
	}

	/**
	 * Om användaren har ett giltigt sparat val.
	 *
	 * @return bool
	 */
	public static function has_choice() {
		return null !== self::get();
	}

	/**
	 * Om en kategori är tillåten.
	 *
	 * @param string $category Kategori.
	 * @return bool
	 */
	public static function allows( $category ) {
		if ( 'necessary' === $category ) {
			return true;
		}

		$consent = self::get();

		if ( ! $consent ) {
			return false;
		}

		return ! empty( $consent['categories'][ $category ] );
	}

	/**
	 * Bygg cookie-värde för ett val.
	 *
	 * @param array<string, bool> $categories Valda kategorier.
	 * @return string
	 */
	public static function encode( $categories ) {
		$settings = Kakor_Settings::get();
		$clean    = array( 'necessary' => true );

		foreach ( self::optional_keys() as $key ) {
			$clean[ $key ] = ! empty( $categories[ $key ] );
		}

		return wp_json_encode(
			array(
				'version'    => (int) $settings['consent_version'],
				'timestamp'  => time(),
				'categories' => $clean,
			)
		);
	}
}
