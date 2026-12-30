<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Error_Recorder;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Environment;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Automated reports send data about plugin errors and usage. It allows to fix issues faster and improve the plugin.
 * IT DOESN'T SEND ANY PERSONAL OR SENSITIVE DATA.
 * Can be disabled in the plugin settings.
 * FYI: built-in WordPress growth counter was removed https://meta.trac.wordpress.org/ticket/6511
 *
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Usage_Report extends Report_Base implements Actor {
	const DELAY_MIN_HR       = 12;
	const DELAY_MAX_HRS      = 48;
	const USAGE_ENDPOINT_URL = 'https://wplake.org/wp-json/wplake/v1/plugin_usage';

	private State_Report $state_report;
	private Error_Recorder $error_recorder;
	/**
	 * @var Cpt_Settings_Storage[]
	 */
	private array $cpt_settings_storages;

	/**
	 * @param Cpt_Settings_Storage[] $cpt_settings_storages
	 */
	public function __construct(
		Logger $logger,
		Plugin $plugin,
		Plugin_Meta $plugin_meta,
		Settings_Storage $settings,
		State_Report $state_report,
		array $cpt_settings_storages,
		Html_Renderer $html_renderer,
		Error_Recorder $error_recorder
	) {
		parent::__construct(
			$logger,
			$plugin,
			$plugin_meta,
			$settings,
			$html_renderer
		);

		$this->plugin                = $plugin;
		$this->settings              = $settings;
		$this->state_report          = $state_report;
		$this->cpt_settings_storages = $cpt_settings_storages;
		$this->error_recorder        = $error_recorder;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public static function hook(): string {
		$cpt_name = Hard_Layout_Cpt::cpt_name();

		return sprintf( '%s_refresh', $cpt_name );
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		if ( ! $this->settings->is_automatic_reports_disabled() ) {
			$this->set_enabled_hooks( $route_detector );

			return;
		}

		self::set_disabled_hooks();
	}

	// WP Cron is unreliable. Execute also within the dashboard (in case the time has come).
	public function reschedule_outdated(): void {
		$hook       = self::hook();
		$check_time = wp_next_scheduled( $hook );
		$now        = time();
		$is_pending = is_int( $check_time ) &&
			$check_time > $now;

		if ( ! $is_pending ) {
			$this->replace_outdated_event( $hook, $check_time );
		}
	}

	public function init(): void {
		$hook       = self::hook();
		$check_time = wp_next_scheduled( $hook );

		if ( is_int( $check_time ) ) {
			// WP Cron is unreliable. Execute also within the dashboard (in case the time has come).
			self::add_action( 'admin_init', array( $this, 'reschedule_outdated' ) );

			return;
		}

		$this->schedule_next();
	}

	public function show_automatic_reports_notice(): void {
		$dismiss_key = 'av-reports-dismiss';
		$nonce_name  = 'av-reports-notice';

		$dismiss_value = Query_Arguments::get_string_for_admin_action( $dismiss_key, $nonce_name );
		$can_manage    = Avf_User::can_manage();
		$is_dismissed  = strlen( $dismiss_value ) > 0 &&
			$can_manage;

		if ( $is_dismissed ) {
			$this->settings->set_is_automatic_reports_confirmed( true );
			$this->settings->save();

			return;
		}

		$notice = self::compose_reports_notice(
			$dismiss_key,
			$nonce_name,
			$can_manage
		);

		$this->html_renderer->print_html( $notice );
	}

	public function send_and_schedule_next(): void {
		if ( ! $this->settings->is_automatic_reports_disabled() ) {
			// always unchedule, as this method can be called from outside (e.g. the License form submission).
			$this->unschedule();
			$this->make_usage_request();
			$this->schedule_next();
		}
	}

	public function unschedule(): void {
		$hook       = self::hook();
		$check_time = wp_next_scheduled( $hook );

		if ( is_int( $check_time ) ) {
			wp_unschedule_event( $check_time, $hook );
		}
	}

	/**
	 * @param int|false $check_time
	 */
	protected function replace_outdated_event( string $hook, $check_time ): void {
		if ( is_int( $check_time ) ) {
			// firstly, unschedule the outdated event.
			wp_unschedule_event( $check_time, $hook );
		}

		// then send and schedule the next.
		$this->send_and_schedule_next();
	}

	protected function make_usage_request(): void {
		$primary_fields = $this->state_report->get_primary_fields();
		$usage_data     = $this->get_usage_data();
		$fields         = array_merge( $primary_fields, $usage_data );

		$this->send_json_request( self::USAGE_ENDPOINT_URL, $fields );
	}

	protected function schedule_next(): void {
		// next_check_time in seconds. Randomly to avoid DDOS.
		$delay           = wp_rand( self::DELAY_MIN_HR * 3600, self::DELAY_MAX_HRS * 3600 );
		$now             = time();
		$next_check_time = $now + $delay;
		$hook            = self::hook();

		wp_schedule_single_event( $next_check_time, $hook );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_usage_data(): array {
		$error_logs         = $this->get_truncated_error_logs();
		$layout_cpt_name    = Hard_Layout_Cpt::cpt_name();
		$selection_cpt_name = Hard_Post_Selection_Cpt::cpt_name();
		$git_repositories   = $this->settings->get_git_repositories();

		// IT DOESN'T SEND ANY PRIVATE DATA, only a DOMAIN.
		// And the domain is only used to avoid multiple counting from one website.
		return array(
			'_viewsCount'           => $this->count_cpt_entities(
				$layout_cpt_name,
				array( Plugin_Environment::STARTER_LAYOUT_ID )
			),
			'_cardsCount'           => $this->count_cpt_entities(
				$selection_cpt_name,
				array( Plugin_Environment::STARTER_SELECTION_ID )
			),
			'_vendorPlugins'        => self::detect_vendor_plugins_usage(),
			'_isFsStorageActive'    => $this->is_fs_storage_active(),
			'_gitRepositoriesCount' => count( $git_repositories ),
			'_language'             => get_bloginfo( 'language' ),
			'_phpErrors'            => $error_logs,
			'_templateEngines'      => $this->calc_template_engines_usage(),
		);
	}

	protected function get_truncated_error_logs(): string {
		$error_logs  = $this->error_recorder->get_error_logs();
		$logs_length = strlen( $error_logs );

		return $logs_length > 5000 ?
			substr(
				$error_logs,
				0,
				5000
			) :
			$error_logs;
	}

	protected function is_fs_storage_active(): bool {
		$storage = reset( $this->cpt_settings_storages );

		// check only the first one, as both Layout & Selection use the same setting.
		if ( $storage instanceof Cpt_Settings_Storage ) {
			$theme_store = $storage->get_theme_store();

			return $theme_store->is_active();
		}

		return false;
	}

	/**
	 * @return array<string,int> engine => count
	 */
	protected function calc_template_engines_usage(): array {
		$stat = array();

		foreach ( $this->cpt_settings_storages as $cpt_settings_storage ) {
			$all_settings = $cpt_settings_storage->get_all();

			foreach ( $all_settings as $cpt_settings ) {
				$engine    = $cpt_settings->get_template_engine();
				$is_filled = strlen( $engine ) > 0;

				if ( $is_filled ) {
					$stat[ $engine ] = int( $stat, $engine );
					++$stat[ $engine ];
				}
			}
		}

		return $stat;
	}

	/**
	 * @param string[] $exclude_post_names
	 */
	protected function count_cpt_entities( string $post_type, array $exclude_post_names = array() ): int {
		foreach ( $this->cpt_settings_storages as $cpt_settings_storage ) {
			$item_index        = $cpt_settings_storage->get_item_index();
			$current_post_type = $item_index->get_post_type();

			if ( $post_type === $current_post_type ) {
				$unique_ids   = $item_index->get_unique_ids();
				$ids_to_count = array_diff( $unique_ids, $exclude_post_names );

				return count( $ids_to_count );
			}
		}

		return 0;
	}

	protected function set_enabled_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'init', array( $this, 'init' ) );

		// CRON job.
		$hook = self::hook();

		self::add_action( $hook, array( $this, 'send_and_schedule_next' ) );

		$is_cpt_list_screen = self::is_cpt_list_screen( $route_detector );
		$is_confirmed       = $this->settings->is_automatic_reports_confirmed();
		$is_notice_needed   = $is_cpt_list_screen && ! $is_confirmed;

		if ( $is_notice_needed ) {
			self::add_action( 'admin_notices', array( $this, 'show_automatic_reports_notice' ) );
		}
	}

	protected static function set_disabled_hooks(): void {
		// still sign-up the CRON job, so if it was scheduled before, then will be called without issues.
		$hook = self::hook();
		$noop = function (): void {
			// nothing to do.
		};

		self::add_action( $hook, $noop );
	}

	protected static function is_cpt_list_screen( Route_Detector $route_detector ): bool {
		$layout_cpt_name    = Hard_Layout_Cpt::cpt_name();
		$selection_cpt_name = Hard_Post_Selection_Cpt::cpt_name();

		$is_layout_list    = $route_detector->is_cpt_admin_route( $layout_cpt_name, Route_Detector::CPT_LIST );
		$is_selection_list = $route_detector->is_cpt_admin_route( $selection_cpt_name, Route_Detector::CPT_LIST );

		$is_list_screen = $is_layout_list || $is_selection_list;

		return $is_list_screen;
	}

	/**
	 * @return array<string,bool> plugin => is active
	 */
	protected static function detect_vendor_plugins_usage(): array {
		$is_acf_pro       = class_exists( 'acf_pro' );
		$is_elementor_pro = class_exists( 'ElementorPro\Plugin' );
		$has_acf          = class_exists( 'acf' );
		$is_acf_inner     = defined( 'ACF_VIEWS_INNER_ACF' );
		$has_elementor    = class_exists( 'Elementor\Plugin' );

		// 'is_plugin_active()' is available only later.
		return array(
			'acfPro'       => $is_acf_pro,
			'acf'          => ! $is_acf_pro && $has_acf && ! $is_acf_inner,
			'woo'          => class_exists( 'WooCommerce' ),
			'metaBox'      => class_exists( 'RW_Meta_Box' ),
			'pods'         => class_exists( 'Pods' ),
			'elementor'    => ! $is_elementor_pro && $has_elementor,
			'elementorPro' => $is_elementor_pro,
		);
	}

	protected static function compose_reports_notice( string $dismiss_key, string $nonce_name, bool $can_manage ): Html_Tag {
		$hide_members = $can_manage ?
			self::get_hide_members( $dismiss_key, $nonce_name ) :
			array();

		$reports_text = __( 'The Advanced Views plugin sends automatic error and usage reports to developers, enabling faster issue resolution and plugin improvement.', 'acf-views' );
		$privacy_text = __( 'Automatic reports do not include any private or sensitive information and can be disabled in the plugin settings.', 'acf-views' );

		$line_break = tag( 'br' );
		$paragraph  = tag( 'p' )
			->content(
				$reports_text,
				$line_break,
				$privacy_text,
				...$hide_members
			);

		return tag( 'div' )
			->attributes( array( 'class' => 'notice notice-warning' ) )
			->content( $paragraph );
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function get_hide_members( string $dismiss_key, string $nonce_name ): array {
		$nonce      = wp_create_nonce( $nonce_name );
		$query_args = array(
			$dismiss_key => 1,
			'_wpnonce'   => $nonce,
		);
		$hide_url   = add_query_arg( $query_args );
		$hide_label = __( 'Got it, hide', 'acf-views' );

		$hide_link = tag( 'a' )
			->attributes( array( 'href' => $hide_url ) )
			->content( $hide_label );

		return array(
			tag( 'br' ),
			tag( 'br' ),
			$hide_link,
		);
	}
}
