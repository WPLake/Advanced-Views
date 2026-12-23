<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Resolver_Base;
use WP_Term;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * Validates the term items and gives the context one.
 */
final class Term_Resolver extends Resolver_Base {
	public static function validate_item( string $item ): ?int {
		$term_id = intOrNull( $item ) ?? 0;
		$term    = $term_id > 0 ?
			get_term( $term_id ) :
			null;

		return $term instanceof WP_Term ?
			$term_id :
			null;
	}

	/**
	 * @param string[] $taxonomies Taxonomy slugs; the unknown ones are skipped.
	 *
	 * @return int[] All the terms (including empty) of the taxonomies, in the given order.
	 */
	public static function find_taxonomy_term_ids( array $taxonomies ): array {
		$term_ids = array();

		foreach ( $taxonomies as $taxonomy ) {
			$taxonomy_term_ids = self::get_taxonomy_term_ids( $taxonomy );
			$term_ids          = array_merge( $term_ids, $taxonomy_term_ids );
		}

		return $term_ids;
	}

	public static function get_context_id(): ?int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			null;
	}

	/**
	 * @return int[]
	 */
	protected static function get_taxonomy_term_ids( string $taxonomy ): array {
		if ( taxonomy_exists( $taxonomy ) ) {
			$query_args = array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'fields'     => 'ids',
			);

			$found_ids = get_terms( $query_args );
			$term_ids  = is_array( $found_ids ) ? $found_ids : array();

			return array_map( 'intval', $term_ids );
		}

		return array();
	}
}
