<?php
/**
 * Sidbanner i sidhuvudet.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renderar banner via tema-hook.
 */
class Tallberggk_Site_Banner {

	/**
	 * @var Tallberggk_Site_Banner|null
	 */
	private static $instance = null;

	/**
	 * @return Tallberggk_Site_Banner
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Konstruktor.
	 */
	private function __construct() {
		add_action( 'plata_header_after_content', array( $this, 'render' ), 10 );
	}

	/**
	 * Banner under header-innehållet.
	 */
	public function render() {
		$settings = Tallberggk_Site_Banner_Settings::get();

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$text = isset( $settings['text'] ) ? trim( (string) $settings['text'] ) : '';
		if ( '' === $text ) {
			return;
		}

		printf(
			'<p class="site-header__notice" role="status">%s</p>',
			esc_html( $text )
		);
	}
}