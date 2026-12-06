<?php
/**
 * Frontend: banner, assets och script-blockering.
 *
 * @package Kakor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Visar cookie-bannern och blockerar icke godkända skript.
 */
class Kakor_Frontend {

	/**
	 * Koppla hooks.
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'render_banner' ), 5 );
		add_filter( 'script_loader_tag', array( $this, 'block_scripts' ), 10, 3 );
		add_shortcode( 'kakor_settings', array( $this, 'shortcode_reopen' ) );
		add_shortcode( 'kakor_cookies', array( $this, 'shortcode_cookies' ) );
	}

	/**
	 * Ladda CSS och JS.
	 */
	public function enqueue() {
		$settings = Kakor_Settings::get();
		$consent  = Kakor_Consent::get();

		wp_enqueue_style(
			'kakor',
			KAKOR_URL . 'assets/css/kakor.css',
			array(),
			$this->asset_version( 'assets/css/kakor.css' )
		);

		wp_add_inline_style( 'kakor', Kakor_Settings::color_css() );

		wp_enqueue_script(
			'kakor',
			KAKOR_URL . 'assets/js/kakor.js',
			array(),
			$this->asset_version( 'assets/js/kakor.js' ),
			true
		);

		wp_localize_script(
			'kakor',
			'kakorData',
			array(
				'cookieName'   => Kakor_Consent::COOKIE_NAME,
				'consentDays'  => (int) $settings['consent_days'],
				'version'      => (int) $settings['consent_version'],
				'hasChoice'    => null !== $consent,
				'consent'      => $consent,
				'categories'   => array_keys( Kakor_Consent::categories() ),
				'optional'     => Kakor_Consent::optional_keys(),
				'strings'      => array(
					'necessaryLocked' => __( 'Nödvändiga kakor går inte att stänga av.', 'kakor' ),
				),
			)
		);
	}

	/**
	 * Filens tidsstämpel som version, så att ändrad CSS/JS aldrig cachas kvar.
	 *
	 * @param string $relative Sökväg relativt pluginroten.
	 * @return string
	 */
	private function asset_version( $relative ) {
		$path = KAKOR_PATH . $relative;

		return file_exists( $path ) ? (string) filemtime( $path ) : KAKOR_VERSION;
	}

	/**
	 * Blockera script tills samtycke finns.
	 *
	 * @param string $tag    Script-tagg.
	 * @param string $handle Handle.
	 * @param string $src    Källa.
	 * @return string
	 */
	public function block_scripts( $tag, $handle, $src ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( 'kakor' === $handle ) {
			return $tag;
		}

		$category = $this->category_for_handle( $handle );

		if ( ! $category ) {
			return $tag;
		}

		if ( Kakor_Consent::allows( $category ) ) {
			return $tag;
		}

		// type="text/plain" förhindrar körning tills JS byter tillbaka.
		$tag = preg_replace( '/\stype=(["\'])(?:text\/javascript|module)\1/i', '', $tag );
		$tag = str_replace( '<script ', '<script type="text/plain" data-kakor-category="' . esc_attr( $category ) . '" ', $tag );

		return $tag;
	}

	/**
	 * Vilken kategori ett script-handle tillhör.
	 *
	 * @param string $handle Handle.
	 * @return string|null
	 */
	private function category_for_handle( $handle ) {
		foreach ( array( 'preferences', 'statistics', 'marketing' ) as $category ) {
			if ( in_array( $handle, Kakor_Settings::handles_for( $category ), true ) ) {
				return $category;
			}
		}

		/**
		 * Låt teman/plugins mappa egna handles.
		 *
		 * @param string|null $category Kategori eller null.
		 * @param string      $handle   Script-handle.
		 */
		return apply_filters( 'kakor_script_category', null, $handle );
	}

	/**
	 * Shortcode som visar bannern igen så valet kan ändras.
	 *
	 * @return string
	 */
	public function shortcode_reopen() {
		$settings = Kakor_Settings::get();

		return sprintf(
			'<button type="button" class="kakor-reopen-link" data-kakor-open>%s</button>',
			esc_html( $settings['reopen_label'] )
		);
	}

	/**
	 * Shortcode som listar kategorier och kakor, för informationssidan.
	 *
	 * @return string
	 */
	public function shortcode_cookies() {
		ob_start();
		?>
		<div class="kakor-cookies">
			<?php foreach ( Kakor_Consent::categories() as $key => $category ) : ?>
				<?php $cookies = Kakor_Settings::cookies_for( $key ); ?>
				<section class="kakor-cookies__group">
					<h3 class="kakor-cookies__title">
						<?php echo esc_html( $category['label'] ); ?>
						<?php if ( ! empty( $category['required'] ) ) : ?>
							<span class="kakor-cookies__required"><?php esc_html_e( '(krävs alltid)', 'kakor' ); ?></span>
						<?php endif; ?>
					</h3>
					<p><?php echo esc_html( $category['description'] ); ?></p>
					<?php if ( $cookies ) : ?>
						<ul class="kakor-cookies__list">
							<?php foreach ( $cookies as $cookie_name ) : ?>
								<li><code><?php echo esc_html( $cookie_name ); ?></code></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Kakikon.
	 */
	private function icon() {
		?>
		<svg class="kakor__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
			<path d="M21.9 11.3a4.1 4.1 0 0 1-4.7-5.2A4.1 4.1 0 0 1 12.7 2 10 10 0 1 0 22 12c0-.24-.03-.47-.1-.7Z" />
			<circle cx="8.6" cy="9.4" r="1.15" />
			<circle cx="13.2" cy="14.4" r="1.15" />
			<circle cx="7.9" cy="15.4" r="1" />
			<circle cx="16" cy="17.2" r="1" />
		</svg>
		<?php
	}

	/**
	 * Rita bannern.
	 */
	public function render_banner() {
		$settings   = Kakor_Settings::get();
		$policy_url = $settings['privacy_page_id'] ? get_permalink( $settings['privacy_page_id'] ) : '';
		$has_choice = Kakor_Consent::has_choice();
		$title      = trim( (string) $settings['banner_title'] );
		?>
		<div
			id="kakor-root"
			class="kakor<?php echo $has_choice ? ' kakor--has-choice' : ''; ?>"
			data-has-choice="<?php echo $has_choice ? '1' : '0'; ?>"
			hidden
		>
			<?php // Bannern låser inte sidan, därför role="dialog" utan aria-modal. ?>
			<div
				class="kakor__banner"
				role="dialog"
				<?php if ( $title ) : ?>
					aria-labelledby="kakor-title"
				<?php else : ?>
					aria-label="<?php esc_attr_e( 'Kakor', 'kakor' ); ?>"
				<?php endif; ?>
				<?php echo $has_choice ? 'hidden' : ''; ?>
			>
				<div class="kakor__banner-inner">
					<?php $this->icon(); ?>
					<div class="kakor__copy">
						<?php if ( $title ) : ?>
							<h2 class="kakor__title" id="kakor-title"><?php echo esc_html( $title ); ?></h2>
						<?php endif; ?>
						<p class="kakor__text"><?php echo esc_html( $settings['banner_text'] ); ?></p>
					</div>

					<div class="kakor__actions">
						<button type="button" class="kakor__btn kakor__btn--primary" data-kakor-accept>
							<?php echo esc_html( $settings['button_accept'] ); ?>
						</button>
						<button type="button" class="kakor__btn kakor__btn--secondary" data-kakor-reject>
							<?php echo esc_html( $settings['button_reject'] ); ?>
						</button>
						<?php if ( $policy_url ) : ?>
							<a class="kakor__btn kakor__btn--policy" href="<?php echo esc_url( $policy_url ); ?>">
								<?php echo esc_html( $settings['policy_label'] ); ?>
							</a>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<?php if ( $settings['show_reopen'] ) : ?>
				<button type="button" class="kakor__reopen" data-kakor-open <?php echo $has_choice ? '' : 'hidden'; ?>>
					<?php $this->icon(); ?>
					<span class="kakor__sr"><?php echo esc_html( $settings['reopen_label'] ); ?></span>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}
}
