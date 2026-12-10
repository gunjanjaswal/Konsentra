<?php
/**
 * Front-end: enqueues assets, renders the banner and handles consent logging.
 *
 * @package Konsentra
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Konsentra_Frontend
 */
class Konsentra_Frontend {

	/**
	 * Cached settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->settings = Konsentra::get_settings();

		if ( empty( $this->settings['enabled'] ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_banner' ) );

		// Google Consent Mode v2: set the default (denied) state before tags load.
		if ( ! empty( $this->settings['consent_mode'] ) ) {
			add_action( 'wp_head', array( $this, 'consent_mode_default' ), 1 );
		}

		// Shortcode so a "Cookie settings" link can be placed anywhere.
		add_shortcode( 'konsentra_settings', array( $this, 'settings_link_shortcode' ) );

		// Optional, opt-in consent logging.
		if ( ! empty( $this->settings['log_consent'] ) ) {
			add_action( 'wp_ajax_konsentra_log', array( $this, 'ajax_log_consent' ) );
			add_action( 'wp_ajax_nopriv_konsentra_log', array( $this, 'ajax_log_consent' ) );
		}
	}

	/**
	 * Register and enqueue the public CSS and JS.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		wp_enqueue_style(
			'konsentra',
			KONSENTRA_URL . 'public/css/konsentra.css',
			array(),
			KONSENTRA_VERSION
		);

		wp_add_inline_style( 'konsentra', $this->inline_css() );

		wp_enqueue_script(
			'konsentra',
			KONSENTRA_URL . 'public/js/konsentra.js',
			array(),
			KONSENTRA_VERSION,
			true
		);

		wp_localize_script(
			'konsentra',
			'konsentra',
			array(
				'cookieName'   => KONSENTRA_COOKIE,
				'expiryDays'   => (int) $this->settings['consent_expiry'],
				'blockScripts' => ! empty( $this->settings['block_scripts'] ),
				'logConsent'   => ! empty( $this->settings['log_consent'] ),
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'konsentra_log' ),
				'categories'   => array( 'necessary', 'functional', 'analytics', 'marketing' ),
				'consentMode'  => ! empty( $this->settings['consent_mode'] ),
			)
		);
	}

	/**
	 * Output the Google Consent Mode v2 default state in the document head,
	 * before any Google tags run. Returning visitors with a stored decision
	 * get that reflected immediately; everyone else starts denied.
	 *
	 * @return void
	 */
	public function consent_mode_default() {
		$stored = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reading a stored consent cookie, not processing a form.
		if ( isset( $_COOKIE[ KONSENTRA_COOKIE ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$decoded = json_decode( sanitize_text_field( wp_unslash( $_COOKIE[ KONSENTRA_COOKIE ] ) ), true );
			if ( is_array( $decoded ) ) {
				$stored = $decoded;
			}
		}

		$grant = function ( $category ) use ( $stored ) {
			return ! empty( $stored[ $category ] ) ? 'granted' : 'denied';
		};

		$state = array(
			'ad_storage'              => $grant( 'marketing' ),
			'ad_user_data'            => $grant( 'marketing' ),
			'ad_personalization'      => $grant( 'marketing' ),
			'analytics_storage'       => $grant( 'analytics' ),
			'functionality_storage'   => $grant( 'functional' ),
			'personalization_storage' => $grant( 'functional' ),
			'security_storage'        => 'granted',
		);

		if ( empty( $stored ) ) {
			$state['wait_for_update'] = 500;
		}

		echo "<script id=\"konsentra-consent-mode\">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('consent','default'," . wp_json_encode( $state ) . ');</script>' . "\n";
	}

	/**
	 * Build the CSS custom properties from the saved colors.
	 *
	 * @return string
	 */
	private function inline_css() {
		$s = $this->settings;

		return sprintf(
			':root{--cp-bg:%1$s;--cp-text:%2$s;--cp-accent:%3$s;--cp-btn-text:%4$s;}',
			esc_html( $s['bg_color'] ),
			esc_html( $s['text_color'] ),
			esc_html( $s['accent_color'] ),
			esc_html( $s['button_text_color'] )
		);
	}

	/**
	 * Output the banner markup in the footer.
	 *
	 * @return void
	 */
	public function render_banner() {
		$s          = $this->settings;
		$categories = Konsentra_Settings::get_categories();

		// Only render the categories the admin has kept enabled.
		$active = array( 'necessary' => $categories['necessary'] );
		foreach ( array( 'functional', 'analytics', 'marketing' ) as $key ) {
			if ( ! empty( $s[ 'cat_' . $key ] ) ) {
				$active[ $key ] = $categories[ $key ];
			}
		}

		$privacy_url = '';
		if ( ! empty( $s['privacy_page'] ) ) {
			$privacy_url = get_permalink( (int) $s['privacy_page'] );
		}

		$wrap_classes = array(
			'konsentra',
			'cp-pos-' . sanitize_html_class( $s['position'] ),
			'cp-layout-' . sanitize_html_class( $s['layout'] ),
		);
		?>
		<div id="konsentra" class="<?php echo esc_attr( implode( ' ', $wrap_classes ) ); ?>" role="dialog" aria-live="polite" aria-label="<?php esc_attr_e( 'Cookie consent', 'konsentra' ); ?>" hidden>
			<div class="cp-inner">
				<div class="cp-content">
					<?php if ( ! empty( $s['heading'] ) ) : ?>
						<h2 class="cp-heading"><?php echo esc_html( $s['heading'] ); ?></h2>
					<?php endif; ?>
					<div class="cp-message">
						<?php echo wp_kses_post( wpautop( $s['message'] ) ); ?>
						<?php if ( $privacy_url ) : ?>
							<a class="cp-privacy-link" href="<?php echo esc_url( $privacy_url ); ?>"><?php echo esc_html( $s['privacy_label'] ); ?></a>
						<?php endif; ?>
					</div>

					<div class="cp-prefs" hidden>
						<?php foreach ( $active as $key => $cat ) : ?>
							<label class="cp-pref<?php echo ! empty( $cat['locked'] ) ? ' is-locked' : ''; ?>">
								<span class="cp-pref-body">
									<span class="cp-pref-label"><?php echo esc_html( $cat['label'] ); ?></span>
									<span class="cp-pref-desc"><?php echo esc_html( $cat['description'] ); ?></span>
								</span>
								<span class="cp-switch">
									<input
										type="checkbox"
										class="cp-pref-input"
										data-category="<?php echo esc_attr( $key ); ?>"
										<?php checked( ! empty( $cat['locked'] ) ); ?>
										<?php disabled( ! empty( $cat['locked'] ) ); ?>
									/>
									<span class="cp-switch-track" aria-hidden="true"><span class="cp-switch-thumb"></span></span>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="cp-actions">
					<?php if ( ! empty( $s['show_settings'] ) ) : ?>
						<button type="button" class="cp-btn cp-btn-ghost" data-cp-action="settings"><?php echo esc_html( $s['settings_label'] ); ?></button>
					<?php endif; ?>
					<?php if ( ! empty( $s['show_reject'] ) ) : ?>
						<button type="button" class="cp-btn cp-btn-ghost" data-cp-action="reject"><?php echo esc_html( $s['reject_label'] ); ?></button>
					<?php endif; ?>
					<button type="button" class="cp-btn cp-btn-save" data-cp-action="save" hidden><?php echo esc_html( $s['save_label'] ); ?></button>
					<button type="button" class="cp-btn cp-btn-accept" data-cp-action="accept"><?php echo esc_html( $s['accept_label'] ); ?></button>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Shortcode that outputs a link to reopen the preferences panel.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function settings_link_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'label' => __( 'Cookie settings', 'konsentra' ),
			),
			$atts,
			'konsentra_settings'
		);

		return sprintf(
			'<a href="#" class="cp-reopen" data-cp-action="reopen">%s</a>',
			esc_html( $atts['label'] )
		);
	}

	/**
	 * AJAX handler that records a consent decision.
	 *
	 * Stores an anonymised record: a hashed IP, timestamp and the categories
	 * the visitor agreed to. No raw personal data is kept.
	 *
	 * @return void
	 */
	public function ajax_log_consent() {
		check_ajax_referer( 'konsentra_log', 'nonce' );

		$raw = isset( $_POST['categories'] ) ? sanitize_text_field( wp_unslash( $_POST['categories'] ) ) : '';
		$allowed  = array( 'necessary', 'functional', 'analytics', 'marketing' );
		$selected = array_values( array_intersect( $allowed, array_map( 'trim', explode( ',', $raw ) ) ) );

		$ip_hash = '';
		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip      = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
			$ip_hash = wp_hash( $ip );
		}

		// Cap records per visitor IP in each 10 minute window, so one client
		// cannot flood the log and push out real records.
		$window = 10 * MINUTE_IN_SECONDS;
		$bucket = 'konsentra_rl_' . md5( $ip_hash . '|' . (int) floor( time() / $window ) );
		$count  = (int) get_transient( $bucket );
		if ( $count >= 20 ) {
			wp_send_json_error( null, 429 );
		}
		set_transient( $bucket, $count + 1, $window );

		$log   = get_option( 'konsentra_log', array() );
		if ( ! is_array( $log ) ) {
			$log = array();
		}

		$log[] = array(
			'time'       => current_time( 'mysql' ),
			'ip_hash'    => $ip_hash,
			'categories' => $selected,
		);

		// Keep the log from growing without bound.
		if ( count( $log ) > 5000 ) {
			$log = array_slice( $log, -5000 );
		}

		update_option( 'konsentra_log', $log, false );

		wp_send_json_success();
	}
}
