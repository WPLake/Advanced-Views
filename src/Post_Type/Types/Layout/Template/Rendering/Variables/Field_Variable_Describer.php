<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

/**
 * Describes the field variables of a Layout, mirroring the Field_Variable_Builder.
 */
final class Field_Variable_Describer {
	private Field_Context_Loader $field_context_loader;

	public function __construct( Field_Context_Loader $field_context_loader ) {
		$this->field_context_loader = $field_context_loader;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_fields_variables( Layout_Settings $layout_settings ): array {
		$fields_variables = array();

		foreach ( $layout_settings->items as $item ) {
			$field_id = $item->field->get_template_field_id();

			$fields_variables[ $field_id ] = $this->describe_field_variable( $layout_settings, $item );
		}

		return $fields_variables;
	}

	protected function describe_field_variable( Layout_Settings $layout_settings, Item_Settings $item ): Variable_Description {
		$field_meta    = $item->field->get_field_meta();
		$field_context = $this->field_context_loader->load(
			$layout_settings,
			$item,
			$item->field,
			$field_meta
		);
		$field_keys        = array();
		$field_description = '';

		if ( $field_context instanceof Field_Context ) {
			$markup_field      = $field_context->get_markup_field();
			$field_description = $markup_field->get_field_description();
			$field_keys        = $markup_field->get_context_provider()
				->describe_template_variables( $field_context );
		}

		$label_keys = $item->field->has_label() ?
			array(
				Markup_Field::LABEL => Variable_Description::string()
					->description( 'Field label.' ),
			) :
			array();

		return Variable_Description::object()
			->description( $field_description )
			->nested( array_merge( $label_keys, $field_keys ) );
	}
}
