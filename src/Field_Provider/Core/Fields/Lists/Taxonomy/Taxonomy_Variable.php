<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Term;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Variable;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

class Taxonomy_Variable extends List_Variable {
	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$layout_id = $field_value
			->get_context()
			->get_field_settings()
			->get_short_unique_acf_view_id();

		$parent_variables = parent::get_template_variables( $field_value );

		return array_merge(
			$parent_variables,
			array(
				Markup_Field::VIEW_ID   => $layout_id,
				Markup_Field::LAYOUT_ID => $layout_id,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$layout_id = $field_value
			->get_context()
			->get_field_settings()
			->get_short_unique_acf_view_id();

		$parent_variables = parent::get_validation_template_variables( $field_value );

		return array_merge(
			$parent_variables,
			array(
				Markup_Field::VIEW_ID   => $layout_id,
				Markup_Field::LAYOUT_ID => $layout_id,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$term_id        = $field_value->get_value();
		$parent_id      = self::get_parent_term_id( $term_id );
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE       => $term_id,
				Taxonomy_Field::PARENT_ID => $parent_id,
			);
		}

		$value     = int( $term_id );
		$term_info = self::get_term_info( $value );

		$field_value->set_value( $term_info );

		$link_variables = $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );

		return array_merge(
			$link_variables,
			array(
				Taxonomy_Field::PARENT_ID => $parent_id,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE     => 0,
				Taxonomy_Field::PARENT_ID => 0,
			);
		}

		$link_variables = $this->link_field
			->get_variable_provider()
			->get_validation_template_variables( $field_value );

		return array_merge(
			$link_variables,
			array(
				Taxonomy_Field::PARENT_ID => 0,
			)
		);
	}

	/**
	 * @return array{url: string, title: string}
	 */
	protected static function get_term_info( int $id ): array {
		$term = get_term( $id );

		if ( $term instanceof WP_Term ) {
			return self::compose_term_info( $term );
		}

		return array(
			Link_Field::URL   => '',
			Link_Field::TITLE => '',
		);
	}

	/**
	 * @return array{url: string, title: string}
	 */
	protected static function compose_term_info( WP_Term $term ): array {
		$term_link = get_term_link( $term );

		return array(
			Link_Field::URL   => is_string( $term_link ) ? $term_link : '',
			// decode to avoid double encoding in Twig.
			Link_Field::TITLE => html_entity_decode( $term->name, ENT_QUOTES ),
		);
	}

	/**
	 * @param mixed $term_id
	 */
	protected static function get_parent_term_id( $term_id ): int {
		$term = is_numeric( $term_id ) ?
			get_term( (int) $term_id ) :
			null;

		return $term instanceof WP_Term ?
			$term->parent :
			0;
	}
}
