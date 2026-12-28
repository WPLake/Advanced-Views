<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Multi;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Instance;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\Field_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\System\System_Variable_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Variables\Custom\Custom_Variable_Merger;
use Psr\Container\ContainerInterface;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Builds the template variables of a Layout that displays multiple items.
 */
final class Multi_Variable_Builder {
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
		$load_item       = function ( $item_id ) use ( $layout ): array {
			$id = int( $item_id );

			return $this->load_item_fields( $layout, $id );
		};

		$item_ids          = $layout->get_item_ids();
		$items_variables   = self::get_items_variables(
			$layout,
			$item_ids,
			$load_item
		);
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
	public function build_for_validation(
		Layout_Instance $layout,
		string $classes,
		?ContainerInterface $container
	): array {
		$layout_settings = $layout->get_view_data();
		$load_item       = function ( $item_id ) use ( $layout ): array {
			$id = int( $item_id );

			return $this->load_item_validation_fields( $layout, $id );
		};

		$items_variables   = self::get_items_variables(
			$layout,
			array( 0 ),
			$load_item
		);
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
	 * @return array<string,mixed>
	 */
	protected function load_item_fields( Layout_Instance $layout, int $item_id ): array {
		$item_source       = $layout->get_source()
			->get_item_source( $item_id );
		$item_field_values = array();

		return $this->field_variable_builder->get_fields_variables(
			$layout,
			$item_source,
			$item_field_values
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function load_item_validation_fields( Layout_Instance $layout, int $item_id ): array {
		$item_source       = $layout->get_source()
			->get_item_source( $item_id );
		$item_field_values = array();

		return $this->field_variable_builder->get_validation_fields_variables(
			$layout,
			$item_source,
			$item_field_values
		);
	}

	/**
	 * The fields are loaded per item, via the 'load_item' closure.
	 *
	 * @param int[] $item_ids
	 * @param callable(mixed):array<string,mixed> $load_item
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_items_variables( Layout_Instance $layout, array $item_ids, callable $load_item ): array {
		$layout_settings = $layout->get_view_data();
		$items_key       = $layout_settings->get_items_variable();

		return array(
			$items_key    => array(
				'ids' => $item_ids,
			),
			'load_item' => $load_item,
		);
	}
}
