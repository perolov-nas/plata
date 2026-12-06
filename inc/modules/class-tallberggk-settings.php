<?php
/**
 * Admin: växla moduler på och av.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inställningssida för samlingspluginet.
 */
class Tallberggk_Settings {

	const OPTION_MODULES = 'tallberggk_plugins_modules';
	const PAGE           = 'tallberggk-plugins';

	/**
	 * Standard: alla kända moduler på.
	 *
	 * @return array<string, int>
	 */
	public static function default_modules() {
		$defaults = array();
		foreach ( array_keys( Tallberggk_Modules::all() ) as $id ) {
			$defaults[ $id ] = 1;
		}
		return $defaults;
	}

	/**
	 * Sparade modulval.
	 *
	 * @return array<string, int>
	 */
	public static function get_modules() {
		$saved = get_option( self::OPTION_MODULES, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$merged = wp_parse_args( $saved, self::default_modules() );

		foreach ( $merged as $id => $value ) {
			$merged[ $id ] = ! empty( $value ) ? 1 : 0;
		}

		return $merged;
	}

	/**
	 * URL till modulsidan.
	 *
	 * @return string
	 */
	public static function page_url() {
		return admin_url( 'admin.php?page=' . self::PAGE );
	}

	/**
	 * Registrera hooks.
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_tallberggk_toggle_module', array( $this, 'ajax_toggle_module' ) );
		add_action( 'admin_notices', array( $this, 'maybe_conflict_notice' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TALLBERGGK_PLUGINS_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Länk från pluginlistan.
	 *
	 * @param array<int, string> $links Befintliga länkar.
	 * @return array<int, string>
	 */
	public function action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::page_url() ),
			esc_html__( 'Moduler', 'tallberggk-plugins' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Varna om samma modul också är aktiverad som eget plugin.
	 */
	public function maybe_conflict_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$conflicts = Tallberggk_Modules::conflicting_standalone_plugins();
		if ( empty( $conflicts ) ) {
			return;
		}

		$names = wp_list_pluck( $conflicts, 'name' );
		$msg   = sprintf(
			/* translators: %s: kommaavgränsad lista med pluginnamn */
			__( 'Platå-moduler: %s är också aktiverade som separata plugin. Inaktivera dem under Plugin för att undvika dubbel laddning – använd växlarna här i stället.', 'tallberggk-plugins' ),
			implode( ', ', $names )
		);

		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
			esc_html( $msg ),
			esc_url( self::page_url() ),
			esc_html__( 'Öppna moduler', 'tallberggk-plugins' )
		);
	}

	/**
	 * Admin-meny.
	 */
	public function register_menu() {
		add_menu_page(
			__( 'Tällberg GK Plugins', 'tallberggk-plugins' ),
			__( 'Tällberg GK', 'tallberggk-plugins' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' ),
			'dashicons-admin-plugins',
			58
		);
	}

	/**
	 * Skript och stil för modulsidan.
	 *
	 * @param string $hook_suffix Aktuell adminsida.
	 */
	public function enqueue_admin_assets( $hook_suffix ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'tallberggk-admin-modules',
			TALLBERGGK_PLUGINS_URL . 'assets/css/admin-modules.css',
			array(),
			TALLBERGGK_PLUGINS_VERSION
		);

		wp_enqueue_script(
			'tallberggk-admin-modules',
			TALLBERGGK_PLUGINS_URL . 'assets/js/admin-modules.js',
			array(),
			TALLBERGGK_PLUGINS_VERSION,
			true
		);

		wp_localize_script(
			'tallberggk-admin-modules',
			'tallberggkModulesAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'tallberggk_toggle_module' ),
				'i18n'    => array(
					'saving' => __( 'Sparar …', 'tallberggk-plugins' ),
					'saved'  => __( 'Sparat.', 'tallberggk-plugins' ),
					'error'  => __( 'Kunde inte spara. Försök igen.', 'tallberggk-plugins' ),
					'open'   => __( 'Öppna', 'tallberggk-plugins' ),
					'empty'  => __( '—', 'tallberggk-plugins' ),
				),
			)
		);
	}

	/**
	 * Sätt om en modul är på eller av och spara.
	 *
	 * @param string $module_id Modul-id.
	 * @param bool   $enabled   På/av.
	 * @return array<string, int>|WP_Error
	 */
	public function set_module_enabled( $module_id, $enabled ) {
		$known = Tallberggk_Modules::all();
		if ( ! isset( $known[ $module_id ] ) ) {
			return new WP_Error( 'invalid_module', __( 'Okänd modul.', 'tallberggk-plugins' ) );
		}

		$modules = self::get_modules();
		$modules[ $module_id ] = $enabled ? 1 : 0;

		update_option( self::OPTION_MODULES, $modules );

		return $modules;
	}

	/**
	 * AJAX: växla modul och spara direkt.
	 */
	public function ajax_toggle_module() {
		check_ajax_referer( 'tallberggk_toggle_module', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Du har inte behörighet.', 'tallberggk-plugins' ) ),
				403
			);
		}

		$module_id = isset( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$enabled   = ! empty( $_POST['enabled'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$result = $this->set_module_enabled( $module_id, $enabled );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		$module = Tallberggk_Modules::all()[ $module_id ];

		wp_send_json_success(
			array(
				'enabled'      => $enabled ? 1 : 0,
				'settings_url' => $enabled ? Tallberggk_Modules::settings_url_for( $module_id ) : '',
			)
		);
	}

	/**
	 * Adminvy med växlar.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$modules = Tallberggk_Modules::all();
		$state   = self::get_modules();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Tällberg GK Plugins', 'tallberggk-plugins' ); ?></h1>
			<p><?php echo esc_html__( 'Slå på eller av funktioner som ingår i Tällberg GK:s plugin-samling. Ändringar sparas direkt när du växlar.', 'tallberggk-plugins' ); ?></p>

			<table class="widefat striped tallberggk-modules-table">
				<thead>
					<tr>
						<th scope="col" class="manage-column"><?php echo esc_html__( 'Modul', 'tallberggk-plugins' ); ?></th>
						<th scope="col" class="manage-column tallberggk-col-toggle"><?php echo esc_html__( 'Aktiv', 'tallberggk-plugins' ); ?></th>
						<th scope="col" class="manage-column"><?php echo esc_html__( 'Inställningar', 'tallberggk-plugins' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $modules as $id => $module ) : ?>
						<tr data-module="<?php echo esc_attr( $id ); ?>">
							<td>
								<strong><?php echo esc_html( $module['name'] ); ?></strong>
								<p class="description" style="margin: 0.25em 0 0;"><?php echo esc_html( $module['description'] ); ?></p>
							</td>
							<td class="tallberggk-col-toggle">
								<label class="tallberggk-switch" for="tallberggk-module-<?php echo esc_attr( $id ); ?>">
									<input
										type="checkbox"
										class="tallberggk-switch__input"
										id="tallberggk-module-<?php echo esc_attr( $id ); ?>"
										<?php checked( ! empty( $state[ $id ] ) ); ?>
									/>
									<span class="tallberggk-switch__track" aria-hidden="true"></span>
									<span class="screen-reader-text">
										<?php
										echo esc_html(
											sprintf(
												/* translators: %s: modulnamn */
												__( 'Aktivera %s', 'tallberggk-plugins' ),
												$module['name']
											)
										);
										?>
									</span>
								</label>
								<span class="tallberggk-module-status" aria-live="polite"></span>
							</td>
							<td class="tallberggk-col-settings">
								<?php
								$module_settings_url = Tallberggk_Modules::settings_url_for( $id );
								if ( ! empty( $state[ $id ] ) && ! empty( $module_settings_url ) && is_readable( $module['bootstrap'] ) ) :
									?>
									<a href="<?php echo esc_url( $module_settings_url ); ?>">
										<?php echo esc_html__( 'Öppna', 'tallberggk-plugins' ); ?>
									</a>
								<?php else : ?>
									<span class="description"><?php echo esc_html__( '—', 'tallberggk-plugins' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<p class="description">
				<?php echo esc_html__( 'Modulerna ingår i Platå-temat. Aktivera inte samma funktion som separat plugin parallellt.', 'tallberggk-plugins' ); ?>
			</p>
		</div>
		<?php
	}
}