<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Instance;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Custom\Custom_Variable_Merger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Field_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System_Variable_Builder;
use Psr\Container\ContainerInterface;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Builds the template variables of a Layout instance: the system ones, the fields and the custom ones (each built by its own unit).
 */
class Variable_Builder {
	/**
	 * Item type => the template variable holding the items of a multiple-items Layout.
	 */
	const ITEMS_VARIABLES = array(
		Layout_Settings::ITEM_TYPE_POST    => 'posts',
		Layout_Settings::ITEM_TYPE_USER    => 'users',
		Layout_Settings::ITEM_TYPE_TERM    => 'terms',
		Layout_Settings::ITEM_TYPE_COMMENT => 'comments',
		Layout_Settings::ITEM_TYPE_MENU    => 'menus',
	);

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
		$is_multiple = $layout->get_view_data()->is_multiple();

		if ( $is_multiple ) {
			return $this->build_multiple(
				$layout,
				$classes,
				$custom_arguments,
				$container
			);
		}

		return $this->build_single(
			$layout,
			$classes,
			$custom_arguments,
			$container
		);
	}

	/**
	 * Same as build(), but with fake data: no source, no loaded values, the only item is 0, and no custom arguments.
	 *
	 * @return array<string,mixed>
	 */
	public function build_for_validation(
		Layout_Instance $layout,
		string $classes,
		?ContainerInterface $container
	): array {
		$is_multiple = $layout->get_view_data()->is_multiple();

		if ( $is_multiple ) {
			return $this->build_multiple_validation(
				$layout,
				$classes,
				$container
			);
		}

		return $this->build_single_validation(
			$layout,
			$classes,
			$container
		);
	}

	/**
	 * @param array<string,mixed> $custom_arguments
	 *
	 * @return array<string,mixed>
	 */
	protected function build_single(
		Layout_Instance $layout,
		string $classes,
		array $custom_arguments,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$item_source     = self::resolve_single_item_source( $layout );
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
	 * @param array<string,mixed> $custom_arguments
	 *
	 * @return array<string,mixed>
	 */
	protected function build_multiple(
		Layout_Instance $layout,
		string $classes,
		array $custom_arguments,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$load_fields     = fn( $item_id ): array => $this->load_item_fields( $layout, int( $item_id ) );

		$item_ids          = $layout->get_item_ids();
		$items_variables   = self::get_items_variables( $layout, $item_ids, $load_fields );
		$default_variables = System_Variable_Builder::get_system_variables(
			$layout_settings,
			$classes,
			'0',
			$items_variables
		);

		return $this->custom_variable_merger->merge(
			$layout_settings,
			$default_variables,
			'0',
			array(),
			$custom_arguments,
			$container
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function build_single_validation(
		Layout_Instance $layout,
		string $classes,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$item_source     = self::resolve_single_item_source( $layout );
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
	 * @return array<string,mixed>
	 */
	protected function build_multiple_validation(
		Layout_Instance $layout,
		string $classes,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$load_fields     = fn( $item_id ): array => $this->load_item_validation_fields( $layout, int( $item_id ) );

		$items_variables   = self::get_items_variables( $layout, array( 0 ), $load_fields );
		$default_variables = System_Variable_Builder::get_system_variables(
			$layout_settings,
			$classes,
			'0',
			$items_variables
		);

		return $this->custom_variable_merger->merge_for_validation(
			$layout_settings,
			$default_variables,
			'0',
			array(),
			$container
		);
	}

	/**
	 * In the Multiple format the fields are loaded per item, via the 'load_fields' closure.
	 *
	 * @param int[] $item_ids
	 * @param callable(mixed):array<string,mixed> $load_fields
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_items_variables( Layout_Instance $layout, array $item_ids, callable $load_fields ): array {
		$item_type = $layout->get_view_data()->item_type;
		$items_key = self::ITEMS_VARIABLES[ $item_type ] ?? '';

		return array(
			$items_key    => array(
				'ids' => $item_ids,
			),
			'load_fields' => $load_fields,
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function load_item_fields( Layout_Instance $layout, int $item_id ): array {
		$item_source       = $layout->get_source()->get_item_source( $item_id );
		$item_field_values = array();

		return $this->field_variable_builder->get_fields_variables( $layout, $item_source, $item_field_values );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function load_item_validation_fields( Layout_Instance $layout, int $item_id ): array {
		$item_source       = $layout->get_source()->get_item_source( $item_id );
		$item_field_values = array();

		return $this->field_variable_builder->get_validation_fields_variables( $layout, $item_source, $item_field_values );
	}

	/**
	 * The source of the first item (a single Layout displays one item).
	 */
	protected static function resolve_single_item_source( Layout_Instance $layout ): Item_Source {
		$source        = $layout->get_source();
		$first_item_id = $source->get_item_ids()[0] ?? 0;

		return $source->get_item_source( $first_item_id );
	}
}
