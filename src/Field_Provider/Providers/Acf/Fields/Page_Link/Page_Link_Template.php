<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Page_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Template;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Page_Link_Template extends List_Template {
	const LOOP_ITEM_NAME = Page_Link_Field::LOOP_ITEM_NAME;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item_markup( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$field_context         = $markup_field_data->get_context();
		$field_meta            = $field_context->get_field_meta();
		$is_multiple           = $field_meta->is_multiple();
		$is_with_field_wrapper = $is_multiple || $markup_field_data->is_with_field_wrapper();

		$markup_field_data->set_is_with_field_wrapper( $is_with_field_wrapper );


		$link_template = $this->link_field->get_template_provider();

		return $link_template->compose_html( $item_id, $markup_field_data );
	}
}
