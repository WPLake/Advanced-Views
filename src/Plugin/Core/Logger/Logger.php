<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Core\Logger;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Environment\Plugin_Tester;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use WP_Filesystem_Base;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

defined( 'ABSPATH' ) || exit;

class Logger extends Actor_Base implements Actor {
	const MAX_MESSAGES    = 500;
	const BACKTRACE_LIMIT = 4;

	private string $log_file;
	private string $error_file;
	private Settings_Storage $settings;
	private ?WP_Filesystem_Base $wp_filesystem_base;
	private string $request_id;
	private int $back_trace_limit;

	public function __construct( string $folder, Settings_Storage $settings ) {
		$this->log_file           = sprintf( '%s/log.txt', $folder );
		$this->error_file         = sprintf( '%s/error_log.txt', $folder );
		$this->settings           = $settings;
		$this->wp_filesystem_base = null;
		// uniqueID to distinguish requests.
		$this->request_id       = uniqid( '', true );
		$this->back_trace_limit = Plugin_Tester::get_logger_backtrace_limit() ?? self::BACKTRACE_LIMIT;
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

	public function get_request_id(): string {
		// format is "base.extra".
		$parts = explode( '.', $this->request_id );
		$extra = string( $parts, 1 );
		$base  = string( $parts, 0 );

		// put extra first, so it's eye-catching.
		$ordered_parts = array(
			$extra,
			$base,
		);

		return implode( '_', $ordered_parts );
	}

	/**
	 * @param array<int|string,mixed> $debug_args
	 */
	public function debug( string $message, array $debug_args = array() ): void {
		$this->log( 'debug', $message, $debug_args );
	}

	/**
	 * @param array<int|string,mixed> $debug_args
	 */
	public function warning( string $message, array $debug_args = array() ): void {
		$this->log( 'warning', $message, $debug_args );
	}

	/**
	 * @param array<int|string,mixed> $debug_args
	 */
	public function info( string $message, array $debug_args = array() ): void {
		$this->log( 'info', $message, $debug_args );
	}

	public function get_logs(): string {
		return $this->get_contents( $this->log_file );
	}

	public function get_error_logs(): string {
		return $this->get_contents( $this->error_file );
	}

	public function clear_error_logs(): void {
		$wp_filesystem = $this->get_wp_filesystem();

		if ( $wp_filesystem->is_file( $this->error_file ) ) {
			$wp_filesystem->delete( $this->error_file );
		}
	}

	// must return 'false' to continue with the default error handler.
	public function maybe_log_php_error(
		int $error_level,
		string $error_message,
		string $error_file,
		int $error_line
	): bool {
		$plugin_folder = self::get_plugin_folder( $error_file );

		if ( is_string( $plugin_folder ) ) {
			// remove everything before the plugin folder to avoid potential disclosure during logs sharing.
			$folder_position     = (int) strpos( $error_file, $plugin_folder );
			$error_file_relative = substr( $error_file, $folder_position );

			$message = $this->compose_error_message(
				$error_level,
				$error_message,
				$error_file_relative,
				$error_line
			);

			$this->prepend_message( $this->error_file, $message );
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

	protected function get_wp_filesystem(): WP_Filesystem_Base {
		if ( null === $this->wp_filesystem_base ) {
			$this->wp_filesystem_base = WP_Filesystem_Factory::get_wp_filesystem();
		}

		return $this->wp_filesystem_base;
	}

	// separate method for tests.
	protected function put_contents( string $file, string $content ): void {
		$this->get_wp_filesystem()
			->put_contents(
				$file,
				$content,
			);
	}

	protected function get_contents( string $file ): string {
		$wp_filesystem = $this->get_wp_filesystem();

		if ( $wp_filesystem->is_file( $file ) ) {
			return (string) $wp_filesystem->get_contents( $file );
		}

		return '';
	}

	/**
	 * @return array<int, array<int, string>>
	 */
	protected function get_back_trace( int $splice_length ): array {
		// add splice length to limit.
		$limit = $this->back_trace_limit + $splice_length;

		// @phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$back_trace  = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, $limit );
		$trace_count = count( $back_trace );

		// reduce last not informed call's : delete end (self) functions.
		$is_splice_needed = 0 !== $splice_length &&
			$trace_count > $splice_length;

		if ( $is_splice_needed ) {
			array_splice( $back_trace, 0, $splice_length );
		}

		return array_map( array( self::class, 'get_back_trace_line' ), $back_trace );
	}

	/**
	 * @param array<int|string,mixed> $debug_args
	 */
	protected function log( string $level, string $message, array $debug_args ): void {
		$is_logged = 'debug' !== $level ||
			( $this->settings->is_dev_mode() && Avf_User::can_manage() );

		if ( $is_logged ) {
			// without this class's calls; must be called from here, as the depth matters.
			$back_trace = $this->get_back_trace( 3 );
			$entry      = $this->compose_log_entry(
				$level,
				$message,
				$debug_args,
				$back_trace
			);

			// latest first: so add to the beginning.
			$this->prepend_message( $this->log_file, $entry );
		}
	}

	/**
	 * @param array<int|string,mixed> $debug_args
	 * @param array<int, array<int, string>> $back_trace
	 */
	protected function compose_log_entry( string $level, string $message, array $debug_args, array $back_trace ): string {
		// the first item is the source, so it's not a part of the back trace.
		$source = array_shift( $back_trace ) ?? array();

		$title_line = self::compose_title_line( $level, $message, $source );
		$trace_line = self::compose_trace_line( $back_trace );
		$args_line  = $this->compose_args_line( $debug_args );

		$lines = array(
			$title_line,
			$trace_line,
			$args_line,
		);

		return implode( "\n", $lines );
	}

	/**
	 * @param array<int|string,mixed> $debug_args
	 */
	protected function compose_args_line( array $debug_args ): string {
		$debug_args['_request_id'] = $this->get_request_id();

		// @phpcs:ignore WordPress.PHP.DevelopmentFunctions
		$debug_args_string = print_r( $debug_args, true );

		return rtrim( $debug_args_string, "\n" );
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

	protected function prepend_message( string $file, string $message ): void {
		$messages = $this->get_previous_messages( $file );

		array_unshift( $messages, $message );

		$content = implode( "\n\n", $messages );

		$this->put_contents( $file, $content );
	}

	/**
	 * @return string[] leaves a space for one more message within the limit
	 */
	protected function get_previous_messages( string $file ): array {
		$log       = $this->get_contents( $file );
		$is_filled = strlen( $log ) > 0;

		if ( $is_filled ) {
			$messages = explode( "\n\n", $log );

			return self::truncate_messages( $messages, static::MAX_MESSAGES );
		}

		return array();
	}

	/**
	 * @param string[] $messages
	 *
	 * @return string[]
	 */
	protected static function truncate_messages( array $messages, int $max_messages ): array {
		$messages_count = count( $messages );

		return $messages_count >= $max_messages ?
			array_slice( $messages, 0, $max_messages - 1 ) :
			$messages;
	}

	/**
	 * @param array<string,mixed> $debug_info
	 *
	 * @return string[]
	 */
	protected static function get_back_trace_line( array $debug_info ): array {
		$call_parts  = self::get_call_parts( $debug_info );
		$parts_count = count( $call_parts );

		return $parts_count > 0 ?
			$call_parts :
			self::get_location_parts( $debug_info );
	}

	/**
	 * @param array<string,mixed> $debug_info
	 *
	 * @return string[]
	 */
	protected static function get_call_parts( array $debug_info ): array {
		$parts = array();

		if ( key_exists( 'class', $debug_info ) ) {
			$class_parts = explode( '\\', string( $debug_info, 'class' ) );
			$last_index  = count( $class_parts ) - 1;

			$parts[] = $class_parts[ $last_index ];
		}

		if ( key_exists( 'type', $debug_info ) ) {
			$parts[] = string( $debug_info, 'type' );
		}

		$function    = string( $debug_info, 'function' );
		$is_function = strlen( $function ) > 0;

		if ( $is_function ) {
			$parts[] = $function;
		}

		return $parts;
	}

	/**
	 * @param array<string,mixed> $debug_info
	 *
	 * @return string[]
	 */
	protected static function get_location_parts( array $debug_info ): array {
		$parts = array();

		if ( key_exists( 'file', $debug_info ) ) {
			$parts[] = string( $debug_info, 'file' );
		}

		if ( key_exists( 'line', $debug_info ) ) {
			$parts[] = string( $debug_info, 'line' );
		}

		return $parts;
	}

	/**
	 * LEVEL : Message (Class_Name->method), or the file name.
	 *
	 * @param string[] $source
	 */
	protected static function compose_title_line( string $level, string $message, array $source ): string {
		$level_label = strtoupper( $level );
		$from_source = implode( '', $source );

		return sprintf(
			'%s : %s (%s)',
			$level_label,
			$message,
			$from_source
		);
	}

	/**
	 * @param array<int, array<int, string>> $back_trace
	 */
	protected static function compose_trace_line( array $back_trace ): string {
		$calls = array_map(
			fn( array $parts ): string => implode( '', $parts ),
			$back_trace
		);
		$trace = implode( ' ; ', $calls );
		// @phpcs:ignore WordPress.DateTime.RestrictedFunctions
		$date = date( 'Y-m-d H:i:s' );

		return sprintf( '%s (%s)', $date, $trace );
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

	protected static function get_plugin_folder( string $error_file ): ?string {
		// without /wp-content/plugins/ to work with the custom 'WP_PLUGIN_DIR' constant value.
		$lite_position = strpos( $error_file, '/acf-views/' );

		if ( is_int( $lite_position ) ) {
			return '/acf-views/';
		}

		$pro_position = strpos( $error_file, '/acf-views-pro/' );

		return is_int( $pro_position ) ?
			'/acf-views-pro/' :
			null;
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
