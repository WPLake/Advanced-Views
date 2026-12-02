<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;

/**
 * The BEM class names of the generated elements. An empty string means no class.
 *
 * The class of a library pattern (the external one, e.g. 'splide') is kept even if the generation is off, as JS requires it.
 */
final class Class_Generator {
	public static function generate_item_class( Layout_Settings $layout_settings ): string {
		if ( $layout_settings->is_classes_generation_enabled() ) {
			return sprintf( '%s__item', $layout_settings->get_bem_name() );
		}

		return '';
	}

	public static function generate_row_class(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		string $row_type,
		string $row_suffix,
		string $external_class
	): string {
		$classes = array();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			$bem_name = $layout_settings->get_bem_name();
			$classes  = array( self::generate_field_name( $layout_settings, $field_settings, $row_suffix ) );

			if ( $layout_settings->is_with_common_classes ) {
				$classes[] = sprintf( '%s__%s', $bem_name, $row_type );
			}
		}

		return self::join_classes( array( ...$classes, $external_class ) );
	}

	public static function generate_field_class(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		string $row_suffix,
		bool $is_inside_row_wrapper,
		string $external_class
	): string {
		$classes = array();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			$bem_name = $layout_settings->get_bem_name();
			$classes  = array(
				$is_inside_row_wrapper ?
					sprintf( '%s__%s-field', $bem_name, $field_settings->id ) :
					self::generate_field_name( $layout_settings, $field_settings, $row_suffix ),
			);

			if ( $layout_settings->is_with_common_classes ) {
				$classes[] = sprintf( '%s__field', $bem_name );
			}
		}

		return self::join_classes( array( ...$classes, $external_class ) );
	}

	public static function generate_label_class( Layout_Settings $layout_settings, Field_Settings $field_settings ): string {
		return self::generate_suffixed_class( $layout_settings, $field_settings, 'label' );
	}

	/**
	 * A class of a field's part (e.g. 'list', 'item', 'label'): the field's one, and the common one with the plain suffix.
	 */
	public static function generate_suffixed_class( Layout_Settings $layout_settings, Field_Settings $field_settings, string $suffix ): string {
		$classes = array();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			$bem_name = $layout_settings->get_bem_name();
			$classes  = array( sprintf( '%s__%s-%s', $bem_name, $field_settings->id, $suffix ) );

			if ( $layout_settings->is_with_common_classes ) {
				$classes[] = sprintf( '%s__%s', $bem_name, $suffix );
			}
		}

		return self::join_classes( $classes );
	}

	protected static function generate_field_name( Layout_Settings $layout_settings, Field_Settings $field_settings, string $row_suffix ): string {
		return sprintf(
			'%s__%s%s',
			$layout_settings->get_bem_name(),
			$field_settings->id,
			$row_suffix
		);
	}

	/**
	 * @param string[] $classes
	 */
	protected static function join_classes( array $classes ): string {
		$filled_classes = array_filter(
			$classes,
			static fn( string $class_name ): bool => strlen( $class_name ) > 0
		);

		return join( ' ', $filled_classes );
	}
}
