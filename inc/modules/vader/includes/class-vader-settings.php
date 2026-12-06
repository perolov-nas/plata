<?php
/**
 * Admin-inställningar.
 *
 * @package Vader
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inställningssida och lagring.
 */
class Vader_Settings {

	const OPTION      = 'vader_settings';
	const PAGE_LEGACY = 'vader';
	const PAGE_BUNDLE = 'tallberggk-vader';

	/**
	 * Standardvärden.
	 *
	 * @return array{location: string, show_location: int, show_in_header: int, cache_minutes: int}
	 */
	public static function defaults() {
		return array(
			'location'       => 'Tällberg',
			'show_location'  => 0,
			'show_in_header' => 1,
			'cache_minutes'  => 60,
		);
	}

	/**
	 * Registrera hooks.
	 */
	/**
	 * Slug för adminsidan.
	 *
	 * @return string
	 */
	public static function page_slug() {
		return defined( 'TALLBERGGK_PLUGINS_PATH' ) ? self::PAGE_BUNDLE : self::PAGE_LEGACY;
	}

	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menu' ), 11 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( VADER_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Hämta sparade inställningar.
	 *
	 * @return array{location: string, show_location: int, show_in_header: int, cache_minutes: int}
	 */
	public function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return wp_parse_args( $saved, self::defaults() );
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

	/**
	 * Länk "Inställningar" på pluginsidan.
	 *
	 * @param array<int, string> $links Befintliga länkar.
	 * @return array<int, string>
	 */
	public function action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( self::page_url() ),
			esc_html__( 'Inställningar', 'vader' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Registrera meny under Inställningar.
	 */
	public function register_menu() {
		$slug     = self::page_slug();
		$callback = array( $this, 'render_page' );

		if ( defined( 'TALLBERGGK_PLUGINS_PATH' ) && class_exists( 'Tallberggk_Settings' ) ) {
			add_submenu_page(
				Tallberggk_Settings::PAGE,
				__( 'Väder', 'vader' ),
				__( 'Väder', 'vader' ),
				'manage_options',
				$slug,
				$callback
			);
			return;
		}

		add_options_page(
			__( 'Väder', 'vader' ),
			__( 'Väder', 'vader' ),
			'manage_options',
			$slug,
			$callback
		);
	}

	/**
	 * Registrera setting.
	 */
	public function register_settings() {
		register_setting(
			'vader_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanera input.
	 *
	 * @param mixed $input Rå data.
	 * @return array{location: string, show_location: int, show_in_header: int, cache_minutes: int}
	 */
	public function sanitize( $input ) {
		$defaults = self::defaults();
		$input    = is_array( $input ) ? $input : array();

		$location = isset( $input['location'] ) ? sanitize_text_field( $input['location'] ) : $defaults['location'];

		if ( '' === $location ) {
			$location = $defaults['location'];
		}

		$cache = isset( $input['cache_minutes'] ) ? absint( $input['cache_minutes'] ) : $defaults['cache_minutes'];
		$cache = max( 5, min( 360, $cache ) );

		// Rensa cachad väderdata när inställningarna sparas.
		$this->flush_cache();

		return array(
			'location'       => $location,
			'show_location'  => ! empty( $input['show_location'] ) ? 1 : 0,
			'show_in_header' => ! empty( $input['show_in_header'] ) ? 1 : 0,
			'cache_minutes'  => $cache,
		);
	}

	/**
	 * Töm pluginets transienter.
	 */
	public function flush_cache() {
		global $wpdb;

		$wpdb->query(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_vader_%' OR option_name LIKE '_transient_timeout_vader_%'"
		);
	}

	/**
	 * Rendera admin-sida.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = $this->get();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Väder', 'vader' ); ?></h1>
			<?php if ( defined( 'TALLBERGGK_PLUGINS_PATH' ) && class_exists( 'Tallberggk_Settings' ) ) : ?>
				<p>
					<a href="<?php echo esc_url( Tallberggk_Settings::page_url() ); ?>">&larr; <?php esc_html_e( 'Tillbaka till moduler', 'tallberggk-plugins' ); ?></a>
				</p>
			<?php endif; ?>
			<p>
				<?php echo esc_html__( 'Ange plats och hur vädret ska visas. När pluginet är aktivt kan vädret visas automatiskt i sidhuvudet, eller via shortcode.', 'vader' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'vader_settings_group' ); ?>

				<h2><?php echo esc_html__( 'Plats', 'vader' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="vader-location"><?php echo esc_html__( 'Ort', 'vader' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="vader-location"
								name="<?php echo esc_attr( self::OPTION ); ?>[location]"
								value="<?php echo esc_attr( $settings['location'] ); ?>"
								placeholder="<?php echo esc_attr__( 't.ex. Tällberg', 'vader' ); ?>"
							/>
							<p class="description">
								<?php echo esc_html__( 'Används i sidhuvudet och när shortcoden inte anger någon plats.', 'vader' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Visning', 'vader' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php echo esc_html__( 'Sidhuvud', 'vader' ); ?></th>
						<td>
							<label for="vader-show-in-header">
								<input
									type="checkbox"
									id="vader-show-in-header"
									name="<?php echo esc_attr( self::OPTION ); ?>[show_in_header]"
									value="1"
									<?php checked( 1, (int) $settings['show_in_header'] ); ?>
								/>
								<?php echo esc_html__( 'Visa vädret automatiskt i sidhuvudet efter menyn', 'vader' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php echo esc_html__( 'Platsnamn', 'vader' ); ?></th>
						<td>
							<label for="vader-show-location">
								<input
									type="checkbox"
									id="vader-show-location"
									name="<?php echo esc_attr( self::OPTION ); ?>[show_location]"
									value="1"
									<?php checked( 1, (int) $settings['show_location'] ); ?>
								/>
								<?php echo esc_html__( 'Visa orten bredvid temperaturen', 'vader' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="vader-cache"><?php echo esc_html__( 'Cache (minuter)', 'vader' ); ?></label>
						</th>
						<td>
							<input
								type="number"
								min="5"
								max="360"
								class="small-text"
								id="vader-cache"
								name="<?php echo esc_attr( self::OPTION ); ?>[cache_minutes]"
								value="<?php echo esc_attr( (string) $settings['cache_minutes'] ); ?>"
							/>
							<p class="description">
								<?php echo esc_html__( 'Hur länge väderdata sparas innan den hämtas på nytt (5–360 minuter).', 'vader' ); ?>
							</p>
						</td>
					</tr>
				</table>

				<h2><?php echo esc_html__( 'Shortcode', 'vader' ); ?></h2>
				<p>
					<code>[vader]</code>
					—
					<?php echo esc_html__( 'visar väder för standardplatsen.', 'vader' ); ?>
				</p>
				<p>
					<code>[vader plats="Göteborg"]</code>
					—
					<?php echo esc_html__( 'visar väder för en annan ort.', 'vader' ); ?>
				</p>
				<p>
					<code>[vader visa_plats="1"]</code>
					—
					<?php echo esc_html__( 'visar ortnamnet bredvid temperaturen.', 'vader' ); ?>
				</p>

				<?php submit_button( __( 'Spara inställningar', 'vader' ) ); ?>
			</form>
		</div>
		<?php
	}
}
