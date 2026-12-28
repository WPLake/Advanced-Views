<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Layout_Class_Generator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
trait Markup_Field_Base {

	public function is_empty_value_supported_in_markup(): bool {
		return false;
	}

	public function get_custom_field_wrapper_tag(): string {
		return '';
	}

	/**
	 * @return string[]
	 */
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- overridden in child classes.
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		return array();
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- overridden in child classes.
	public function describe_template_variables( Field_Context $field_context ): array {
		return array();
	}

	public function is_sub_fields_supported(): bool {
		return false;
	}

	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- overridden in child classes.
	public function get_front_assets( Field_Settings $field_settings ): array {
		return array();
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item_markup( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		if ( $markup_field_data->get_context()->get_field_settings()->has_external_layout() ) {
			return $this->compose_external_item_layout( $field_id, $item_id, $markup_field_data );
		}

		return $this->compose_internal_item_layout( $item_id, $markup_field_data );
	}

	/**
	 * @return Html_Node[]
	 */
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- overridden in child classes.
	protected function compose_external_item_layout( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		return array();
	}

	/**
	 * @return Html_Node[]
	 */
	// phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- overridden in child classes.
	protected function compose_internal_item_layout( string $item_id, Template_Field_Meta $markup_field_data ): array {
		return array();
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$item_outers = $markup_field_data->get_item_outers( $item_id );
		$item_nodes  = $this->compose_item_markup( $field_id, $item_id, $markup_field_data );

		return Template_Field_Meta::wrap_with_item_outers( $item_outers, $item_nodes );
	}

	protected function get_field_class( string $suffix, Template_Field_Meta $markup_field_data ): string {
		$layout_settings = $markup_field_data->get_context()->get_layout_settings();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			return $this->compose_field_class( $suffix, $markup_field_data );
		}

		return '';
	}

	protected function compose_field_class( string $suffix, Template_Field_Meta $markup_field_data ): string {
		$field_context   = $markup_field_data->get_context();
		$layout_settings = $field_context->get_layout_settings();
		$field_settings  = $field_context->get_field_settings();

		$bem_name              = $layout_settings->get_bem_name();
		$is_with_row_wrapper   = $markup_field_data->is_with_row_wrapper();
		$is_with_field_wrapper = $markup_field_data->is_with_field_wrapper();

		$classes      = array();
		$is_first_tag = ! $is_with_row_wrapper && ! $is_with_field_wrapper;

		if ( $is_first_tag ) {
			$classes[] = sprintf( '%s__%s', $bem_name, $field_settings->id );

			if ( ! $layout_settings->is_with_common_classes ) {
				return implode( ' ', $classes );
			}
		}

		$classes[] = $this->get_item_class(
			$suffix,
			$layout_settings,
			$field_settings
		);

		if ( ! $is_with_field_wrapper && $layout_settings->is_with_common_classes ) {
			$classes[] = sprintf( '%s__field', $bem_name );
		}

		return implode( ' ', $classes );
	}

	// method is kept for backward compatibility, use the View->getItemClass() instead.
	protected function get_item_class( string $suffix, Layout_Settings $layout_settings, Field_Settings $field_settings ): string {
		return Layout_Class_Generator::generate_item_class(
			$layout_settings,
			$suffix,
			$field_settings
		);
	}
}
