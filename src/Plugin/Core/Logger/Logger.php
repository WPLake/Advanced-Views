<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Core\Logger;

use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Tester;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

class Logger {
	const BACKTRACE_LIMIT = 4;

	private string $log_file;
	private Settings_Storage $settings;
	private Log_Writer $log_writer;
	private string $request_id;
	private int $back_trace_limit;

	public function __construct( string $folder, Settings_Storage $settings, Log_Writer $log_writer ) {
		$this->log_file           = sprintf( '%s/log.txt', $folder );
		$this->settings           = $settings;
		$this->log_writer         = $log_writer;
		// uniqueID to distinguish requests.
		$this->request_id       = uniqid( '', true );
		$this->back_trace_limit = Plugin_Tester::get_logger_backtrace_limit() ?? self::BACKTRACE_LIMIT;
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
	public function error( string $message, array $debug_args = array() ): void {
		$this->log( 'error', $message, $debug_args );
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
		return $this->log_writer->get_contents( $this->log_file );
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
			$this->log_writer->prepend_message( $this->log_file, $entry );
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
			$class_name  = string( $debug_info, 'class' );
			$class_parts = explode( '\\', $class_name );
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
}
