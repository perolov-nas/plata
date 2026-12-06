<?php
/**
 * Admin-inställningar för inloggningsskydd.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inställningssida under Tällberg GK.
 */
class Tallberggk_Brute_Force_Settings {

	const OPTION = 'tallberggk_brute_force_settings';
	const PAGE   = 'tallberggk-brute-force';

	/**
	 * @var Tallberggk_Brute_Force_Settings|null
	 */
	private static $instance = null;

	/**
	 * @return Tallberggk_Brute_Force_Settings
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
	 * @return array{max_attempts: int, lockout_minutes: int, lock_scope: string}
	 */
	public static function defaults() {
		return array(
			'max_attempts'     => 3,
			'lockout_minutes'  => 5,
			'lock_scope'       => 'both',
		);
	}

	/**
	 * Sparade inställningar.
	 *
	 * @return array{max_attempts: int, lockout_minutes: int, lock_scope: string, lockout_seconds: int}
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		$settings = wp_parse_args( $saved, self::defaults() );

		$settings['max_attempts']    = max( 1, min( 20, (int) $settings['max_attempts'] ) );
		$settings['lockout_minutes'] = max( 1, min( 1440, (int) $settings['lockout_minutes'] ) );
		$scope                       = (string) $settings['lock_scope'];
		$allowed                     = array( 'ip', 'username', 'both' );
		$settings['lock_scope']      = in_array( $scope, $allowed, true ) ? $scope : 'both';
		$settings['lockout_seconds'] = $settings['lockout_minutes'] * MINUTE_IN_SECONDS;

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
			__( 'Inloggningsskydd', 'tallberggk-plugins' ),
			__( 'Inloggningsskydd', 'tallberggk-plugins' ),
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
			'tallberggk_brute_force_group',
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
	 * @return array{max_attempts: int, lockout_minutes: int, lock_scope: string}
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();

		$scope = isset( $input['lock_scope'] ) ? sanitize_key( $input['lock_scope'] ) : 'both';
		if ( ! in_array( $scope, array( 'ip', 'username', 'both' ), true ) ) {
			$scope = 'both';
		}

		return array(
			'max_attempts'    => max( 1, min( 20, (int) ( $input['max_attempts'] ?? 3 ) ) ),
			'lockout_minutes' => max( 1, min( 1440, (int) ( $input['lockout_minutes'] ?? 5 ) ) ),
			'lock_scope'      => $scope,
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
		$scopes   = self::scope_choices();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Inloggningsskydd', 'tallberggk-plugins' ); ?></h1>
			<p>
				<a href="<?php echo esc_url( Tallberggk_Settings::page_url() ); ?>">&larr; <?php echo esc_html__( 'Tillbaka till moduler', 'tallberggk-plugins' ); ?></a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'tallberggk_brute_force_group' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="tallberggk-bf-max-attempts"><?php echo esc_html__( 'Tillåtna försök', 'tallberggk-plugins' ); ?></label>
						</th>
						<td>
							<input
								name="<?php echo esc_attr( self::OPTION . '[max_attempts]' ); ?>"
								id="tallberggk-bf-max-attempts"
								type="number"
								min="1"
								max="20"
								value="<?php echo esc_attr( (string) $settings['max_attempts'] ); ?>"
								class="small-text"
							/>
							<p class="description">
								<?php echo esc_html__( 'Antal misslyckade inloggningar innan tillfällig låsning (1–20).', 'tallberggk-plugins' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="tallberggk-bf-lockout-minutes"><?php echo esc_html__( 'Låsningstid', 'tallberggk-plugins' ); ?></label>
						</th>
						<td>
							<input
								name="<?php echo esc_attr( self::OPTION . '[lockout_minutes]' ); ?>"
								id="tallberggk-bf-lockout-minutes"
								type="number"
								min="1"
								max="1440"
								value="<?php echo esc_attr( (string) $settings['lockout_minutes'] ); ?>"
								class="small-text"
							/>
							<span><?php echo esc_html__( 'minuter', 'tallberggk-plugins' ); ?></span>
							<p class="description">
								<?php echo esc_html__( 'Hur länge inloggning blockeras efter för många försök (1–1440).', 'tallberggk-plugins' ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Låsning gäller per', 'tallberggk-plugins' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php echo esc_html__( 'Låsning gäller per', 'tallberggk-plugins' ); ?></legend>
								<?php foreach ( $scopes as $value => $label ) : ?>
									<label style="display: block; margin-bottom: 0.5em;">
										<input
											type="radio"
											name="<?php echo esc_attr( self::OPTION . '[lock_scope]' ); ?>"
											value="<?php echo esc_attr( $value ); ?>"
											<?php checked( $settings['lock_scope'], $value ); ?>
										/>
										<?php echo esc_html( $label ); ?>
									</label>
								<?php endforeach; ?>
							</fieldset>
							<p class="description">
								<?php echo esc_html__( 'Per användarnamn skyddar ett konto även om angriparen byter IP. Per IP stoppar någon som testar många konton från samma plats. Kombinationen ger oftast bäst skydd för en webbplats som denna.', 'tallberggk-plugins' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Etiketter för låsningsomfång.
	 *
	 * @return array<string, string>
	 */
	private static function scope_choices() {
		return array(
			'both'     => __( 'Användarnamn och IP-adress (rekommenderas)', 'tallberggk-plugins' ),
			'username' => __( 'Endast användarnamn', 'tallberggk-plugins' ),
			'ip'       => __( 'Endast IP-adress', 'tallberggk-plugins' ),
		);
	}
}