<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Term\Term_Source;
use WP_Term;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'terms' argument; a single-term Layout falls back to the queried term.
 */
final class Term_Source_Parser implements Source_Parser {
	private List_Parser $list_parser;

	public function __construct( List_Parser $list_parser ) {
		$this->list_parser = $list_parser;
	}

	public function parse_single_source( array $args ): ?Layout_Source {
		$item_id = $this->get_single_item_id( $args );

		if ( is_int( $item_id ) ) {
			return self::create_source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$item_ids = $this->get_valid_item_ids( $args );

		return self::create_source( $item_ids );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function get_single_item_id( array $args ): ?int {
		$items = $this->list_parser->get_list( $args, 'terms' );

		// an invalid argument is not replaced with the context item, only an absent one is.
		return isset( $items[0] ) ?
			self::validate_item( $items[0] ) :
			self::get_fallback_item_id();
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return int[]
	 */
	protected function get_valid_item_ids( array $args ): array {
		$items = $this->list_parser->get_list( $args, 'terms' );

		$item_ids  = array_map(
			fn( string $item ): ?int => self::validate_item( $item ),
			$items
		);
		$valid_ids = array_filter( $item_ids, 'is_int' );

		return array_values( $valid_ids );
	}

	protected static function validate_item( string $item ): ?int {
		$term_id = intOrNull( $item ) ?? 0;
		$term    = $term_id > 0 ?
			get_term( $term_id ) :
			null;

		return $term instanceof WP_Term ?
			$term_id :
			null;
	}

	/**
	 * @param int[] $item_ids
	 */
	protected static function create_source( array $item_ids ): Layout_Source {
		return new Term_Source( $item_ids );
	}

	protected static function get_fallback_item_id(): int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}
}
