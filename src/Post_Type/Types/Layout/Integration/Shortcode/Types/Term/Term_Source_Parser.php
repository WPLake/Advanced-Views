<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Term\Term_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

/**
 * The 'taxonomies' (taxonomy slugs, take priority) and 'terms' arguments; a single-term Layout falls back to the queried term.
 */
final class Term_Source_Parser implements Source_Type_Parser {
	const TAXONOMIES_ARG = 'taxonomies';
	const TERMS_ARG      = 'terms';
	const TERM_ID_ARG    = 'term-id';

	public static function get_supported_args(): array {
		return array(
			self::TAXONOMIES_ARG,
			self::TERMS_ARG,
			self::TERM_ID_ARG,
		);
	}

	public function parse_single_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$taxonomy_term_ids = self::get_taxonomy_term_ids( $args );

		$has_taxonomy_terms = count( $taxonomy_term_ids ) > 0;

		// the taxonomies have the priority over the terms, and the first term of them is taken.
		if ( $has_taxonomy_terms ) {
			return new Term_Source( array_slice( $taxonomy_term_ids, 0, 1 ) );
		}

		$item_id = self::get_single_item_id( $args );

		if ( is_int( $item_id ) ) {
			return new Term_Source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$taxonomy_term_ids = self::get_taxonomy_term_ids( $args );

		$has_taxonomy_terms = count( $taxonomy_term_ids ) > 0;

		// the taxonomies have the priority over the terms.
		if ( $has_taxonomy_terms ) {
			return new Term_Source( $taxonomy_term_ids );
		}

		$items    = List_Parser::get_list( $args, self::TERMS_ARG );
		$item_ids = Term_Resolver::validate_items( $items );

		return new Term_Source( $item_ids );
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return int[]
	 */
	protected static function get_taxonomy_term_ids( array $args ): array {
		$taxonomies = List_Parser::get_list( $args, self::TAXONOMIES_ARG );

		return Term_Resolver::find_taxonomy_term_ids( $taxonomies );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function get_single_item_id( array $args ): ?int {
		$items = List_Parser::get_list( $args, array( self::TERMS_ARG, self::TERM_ID_ARG ) );
		$item  = stringOrNull( $items, 0 );

		// an invalid argument is not replaced with the context item, only an absent one is.
		return is_string( $item ) ?
			Term_Resolver::validate_item( $item ) :
			Term_Resolver::get_context_id();
	}
}
