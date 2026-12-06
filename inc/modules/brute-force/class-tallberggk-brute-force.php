<?php
/**
 * Begränsar inloggning efter upprepade felaktiga lösenord.
 *
 * @package Tallberggk_Plugins
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Konfigurerbar brute-force-begränsning vid wp-login.
 */
class Tallberggk_Brute_Force {

	/**
	 * @var Tallberggk_Brute_Force|null
	 */
	private static $instance = null;

	/**
	 * @return Tallberggk_Brute_Force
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
		add_filter( 'authenticate', array( $this, 'block_if_locked' ), 1, 3 );
		add_action( 'wp_login_failed', array( $this, 'record_failed_attempt' ), 10, 2 );
		add_action( 'wp_login', array( $this, 'clear_on_success' ), 10, 2 );
		add_filter( 'login_errors', array( $this, 'append_lockout_hint' ) );
	}

	/**
	 * @return array{max_attempts: int, lockout_minutes: int, lock_scope: string, lockout_seconds: int}
	 */
	private function settings() {
		return Tallberggk_Brute_Force_Settings::get();
	}

	/**
	 * Klientens IP (stöd för proxy via WordPress).
	 *
	 * @return string
	 */
	private function client_ip() {
		if ( function_exists( 'rest_get_ip_address' ) ) {
			$ip = rest_get_ip_address();
			if ( is_string( $ip ) && '' !== $ip ) {
				return $ip;
			}
		}

		if ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			return sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return '0.0.0.0';
	}

	/**
	 * Användarnamn från inloggningsförsök.
	 *
	 * @param string $username Från hook eller tomt.
	 * @return string
	 */
	private function normalize_username( $username = '' ) {
		if ( '' === $username && ! empty( $_POST['log'] ) ) {
			$username = sanitize_user( wp_unslash( $_POST['log'] ), true );
		}

		$username = sanitize_user( $username, true );

		return strtolower( $username );
	}

	/**
	 * Unik nyckel enligt vald låsningsstrategi.
	 *
	 * @param string $username Användarnamn.
	 * @return string
	 */
	private function client_key( $username = '' ) {
		$scope    = $this->settings()['lock_scope'];
		$ip       = $this->client_ip();
		$username = $this->normalize_username( $username );

		if ( 'username' === $scope ) {
			$username = '' !== $username ? $username : '_unknown_';
			return hash( 'sha256', 'u:' . $username );
		}

		if ( 'both' === $scope ) {
			$username = '' !== $username ? $username : '_unknown_';
			return hash( 'sha256', 'b:' . $ip . '|' . $username );
		}

		return hash( 'sha256', 'i:' . $ip );
	}

	/**
	 * @param string $key Klientnyckel.
	 * @return string
	 */
	private function attempts_transient( $key ) {
		return 'tallberggk_bf_attempts_' . $key;
	}

	/**
	 * @param string $key Klientnyckel.
	 * @return string
	 */
	private function lock_transient( $key ) {
		return 'tallberggk_bf_lock_' . $key;
	}

	/**
	 * Sluttid för aktiv låsning, eller null.
	 *
	 * @param string $key Klientnyckel.
	 * @return int|null Unix-tid.
	 */
	private function locked_until( $key ) {
		$until = get_transient( $this->lock_transient( $key ) );
		if ( false === $until ) {
			return null;
		}

		$until = (int) $until;
		if ( $until <= time() ) {
			delete_transient( $this->lock_transient( $key ) );
			return null;
		}

		return $until;
	}

	/**
	 * @param int $until Unix-tid när låsningen upphör.
	 * @return string
	 */
	private function lockout_message( $until ) {
		$seconds    = max( 1, $until - time() );
		$minutes    = (int) ceil( $seconds / MINUTE_IN_SECONDS );
		$minute_lbl = _n( 'minut', 'minuter', $minutes, 'tallberggk-plugins' );

		return sprintf(
			/* translators: 1: antal minuter, 2: "minut" eller "minuter" */
			__( 'För många misslyckade inloggningsförsök. Försök igen om %1$d %2$s.', 'tallberggk-plugins' ),
			$minutes,
			$minute_lbl
		);
	}

	/**
	 * Stoppa inloggning om klienten är låst.
	 *
	 * @param WP_User|WP_Error|null $user     Användare.
	 * @param string                $username Användarnamn.
	 * @param string                $password Lösenord.
	 * @return WP_User|WP_Error|null
	 */
	public function block_if_locked( $user, $username, $password ) {
		unset( $password );

		if ( is_wp_error( $user ) && 'tallberggk_brute_force' === $user->get_error_code() ) {
			return $user;
		}

		$key   = $this->client_key( $username );
		$until = $this->locked_until( $key );

		if ( null !== $until ) {
			return new WP_Error(
				'tallberggk_brute_force',
				$this->lockout_message( $until )
			);
		}

		return $user;
	}

	/**
	 * Räkna misslyckat försök och lås vid tröskeln.
	 *
	 * @param string   $username Användarnamn.
	 * @param WP_Error $error    Fel.
	 */
	public function record_failed_attempt( $username, $error ) {
		unset( $error );

		$config = $this->settings();
		$key    = $this->client_key( $username );

		if ( null !== $this->locked_until( $key ) ) {
			return;
		}

		$attempts = (int) get_transient( $this->attempts_transient( $key ) );
		++$attempts;

		set_transient(
			$this->attempts_transient( $key ),
			$attempts,
			$config['lockout_seconds']
		);

		if ( $attempts >= $config['max_attempts'] ) {
			$until = time() + $config['lockout_seconds'];
			set_transient( $this->lock_transient( $key ), $until, $config['lockout_seconds'] );
			delete_transient( $this->attempts_transient( $key ) );
		}
	}

	/**
	 * Rensa räknare vid lyckad inloggning.
	 *
	 * @param string  $user_login Användarnamn.
	 * @param WP_User $user       Användare.
	 */
	public function clear_on_success( $user_login, $user ) {
		unset( $user );

		$key = $this->client_key( $user_login );
		delete_transient( $this->attempts_transient( $key ) );
		delete_transient( $this->lock_transient( $key ) );
	}

	/**
	 * Visa tydlig låsningsinfo på inloggningssidan.
	 *
	 * @param string $errors Befintliga fel.
	 * @return string
	 */
	public function append_lockout_hint( $errors ) {
		$username = $this->normalize_username();
		$key      = $this->client_key( $username );
		$until    = $this->locked_until( $key );

		if ( null === $until ) {
			return $errors;
		}

		$message = esc_html( $this->lockout_message( $until ) );

		if ( false !== strpos( $errors, $message ) ) {
			return $errors;
		}

		return $errors . '<strong>' . $message . '</strong><br />';
	}
}