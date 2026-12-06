<?php
/**
 * Bootstrap: kompakt banner under sidhuvudet (Platå-tema).
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'TALLBERGGK_SITE_BANNER_BOOTSTRAPPED' ) ) {
	return;
}

define( 'TALLBERGGK_SITE_BANNER_BOOTSTRAPPED', true );

require_once __DIR__ . '/class-tallberggk-site-banner-settings.php';
require_once __DIR__ . '/class-tallberggk-site-banner.php';

if ( false === get_option( Tallberggk_Site_Banner_Settings::OPTION, false ) ) {
	update_option( Tallberggk_Site_Banner_Settings::OPTION, Tallberggk_Site_Banner_Settings::defaults() );
}

Tallberggk_Site_Banner_Settings::instance();
Tallberggk_Site_Banner::instance();