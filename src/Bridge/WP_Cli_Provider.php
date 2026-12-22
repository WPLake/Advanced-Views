<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Backup_Exporter;
use Org\Wplake\Advanced_Views\Compatibility\Migration\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Environment\Plugin_Environment;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage_Switcher;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use WP_CLI;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The public methods are the `wp avf <command>` commands (underscores become dashes).
 */
final class WP_Cli_Provider implements Actor {
	private Plugin_Environment $plugin_environment;
	private Theme_Storage_Switcher $theme_storage_switcher;
	private Backup_Exporter $exporter;
	private Settings_Storage $settings_storage;
	private Layout_Settings_Storage $layouts_settings_storage;

	public function __construct(
		Plugin_Environment $plugin_environment,
		Theme_Storage_Switcher $theme_storage_switcher,
		Backup_Exporter $exporter,
		Settings_Storage $settings_storage,
		Layout_Settings_Storage $layouts_settings_storage
	) {
		$this->plugin_environment       = $plugin_environment;
		$this->theme_storage_switcher   = $theme_storage_switcher;
		$this->exporter                 = $exporter;
		$this->settings_storage         = $settings_storage;
		$this->layouts_settings_storage = $layouts_settings_storage;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return defined( 'WP_CLI' ) && WP_CLI;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		WP_CLI::add_command( 'avf clear-data', array( $this, 'clear_data' ) );
		WP_CLI::add_command( 'avf enable-theme-storage', array( $this, 'enable_theme_storage' ) );
		WP_CLI::add_command( 'avf disable-theme-storage', array( $this, 'disable_theme_storage' ) );
		WP_CLI::add_command( 'avf export-json', array( $this, 'export_items' ) );
		WP_CLI::add_command( 'avf set-plugin-version', array( $this, 'set_plugin_version' ) );
	}

	/**
	 * Removes all the plugin data: items, backups, theme folders, options and transients.
	 */
	public function clear_data(): void {
		$this->plugin_environment->delete_data();

		WP_CLI::success( 'The plugin data is removed.' );
	}

	/**
	 * Moves the items to the theme storage (the files in the active theme folder).
	 */
	public function enable_theme_storage(): void {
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
		if ( $this->theme_storage_switcher->deactivate() ) {
			WP_CLI::success( 'The theme storage is disabled.' );

			return;
		}

		WP_CLI::error( 'Fail to disable the theme storage. Check your FS permissions.' );
	}

	/**
	 * Exports all the Layouts and Post Selections to a JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <path>
	 * : The target file path.
	 *
	 * @param string[] $args
	 */
	public function export_items( array $args ): void {
		$path          = string( $args, 0 );
		$wp_filesystem = $this->layouts_settings_storage->get_file_system()->get_wp_filesystem();

		if ( $wp_filesystem->put_contents( $path, $this->exporter->export() ) ) {
			WP_CLI::success( sprintf( 'Exported to %s.', $path ) );

			return;
		}

		WP_CLI::error( sprintf( 'Fail to write %s.', $path ) );
	}

	/**
	 * Sets the plugin version stored in the database, so the next request runs the migrations since it.
	 *
	 * ## OPTIONS
	 *
	 * <version>
	 * : Any valid X.Y.Z version.
	 *
	 * @param string[] $args
	 */
	public function set_plugin_version( array $args ): void {
		$version = string( $args, 0 );

		if ( Version_Migrator::is_valid_version( $version ) ) {
			$this->settings_storage->set_version( $version );
			$this->settings_storage->save();

			WP_CLI::success( sprintf( 'The plugin version is set to %s.', $version ) );

			return;
		}

		WP_CLI::error( sprintf( 'Invalid version "%s", expected X.Y.Z.', $version ) );
	}
}
