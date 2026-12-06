<?php
/**
 * Moduler (tidigare Tällberg GK Plugins) – laddas från temat.
 *
 * @package Plata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'PLATA_MODULES_PATH' ) || ! defined( 'TALLBERGGK_PLUGINS_PATH' ) ) {
	return;
}

if ( ! class_exists( 'Tallberggk_Modules', false ) ) {
	require_once PLATA_MODULES_PATH . 'class-tallberggk-modules.php';
}
if ( ! class_exists( 'Tallberggk_Settings', false ) ) {
	require_once PLATA_MODULES_PATH . 'class-tallberggk-settings.php';
}

/**
 * Textdomän för moduladminsidor (samma som tidigare samlingsplugin).
 */
function plata_modules_load_textdomain() {
	load_theme_textdomain(
		'tallberggk-plugins',
		PLATA_MODULES_PATH . 'languages'
	);
}

/**
 * Initiera modulsystemet.
 */
function plata_modules_bootstrap() {
	static $booted = false;

	if ( $booted ) {
		return;
	}

	if ( ! class_exists( 'Tallberggk_Modules', false ) || ! class_exists( 'Tallberggk_Settings', false ) ) {
		return;
	}

	$booted = true;

	plata_modules_load_textdomain();

	if ( false === get_option( Tallberggk_Settings::OPTION_MODULES, false ) ) {
		update_option( Tallberggk_Settings::OPTION_MODULES, Tallberggk_Settings::default_modules() );
	}

	$settings = new Tallberggk_Settings();
	$settings->hooks();

	Tallberggk_Modules::load_enabled();
}

/**
 * Standardinställningar när temat aktiveras.
 */
function plata_modules_on_theme_switch() {
	if ( false === get_option( Tallberggk_Settings::OPTION_MODULES, false ) ) {
		update_option( Tallberggk_Settings::OPTION_MODULES, Tallberggk_Settings::default_modules() );
	}

	Tallberggk_Modules::activate_enabled();
}

add_action( 'after_setup_theme', 'plata_modules_bootstrap', 20 );
add_action( 'after_switch_theme', 'plata_modules_on_theme_switch' );