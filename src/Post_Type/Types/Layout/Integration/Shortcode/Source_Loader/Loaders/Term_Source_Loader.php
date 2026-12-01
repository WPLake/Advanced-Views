<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use WP_Term;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'terms' argument; a single-term Layout falls back to the queried term.
 */
final class Term_Source_Loader extends Source_Loader_Base {
	public function load_single_source( array $attrs ): Layout_Source {
		$source = new Layout_Source();

		$source->term_ids = self::get_first_ids( $attrs, 'terms' );

		return $source;
	}

	public function validate_single_source( Layout_Source $source ): Layout_Source {
		$first_id = $source->term_ids[0] ?? null;

		// an invalid argument is not replaced with the queried term, only an absent one is.
		$valid_id = null !== $first_id ?
			$this->validate_id( $first_id ) :
			self::get_queried_term_id();

		return $this->load_item_source( $valid_id ?? 0 );
	}

	public function load_multi_source( array $attrs ): Layout_Source {
		$source = new Layout_Source();

		$source->term_ids = self::parse_ids( self::get_list( $attrs, 'terms' ) );

		return $source;
	}

	public function validate_multi_source( Layout_Source $source, Common_Arguments $common_arguments ): Layout_Source {
		$validated = new Layout_Source();

		$validated->term_ids = $this->validate_ids( $source->term_ids );

		return $validated;
	}

	public function load_item_source( int $item_id ): Layout_Source {
		$source = new Layout_Source();

		// todo meta-prefix must be decided by MetaAdapter
		$source->id       = 'term_' . $item_id;
		$source->term_ids = array( $item_id );

		return $source;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids( Layout_Source $source ): array {
		return $source->term_ids;
	}

	/**
	 * @param mixed $id
	 *
	 * @return int|null Null if the term doesn't exist
	 */
	protected function validate_id( $id ): ?int {
		$term_id = intOrNull( $id ) ?? 0;
		$term    = $term_id > 0 ?
			get_term( $term_id ) :
			null;

		return $term instanceof WP_Term ?
			$term_id :
			null;
	}

	protected static function get_queried_term_id(): int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}
}
