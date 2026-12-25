<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Version_Backuper;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Error_Recorder;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Backs up the data on the plugin update, while the old files are still in place: the old code exports the data,
 * the new one would process it in the new way. Runs on any route, as auto-updates happen in cron.
 */
final class Migration_Backuper extends Actor_Base implements Actor {
	private Plugin_Meta $plugin_meta;
	private Version_Backuper $version_backuper;
	private Error_Recorder $error_recorder;

	public function __construct(
		Plugin_Meta $plugin_meta,
		Version_Backuper $version_backuper,
		Error_Recorder $error_recorder
	) {
		$this->plugin_meta      = $plugin_meta;
		$this->version_backuper = $version_backuper;
		$this->error_recorder   = $error_recorder;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_filter( 'upgrader_source_selection', array( $this, 'backup_before_update' ), 10, 4 );
	}

	/**
	 * @param array<string,mixed> $hook_extra
	 */
	public function backup_before_update( string $source, string $remote_source, object $upgrader, array $hook_extra ): string {
		if ( $this->is_own_package( $source, $hook_extra ) ) {
			// previous error logs are not relevant for the new version.
			$this->error_recorder->clear_error_logs();

			$this->version_backuper->add_version_backup( $this->plugin_meta->get_version() );
		}

		return $source;
	}

	/**
	 * An update names the plugin in the hook arguments, while a manual upload (Plugins -> Add New) names nothing, so
	 * the unpacked package is checked for the main file.
	 *
	 * @param array<string,mixed> $hook_extra
	 */
	public function is_own_package( string $source, array $hook_extra ): bool {
		$plugin          = string( $hook_extra, 'plugin' );
		$is_plugin_named = strlen( $plugin ) > 0;

		if ( $is_plugin_named ) {
			return $this->plugin_meta->get_slug() === $plugin;
		}

		$action         = string( $hook_extra, 'action' );
		$source_dir     = trailingslashit( $source );
		$main_file_name = basename( $this->plugin_meta->get_main_file() );

		$main_file      = $source_dir . $main_file_name;
		$has_main_file  = file_exists( $main_file );
		$is_own_install = 'install' === $action && $has_main_file;

		return $is_own_install;
	}
}
