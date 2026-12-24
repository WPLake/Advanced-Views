<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Core\Logger;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

defined( 'ABSPATH' ) || exit;

/**
 * Captures and stores the PHP errors of the plugin.
 */
final class Error_Recorder implements Actor {
	private string $error_file;
	private Log_Writer $log_writer;

	public function __construct( string $folder, Log_Writer $log_writer ) {
		$this->error_file = sprintf( '%s/error_log.txt', $folder );
		$this->log_writer = $log_writer;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// @phpcs:ignore WordPress.PHP.DevelopmentFunctions
		set_error_handler( array( $this, 'maybe_log_php_error' ) );

		// separately, as set_error_handler doesn't handle critical errors.
		register_shutdown_function( array( $this, 'maybe_log_fatal_php_error' ) );
	}

	public function get_error_logs(): string {
		return $this->log_writer->get_contents( $this->error_file );
	}

	public function clear_error_logs(): void {
		$this->log_writer->delete_file( $this->error_file );
	}

	// must return 'false' to continue with the default error handler.
	public function maybe_log_php_error(
		int $error_level,
		string $error_message,
		string $error_file,
		int $error_line
	): bool {
		$relative_file = self::get_plugin_relative_path( $error_file );

		if ( is_string( $relative_file ) ) {
			$message = $this->compose_error_message(
				$error_level,
				$error_message,
				$relative_file,
				$error_line
			);

			$this->log_writer->prepend_message( $this->error_file, $message );
		}

		return false;
	}

	public function maybe_log_fatal_php_error(): void {
		$last_error_info = error_get_last();

		// only fatal errors not handled by the 'set_error_handler'.
		$is_fatal = is_array( $last_error_info ) &&
			self::is_fatal_error_level( $last_error_info['type'] );

		if ( $is_fatal ) {
			$this->maybe_log_php_error(
				$last_error_info['type'],
				$last_error_info['message'],
				$last_error_info['file'],
				$last_error_info['line']
			);
		}
	}

	protected function compose_error_message( int $level, string $message, string $file, int $line ): string {
		$level_name = self::error_level_to_string( $level );
		// @phpcs:ignore WordPress.DateTime.RestrictedFunctions
		$date = date( 'Y-m-d H:i:s' );

		return sprintf(
			"%s : %s\n%s (%s:%d)",
			$level_name,
			$message,
			$date,
			$file,
			$line
		);
	}

	protected static function error_level_to_string( int $level ): string {
		$levels = array(
			E_ERROR             => 'E_ERROR',
			E_WARNING           => 'E_WARNING',
			E_PARSE             => 'E_PARSE',
			E_NOTICE            => 'E_NOTICE',
			E_CORE_ERROR        => 'E_CORE_ERROR',
			E_CORE_WARNING      => 'E_CORE_WARNING',
			E_COMPILE_ERROR     => 'E_COMPILE_ERROR',
			E_COMPILE_WARNING   => 'E_COMPILE_WARNING',
			E_USER_ERROR        => 'E_USER_ERROR',
			E_USER_WARNING      => 'E_USER_WARNING',
			E_USER_NOTICE       => 'E_USER_NOTICE',
			E_STRICT            => 'E_STRICT',
			E_RECOVERABLE_ERROR => 'E_RECOVERABLE_ERROR',
			E_DEPRECATED        => 'E_DEPRECATED',
			E_USER_DEPRECATED   => 'E_USER_DEPRECATED',
		);

		$name = stringOrNull( $levels, $level );

		return is_string( $name ) ?
			$name :
			'E_UNKNOWN';
	}

	/**
	 * Cuts everything before the plugin folder to avoid potential disclosure during logs sharing.
	 */
	protected static function get_plugin_relative_path( string $error_file ): ?string {
		// without /wp-content/plugins/ to work with the custom 'WP_PLUGIN_DIR' constant value.
		$lite_position = strpos( $error_file, '/acf-views/' );
		$position      = is_int( $lite_position ) ?
			$lite_position :
			strpos( $error_file, '/acf-views-pro/' );

		if ( is_int( $position ) ) {
			$relative_path = substr( $error_file, $position );

			return is_string( $relative_path ) ?
				$relative_path :
				null;
		}

		return null;
	}

	protected static function is_fatal_error_level( int $level ): bool {
		$fatal_levels = array(
			E_ERROR,
			E_PARSE,
			E_CORE_ERROR,
			E_CORE_WARNING,
			E_COMPILE_ERROR,
			E_COMPILE_WARNING,
		);

		return in_array( $level, $fatal_levels, true );
	}
}
