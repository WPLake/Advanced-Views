<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge\Cli;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage\Theme_Storage_Switcher;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage\Theme_Storage_Syncer;
use WP_CLI;

/**
 * The "wp avf storage <command>" commands, for the theme storage.
 */
final class Storage_Cli_Provider implements Actor {
	private Theme_Storage_Switcher $theme_storage_switcher;
	private Theme_Storage_Syncer $theme_storage_syncer;

	public function __construct(
		Theme_Storage_Switcher $theme_storage_switcher,
		Theme_Storage_Syncer $theme_storage_syncer
	) {
		$this->theme_storage_switcher = $theme_storage_switcher;
		$this->theme_storage_syncer   = $theme_storage_syncer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		$is_cli = defined( 'WP_CLI' ) && WP_CLI;

		return $is_cli;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		WP_CLI::add_command( 'avf storage enable', array( $this, 'enable_theme_storage' ) );
		WP_CLI::add_command( 'avf storage disable', array( $this, 'disable_theme_storage' ) );
		WP_CLI::add_command( 'avf storage sync', array( $this, 'sync_theme_storage' ) );
		WP_CLI::add_command( 'avf storage is-used', array( $this, 'is_theme_storage_used' ) );
	}

	/**
	 * Moves the items to the theme storage (the files in the active theme folder).
	 */
	public function enable_theme_storage(): void {
		$this->require_theme_storage();

		if ( $this->theme_storage_switcher->activate() ) {
			WP_CLI::success( 'The theme storage is enabled.' );

			return;
		}

		WP_CLI::error( 'Fail to enable the theme storage. Check your FS permissions.' );
	}

	/**
	 * Moves the items back to the database and removes the theme folder.
	 */
	public function disable_theme_storage(): void {
		$this->require_theme_storage();

		if ( $this->theme_storage_switcher->hard_deactivate() ) {
			WP_CLI::success( 'The theme storage is disabled.' );

			return;
		}

		WP_CLI::error( 'Fail to disable the theme storage. Check your FS permissions and the plugin logs.' );
	}

	/**
	 * Creates the DB posts for all the theme-only Layouts and Post Selections.
	 */
	public function sync_theme_storage(): void {
		$this->require_theme_storage();

		$synced_amount = $this->theme_storage_syncer->sync_items();
		$message       = sprintf( '%d items are synced.', $synced_amount );

		WP_CLI::success( $message );
	}

	/**
	 * Prints "true" when the items are kept in the theme storage, "false" otherwise.
	 */
	public function is_theme_storage_used(): void {
		$output = $this->get_usage_output();

		WP_CLI::line( $output );
	}

	protected function get_usage_output(): string {
		$is_used = $this->theme_storage_switcher->is_active();

		return $is_used ?
			'true' :
			'false';
	}

	/**
	 * Stops the command with an error when the theme storage isn't available.
	 */
	protected function require_theme_storage(): void {
		if ( $this->theme_storage_switcher->is_available() ) {
			return;
		}

		WP_CLI::error( 'not available for Lite.' );
	}
}
