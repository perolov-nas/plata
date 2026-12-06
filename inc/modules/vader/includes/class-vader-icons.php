<?php
/**
 * Väderikoner baserade på WMO weather codes.
 *
 * @package Vader
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * SVG-ikoner för väder.
 */
class Vader_Icons {

	/**
	 * Hämta SVG för en weather code.
	 *
	 * @param int  $code   WMO weather code.
	 * @param bool $is_day Om det är dag.
	 * @return string
	 */
	public static function get_svg( $code, $is_day = true ) {
		$code = (int) $code;
		$key  = self::map_code( $code, $is_day );

		$icons = self::svgs();

		return isset( $icons[ $key ] ) ? $icons[ $key ] : $icons['cloudy'];
	}

	/**
	 * Kort beskrivning för accessibility.
	 *
	 * @param int $code WMO weather code.
	 * @return string
	 */
	public static function get_label( $code ) {
		$code = (int) $code;

		$labels = array(
			0  => __( 'Klart', 'vader' ),
			1  => __( 'Mestadels klart', 'vader' ),
			2  => __( 'Delvis molnigt', 'vader' ),
			3  => __( 'Mulet', 'vader' ),
			45 => __( 'Dimma', 'vader' ),
			48 => __( 'Dimfrost', 'vader' ),
			51 => __( 'Lätt duggregn', 'vader' ),
			53 => __( 'Duggregn', 'vader' ),
			55 => __( 'Kraftigt duggregn', 'vader' ),
			61 => __( 'Lätt regn', 'vader' ),
			63 => __( 'Regn', 'vader' ),
			65 => __( 'Kraftigt regn', 'vader' ),
			71 => __( 'Lätt snö', 'vader' ),
			73 => __( 'Snö', 'vader' ),
			75 => __( 'Kraftig snö', 'vader' ),
			77 => __( 'Snökorn', 'vader' ),
			80 => __( 'Lätta skurar', 'vader' ),
			81 => __( 'Skurar', 'vader' ),
			82 => __( 'Kraftiga skurar', 'vader' ),
			85 => __( 'Lätta snöskurar', 'vader' ),
			86 => __( 'Snöskurar', 'vader' ),
			95 => __( 'Åska', 'vader' ),
			96 => __( 'Åska med hagel', 'vader' ),
			99 => __( 'Kraftig åska med hagel', 'vader' ),
		);

		return isset( $labels[ $code ] ) ? $labels[ $code ] : __( 'Väder', 'vader' );
	}

	/**
	 * Mappa WMO-kod till ikonnyckel.
	 *
	 * @param int  $code   Kod.
	 * @param bool $is_day Dag/natt.
	 * @return string
	 */
	private static function map_code( $code, $is_day ) {
		if ( 0 === $code || 1 === $code ) {
			return $is_day ? 'clear-day' : 'clear-night';
		}

		if ( 2 === $code ) {
			return $is_day ? 'partly-cloudy-day' : 'partly-cloudy-night';
		}

		if ( 3 === $code ) {
			return 'cloudy';
		}

		if ( in_array( $code, array( 45, 48 ), true ) ) {
			return 'fog';
		}

		if ( in_array( $code, array( 51, 53, 55, 61, 63, 65, 80, 81, 82 ), true ) ) {
			return 'rain';
		}

		if ( in_array( $code, array( 71, 73, 75, 77, 85, 86 ), true ) ) {
			return 'snow';
		}

		if ( in_array( $code, array( 95, 96, 99 ), true ) ) {
			return 'thunder';
		}

		return 'cloudy';
	}

	/**
	 * SVG-definitioner.
	 *
	 * @return array<string, string>
	 */
	private static function svgs() {
		$common = 'class="vader-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';

		return array(
			'clear-day'           => '<svg ' . $common . '><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>',
			'clear-night'         => '<svg ' . $common . '><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>',
			'partly-cloudy-day'   => '<svg ' . $common . '><path d="M12 2v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="M20 12h2"/><path d="m19.07 4.93-1.41 1.41"/><path d="M15.947 12.65a4 4 0 0 0-5.925-4.128"/><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6Z"/></svg>',
			'partly-cloudy-night' => '<svg ' . $common . '><path d="M13 22H7a5 5 0 1 1 4.9-6H13a3 3 0 0 1 0 6Z"/><path d="M10.1 9A6 6 0 0 1 16 4a4 4 0 0 0 4 4 6 6 0 0 1-1.4 3.9"/></svg>',
			'cloudy'              => '<svg ' . $common . '><path d="M17.5 19H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/></svg>',
			'fog'                 => '<svg ' . $common . '><path d="M17.5 15H9a7 7 0 1 1 6.71-9h1.79a4.5 4.5 0 1 1 0 9Z"/><path d="M16 17H7"/><path d="M17 21H9"/></svg>',
			'rain'                => '<svg ' . $common . '><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M8 14v6"/><path d="M16 14v6"/><path d="M12 16v6"/></svg>',
			'snow'                => '<svg ' . $common . '><path d="M4 14.899A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 2.5 8.242"/><path d="M8 15h.01"/><path d="M8 19h.01"/><path d="M12 17h.01"/><path d="M12 21h.01"/><path d="M16 15h.01"/><path d="M16 19h.01"/></svg>',
			'thunder'             => '<svg ' . $common . '><path d="M6 16.326A7 7 0 1 1 15.71 8h1.79a4.5 4.5 0 0 1 .5 8.973"/><path d="m13 12-3 5h4l-3 5"/></svg>',
		);
	}
}
