<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Taxonomy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Term;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Variable;

final class Mb_Taxonomy_Variable extends Taxonomy_Variable {
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_meta = $field_value
			->get_context()
			->get_field_meta();
		$value      = $field_value->get_value();

		$term_ids = $field_meta->is_multiple() ?
			self::get_term_ids( $value ) :
			self::get_term_id( $value );

		$field_value->set_value( $term_ids );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @param mixed $terms
	 *
	 * @return int[]
	 */
	protected static function get_term_ids( $terms ): array {
		return is_array( $terms ) ?
			array_map(
				fn( $term ) => self::get_term_id( $term ),
				$terms
			) :
			array();
	}

	/**
	 * @param mixed $term
	 */
	protected static function get_term_id( $term ): int {
		return $term instanceof WP_Term ?
			$term->term_id :
			0;
	}
}
