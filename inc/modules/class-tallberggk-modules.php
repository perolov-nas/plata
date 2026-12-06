<?php
/**
 * Modulregister och laddning.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Tillgängliga moduler inbyggda i Platå-temat.
 */
class Tallberggk_Modules {

	/**
	 * Alla moduler som samlingspluginet kan hantera.
	 *
	 * @return array<string, array{
	 *   name: string,
	 *   description: string,
	 *   bootstrap: string,
	 *   standalone: string,
	 *   settings_url: string
	 * }>
	 */
	public static function all() {
		$bundle = trailingslashit( PLATA_MODULES_PATH );

		return array(
			'kakor' => array(
				'name'         => __( 'Kakor', 'tallberggk-plugins' ),
				'description'  => __( 'Cookie-banner och samtyckeshantering enligt GDPR.', 'tallberggk-plugins' ),
				'bootstrap'    => $bundle . 'kakor/bootstrap.php',
				'standalone'   => 'kakor/kakor.php',
				'settings_url' => '',
			),
			'vader' => array(
				'name'         => __( 'Väder', 'tallberggk-plugins' ),
				'description'  => __( 'Väder i sidhuvudet och via shortcode [vader].', 'tallberggk-plugins' ),
				'bootstrap'    => $bundle . 'vader/bootstrap.php',
				'standalone'   => 'vader/vader.php',
				'settings_url' => '',
			),
			'brute_force' => array(
				'name'         => __( 'Inloggningsskydd', 'tallberggk-plugins' ),
				'description'  => __( 'Tillfällig låsning vid upprepade fel inloggningsförsök.', 'tallberggk-plugins' ),
				'bootstrap'    => $bundle . 'brute-force/bootstrap.php',
				'standalone'   => '',
				'settings_url' => '',
			),
			'site_banner' => array(
				'name'         => __( 'Sidbanner', 'tallberggk-plugins' ),
				'description'  => __( 'Kompakt banner med text under sidhuvudet (Platå-tema).', 'tallberggk-plugins' ),
				'bootstrap'    => $bundle . 'site-banner/bootstrap.php',
				'standalone'   => '',
				'settings_url' => '',
			),
		);
	}

	/**
	 * Admin-URL till en moduls inställningssida.
	 *
	 * @param string $module_id Modul-id.
	 * @return string
	 */
	public static function settings_url_for( $module_id ) {
		$modules = self::all();
		if ( ! isset( $modules[ $module_id ] ) ) {
			return '';
		}

		$bundle_pages = array(
			'kakor'       => 'tallberggk-kakor',
			'vader'       => 'tallberggk-vader',
			'brute_force' => 'tallberggk-brute-force',
			'site_banner' => 'tallberggk-site-banner',
		);

		if ( isset( $bundle_pages[ $module_id ] ) ) {
			return add_query_arg( 'page', $bundle_pages[ $module_id ], admin_url( 'admin.php' ) );
		}

		return ! empty( $modules[ $module_id ]['settings_url'] ) ? $modules[ $module_id ]['settings_url'] : '';
	}

	/**
	 * Är modulen påslagen i samlingspluginet?
	 *
	 * @param string $module_id Modul-id.
	 * @return bool
	 */
	public static function is_enabled( $module_id ) {
		$modules = Tallberggk_Settings::get_modules();
		return ! empty( $modules[ $module_id ] );
	}

	/**
	 * Ladda alla aktiverade moduler.
	 */
	public static function load_enabled() {
		foreach ( self::all() as $id => $module ) {
			if ( ! self::is_enabled( $id ) ) {
				continue;
			}

			if ( ! is_readable( $module['bootstrap'] ) ) {
				continue;
			}

			require_once $module['bootstrap'];
		}
	}

	/**
	 * Kör aktiveringslogik för påslagna moduler (t.ex. standardinställningar).
	 */
	public static function activate_enabled() {
		$previous = Tallberggk_Settings::get_modules();

		foreach ( self::all() as $id => $module ) {
			if ( empty( $previous[ $id ] ) ) {
				continue;
			}

			if ( ! is_readable( $module['bootstrap'] ) ) {
				continue;
			}

			require_once $module['bootstrap'];

			if ( 'kakor' === $id ) {
				if ( false === get_option( 'kakor_settings', false ) ) {
					update_option( 'kakor_settings', Kakor_Settings::defaults() );
				}
				Kakor_Settings::ensure_cookie_page();
			} elseif ( 'vader' === $id && class_exists( 'Vader_Settings' ) ) {
				if ( false === get_option( Vader_Settings::OPTION, false ) ) {
					update_option( Vader_Settings::OPTION, Vader_Settings::defaults() );
				}
			} elseif ( 'brute_force' === $id ) {
				if ( false === get_option( Tallberggk_Brute_Force_Settings::OPTION, false ) ) {
					update_option( Tallberggk_Brute_Force_Settings::OPTION, Tallberggk_Brute_Force_Settings::defaults() );
				}
			} elseif ( 'site_banner' === $id ) {
				if ( false === get_option( Tallberggk_Site_Banner_Settings::OPTION, false ) ) {
					update_option( Tallberggk_Site_Banner_Settings::OPTION, Tallberggk_Site_Banner_Settings::defaults() );
				}
			}
		}
	}

	/**
	 * Vilka syskonplugins är också aktiverade direkt i WordPress (dubbelstart)?
	 *
	 * @return array<int, array{id: string, name: string, file: string}>
	 */
	public static function conflicting_standalone_plugins() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$active = (array) get_option( 'active_plugins', array() );
		$found  = array();

		foreach ( self::all() as $id => $module ) {
			if ( empty( $module['standalone'] ) ) {
				continue;
			}

			if ( in_array( $module['standalone'], $active, true ) && is_plugin_active( $module['standalone'] ) ) {
				$found[] = array(
					'id'   => $id,
					'name' => $module['name'],
					'file' => $module['standalone'],
				);
			}
		}

		return $found;
	}
}