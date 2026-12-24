<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Backup_Exporter;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Environment\Plugin_Environment;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage_Switcher;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage_Syncer;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use WP_CLI;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The public methods are the `wp avf <command>` commands (underscores become dashes).
 */
final class WP_Cli_Provider implements Actor {
	private Plugin_Environment $plugin_environment;
	private Theme_Storage_Switcher $theme_storage_switcher;
	private Theme_Storage_Syncer $theme_storage_syncer;
	private Backup_Exporter $exporter;
	private Settings_Storage $settings_storage;
	private Cpt_Backup $backup_cpt;
	private Plugin_Meta $plugin_meta;

	public function __construct(
		Plugin_Environment $plugin_environment,
		Theme_Storage_Switcher $theme_storage_switcher,
		Theme_Storage_Syncer $theme_storage_syncer,
		Backup_Exporter $exporter,
		Settings_Storage $settings_storage,
		Cpt_Backup $backup_cpt,
		Plugin_Meta $plugin_meta
	) {
		$this->plugin_environment     = $plugin_environment;
		$this->theme_storage_switcher = $theme_storage_switcher;
		$this->theme_storage_syncer   = $theme_storage_syncer;
		$this->exporter               = $exporter;
		$this->settings_storage       = $settings_storage;
		$this->backup_cpt             = $backup_cpt;
		$this->plugin_meta            = $plugin_meta;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		$is_cli = defined( 'WP_CLI' ) && WP_CLI;

		return $is_cli;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		WP_CLI::add_command( 'avf clear-data', array( $this, 'clear_data' ) );
		WP_CLI::add_command( 'avf enable-theme-storage', array( $this, 'enable_theme_storage' ) );
		WP_CLI::add_command( 'avf disable-theme-storage', array( $this, 'disable_theme_storage' ) );
		WP_CLI::add_command( 'avf sync-theme-storage', array( $this, 'sync_theme_storage' ) );
		WP_CLI::add_command( 'avf export-json', array( $this, 'export_items' ) );
		WP_CLI::add_command( 'avf set-plugin-version', array( $this, 'set_plugin_version' ) );
		WP_CLI::add_command( 'avf get-plugin-version', array( $this, 'get_plugin_version' ) );
		WP_CLI::add_command( 'avf get-version', array( $this, 'get_version' ) );
		WP_CLI::add_command( 'avf get-edition', array( $this, 'get_edition' ) );
		WP_CLI::add_command( 'avf is-theme-storage-used', array( $this, 'is_theme_storage_used' ) );
		WP_CLI::add_command( 'avf list-backups', array( $this, 'list_backups' ) );
		WP_CLI::add_command( 'avf save-backup', array( $this, 'save_backup' ) );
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

		WP_CLI::error( 'Fail to disable the theme storage. Check your FS permissions.' );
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
		$path    = string( $args, 0 );
		$content = $this->exporter->export();

		self::write_file( $path, $content );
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

			$success_message = sprintf( 'The plugin version is set to %s.', $version );

			WP_CLI::success( $success_message );

			return;
		}

		$error_message = sprintf( 'Invalid version "%s", expected X.Y.Z.', $version );

		WP_CLI::error( $error_message );
	}

	/**
	 * Prints the plugin version stored in the database.
	 */
	public function get_plugin_version(): void {
		$version = $this->settings_storage->get_version();

		WP_CLI::line( $version );
	}

	/**
	 * Prints the version of the running plugin code (unlike get-plugin-version, which prints the stored one).
	 */
	public function get_version(): void {
		$version = $this->plugin_meta->get_version();

		WP_CLI::line( $version );
	}

	/**
	 * Prints the edition stored in the database.
	 */
	public function get_edition(): void {
		$edition = $this->settings_storage->get_edition();

		WP_CLI::line( $edition );
	}

	/**
	 * Prints "true" when the items are kept in the theme storage, "false" otherwise.
	 */
	public function is_theme_storage_used(): void {
		$is_used = $this->settings_storage->is_theme_storage_used();
		$output  = $is_used ?
			'true' :
			'false';

		WP_CLI::line( $output );
	}

	/**
	 * Prints the versions of the existing backups, one per line, newest first.
	 */
	public function list_backups(): void {
		$versions = $this->backup_cpt->get_versions();

		foreach ( $versions as $version ) {
			WP_CLI::line( $version );
		}
	}

	/**
	 * Saves the content of the version's backup to a file.
	 *
	 * ## OPTIONS
	 *
	 * <version>
	 * : The backed up version.
	 *
	 * <path>
	 * : The target file path.
	 *
	 * @param string[] $args
	 */
	public function save_backup( array $args ): void {
		$version = string( $args, 0 );
		$path    = string( $args, 1 );
		$content = $this->backup_cpt->get_backup_content( $version );

		if ( is_string( $content ) ) {
			self::write_file( $path, $content );

			return;
		}

		$error_message = sprintf( 'There is no backup of the version "%s".', $version );

		WP_CLI::error( $error_message );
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

	protected static function write_file( string $path, string $content ): void {
		$wp_filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		if ( $wp_filesystem->put_contents( $path, $content ) ) {
			$success_message = sprintf( 'Saved to %s.', $path );

			WP_CLI::success( $success_message );

			return;
		}

		$error_message = sprintf( 'Fail to write %s.', $path );

		WP_CLI::error( $error_message );
	}
}
