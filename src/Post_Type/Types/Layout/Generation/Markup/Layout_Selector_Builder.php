<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Markup;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;

/**
 * Builds the CSS selectors of a Layout and its fields.
 */
final class Layout_Selector_Builder {
	public static function get_view_selector( Layout_Settings $layout_settings ): string {
		$is_bem_name_set = strlen( $layout_settings->bem_name ) > 0;

		if ( $is_bem_name_set ) {
			return sprintf( '.%s', esc_html( $layout_settings->bem_name ) );
		}

		$bem_name  = $layout_settings->get_bem_name();
		$markup_id = $layout_settings->get_markup_id();

		return sprintf(
			'.%s--id--%s',
			esc_html( $bem_name ),
			esc_html( $markup_id )
		);
	}

	public static function get_field_selector(
		Layout_Settings $layout_settings,
		Field_Settings $field,
		string $target,
		bool $is_inner_target = false
	): string {
		$bem_name = $layout_settings->get_bem_name();
		$selector = sprintf(
			'.%s__%s',
			esc_html( $bem_name ),
			esc_html( $field->id )
		);

		$is_unlabeled = 0 === strlen( $field->label );
		$is_unwrapped = ! $layout_settings->is_with_unnecessary_wrappers &&
			$is_unlabeled &&
			! $is_inner_target;
		// target can be empty, in case we need the field itself.
		$is_target_empty = 0 === strlen( $target );
		$is_field_itself = $is_unwrapped || $is_target_empty;

		return $is_field_itself ?
			$selector :
			self::get_target_selector(
				$layout_settings,
				$selector,
				$field,
				$target
			);
	}

	protected static function get_target_selector( Layout_Settings $layout_settings, string $selector, Field_Settings $field, string $target ): string {
		$bem_name = $layout_settings->get_bem_name();

		return $layout_settings->is_with_common_classes ?
			sprintf(
				'%s .%s__%s',
				esc_html( $selector ),
				esc_html( $bem_name ),
				$target
			) :
			sprintf(
				'%s .%s__%s-%s',
				esc_html( $selector ),
				esc_html( $bem_name ),
				$field->id,
				$target
			);
	}
}
