<?php
/**
 * Admin bootstrap.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Admin;

use ReliovoraSiteDiagnostic\Core\Capabilities;
use ReliovoraSiteDiagnostic\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers menus, assets, actions and notices.
 */
final class Admin {

	public const SLUG_DASHBOARD = 'reliovora-site-diagnostic';
	public const SLUG_REPORT    = 'reliovora-site-diagnostic-report';
	public const SLUG_PAGESPEED = 'reliovora-site-diagnostic-pagespeed';
	public const SLUG_DEVELOPER = 'reliovora-site-diagnostic-developer';
	public const SLUG_HISTORY   = 'reliovora-site-diagnostic-history';

	private Plugin $plugin;

	private ?HistoryPage $history = null;

	/**
	 * Page hook suffixes returned by add_*_page().
	 *
	 * @var array<string,string>
	 */
	private array $hooks = array();

	/**
	 * Constructor.
	 *
	 * @param Plugin $plugin Plugin.
	 */
	public function __construct( Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Hooks everything.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_notices', array( $this, 'activation_notice' ) );
		add_filter( 'plugin_action_links_' . RELIOVORA_BASENAME, array( $this, 'action_links' ) );
		add_filter(
			'set_screen_option_reliovora_scans_per_page',
			static fn( $status, $option, $value ) => max( 1, min( 100, (int) $value ) ),
			10,
			3
		);

		( new Actions( $this->plugin ) )->register();
	}

	/**
	 * Adds the menu pages.
	 *
	 * @return void
	 */
	public function menu(): void {
		$dashboard = new DashboardPage( $this->plugin );

		$this->hooks['dashboard'] = (string) add_menu_page(
			__( 'Reliovora Site Diagnostic', 'reliovora-site-diagnostic' ),
			// Short menu label: the admin sidebar truncates long ones.
			__( 'Reliovora', 'reliovora-site-diagnostic' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG_DASHBOARD,
			array( $dashboard, 'render' ),
			'dashicons-heart',
			80
		);

		add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Reliovora Site Diagnostic Dashboard', 'reliovora-site-diagnostic' ),
			__( 'Dashboard', 'reliovora-site-diagnostic' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG_DASHBOARD,
			array( $dashboard, 'render' )
		);

		$this->hooks['report'] = (string) add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Website Health Report', 'reliovora-site-diagnostic' ),
			__( 'Health Report', 'reliovora-site-diagnostic' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG_REPORT,
			array( new ReportPage( $this->plugin ), 'render' )
		);

		$this->hooks['pagespeed'] = (string) add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Page Speed', 'reliovora-site-diagnostic' ),
			__( 'Page Speed', 'reliovora-site-diagnostic' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG_PAGESPEED,
			array( new PageSpeedPage( $this->plugin ), 'render' )
		);

		$this->hooks['developer'] = (string) add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Developer', 'reliovora-site-diagnostic' ),
			__( 'Developer', 'reliovora-site-diagnostic' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG_DEVELOPER,
			array( new DeveloperPage( $this->plugin ), 'render' )
		);

		$this->hooks['history'] = (string) add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Scan History', 'reliovora-site-diagnostic' ),
			__( 'Scan History', 'reliovora-site-diagnostic' ),
			Capabilities::VIEW_REPORTS,
			self::SLUG_HISTORY,
			array( $this, 'render_history' )
		);

		// The list table must be built before output so screen options and bulk actions work.
		add_action( 'load-' . $this->hooks['history'], array( $this, 'load_history' ) );
	}

	/**
	 * Prepares the history page.
	 *
	 * @return void
	 */
	public function load_history(): void {
		$this->history = new HistoryPage( $this->plugin );
		$this->history->load();
	}

	/**
	 * Renders the history page.
	 *
	 * @return void
	 */
	public function render_history(): void {
		if ( $this->history ) {
			$this->history->render();
		}
	}

	/**
	 * Enqueues assets on plugin screens only.
	 *
	 * @param string $hook_suffix Current screen hook.
	 * @return void
	 */
	public function assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, $this->hooks, true ) ) {
			return;
		}

		wp_enqueue_style( 'reliovora-admin', RELIOVORA_URL . 'assets/css/admin.css', array(), RELIOVORA_VERSION );

		if ( in_array( $hook_suffix, array( $this->hooks['developer'] ?? '', $this->hooks['pagespeed'] ?? '' ), true ) ) {
			wp_enqueue_style( 'reliovora-developer', RELIOVORA_URL . 'assets/css/developer.css', array( 'reliovora-admin' ), RELIOVORA_VERSION );
			wp_enqueue_script(
				'reliovora-developer',
				RELIOVORA_URL . 'assets/js/developer.js',
				array(),
				RELIOVORA_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		if ( $hook_suffix === ( $this->hooks['report'] ?? '' ) ) {
			wp_enqueue_style( 'reliovora-report', RELIOVORA_URL . 'assets/css/report.css', array( 'reliovora-admin' ), RELIOVORA_VERSION );
			wp_enqueue_script(
				'reliovora-report',
				RELIOVORA_URL . 'assets/js/report.js',
				array(),
				RELIOVORA_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}

		if ( $hook_suffix === ( $this->hooks['dashboard'] ?? '' ) ) {
			wp_enqueue_script(
				'reliovora-dashboard',
				RELIOVORA_URL . 'assets/js/dashboard.js',
				array( 'wp-api-fetch', 'wp-i18n' ),
				RELIOVORA_VERSION,
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			wp_set_script_translations( 'reliovora-dashboard', 'reliovora-site-diagnostic', RELIOVORA_PATH . 'languages' );
			wp_localize_script(
				'reliovora-dashboard',
				'reliovoraSiteDiagnosticDashboard',
				array(
					'namespace' => \ReliovoraSiteDiagnostic\Rest\ScansController::NAMESPACE,
				)
			);
		}
	}

	/**
	 * One-time notice after activation.
	 *
	 * Shown once, only on the Plugins screen the user activated from, only to a
	 * user who can use the plugin, and dismissible. The plugin places no other
	 * notice on any admin screen, and never advertises anything.
	 *
	 * @return void
	 */
	public function activation_notice(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'plugins' !== $screen->id ) {
			return;
		}

		if ( ! get_transient( 'reliovora_activated' ) || ! current_user_can( Capabilities::VIEW_REPORTS ) ) {
			return;
		}
		delete_transient( 'reliovora_activated' );

		$url = admin_url( 'admin.php?page=' . self::SLUG_DASHBOARD );
		printf(
			'<div class="notice notice-success is-dismissible"><p>%s <a href="%s">%s</a></p></div>',
			esc_html__( 'Reliovora Site Diagnostic is active.', 'reliovora-site-diagnostic' ),
			esc_url( $url ),
			esc_html__( 'Run your first health scan', 'reliovora-site-diagnostic' )
		);
	}

	/**
	 * Adds a Dashboard link on the Plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public function action_links( array $links ): array {
		if ( current_user_can( Capabilities::VIEW_REPORTS ) ) {
			array_unshift(
				$links,
				sprintf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'admin.php?page=' . self::SLUG_DASHBOARD ) ),
					esc_html__( 'Dashboard', 'reliovora-site-diagnostic' )
				)
			);
		}
		return $links;
	}
}
