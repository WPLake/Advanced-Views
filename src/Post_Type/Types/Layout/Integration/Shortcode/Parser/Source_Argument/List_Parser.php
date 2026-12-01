<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument;

defined( 'ABSPATH' ) || exit;

/**
 * The parsing of an id-based argument (a raw array, or a comma-separated string in the shortcode form).
 * The item logic (validation, fallback, Source creation) stays in each Source_Parser.
 */
final class List_Parser {
	/**
	 * @param array<string,mixed> $args
	 * @param string              $legacy_key The deprecated argument name, used only if the main one gives nothing.
	 *
	 * @return string[]
	 */
	public static function get_list( array $args, string $key, string $legacy_key = '' ): array {
		$items = self::get_filled_items( $args, $key );

		$is_empty       = 0 === count( $items );
		$has_legacy_key = strlen( $legacy_key ) > 0;

		$is_legacy_needed = $is_empty && $has_legacy_key;

		if ( $is_legacy_needed ) {
			return self::get_filled_items( $args, $legacy_key );
		}

		return $items;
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

		return is_array( $value ) ?
			$value :
			array();
	}
}
