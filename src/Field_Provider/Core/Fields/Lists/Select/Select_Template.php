<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Template;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Select_Template extends List_Template {
	const LOOP_ITEM_NAME = 'choice_item';

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item_markup( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$field_context = $markup_field_data->get_context();

		$field_meta  = $field_context->get_field_meta();
		$is_multiple = $field_meta->is_multiple();

		$twig_name = $is_multiple ?
			static::LOOP_ITEM_NAME :
			$field_id;

		$is_with_field_wrapper = $is_multiple || $markup_field_data->is_with_field_wrapper();

		$markup_field_data->set_is_with_field_wrapper( $is_with_field_wrapper );

		$token_factory  = $markup_field_data->get_token_factory();
		$field_class    = $this->get_field_class( 'choice', $markup_field_data );
		$div_attributes = array( 'class' => $field_class );

		$title_var = $token_factory
			->variable( $twig_name )
			->add_item_path( Select_Field::TITLE );

		$tags = tag( 'div' )
			->attributes( $div_attributes )
			->content( $title_var );

		return array( $tags );
	}
}
