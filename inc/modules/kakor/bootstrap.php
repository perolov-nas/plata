<?php
/**
 * Bootstrap: Kakor (cookie-banner).
 *
 * @package Plata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'KAKOR_BOOTSTRAPPED' ) ) {
	return;
}

define( 'KAKOR_BOOTSTRAPPED', true );
define( 'KAKOR_VERSION', '1.0.0' );
define( 'KAKOR_FILE', __FILE__ );
define( 'KAKOR_PATH', trailingslashit( __DIR__ ) );
define( 'KAKOR_URL', trailingslashit( PLATA_MODULES_URL . 'kakor' ) );

require_once KAKOR_PATH . 'includes/class-kakor-consent.php';
require_once KAKOR_PATH . 'includes/class-kakor-settings.php';
require_once KAKOR_PATH . 'includes/class-kakor-frontend.php';
require_once KAKOR_PATH . 'includes/class-kakor.php';

Kakor::instance();