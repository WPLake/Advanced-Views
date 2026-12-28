<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Label;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Layout_Class_Generator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Item_Context;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Label_Builder {
	public static function compose_label( Item_Context $context ): Html_Tag {
		$layout_settings = $context->get_layout_settings();
		$field_settings  = $context->get_field_settings();
		$classes         = Layout_Class_Generator::generate_item_class(
			$layout_settings,
			'label',
			$field_settings
		);
		$attributes      = array( 'class' => $classes );

		$field_id      = $context->get_field_id();
		$token_factory = $context->get_token_factory();
		$label_value   = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::LABEL );

		return tag( 'p' )
			->attributes( $attributes )
			->content( $label_value );
	}
}
