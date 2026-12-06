<?php
/**
 * Admin-inställningar.
 *
 * @package Kakor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inställningssida och lagring.
 */
class Kakor_Settings {

	const OPTION      = 'kakor_settings';
	const PAGE_LEGACY = 'kakor';
	const PAGE_BUNDLE = 'tallberggk-kakor';

	/**
	 * Standardvärden.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'banner_title'      => '',
			'banner_text'       => __( 'Vi använder nödvändiga kakor för att webbplatsen ska fungera. Med ditt samtycke använder vi även kakor för preferenser, statistik och marknadsföring. Du kan när som helst ändra ditt val.', 'kakor' ),
			'privacy_page_id'   => 0,
			'consent_days'      => 180,
			'consent_version'   => 1,
			'button_accept'     => __( 'Godkänn alla', 'kakor' ),
			'button_reject'     => __( 'Endast nödvändiga', 'kakor' ),
			'policy_label'      => __( 'Läs om hur vi hanterar kakor', 'kakor' ),
			'show_reopen'       => 1,
			'reopen_label'      => __( 'Cookie-inställningar', 'kakor' ),
			'color_bg'          => '#3c625b',
			'color_text'        => '#fff7f2',
			'color_accept_bg'         => '#729c91',
			'color_accept_text'       => '#fff7f2',
			'color_accept_hover_bg'   => '#5e8a80',
			'color_accept_hover_text' => '#fff7f2',
			'color_reject_bg'         => 'transparent',
			'color_reject_text'       => '#fff7f2',
			'color_reject_hover_bg'   => 'transparent',
			'color_reject_hover_text' => '#fff7f2',
			'color_policy_bg'         => 'transparent',
			'color_policy_text'       => '#000000',
			'color_policy_hover_bg'   => 'transparent',
			'color_policy_hover_text' => '#000000',
			'color_focus'             => '#f8b518',
			'categories'        => array(
				'necessary'   => array(
					'description' => __( 'Krävs för grundläggande funktioner som säkerhet, nätverkshantering och tillgänglighet. Dessa går inte att stänga av.', 'kakor' ),
					'cookies'     => "kakor_consent\nwordpress_test_cookie\nwp-settings-*\nwp-settings-time-*",
				),
				'preferences' => array(
					'description' => __( 'Gör det möjligt att spara val som språk, region eller layout så att webbplatsen kommer ihåg dig.', 'kakor' ),
					'cookies'     => '',
				),
				'statistics'  => array(
					'description' => __( 'Hjälper oss förstå hur webbplatsen används, till exempel vilka sidor som besöks, så att vi kan förbättra den.', 'kakor' ),
					'cookies'     => '',
				),
				'marketing'   => array(
					'description' => __( 'Används för att mäta effektiviteten i kampanjer och för att visa mer relevanta annonser.', 'kakor' ),
					'cookies'     => '',
				),
			),
			'script_handles'    => array(
				'preferences' => '',
				'statistics'  => '',
				'marketing'   => '',
			),
		);
	}

	/**
	 * Bannerfärger (ej knappar).
	 *
	 * @return array<string, array{label: string, var: string, transparent_ok?: bool}>
	 */
	public static function banner_color_fields() {
		return array(
			'color_bg'   => array(
				'label' => __( 'Banner, bakgrund', 'kakor' ),
				'var'   => '--kakor-bg',
			),
			'color_text' => array(
				'label' => __( 'Banner, text', 'kakor' ),
				'var'   => '--kakor-text',
			),
			'color_focus' => array(
				'label' => __( 'Fokusmarkering', 'kakor' ),
				'var'   => '--kakor-focus',
			),
		);
	}

	/**
	 * Knappfärger grupperade per knapp.
	 *
	 * @return array<string, array{title: string, fields: array<string, array{label: string, var: string, transparent_ok?: bool}>}>
	 */
	public static function button_color_groups() {
		return array(
			'accept' => array(
				'title'  => __( 'Godkänn alla', 'kakor' ),
				'fields' => array(
					'color_accept_bg' => array(
						'label' => __( 'Bakgrund', 'kakor' ),
						'var'   => '--kakor-accept-bg',
					),
					'color_accept_text' => array(
						'label' => __( 'Text', 'kakor' ),
						'var'   => '--kakor-accept-text',
					),
					'color_accept_hover_bg' => array(
						'label' => __( 'Hover, bakgrund', 'kakor' ),
						'var'   => '--kakor-accept-hover-bg',
					),
					'color_accept_hover_text' => array(
						'label' => __( 'Hover, text', 'kakor' ),
						'var'   => '--kakor-accept-hover-text',
					),
				),
			),
			'reject' => array(
				'title'  => __( 'Endast nödvändiga', 'kakor' ),
				'fields' => array(
					'color_reject_bg' => array(
						'label'          => __( 'Bakgrund', 'kakor' ),
						'var'            => '--kakor-reject-bg',
						'transparent_ok' => true,
					),
					'color_reject_text' => array(
						'label' => __( 'Text (kantfärg)', 'kakor' ),
						'var'   => '--kakor-reject-text',
					),
					'color_reject_hover_bg' => array(
						'label'          => __( 'Hover, bakgrund', 'kakor' ),
						'var'            => '--kakor-reject-hover-bg',
						'transparent_ok' => true,
					),
					'color_reject_hover_text' => array(
						'label' => __( 'Hover, text (kantfärg)', 'kakor' ),
						'var'   => '--kakor-reject-hover-text',
					),
				),
			),
			'policy' => array(
				'title'  => __( 'Länk till cookiesidan', 'kakor' ),
				'fields' => array(
					'color_policy_bg' => array(
						'label'          => __( 'Bakgrund', 'kakor' ),
						'var'            => '--kakor-policy-bg',
						'transparent_ok' => true,
					),
					'color_policy_text' => array(
						'label' => __( 'Text (kantfärg)', 'kakor' ),
						'var'   => '--kakor-policy-text',
					),
					'color_policy_hover_bg' => array(
						'label'          => __( 'Hover, bakgrund', 'kakor' ),
						'var'            => '--kakor-policy-hover-bg',
						'transparent_ok' => true,
					),
					'color_policy_hover_text' => array(
						'label' => __( 'Hover, text (kantfärg)', 'kakor' ),
						'var'   => '--kakor-policy-hover-text',
					),
				),
			),
		);
	}

	/**
	 * Alla CSS-färgfält (banner + knappar).
	 *
	 * @return array<string, array{label: string, var: string, transparent_ok?: bool}>
	 */
	public static function all_css_color_fields() {
		$fields = self::banner_color_fields();

		foreach ( self::button_color_groups() as $group ) {
			$fields = array_merge( $fields, $group['fields'] );
		}

		return $fields;
	}

	/**
	 * Färgerna som CSS-variabler.
	 *
	 * @return string
	 */
	public static function color_css() {
		$settings = self::get();
		$rules    = array();

		foreach ( self::all_css_color_fields() as $key => $field ) {
			$value = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';

			if ( '' === $value || 'transparent' === strtolower( $value ) ) {
				if ( ! empty( $field['transparent_ok'] ) ) {
					$rules[] = $field['var'] . ':transparent';
				}
				continue;
			}

			$rules[] = $field['var'] . ':' . $value;
		}

		return $rules ? '#kakor-root{' . implode( ';', $rules ) . '}' : '';
	}

	/**
	 * Sanera en färg från inställningsformuläret.
	 *
	 * @param mixed  $value    Indata.
	 * @param string $default  Standard.
	 * @param bool   $allow_transparent Tillåt transparent.
	 * @return string
	 */
	private static function sanitize_color_value( $value, $default, $allow_transparent = false ) {
		$value = is_string( $value ) ? trim( $value ) : '';

		if ( $allow_transparent && ( '' === $value || 'transparent' === strtolower( $value ) ) ) {
			return 'transparent';
		}

		$hex = sanitize_hex_color( $value );

		return $hex ? $hex : $default;
	}

	/**
	 * Hämta sparade inställningar med standardvärden som fallback.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$saved    = get_option( self::OPTION, array() );
		$defaults = self::defaults();
		$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );

		$settings['categories']     = wp_parse_args(
			isset( $settings['categories'] ) && is_array( $settings['categories'] ) ? $settings['categories'] : array(),
			$defaults['categories']
		);
		$settings['script_handles'] = wp_parse_args(
			isset( $settings['script_handles'] ) && is_array( $settings['script_handles'] ) ? $settings['script_handles'] : array(),
			$defaults['script_handles']
		);

		$settings['privacy_page_id'] = (int) $settings['privacy_page_id'];
		$settings['consent_days']    = max( 1, min( 730, (int) $settings['consent_days'] ) );
		$settings['consent_version'] = max( 1, (int) $settings['consent_version'] );
		$settings['show_reopen'] = ! empty( $settings['show_reopen'] ) ? 1 : 0;

		if ( empty( $settings['color_accept_hover_bg'] ) && ! empty( $settings['color_hover_bg'] ) ) {
			$settings['color_accept_hover_bg'] = $settings['color_hover_bg'];
		}
		if ( empty( $settings['color_accept_hover_text'] ) && ! empty( $settings['color_hover_text'] ) ) {
			$settings['color_accept_hover_text'] = $settings['color_hover_text'];
		}

		return $settings;
	}

	/**
	 * Registrera meny och Settings API.
	 */
	/**
	 * Slug för adminsidan.
	 *
	 * @return string
	 */
	public static function page_slug() {
		return defined( 'TALLBERGGK_PLUGINS_PATH' ) ? self::PAGE_BUNDLE : self::PAGE_LEGACY;
	}

	/**
	 * URL till inställningssidan.
	 *
	 * @return string
	 */
	public static function page_url() {
		if ( defined( 'TALLBERGGK_PLUGINS_PATH' ) ) {
			return add_query_arg( 'page', self::PAGE_BUNDLE, admin_url( 'admin.php' ) );
		}

		return add_query_arg( 'page', self::PAGE_LEGACY, admin_url( 'options-general.php' ) );
	}

	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 11 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_post_kakor_create_page', array( $this, 'handle_create_page' ) );
	}

	/**
	 * Skapa cookiesidan och koppla den till bannerns länkknapp.
	 *
	 * Befintlig sida återanvänds, så den aldrig dupliceras.
	 *
	 * @return int Sid-ID, eller 0 om sidan inte kunde skapas.
	 */
	public static function ensure_cookie_page() {
		$settings = self::get();
		$current  = (int) $settings['privacy_page_id'];

		if ( $current && 'publish' === get_post_status( $current ) ) {
			return $current;
		}

		$existing = get_page_by_path( 'kakor-och-cookies' );
		$page_id  = $existing ? (int) $existing->ID : 0;

		if ( $page_id && 'publish' !== get_post_status( $page_id ) ) {
			wp_update_post(
				array(
					'ID'          => $page_id,
					'post_status' => 'publish',
				)
			);
		}

		if ( ! $page_id ) {
			$content = "<!-- wp:paragraph -->\n<p>"
				. esc_html__( 'Här beskriver vi vilka kakor webbplatsen använder och varför. Du kan när som helst ändra ditt val längst ned på sidan.', 'kakor' )
				. "</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n[kakor_cookies]\n<!-- /wp:shortcode -->";

			$created = wp_insert_post(
				array(
					'post_title'   => __( 'Kakor och cookies', 'kakor' ),
					'post_name'    => 'kakor-och-cookies',
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => $content,
				)
			);

			if ( is_wp_error( $created ) || ! $created ) {
				return 0;
			}

			$page_id = (int) $created;
		}

		$settings['privacy_page_id'] = $page_id;
		update_option( self::OPTION, $settings );

		return $page_id;
	}

	/**
	 * Adminåtgärd: skapa cookiesidan.
	 */
	public function handle_create_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Du har inte behörighet att göra det här.', 'kakor' ) );
		}

		check_admin_referer( 'kakor_create_page' );

		$page_id = self::ensure_cookie_page();

		wp_safe_redirect(
			add_query_arg(
				'kakor_page',
				$page_id ? 'created' : 'failed',
				self::page_url()
			)
		);
		exit;
	}

	/**
	 * Admin-meny.
	 */
	public function register_menu() {
		$slug     = self::page_slug();
		$callback = array( $this, 'render_page' );

		if ( defined( 'TALLBERGGK_PLUGINS_PATH' ) && class_exists( 'Tallberggk_Settings' ) ) {
			add_submenu_page(
				Tallberggk_Settings::PAGE,
				__( 'Kakor', 'kakor' ),
				__( 'Kakor', 'kakor' ),
				'manage_options',
				$slug,
				$callback
			);
			return;
		}

		add_options_page(
			__( 'Kakor', 'kakor' ),
			__( 'Kakor', 'kakor' ),
			'manage_options',
			$slug,
			$callback
		);
	}

	/**
	 * Registrera option.
	 */
	public function register_settings() {
		register_setting(
			'kakor_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanera inställningar.
	 *
	 * @param mixed $input Indata.
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();
		$out      = $defaults;

		$out['banner_title']    = sanitize_text_field( $input['banner_title'] ?? $defaults['banner_title'] );
		$out['policy_label']    = sanitize_text_field( $input['policy_label'] ?? $defaults['policy_label'] );
		$out['banner_text']     = sanitize_textarea_field( $input['banner_text'] ?? $defaults['banner_text'] );
		$out['privacy_page_id'] = absint( $input['privacy_page_id'] ?? 0 );
		$out['consent_days']    = max( 1, min( 730, absint( $input['consent_days'] ?? 180 ) ) );
		$out['consent_version'] = max( 1, absint( $input['consent_version'] ?? 1 ) );
		$out['button_accept']   = sanitize_text_field( $input['button_accept'] ?? $defaults['button_accept'] );
		$out['button_reject']   = sanitize_text_field( $input['button_reject'] ?? $defaults['button_reject'] );
		$out['show_reopen']     = ! empty( $input['show_reopen'] ) ? 1 : 0;
		$out['reopen_label']    = sanitize_text_field( $input['reopen_label'] ?? $defaults['reopen_label'] );

		foreach ( self::all_css_color_fields() as $key => $field ) {
			$allow_transparent = ! empty( $field['transparent_ok'] );
			$out[ $key ]       = self::sanitize_color_value(
				$input[ $key ] ?? '',
				$defaults[ $key ] ?? '',
				$allow_transparent
			);
		}

		foreach ( array( 'necessary', 'preferences', 'statistics', 'marketing' ) as $key ) {
			$out['categories'][ $key ]['description'] = sanitize_textarea_field(
				$input['categories'][ $key ]['description'] ?? $defaults['categories'][ $key ]['description']
			);
			$out['categories'][ $key ]['cookies'] = sanitize_textarea_field(
				$input['categories'][ $key ]['cookies'] ?? ''
			);
		}

		foreach ( array( 'preferences', 'statistics', 'marketing' ) as $key ) {
			$out['script_handles'][ $key ] = sanitize_textarea_field(
				$input['script_handles'][ $key ] ?? ''
			);
		}

		return $out;
	}

	/**
	 * Rita admin-sidan.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		$pages    = get_pages(
			array(
				'sort_column' => 'post_title',
				'post_status' => 'publish',
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Kakor', 'kakor' ); ?></h1>
			<?php if ( defined( 'TALLBERGGK_PLUGINS_PATH' ) && class_exists( 'Tallberggk_Settings' ) ) : ?>
				<p>
					<a href="<?php echo esc_url( Tallberggk_Settings::page_url() ); ?>">&larr; <?php esc_html_e( 'Tillbaka till moduler', 'tallberggk-plugins' ); ?></a>
				</p>
			<?php endif; ?>

			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Endast statusmeddelande.
			$page_notice = isset( $_GET['kakor_page'] ) ? sanitize_key( wp_unslash( $_GET['kakor_page'] ) ) : '';
			?>
			<?php if ( 'created' === $page_notice ) : ?>
				<?php $page_id = (int) self::get()['privacy_page_id']; ?>
				<div class="notice notice-success is-dismissible">
					<p>
						<?php
						printf(
							/* translators: %s: länk till sidan. */
							esc_html__( 'Cookiesidan är klar och vald: %s', 'kakor' ),
							'<a href="' . esc_url( (string) get_permalink( $page_id ) ) . '">'
								. esc_html( get_the_title( $page_id ) ) . '</a>'
						);
						?>
					</p>
				</div>
			<?php elseif ( 'failed' === $page_notice ) : ?>
				<div class="notice notice-error is-dismissible">
					<p><?php esc_html_e( 'Sidan kunde inte skapas. Skapa den manuellt och välj den nedan.', 'kakor' ); ?></p>
				</div>
			<?php endif; ?>

			<p>
				<?php
				esc_html_e(
					'Inställningarna följer svensk praxis för cookie-samtycke: nödvändiga kakor får sättas utan samtycke, övriga kräver ett aktivt val, och att avvisa ska vara lika enkelt som att acceptera.',
					'kakor'
				);
				?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'kakor_settings_group' ); ?>

				<h2><?php esc_html_e( 'Banner', 'kakor' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="kakor_banner_title"><?php esc_html_e( 'Rubrik', 'kakor' ); ?></label></th>
						<td>
							<input type="text" class="regular-text" id="kakor_banner_title" name="<?php echo esc_attr( self::OPTION ); ?>[banner_title]" value="<?php echo esc_attr( $settings['banner_title'] ); ?>" />
							<p class="description"><?php esc_html_e( 'Lämna tomt för en banner utan rubrik, bara text och knappar.', 'kakor' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="kakor_banner_text"><?php esc_html_e( 'Text', 'kakor' ); ?></label></th>
						<td>
							<textarea class="large-text" rows="4" id="kakor_banner_text" name="<?php echo esc_attr( self::OPTION ); ?>[banner_text]"><?php echo esc_textarea( $settings['banner_text'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="kakor_privacy_page_id"><?php esc_html_e( 'Integritetspolicy / cookiepolicy', 'kakor' ); ?></label></th>
						<td>
							<select id="kakor_privacy_page_id" name="<?php echo esc_attr( self::OPTION ); ?>[privacy_page_id]">
								<option value="0"><?php esc_html_e( '— Välj sida —', 'kakor' ); ?></option>
								<?php foreach ( $pages as $page ) : ?>
									<option value="<?php echo esc_attr( (string) $page->ID ); ?>" <?php selected( $settings['privacy_page_id'], $page->ID ); ?>>
										<?php echo esc_html( $page->post_title ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Länkas från bannern så besökaren kan läsa mer innan hen väljer. Knappen visas bara när en sida är vald.', 'kakor' ); ?></p>
							<p>
								<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=kakor_create_page' ), 'kakor_create_page' ) ); ?>">
									<?php esc_html_e( 'Skapa cookiesida åt mig', 'kakor' ); ?>
								</a>
								<span class="description">
									<?php esc_html_e( 'Skapar en publicerad sida med kortkoden [kakor_cookies] och väljer den här. Finns sidan redan återanvänds den.', 'kakor' ); ?>
								</span>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="kakor_consent_days"><?php esc_html_e( 'Samtyckets giltighetstid', 'kakor' ); ?></label></th>
						<td>
							<input type="number" min="1" max="730" id="kakor_consent_days" name="<?php echo esc_attr( self::OPTION ); ?>[consent_days]" value="<?php echo esc_attr( (string) $settings['consent_days'] ); ?>" class="small-text" />
							<?php esc_html_e( 'dagar', 'kakor' ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="kakor_consent_version"><?php esc_html_e( 'Policyversion', 'kakor' ); ?></label></th>
						<td>
							<input type="number" min="1" id="kakor_consent_version" name="<?php echo esc_attr( self::OPTION ); ?>[consent_version]" value="<?php echo esc_attr( (string) $settings['consent_version'] ); ?>" class="small-text" />
							<p class="description"><?php esc_html_e( 'Höj numret när cookiepolicyn ändras. Då frågas besökare om samtycke på nytt.', 'kakor' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Knappar', 'kakor' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$buttons = array(
						'button_accept' => __( 'Godkänn alla', 'kakor' ),
						'button_reject' => __( 'Endast nödvändiga', 'kakor' ),
						'policy_label'  => __( 'Länk till cookiesidan', 'kakor' ),
						'reopen_label'  => __( 'Återöppna-knapp', 'kakor' ),
					);
					foreach ( $buttons as $key => $label ) :
						?>
						<tr>
							<th scope="row"><label for="kakor_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
							<td>
								<input type="text" class="regular-text" id="kakor_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $settings[ $key ] ); ?>" />
							</td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Visa återöppna-knapp', 'kakor' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>[show_reopen]" value="1" <?php checked( $settings['show_reopen'], 1 ); ?> />
								<?php esc_html_e( 'Låt besökaren ändra sitt val efteråt (krav enligt praxis).', 'kakor' ); ?>
							</label>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Utseende', 'kakor' ); ?></h2>
				<h3><?php esc_html_e( 'Banner', 'kakor' ); ?></h3>
				<table class="form-table" role="presentation">
					<?php
					foreach ( self::banner_color_fields() as $key => $field ) {
						self::render_color_field_row( $key, $field, $settings );
					}
					?>
				</table>

				<h3><?php esc_html_e( 'Knappar', 'kakor' ); ?></h3>
				<p class="description">
					<?php esc_html_e( 'Avvisa och cookiesidan ritas som konturknappar – textfärgen styr även kantlinjen. Bakgrund kan sättas till transparent (texterfält) eller hex via färgväljaren.', 'kakor' ); ?>
				</p>
				<?php foreach ( self::button_color_groups() as $group ) : ?>
					<h4><?php echo esc_html( $group['title'] ); ?></h4>
					<table class="form-table" role="presentation">
						<?php
						foreach ( $group['fields'] as $key => $field ) {
							self::render_color_field_row( $key, $field, $settings );
						}
						?>
					</table>
				<?php endforeach; ?>

				<h2><?php esc_html_e( 'Kategorier', 'kakor' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Beskriv varje kategori och lista vilka kakor som hör dit. Innehållet styr script-blockeringen nedan och kan visas på cookiesidan med kortkoden [kakor_cookies].', 'kakor' ); ?>
				</p>
				<?php foreach ( Kakor_Consent::categories() as $key => $category ) : ?>
					<h3><?php echo esc_html( $category['label'] ); ?><?php echo ! empty( $category['required'] ) ? ' *' : ''; ?></h3>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="kakor_cat_desc_<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Beskrivning', 'kakor' ); ?></label></th>
							<td>
								<textarea class="large-text" rows="3" id="kakor_cat_desc_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[categories][<?php echo esc_attr( $key ); ?>][description]"><?php echo esc_textarea( $settings['categories'][ $key ]['description'] ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="kakor_cat_cookies_<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Kakor (en per rad)', 'kakor' ); ?></label></th>
							<td>
								<textarea class="large-text code" rows="4" id="kakor_cat_cookies_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[categories][<?php echo esc_attr( $key ); ?>][cookies]"><?php echo esc_textarea( $settings['categories'][ $key ]['cookies'] ); ?></textarea>
							</td>
						</tr>
					</table>
				<?php endforeach; ?>

				<h2><?php esc_html_e( 'Script-blockering', 'kakor' ); ?></h2>
				<p class="description">
					<?php esc_html_e( 'Ange WordPress script-handles (en per rad) som ska blockeras tills respektive kategori godkänts. Exempel: google-analytics, gtm.', 'kakor' ); ?>
				</p>
				<table class="form-table" role="presentation">
					<?php foreach ( array( 'preferences', 'statistics', 'marketing' ) as $key ) : ?>
						<tr>
							<th scope="row">
								<label for="kakor_handles_<?php echo esc_attr( $key ); ?>">
									<?php echo esc_html( Kakor_Consent::categories()[ $key ]['label'] ); ?>
								</label>
							</th>
							<td>
								<textarea class="large-text code" rows="3" id="kakor_handles_<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( self::OPTION ); ?>[script_handles][<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( $settings['script_handles'][ $key ] ); ?></textarea>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<?php submit_button( __( 'Spara inställningar', 'kakor' ) ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Lista script-handles för en kategori.
	 *
	 * @param string $category Kategori.
	 * @return string[]
	 */
	public static function handles_for( $category ) {
		$settings = self::get();
		$raw      = isset( $settings['script_handles'][ $category ] ) ? (string) $settings['script_handles'][ $category ] : '';
		$lines    = preg_split( '/\r\n|\r|\n/', $raw );
		$handles  = array();

		foreach ( (array) $lines as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$handles[] = $line;
			}
		}

		return $handles;
	}

	/**
	 * Cookie-namn listade för en kategori.
	 *
	 * @param string $category Kategori.
	 * @return string[]
	 */
	public static function cookies_for( $category ) {
		$settings = self::get();
		$raw      = isset( $settings['categories'][ $category ]['cookies'] ) ? (string) $settings['categories'][ $category ]['cookies'] : '';
		$lines    = preg_split( '/\r\n|\r|\n/', $raw );
		$names    = array();

		foreach ( (array) $lines as $line ) {
			$line = trim( $line );
			if ( '' !== $line ) {
				$names[] = $line;
			}
		}

		return $names;
	}

	/**
	 * En färgrad i inställningsformuläret.
	 *
	 * @param string               $key      Optionsnyckel.
	 * @param array<string, mixed> $field    Fältmetadata.
	 * @param array<string, mixed> $settings Sparade värden.
	 */
	public static function render_color_field_row( $key, $field, $settings ) {
		$name         = self::OPTION . '[' . $key . ']';
		$value        = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
		$hex          = sanitize_hex_color( $value );
		$picker_value = $hex ? $hex : '#000000';
		$input_id     = 'kakor_' . $key;
		$picker_id    = $input_id . '_picker';
		?>
		<tr>
			<th scope="row">
				<label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			</th>
			<td>
				<input
					type="color"
					id="<?php echo esc_attr( $picker_id ); ?>"
					value="<?php echo esc_attr( $picker_value ); ?>"
					oninput="document.getElementById('<?php echo esc_attr( $input_id ); ?>').value=this.value"
				/>
				<input
					type="text"
					class="regular-text code"
					id="<?php echo esc_attr( $input_id ); ?>"
					name="<?php echo esc_attr( $name ); ?>"
					value="<?php echo esc_attr( $value ); ?>"
					oninput="var p=document.getElementById('<?php echo esc_attr( $picker_id ); ?>');if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){p.value=this.value;}"
				/>
				<?php if ( ! empty( $field['transparent_ok'] ) ) : ?>
					<p class="description">
						<?php esc_html_e( 'Välj färg eller skriv transparent för genomskinlig bakgrund.', 'kakor' ); ?>
					</p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
}
