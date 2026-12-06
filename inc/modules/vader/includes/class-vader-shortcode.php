<?php
/**
 * Shortcode [vader].
 *
 * @package Vader
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend-shortcode.
 */
class Vader_Shortcode {

	/**
	 * API.
	 *
	 * @var Vader_Api
	 */
	private $api;

	/**
	 * Inställningar.
	 *
	 * @var Vader_Settings
	 */
	private $settings;

	/**
	 * Om CSS redan enqueueats.
	 *
	 * @var bool
	 */
	private $styles_enqueued = false;

	/**
	 * @param Vader_Api      $api      API.
	 * @param Vader_Settings $settings Inställningar.
	 */
	public function __construct( Vader_Api $api, Vader_Settings $settings ) {
		$this->api      = $api;
		$this->settings = $settings;
	}

	/**
	 * Registrera hooks.
	 */
	public function hooks() {
		add_shortcode( 'vader', array( $this, 'render' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
		add_action( 'plata_header_after_nav', array( $this, 'render_header' ) );
	}

	/**
	 * Injicera väder i sidhuvudet efter menyn.
	 */
	public function render_header() {
		$settings = $this->settings->get();

		if ( empty( $settings['show_in_header'] ) ) {
			return;
		}

		$output = $this->render(
			array(
				'plats' => $settings['location'],
			)
		);

		if ( '' === $output ) {
			return;
		}

		echo '<div class="weather">' . $output . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() är redan escaped.
	}

	/**
	 * Registrera CSS (laddas bara när shortcode används).
	 */
	public function register_assets() {
		wp_register_style(
			'vader',
			VADER_URL . 'assets/css/vader.css',
			array(),
			VADER_VERSION
		);
	}

	/**
	 * Rendera shortcode.
	 *
	 * Attribut:
	 * - plats / location: ortnamn
	 * - lat / lon: koordinater
	 * - visa_plats / show_location: 1|0
	 *
	 * @param array<string, mixed>|string $atts Attribut.
	 * @return string
	 */
	public function render( $atts ) {
		$defaults = $this->settings->get();

		$atts = shortcode_atts(
			array(
				'plats'       => $defaults['location'],
				'location'    => '',
				'lat'         => '',
				'lon'         => '',
				'visa_plats'  => '',
				'show_location'=> '',
			),
			$atts,
			'vader'
		);

		$location = '' !== trim( (string) $atts['location'] )
			? sanitize_text_field( $atts['location'] )
			: sanitize_text_field( $atts['plats'] );

		$lat = '' !== $atts['lat'] ? (float) $atts['lat'] : null;
		$lon = '' !== $atts['lon'] ? (float) $atts['lon'] : null;

		$show_location = $defaults['show_location'];

		if ( '' !== $atts['visa_plats'] ) {
			$show_location = (int) $atts['visa_plats'];
		} elseif ( '' !== $atts['show_location'] ) {
			$show_location = (int) $atts['show_location'];
		}

		$cache_ttl = max( 5, min( 360, (int) $defaults['cache_minutes'] ) ) * MINUTE_IN_SECONDS;
		$weather   = $this->api->get_current_weather( $location, $lat, $lon, $cache_ttl );

		if ( is_wp_error( $weather ) ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<span class="vader vader--error">' . esc_html( $weather->get_error_message() ) . '</span>';
			}

			return '';
		}

		$this->enqueue_styles();

		$temp        = (int) round( $weather['temperature'] );
		$label       = Vader_Icons::get_label( $weather['weather_code'] );
		$icon        = Vader_Icons::get_svg( $weather['weather_code'], ! empty( $weather['is_day'] ) );
		$place_label = ! empty( $weather['location_name'] ) ? $weather['location_name'] : $location;

		$aria = sprintf(
			/* translators: 1: temperatur, 2: väderbeskrivning, 3: plats */
			__( '%1$d grader, %2$s i %3$s', 'vader' ),
			$temp,
			$label,
			$place_label
		);

		ob_start();
		?>
		<span class="vader" role="img" aria-label="<?php echo esc_attr( $aria ); ?>">
			<span class="vader__icon"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kontrollerad SVG. ?></span>
			<span class="vader__temp"><?php echo esc_html( (string) $temp ); ?>&nbsp;°</span>
			<?php if ( $show_location ) : ?>
				<span class="vader__place"><?php echo esc_html( $place_label ); ?></span>
			<?php endif; ?>
		</span>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Enqueue CSS en gång.
	 */
	private function enqueue_styles() {
		if ( $this->styles_enqueued ) {
			return;
		}

		wp_enqueue_style( 'vader' );
		$this->styles_enqueued = true;
	}
}
