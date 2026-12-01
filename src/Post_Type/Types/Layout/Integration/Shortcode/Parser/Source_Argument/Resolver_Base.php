<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument;

defined( 'ABSPATH' ) || exit;

/**
 * The validation of the items (ids, slugs) given in the shortcode arguments, for one item type.
 */
abstract class Resolver_Base {
	/**
	 * @return int|null Null if there is no such item.
	 */
	abstract public static function validate_item( string $item ): ?int;

	/**
	 * @param string[] $items
	 *
	 * @return int[] Only the existing items.
	 */
	public static function validate_items( array $items ): array {
		$item_ids  = array_map(
			fn( string $item ): ?int => static::validate_item( $item ),
			$items
		);
		$valid_ids = array_filter( $item_ids, 'is_int' );

		return array_values( $valid_ids );
	}
}
