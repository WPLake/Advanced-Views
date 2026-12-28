<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
interface Markup_Field {
	const VALUE     = 'value';
	const VIEW_ID   = 'view_id';
	const LAYOUT_ID = 'layout_id';
	const LABEL     = 'label';

	/**
	 * @return Html_Node[]
	 */
	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array;

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array;

	/**
	 * @return array<string,Variable_Description> Descriptions of the template variables
	 */
	public function describe_template_variables( Field_Context $field_context ): array;

	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array;

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool;

	public function get_custom_field_wrapper_tag(): string;

	public function is_empty_value_supported_in_markup(): bool;

	public function is_sub_fields_supported(): bool;

	/**
	 * @return string[]
	 */
	public function get_front_assets( Field_Settings $field_settings ): array;
}
