<?php
/**
 * Admin: settings page, registration and asset loading.
 *
 * @package Konsentra
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Konsentra_Admin
 */
class Konsentra_Admin {

	/**
	 * Settings page hook suffix.
	 *
	 * @var string
	 */
	private $hook = '';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . KONSENTRA_BASENAME, array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
		add_action( 'admin_post_konsentra_export_log', array( $this, 'export_log' ) );
		add_action( 'admin_post_konsentra_clear_log', array( $this, 'clear_log' ) );
	}

	/**
	 * Add the options page under Settings.
	 *
	 * @return void
	 */
	public function add_menu() {
		$this->hook = add_options_page(
			__( 'Konsentra', 'konsentra' ),
			__( 'Konsentra', 'konsentra' ),
			'manage_options',
			'konsentra',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register the single settings option and its sanitize callback.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'konsentra_group',
			KONSENTRA_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'Konsentra_Settings', 'sanitize' ),
				'default'           => Konsentra_Settings::get_defaults(),
			)
		);
	}

	/**
	 * Enqueue admin styles only on our settings screen.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->hook ) {
			return;
		}

		wp_enqueue_style(
			'konsentra-admin',
			KONSENTRA_URL . 'admin/css/admin.css',
			array(),
			KONSENTRA_VERSION
		);

		wp_enqueue_script(
			'konsentra-admin',
			KONSENTRA_URL . 'admin/js/admin.js',
			array( 'wp-color-picker' ),
			KONSENTRA_VERSION,
			true
		);
		wp_enqueue_style( 'wp-color-picker' );
	}

	/**
	 * Add a quick "Settings" link on the plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url  = admin_url( 'options-general.php?page=konsentra' );
		$link = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'konsentra' ) . '</a>';
		array_unshift( $links, $link );
		return $links;
	}

	/**
	 * Add support and author links under the plugin description.
	 *
	 * @param array  $links Existing row meta links.
	 * @param string $file  Plugin file being processed.
	 * @return array
	 */
	public function row_meta( $links, $file ) {
		if ( KONSENTRA_BASENAME !== $file ) {
			return $links;
		}

		$links[] = '<a href="https://ko-fi.com/gunjanjaswal" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Support on Ko-fi', 'konsentra' ) . '</a>';
		$links[] = '<a href="https://gunjanjaswal.me" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Author', 'konsentra' ) . '</a>';

		return $links;
	}

	/**
	 * Read the stored consent log.
	 *
	 * @return array
	 */
	public static function get_log() {
		$log = get_option( 'konsentra_log', array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Classify one log entry by the categories it granted.
	 *
	 * @param array $entry Log entry.
	 * @return string accept_all, reject_all or custom.
	 */
	public static function entry_choice( $entry ) {
		$granted  = isset( $entry['categories'] ) && is_array( $entry['categories'] ) ? $entry['categories'] : array();
		$optional = array_diff( array_keys( Konsentra_Settings::get_categories() ), array( 'necessary' ) );
		$given    = array_intersect( $optional, $granted );

		if ( empty( $given ) ) {
			return 'reject_all';
		}
		if ( count( $given ) === count( $optional ) ) {
			return 'accept_all';
		}
		return 'custom';
	}

	/**
	 * Count log entries per choice.
	 *
	 * @param array $log Consent log.
	 * @return array accept_all, reject_all, custom and total counts.
	 */
	public static function log_totals( $log ) {
		$totals = array(
			'accept_all' => 0,
			'reject_all' => 0,
			'custom'     => 0,
			'total'      => 0,
		);
		foreach ( $log as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$totals[ self::entry_choice( $entry ) ]++;
			$totals['total']++;
		}
		return $totals;
	}

	/**
	 * Neutralise a CSV cell that a spreadsheet would read as a formula.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	public static function csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Write the consent log as CSV rows to an open stream.
	 *
	 * @param resource $handle Writable stream.
	 * @param array    $log    Consent log.
	 * @return void
	 */
	public static function write_csv( $handle, $log ) {
		fputcsv( $handle, array( 'time', 'ip_hash', 'categories' ), ',', '"', '\\' );
		foreach ( $log as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}
			$categories = isset( $entry['categories'] ) && is_array( $entry['categories'] ) ? implode( ' ', $entry['categories'] ) : '';
			fputcsv(
				$handle,
				array(
					self::csv_cell( isset( $entry['time'] ) ? $entry['time'] : '' ),
					self::csv_cell( isset( $entry['ip_hash'] ) ? $entry['ip_hash'] : '' ),
					self::csv_cell( $categories ),
				),
				',',
				'"',
				'\\'
			);
		}
	}

	/**
	 * Stop unless the request carries a valid nonce from an admin.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private function verify_log_request( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'konsentra' ), 403 );
		}
		check_admin_referer( $action );
	}

	/**
	 * admin-post handler: download the consent log as CSV.
	 *
	 * @return void
	 */
	public function export_log() {
		$this->verify_log_request( 'konsentra_export_log' );

		$filename = 'konsentra-consent-log-' . current_time( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'X-Content-Type-Options: nosniff' );

		$out = fopen( 'php://output', 'w' );
		self::write_csv( $out, self::get_log() );
		fclose( $out );
		exit;
	}

	/**
	 * admin-post handler: delete every stored consent record.
	 *
	 * @return void
	 */
	public function clear_log() {
		$this->verify_log_request( 'konsentra_clear_log' );

		delete_option( 'konsentra_log' );

		wp_safe_redirect( admin_url( 'options-general.php?page=konsentra&konsentra_log_cleared=1' ) );
		exit;
	}

	/**
	 * Render the settings page view.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = Konsentra::get_settings();
		$categories = Konsentra_Settings::get_categories();

		require KONSENTRA_PATH . 'admin/views/settings-page.php';
	}
}
