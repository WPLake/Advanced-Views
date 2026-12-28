<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Item_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Row\Row_Composer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Field_Builder {
	/**
	 * The field's own markup (or the custom one) inside the pattern outers and the field wrapper.
	 *
	 * @param Html_Node[]|null $custom_nodes
	 *
	 * @return Html_Node[]
	 */
	public function compose_field( Item_Context $context, Row_Composer $row_builder, ?array $custom_nodes = null ): array {
		$field_context = $context->with_row_type( 'field' );
		$field_nodes   = $custom_nodes ?? $this->compose_content( $field_context, $row_builder );

		$inner_nodes = Field_Wrapper::wrap_inners( $context, $field_nodes );

		if ( Field_Policy::has_field_wrapper( $context ) ) {
			$is_inside_row_wrapper = $context->has_row_wrapper();

			return Field_Wrapper::wrap_field(
				$context,
				$inner_nodes,
				$is_inside_row_wrapper
			);
		}

		return $inner_nodes;
	}

	/**
	 * @param Item_Context $context Must have the 'field' row type
	 *
	 * @return Html_Node[]
	 */
	public function compose_content( Item_Context $context, Row_Composer $row_builder ): array {
		$field_meta   = $context->get_field_meta();
		$is_existing  = $field_meta->is_field_exist();
		$markup_field = $context->get_markup_field();

		if ( $is_existing && $markup_field instanceof Markup_Field ) {
			$field_id          = $context->get_field_id();
			$markup_field_data = self::create_field_meta( $context, $markup_field, $row_builder );

			return $markup_field->get_template_provider()->compose_html( $field_id, $markup_field_data );
		}

		return array();
	}

	protected static function create_field_meta( Item_Context $context, Markup_Field $markup_field, Row_Composer $row_builder ): Template_Field_Meta {
		$layout_settings = $context->get_layout_settings();
		$item_settings   = $context->get_item_settings();
		$field_settings  = $context->get_field_settings();
		$field_meta      = $context->get_field_meta();
		$token_factory   = $context->get_token_factory();
		$patterns        = $context->get_pattern_container();

		$field_data_context = new Field_Context(
			$layout_settings,
			$item_settings,
			$field_settings,
			$field_meta,
			$markup_field
		);

		$markup_field_data = new Template_Field_Meta(
			$field_data_context,
			$row_builder,
			$token_factory
		);

		$field_assets      = $patterns->get_libraries();
		$has_field_wrapper = Field_Policy::has_field_wrapper( $context );
		$has_row_wrapper   = $context->is_row_wrapper_required();

		$markup_field_data->set_field_assets( $field_assets );
		$markup_field_data->set_is_with_field_wrapper( $has_field_wrapper );
		$markup_field_data->set_is_with_row_wrapper( $has_row_wrapper );

		return $markup_field_data;
	}
}
