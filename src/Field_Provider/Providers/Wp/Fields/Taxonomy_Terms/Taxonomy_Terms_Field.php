<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Taxonomy_Terms;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Custom_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Taxonomy_Terms_Field extends Taxonomy_Field {
	use Custom_Field;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$taxonomy = $field_value->get_context()->get_field_settings()->taxonomy;
		$post     = self::get_post( $field_value->get_value() );

		$term_ids = $post instanceof WP_Post ?
			self::get_post_term_ids( $post, $taxonomy ) :
			array();

		$field_value->set_value( $term_ids );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		$parent_fields = parent::get_conditional_fields( $field_meta );

		return array_merge( $parent_fields, array( Field_Settings::FIELD_TAXONOMY ) );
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
