<?php
/**
 * Bootstrap: inloggningsskydd mot brute force.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'TALLBERGGK_BRUTE_FORCE_BOOTSTRAPPED' ) ) {
	return;
}

define( 'TALLBERGGK_BRUTE_FORCE_BOOTSTRAPPED', true );

require_once __DIR__ . '/class-tallberggk-brute-force-settings.php';
require_once __DIR__ . '/class-tallberggk-brute-force.php';

Tallberggk_Brute_Force_Settings::instance();
Tallberggk_Brute_Force::instance();