<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Instance;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Context\Field\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Context\Field\Field_Context_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Field_Value_Resolver;

use function Org\Wplake\Advanced_Views\Utils\is_blank_value;

/**
 * Builds the field variables of a Layout instance: the loaded (or fake, for the validation) values with the defaults applied.
 */
final class Field_Variable_Builder {
	private Field_Value_Resolver $field_value_resolver;
	private Field_Context_Loader $field_context_loader;

	public function __construct( Field_Value_Resolver $field_value_resolver, Field_Context_Loader $field_context_loader ) {
		$this->field_value_resolver = $field_value_resolver;
		$this->field_context_loader = $field_context_loader;
	}

	/**
	 * @param array<string,mixed> $field_values Filled with the loaded field values
	 *
	 * @return array<string,mixed>
	 */
	public function get_fields_variables( Layout_Instance $layout, Item_Source $item_source, array &$field_values ): array {
		$fields_variables = array();

		$items = $layout->get_view_data()->items;

		foreach ( $items as $item ) {
			$field_meta  = $item->field->get_field_meta();
			$field_value = $layout->get_field_reader()
				->read_field_value(
					$item->field,
					$field_meta,
					$item_source,
					$item
				);
			$field_value = self::apply_default_values( $field_value, $item, $field_meta );

			$field_values[ $item->field->id ] = $field_value;

			$field_arguments = $this->resolve_field_arguments(
				$layout,
				$item_source,
				$item,
				$field_meta,
				$field_value,
				false
			);
			$field_variables = self::compose_field_variables( $item, $field_arguments );

			$fields_variables = array_merge( $fields_variables, $field_variables );
		}

		return $fields_variables;
	}

	/**
	 * @param array<string,mixed> $field_values Filled with the field values
	 *
	 * @return array<string,mixed>
	 */
	public function get_validation_fields_variables( Layout_Instance $layout, Item_Source $item_source, array &$field_values ): array {
		$fields_variables = array();

		$items = $layout->get_view_data()->items;

		foreach ( $items as $item ) {
			$field_meta  = $item->field->get_field_meta();
			$field_value = self::apply_default_values( null, $item, $field_meta );

			$field_values[ $item->field->id ] = $field_value;

			$field_arguments = $this->resolve_field_arguments(
				$layout,
				$item_source,
				$item,
				$field_meta,
				$field_value,
				true
			);
			$field_variables = self::compose_field_variables( $item, $field_arguments );

			$fields_variables = array_merge( $fields_variables, $field_variables );
		}

		return $fields_variables;
	}

	/**
	 * @param mixed $field_value
	 *
	 * @return array<string,mixed>
	 */
	protected function resolve_field_arguments(
		Layout_Instance $layout,
		Item_Source $item_source,
		Item_Settings $item,
		Field_Meta $field_meta,
		$field_value,
		bool $is_for_validation
	): array {
		$field_context = $this->get_field_context( $layout, $item, $field_meta );

		if ( $field_context instanceof Field_Context ) {
			$field_reader = $layout->get_field_reader();

			return $this->field_value_resolver->resolve_value(
				$field_context,
				$field_reader,
				$item_source,
				$field_value,
				$is_for_validation
			);
		}

		return array();
	}

	protected function get_field_context( Layout_Instance $layout, Item_Settings $item, Field_Meta $field_meta ): ?Field_Context {
		$layout_settings = $layout->get_view_data();

		return $this->field_context_loader->load(
			$layout_settings,
			$item,
			$item->field,
			$field_meta
		);
	}

	/**
	 * @param array<string,mixed> $field_arguments
	 *
	 * @return array<string,mixed>
	 */
	protected static function compose_field_variables( Item_Settings $item, array $field_arguments ): array {
		$label_args = array(
			'label' => $item->field->get_label_translation(),
		);
		$field_id   = $item->field->get_template_field_id();

		return array(
			$field_id => array_merge( $field_arguments, $label_args ),
		);
	}

	/**
	 * @param mixed $field_value
	 *
	 * @return mixed
	 */
	protected static function apply_default_values( $field_value, Item_Settings $item, Field_Meta $field_meta ) {
		$is_native = $field_meta->is_native_type();

		$is_empty_value    = is_blank_value( $field_value );
		$is_plugin_default = $is_empty_value && $is_native;

		// 1. default value from our plugin. Note: custom field types don't support default values
		if ( $is_plugin_default ) {
			$field_value = $item->field->default_value;
		}

		$is_empty_value = is_blank_value( $field_value );
		$is_acf_default = $is_empty_value && $is_native;

		// 2. default value from ACF. Note: custom field types don't support default values
		if ( $is_acf_default ) {
			$field_value = $field_meta->get_default_value();
		}

		return $field_value;
	}
}
