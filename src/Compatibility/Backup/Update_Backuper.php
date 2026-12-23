<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Version_Backuper;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Backs up the data on the plugin update, while the old files are still in place: the old code exports the data,
 * the new one would process it in the new way. Runs on any route, as auto-updates happen in cron.
 */
final class Update_Backuper extends Actor_Base implements Actor {
	private Plugin_Meta $plugin_meta;
	private Version_Backuper $version_backuper;

	public function __construct( Plugin_Meta $plugin_meta, Version_Backuper $version_backuper ) {
		$this->plugin_meta      = $plugin_meta;
		$this->version_backuper = $version_backuper;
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
		$is_own_update = string( $hook_extra, 'plugin' ) === $this->plugin_meta->get_slug();

		if ( $is_own_update ) {
			$this->version_backuper->add_version_backup( $this->plugin_meta->get_version() );
		}

		return $source;
	}
}
