<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Variables;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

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
		$description = $this->describe_field_value( $layout_settings, $item );
		$variables   = self::get_nested_variables( $description, $item->field );
		$vendor_name = $item->field
			->get_field_meta()
			->get_vendor_name();

		return $description
			->provider( $vendor_name )
			->nested( $variables );
	}

	protected function describe_field_value( Layout_Settings $layout_settings, Item_Settings $item ): Variable_Description {
		$field_meta    = $item->field->get_field_meta();
		$field_context = $this->field_context_loader->load(
			$layout_settings,
			$item,
			$item->field,
			$field_meta
		);

		if ( $field_context instanceof Field_Context ) {
			return $field_context
				->get_markup_field()
				->get_context_provider()
				->describe_template_variable( $field_context );
		}

		return Variable_Description::object();
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_label_variables( Field_Settings $field_settings ): array {
		if ( $field_settings->has_label() ) {
			return array(
				Markup_Field::LABEL => Variable_Description::string()
					->description( __( 'Field label.', 'acf-views' ) ),
			);
		}

		return array();
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables( Variable_Description $description, Field_Settings $field_settings ): array {
		$label_variables = self::get_label_variables( $field_settings );
		$value_variables = $description->nested ?? array();

		return array_merge( $label_variables, $value_variables );
	}
}
