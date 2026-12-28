<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Taxonomy_Terms;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Variable;

final class Taxonomy_Terms_Variable extends Taxonomy_Variable {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$value    = $field_value->get_value();
		$post     = self::get_post( $value );
		$taxonomy = $field_settings->taxonomy;

		$term_ids = $post instanceof WP_Post ?
			self::get_post_term_ids( $post, $taxonomy ) :
			array();

		$field_value->set_value( $term_ids );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @return int[]
	 */
	protected static function get_post_term_ids( WP_Post $post, string $taxonomy ): array {
		$post_terms = get_the_terms( $post, $taxonomy );

		if ( is_array( $post_terms ) ) {
			return array_column( $post_terms, 'term_id' );
		}

		return array();
	}
}
