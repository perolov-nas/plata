<?php
/**
 * Huvudklass.
 *
 * @package Vader
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap för Väder.
 */
class Vader {

	/**
	 * Singleton.
	 *
	 * @var Vader|null
	 */
	private static $instance = null;

	/**
	 * API.
	 *
	 * @var Vader_Api
	 */
	public $api;

	/**
	 * Inställningar.
	 *
	 * @var Vader_Settings
	 */
	public $settings;

	/**
	 * Shortcode.
	 *
	 * @var Vader_Shortcode
	 */
	public $shortcode;

	/**
	 * Hämta instans.
	 *
	 * @return Vader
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
		$this->api       = new Vader_Api();
		$this->settings  = new Vader_Settings();
		$this->shortcode = new Vader_Shortcode( $this->api, $this->settings );

		add_action( 'init', array( $this, 'load_textdomain' ) );
		$this->settings->hooks();
		$this->shortcode->hooks();
	}

	/**
	 * Ladda översättningar.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'vader', false, dirname( plugin_basename( VADER_FILE ) ) . '/languages' );
	}
}
