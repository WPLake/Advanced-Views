<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Core\Logger;

use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use WP_Filesystem_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the newest-first messages in a file.
 */
class Log_Writer {
	const MAX_MESSAGES = 500;

	private ?WP_Filesystem_Base $wp_filesystem_base;

	public function __construct() {
		$this->wp_filesystem_base = null;
	}

	// separate method for tests.
	public function put_contents( string $file, string $content ): void {
		$this->get_wp_filesystem()
			->put_contents( $file, $content );
	}

	public function get_contents( string $file ): string {
		$wp_filesystem = $this->get_wp_filesystem();

		if ( $wp_filesystem->is_file( $file ) ) {
			return (string) $wp_filesystem->get_contents( $file );
		}

		return '';
	}

	public function delete_file( string $file ): void {
		$wp_filesystem = $this->get_wp_filesystem();

		if ( $wp_filesystem->is_file( $file ) ) {
			$wp_filesystem->delete( $file );
		}
	}

	public function prepend_message( string $file, string $message ): void {
		$messages = $this->get_previous_messages( $file );

		array_unshift( $messages, $message );

		$content = implode( "\n\n", $messages );

		$this->put_contents( $file, $content );
	}

	protected function get_wp_filesystem(): WP_Filesystem_Base {
		if ( null === $this->wp_filesystem_base ) {
			$this->wp_filesystem_base = WP_Filesystem_Factory::get_wp_filesystem();
		}

		return $this->wp_filesystem_base;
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
}
