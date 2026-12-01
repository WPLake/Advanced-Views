<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;

/**
 * The parsing of an id-based argument (a raw array, or a comma-separated string in the shortcode form).
 */
abstract class Source_Parser_Base implements Source_Parser {
	abstract protected function get_argument_name(): string;

	/**
	 * @return int|null Null if the item doesn't exist
	 */
	abstract protected function validate_item( string $item ): ?int;

	/**
	 * @param array<int> $item_ids
	 */
	abstract protected function create_source( array $item_ids ): Layout_Source;

	/**
	 * @return int|null The context item, null if there is none
	 */
	abstract protected function get_fallback_item_id(): ?int;

	public function parse_single_source( array $args ): ?Layout_Source {
		$items = array_slice( self::get_list( $args, $this->get_argument_name() ), 0, 1 );

		// an invalid argument is not replaced with the context item, only an absent one is.
		$item_id = isset( $items[0] ) ?
			$this->validate_item( $items[0] ) :
			$this->get_fallback_item_id();

		if ( null !== $item_id ) {
			return $this->create_source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$items = self::get_list( $args, $this->get_argument_name() );

		return $this->create_source( $this->validate_items( $items ) );
	}

	/**
	 * @param string[] $items
	 *
	 * @return array<int>
	 */
	protected function validate_items( array $items ): array {
		$item_ids = array();

		foreach ( $items as $item ) {
			$item_id = $this->validate_item( $item );

			if ( is_int( $item_id ) ) {
				$item_ids[] = $item_id;
			}
		}

		return $item_ids;
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return string[]
	 */
	protected static function get_list( array $args, string $key ): array {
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
