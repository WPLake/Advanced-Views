<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge\Cli;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Version_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Environment;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use WP_CLI;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The general "wp avf <command>" commands.
 */
final class Cli_Provider implements Actor {
	const LITE_EDITION          = 'lite_edition';
	const ACTIVATED_PRO_EDITION = 'activated_pro_edition';

	private Plugin_Environment $plugin_environment;
	private Settings_Storage $settings_storage;
	private Plugin_Meta $plugin_meta;
	private Plugin $plugin;

	public function __construct(
		Plugin_Environment $plugin_environment,
		Settings_Storage $settings_storage,
		Plugin_Meta $plugin_meta,
		Plugin $plugin
	) {
		$this->plugin_environment = $plugin_environment;
		$this->settings_storage   = $settings_storage;
		$this->plugin_meta        = $plugin_meta;
		$this->plugin             = $plugin;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		$is_cli = defined( 'WP_CLI' ) && WP_CLI;

		return $is_cli;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		WP_CLI::add_command( 'avf clear-data', array( $this, 'clear_data' ) );
		WP_CLI::add_command( 'avf set-plugin-version', array( $this, 'set_plugin_version' ) );
		WP_CLI::add_command( 'avf get-plugin-version', array( $this, 'get_plugin_version' ) );
		WP_CLI::add_command( 'avf get-version', array( $this, 'get_version' ) );
		WP_CLI::add_command( 'avf get-edition', array( $this, 'get_edition' ) );
	}

	/**
	 * Removes all the plugin data: items, backups, theme folders, options and transients.
	 */
	public function clear_data(): void {
		$this->plugin_environment->delete_data();

		WP_CLI::success( 'The plugin data is removed.' );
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
	 * Prints the current edition (an inactive license counts as Lite).
	 */
	public function get_edition(): void {
		$edition = $this->plugin->is_activated_pro() ?
			self::ACTIVATED_PRO_EDITION :
			self::LITE_EDITION;

		WP_CLI::line( $edition );
	}
}
