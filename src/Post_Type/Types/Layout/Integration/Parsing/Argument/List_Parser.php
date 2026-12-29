<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Parsing\Argument;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Parsing\Source_Type_Parser;

defined( 'ABSPATH' ) || exit;

/**
 * The parsing of an id-based argument (a raw array, or a comma-separated string in the shortcode form).
 * The item logic (validation, fallback, Source creation) stays in each Source_Type_Parser.
 */
final class List_Parser {
	/**
	 * @param array<string,mixed> $args
	 * @param string|string[]     $keys The argument name, or the names by priority (the deprecated ones go last):
	 *                                  the first name that gives any items wins.
	 *
	 * @return string[]
	 */
	public static function get_list( array $args, $keys ): array {
		$keys_list = (array) $keys;

		foreach ( $keys_list as $key ) {
			$items = self::get_filled_items( $args, $key );

			if ( count( $items ) > 0 ) {
				return $items;
			}
		}

		return array();
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return string[]
	 */
	protected static function get_filled_items( array $args, string $key ): array {
		$items = self::split_value( $args[ $key ] ?? null );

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
	 * @param mixed $value
	 *
	 * @return mixed[]
	 */
	protected static function split_value( $value ): array {
		if ( is_string( $value ) ) {
			return explode( ',', $value );
		}

		// a single id, e.g. from the Bridge.
		if ( is_int( $value ) ) {
			return array( $value );
		}

		return is_array( $value ) ?
			$value :
			array();
	}
}
