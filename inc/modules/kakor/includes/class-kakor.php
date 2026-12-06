<?php
/**
 * Huvudklass.
 *
 * @package Kakor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap för Kakor.
 */
class Kakor {

	/**
	 * Singleton.
	 *
	 * @var Kakor|null
	 */
	private static $instance = null;

	/**
	 * Inställningar.
	 *
	 * @var Kakor_Settings
	 */
	public $settings;

	/**
	 * Frontend.
	 *
	 * @var Kakor_Frontend
	 */
	public $frontend;

	/**
	 * Hämta instans.
	 *
	 * @return Kakor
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
		$this->settings = new Kakor_Settings();
		$this->frontend = new Kakor_Frontend();

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( $this, 'maybe_ensure_cookie_page' ), 20 );
		$this->settings->hooks();
		$this->frontend->hooks();
	}

	/**
	 * Ladda översättningar.
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'kakor', false, dirname( plugin_basename( KAKOR_FILE ) ) . '/languages' );
	}

	/**
	 * Säkerställ att cookiesidan finns (vid behov).
	 */
	public function maybe_ensure_cookie_page() {
		if ( ! is_admin() ) {
			return;
		}

		$settings = Kakor_Settings::get();
		$page_id  = (int) $settings['privacy_page_id'];

		if ( $page_id && 'publish' === get_post_status( $page_id ) ) {
			return;
		}

		Kakor_Settings::ensure_cookie_page();
	}
}
