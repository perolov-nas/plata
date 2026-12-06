<?php
/**
 * Bootstrap: Väder.
 *
 * @package Plata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'VADER_BOOTSTRAPPED' ) ) {
	return;
}

define( 'VADER_BOOTSTRAPPED', true );
define( 'VADER_VERSION', '1.0.0' );
define( 'VADER_FILE', __FILE__ );
define( 'VADER_PATH', trailingslashit( __DIR__ ) );
define( 'VADER_URL', trailingslashit( PLATA_MODULES_URL . 'vader' ) );

require_once VADER_PATH . 'includes/class-vader-api.php';
require_once VADER_PATH . 'includes/class-vader-icons.php';
require_once VADER_PATH . 'includes/class-vader-settings.php';
require_once VADER_PATH . 'includes/class-vader-shortcode.php';
require_once VADER_PATH . 'includes/class-vader.php';

Vader::instance();