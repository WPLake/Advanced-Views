<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Definition_Composer;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;

final class Field_Value_Resolver {
	private Variable_Definition_Composer $definition_composer;

	public function __construct( Variable_Definition_Composer $definition_composer ) {
		$this->definition_composer = $definition_composer;
	}

	/**
	 * @param mixed $value
	 * @param mixed $formatted_value In repeater, formatted value must be passed directly
	 *
	 * @return mixed[]
	 */
	public function resolve_value(
		Field_Context $field_context,
		Item_Field_Reader $field_reader,
		Item_Source $source,
		$value,
		bool $is_for_validation = false,
		$formatted_value = null
	): array {
		if ( $is_for_validation ) {
			$field_data = $this->compose_validation_variables( $field_context );
		} else {
			$field_value = new Raw_Field_Value(
				$field_context,
				$field_reader,
				$source,
				$this
			);

			$field_value->set_value( $value );

			if ( null !== $formatted_value ) {
				$field_value->set_formatted_value( $formatted_value );
			}

			$field_data = $field_context->get_markup_field()
				->get_variable_provider()
				->get_template_variables( $field_value );
		}

		$layout_settings = $field_context->get_layout_settings();
		$short_unique_id = $layout_settings->get_unique_id( true );
		$field_meta      = $field_context->get_field_meta();

		return self::apply_field_data_filter(
			$field_data,
			$field_meta,
			$short_unique_id
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function compose_validation_variables( Field_Context $field_context ): array {
		$description = $field_context->get_markup_field()
			->get_context_provider()
			->describe_template_variable( $field_context );

		return $this->definition_composer->compose_variables( $description );
	}

	/**
	 * @param array<string,mixed> $field_data
	 *
	 * @return array<string|int,mixed>
	 */
	protected static function apply_field_data_filter(
		array $field_data,
		Field_Meta $field_meta,
		string $short_unique_view_id
	): array {
		$field_type = $field_meta->get_type();
		$field_name = $field_meta->get_name();

		$field_data = Plugin::apply_filters(
			array(
				'advanced_views/layout/field_data',
				'acf_views/view/field_data',
			),
			$field_data,
			$field_meta,
			$short_unique_view_id
		);

		if ( $field_meta->is_native_type() ) {
			$type_hooks = array(
				sprintf( 'advanced_views/layout/field_data/type=%s', $field_type ),
				sprintf( 'acf_views/view/field_data/type=%s', $field_type ),
			);
			$field_data = Plugin::apply_filters(
				$type_hooks,
				$field_data,
				$field_meta,
				$short_unique_view_id
			);
		}

		$name_hooks = array(
			sprintf( 'advanced_views/layout/field_data/name=%s', $field_name ),
			sprintf( 'acf_views/view/field_data/name=%s', $field_name ),
		);
		$field_data = Plugin::apply_filters(
			$name_hooks,
			$field_data,
			$field_meta,
			$short_unique_view_id
		);

		$id_hooks = array(
			sprintf( 'advanced_views/layout/field_data/layout_id=%s', $short_unique_view_id ),
			sprintf( 'acf_views/view/field_data/view_id=%s', $short_unique_view_id ),
		);
		$field_data = Plugin::apply_filters(
			$id_hooks,
			$field_data,
			$field_meta,
			$short_unique_view_id
		);

		return arr( $field_data );
	}
}
