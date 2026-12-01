<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Term\Term_Source;
use WP_Term;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'terms' argument; a single-term Layout falls back to the queried term.
 */
final class Term_Source_Parser extends Source_Parser_Base {
	protected function get_argument_name(): string {
		return 'terms';
	}

	protected function validate_item( string $item ): ?int {
		$term_id = intOrNull( $item ) ?? 0;
		$term    = $term_id > 0 ?
			get_term( $term_id ) :
			null;

		return $term instanceof WP_Term ?
			$term_id :
			null;
	}

	protected function create_source( array $item_ids ): Layout_Source {
		return new Term_Source( $item_ids );
	}

	protected function get_fallback_item_id(): ?int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}
}
