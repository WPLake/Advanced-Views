<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Item_Context;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;

final class Field_Policy {
	public static function has_field_wrapper( Item_Context $context ): bool {
		$field_meta   = $context->get_field_meta();
		$markup_field = $context->get_markup_field();

		$is_existing        = $field_meta->is_field_exist();
		$is_markup_existing = $is_existing && $markup_field instanceof Markup_Field;

		if ( $is_markup_existing ) {
			$field_settings  = $context->get_field_settings();
			$layout_settings = $context->get_layout_settings();

			$pattern_tag    = self::resolve_pattern_field_wrapper_tag( $context );
			$is_pattern_tag = strlen( $pattern_tag ) > 0;

			$template_provider = $markup_field->get_template_provider();

			$custom_tag    = $template_provider->get_custom_field_wrapper_tag();
			$is_custom_tag = strlen( $custom_tag ) > 0;

			$is_with_wrapper = $template_provider->is_with_field_wrapper(
				$layout_settings,
				$field_settings,
				$field_meta
			);

			return $is_pattern_tag || $is_custom_tag || $is_with_wrapper;
		}

		return false;
	}

	public static function resolve_field_wrapper_tag( Item_Context $context ): string {
		$pattern_tag    = self::resolve_pattern_field_wrapper_tag( $context );
		$is_pattern_tag = strlen( $pattern_tag ) > 0;

		if ( $is_pattern_tag ) {
			return $pattern_tag;
		}

		$markup_field  = $context->get_markup_field();
		$custom_tag    = $markup_field instanceof Markup_Field ?
			$markup_field->get_template_provider()->get_custom_field_wrapper_tag() :
			'';
		$is_custom_tag = strlen( $custom_tag ) > 0;

		return $is_custom_tag ?
			$custom_tag :
			'div';
	}

	protected static function resolve_pattern_field_wrapper_tag( Item_Context $context ): string {
		$patterns = $context->get_pattern_container();
		$wrapper  = $patterns->field_wrapper(
			$context->get_row_type(),
			$context->get_token_factory(),
			$context->get_field_id()
		);

		return $wrapper instanceof Html_Tag ?
			$wrapper->get_name() :
			'';
	}
}
