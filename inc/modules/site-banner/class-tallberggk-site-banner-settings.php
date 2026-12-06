<?php
/**
 * Admin-inställningar för sidbanner.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inställningssida under Tällberg GK.
 */
class Tallberggk_Site_Banner_Settings {

	const OPTION = 'tallberggk_site_banner_settings';
	const PAGE   = 'tallberggk-site-banner';

	/**
	 * @var Tallberggk_Site_Banner_Settings|null
	 */
	private static $instance = null;

	/**
	 * @return Tallberggk_Site_Banner_Settings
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
		add_action( 'admin_menu', array( $this, 'register_menu' ), 11 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Standardvärden.
	 *
	 * @return array{enabled: int, text: string}
	 */
	public static function defaults() {
		return array(
			'enabled' => 1,
			'text'    => __( 'Ursäkta röran - vi bygger om', 'tallberggk-plugins' ),
		);
	}

	/**
	 * Sparade inställningar.
	 *
	 * @return array{enabled: int, text: string}
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$settings = wp_parse_args( $saved, self::defaults() );

		$settings['enabled'] = ! empty( $settings['enabled'] ) ? 1 : 0;
		$settings['text']    = sanitize_text_field( (string) $settings['text'] );

		return $settings;
	}

	/**
	 * URL till inställningssidan.
	 *
	 * @return string
	 */
	public static function page_url() {
		return add_query_arg( 'page', self::PAGE, admin_url( 'admin.php' ) );
	}

	/**
	 * Registrera undermeny.
	 */
	public function register_menu() {
		add_submenu_page(
			Tallberggk_Settings::PAGE,
			__( 'Sidbanner', 'tallberggk-plugins' ),
			__( 'Sidbanner', 'tallberggk-plugins' ),
			'manage_options',
			self::PAGE,
			array( $this, 'render_page' )
		);
	}

	/**
	 * Settings API.
	 */
	public function register_settings() {
		register_setting(
			'tallberggk_site_banner_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * @param mixed $input Inkommande värden.
	 * @return array{enabled: int, text: string}
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		return array(
			'enabled' => ! empty( $input['enabled'] ) ? 1 : 0,
			'text'    => sanitize_text_field( (string) ( $input['text'] ?? '' ) ),
		);
	}

	/**
	 * Adminvy.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = self::get();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Sidbanner', 'tallberggk-plugins' ); ?></h1>
			<p>
				<a href="<?php echo esc_url( Tallberggk_Settings::page_url() ); ?>">&larr; <?php echo esc_html__( 'Tillbaka till moduler', 'tallberggk-plugins' ); ?></a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'tallberggk_site_banner_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Visa banner', 'tallberggk-plugins' ); ?></th>
						<td>
							<label for="tallberggk-site-banner-enabled">
								<input
									name="<?php echo esc_attr( self::OPTION . '[enabled]' ); ?>"
									id="tallberggk-site-banner-enabled"
									type="checkbox"
									value="1"
									<?php checked( ! empty( $settings['enabled'] ) ); ?>
								/>
								<?php echo esc_html__( 'Aktivera kompakt banner under sidhuvudet på webbplatsen', 'tallberggk-plugins' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="tallberggk-site-banner-text"><?php echo esc_html__( 'Bannertext', 'tallberggk-plugins' ); ?></label>
						</th>
						<td>
							<input
								name="<?php echo esc_attr( self::OPTION . '[text]' ); ?>"
								id="tallberggk-site-banner-text"
								type="text"
								value="<?php echo esc_attr( $settings['text'] ); ?>"
								class="large-text"
							/>
							<p class="description">
								<?php echo esc_html__( 'Texten visas centrerad under sidhuvudet när bannern är aktiv.', 'tallberggk-plugins' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}