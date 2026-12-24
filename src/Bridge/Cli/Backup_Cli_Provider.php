<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge\Cli;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Backup\Backup_Exporter;
use Org\Wplake\Advanced_Views\Compatibility\Backup\Storage\Cpt_Backup;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use WP_CLI;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The "wp avf backup <command>" commands.
 */
final class Backup_Cli_Provider implements Actor {
	private Backup_Exporter $exporter;
	private Cpt_Backup $backup_cpt;

	public function __construct(
		Backup_Exporter $exporter,
		Cpt_Backup $backup_cpt
	) {
		$this->exporter   = $exporter;
		$this->backup_cpt = $backup_cpt;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		$is_cli = defined( 'WP_CLI' ) && WP_CLI;

		return $is_cli;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		WP_CLI::add_command( 'avf backup export', array( $this, 'export_items' ) );
		WP_CLI::add_command( 'avf backup list', array( $this, 'list_backups' ) );
		WP_CLI::add_command( 'avf backup save', array( $this, 'save_backup' ) );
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
