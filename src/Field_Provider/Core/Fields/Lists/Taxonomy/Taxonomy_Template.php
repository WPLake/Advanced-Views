<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term\Term_Source_Parser;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Template;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Taxonomy_Template extends List_Template {
	const LOOP_ITEM_NAME = Taxonomy_Field::LOOP_ITEM_NAME;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		if ( $field_settings->has_external_layout() ) {
			return true;
		}

		return parent::is_with_field_wrapper( $layout_settings, $field_settings, $field_meta );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_internal_item_layout( string $item_id, Template_Field_Meta $markup_field_data ): array {
		$field_context         = $markup_field_data->get_context();
		$field_meta            = $field_context->get_field_meta();
		$is_multiple           = $field_meta->is_multiple();
		$is_with_field_wrapper = $is_multiple || $markup_field_data->is_with_field_wrapper();

		$markup_field_data->set_is_with_field_wrapper( $is_with_field_wrapper );

		$link_template = $this->link_field->get_template_provider();

		return $link_template->compose_html( $item_id, $markup_field_data );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_external_item_layout( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		return static::compose_external_layout_shortcode( $field_id, $markup_field_data, Term_Source_Parser::TERMS_ARG );
	}
}
