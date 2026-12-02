<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Instance;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Native\Field_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Native\System_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Custom\Custom_Variable_Merger;
use Psr\Container\ContainerInterface;

/**
 * Builds the template variables of a Layout that displays a single item.
 */
final class Single_Variable_Builder {
	private Field_Variable_Builder $field_variable_builder;
	private Custom_Variable_Merger $custom_variable_merger;

	public function __construct(
		Field_Variable_Builder $field_variable_builder,
		Custom_Variable_Merger $custom_variable_merger
	) {
		$this->field_variable_builder = $field_variable_builder;
		$this->custom_variable_merger = $custom_variable_merger;
	}

	/**
	 * @param array<string,mixed> $custom_arguments
	 *
	 * @return array<string,mixed>
	 */
	public function build(
		Layout_Instance $layout,
		string $classes,
		array $custom_arguments,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$item_source     = $this->resolve_item_source( $layout );
		$object_id       = $item_source->get_meta_id();
		$field_values    = array();

		$fields_variables  = $this->field_variable_builder->get_fields_variables( $layout, $item_source, $field_values );
		$system_variables  = System_Variable_Builder::get_system_variables(
			$layout_settings,
			$classes,
			$object_id,
			array()
		);
		$default_variables = array_merge( $system_variables, $fields_variables );

		return $this->custom_variable_merger->merge(
			$layout_settings,
			$default_variables,
			$object_id,
			$field_values,
			$custom_arguments,
			$container
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	public function build_for_validation(
		Layout_Instance $layout,
		string $classes,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$item_source     = $this->resolve_item_source( $layout );
		$field_values    = array();

		$fields_variables  = $this->field_variable_builder->get_validation_fields_variables( $layout, $item_source, $field_values );
		$system_variables  = System_Variable_Builder::get_system_variables(
			$layout_settings,
			$classes,
			'0',
			array()
		);
		$default_variables = array_merge( $system_variables, $fields_variables );

		return $this->custom_variable_merger->merge_for_validation(
			$layout_settings,
			$default_variables,
			'0',
			$field_values,
			$container
		);
	}

	/**
	 * The source of the first item (a single Layout displays one item).
	 */
	protected function resolve_item_source( Layout_Instance $layout ): Item_Source {
		$source        = $layout->get_source();
		$item_ids      = $source->get_item_ids();
		$first_item_id = $item_ids[0] ?? 0;

		return $source->get_item_source( $first_item_id );
	}
}
