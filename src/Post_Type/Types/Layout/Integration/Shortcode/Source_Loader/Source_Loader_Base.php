<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader;

defined( 'ABSPATH' ) || exit;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * Shared reading of the list arguments (a raw array, or a comma-separated string in the shortcode form).
 */
abstract class Source_Loader_Base implements Source_Loader {
	/**
	 * @param mixed $id
	 *
	 * @return int|null Null if the item doesn't exist
	 */
	abstract protected function validate_id( $id ): ?int;

	/**
	 * @param array<mixed> $ids
	 *
	 * @return int[]
	 */
	protected function validate_ids( array $ids ): array {
		$valid_ids = array();

		foreach ( $ids as $id ) {
			$valid_id = $this->validate_id( $id );

			if ( is_int( $valid_id ) ) {
				$valid_ids[] = $valid_id;
			}
		}

		return $valid_ids;
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return string[]
	 */
	protected static function get_list( array $attrs, string $key ): array {
		$value = $attrs[ $key ] ?? null;
		$items = self::split_value( $value );

		$trimmed      = array_map(
			fn( $item ): string => is_scalar( $item ) ? trim( (string) $item ) : '',
			$items
		);
		$filled_items = array_filter(
			$trimmed,
			fn( string $item ): bool => strlen( $item ) > 0
		);

		return array_values( $filled_items );
	}

	/**
	 * @param string[] $items
	 *
	 * @return int[] 0 stands for a non-numeric item, so it fails the validation instead of being dropped
	 */
	protected static function parse_ids( array $items ): array {
		return array_map(
			static fn( string $item ): int => intOrNull( $item ) ?? 0,
			$items
		);
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return int[] Empty if the argument is absent
	 */
	protected static function get_first_ids( array $attrs, string $key ): array {
		return self::parse_ids( array_slice( self::get_list( $attrs, $key ), 0, 1 ) );
	}

	/**
	 * @param array<string,mixed> $attrs
	 */
	protected static function get_first_item( array $attrs, string $key ): string {
		$items = self::get_list( $attrs, $key );

		return $items[0] ?? '';
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed[]
	 */
	protected static function split_value( $value ): array {
		if ( is_string( $value ) ) {
			return explode( ',', $value );
		}

		return is_array( $value ) ?
			$value :
			array();
	}
}
