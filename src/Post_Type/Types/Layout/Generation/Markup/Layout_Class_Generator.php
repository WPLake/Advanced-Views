<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Markup;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Item_Context;
use Org\Wplake\Advanced_Views\Template\Html\Composite_Attribute;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;
use function Org\Wplake\Advanced_Views\Template\Html\compose_attribute;

/**
 * The BEM classes of the Layout's markup: a generated class, and the common one with the plain suffix (when enabled).
 * Every method gives an empty class when the classes generation is off.
 */
final class Layout_Class_Generator {
	/**
	 * @param Variable_Token $variable The root variable, its 'classes', 'id' and 'object_id' (not for a multiple Layout) items are used.
	 */
	public static function generate_root_class( Layout_Settings $layout_settings, Variable_Token $variable ): Composite_Attribute {
		$parts = $layout_settings->is_classes_generation_enabled() ?
			self::resolve_root_parts( $layout_settings, $variable ) :
			array();

		return compose_attribute( $parts );
	}

	/**
	 * A class of a field's part (e.g. 'list', 'item', 'label'): the field's one, and the common one with the plain suffix.
	 */
	public static function generate_item_class( Layout_Settings $layout_settings, string $suffix, Field_Settings $field_settings ): string {
		$classes = array();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			$classes = self::compose_item_classes( $layout_settings, $suffix, $field_settings );
		}

		return join( ' ', $classes );
	}

	/**
	 * The plain field class, without the generation and the common class checks.
	 */
	public static function generate_field_class( Layout_Settings $layout_settings, Field_Settings $field_settings, string $row_suffix ): string {
		$bem_name = $layout_settings->get_bem_name();

		return sprintf(
			'%s__%s%s',
			$bem_name,
			$field_settings->id,
			$row_suffix
		);
	}

	/**
	 * @param string $pattern_class The class of the pattern's row wrapper, goes after the generated ones
	 */
	public static function generate_row_class( Item_Context $context, string $pattern_class ): string {
		$layout_settings = $context->get_layout_settings();
		$classes         = array();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			$classes = self::compose_row_classes( $context );
		}

		return self::merge_classes( $classes, $pattern_class );
	}

	/**
	 * @param string $pattern_class The class of the pattern's field wrapper, goes after the generated ones
	 */
	public static function generate_field_wrapper_class( Item_Context $context, bool $is_inside_row_wrapper, string $pattern_class ): string {
		$layout_settings = $context->get_layout_settings();
		$classes         = array();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			$classes = self::compose_field_wrapper_classes( $context, $is_inside_row_wrapper );
		}

		return self::merge_classes( $classes, $pattern_class );
	}

	public static function generate_loop_item_class( Layout_Settings $layout_settings ): string {
		return $layout_settings->is_classes_generation_enabled() ?
			sprintf( '%s__item', $layout_settings->get_bem_name() ) :
			'';
	}

	/**
	 * @return string[]
	 */
	protected static function compose_item_classes( Layout_Settings $layout_settings, string $suffix, Field_Settings $field_settings ): array {
		$bem_name = $layout_settings->get_bem_name();
		$classes  = array(
			sprintf(
				'%s__%s-%s',
				$bem_name,
				$field_settings->id,
				$suffix
			),
		);

		if ( $layout_settings->is_with_common_classes ) {
			$classes[] = sprintf( '%s__%s', $bem_name, $suffix );
		}

		return $classes;
	}

	/**
	 * @return string[]
	 */
	protected static function compose_row_classes( Item_Context $context ): array {
		$layout_settings = $context->get_layout_settings();
		$field_settings  = $context->get_field_settings();
		$row_suffix      = $context->get_row_suffix();
		$field_class     = self::generate_field_class(
			$layout_settings,
			$field_settings,
			$row_suffix
		);
		$classes         = array( $field_class );

		if ( $layout_settings->is_with_common_classes ) {
			$bem_name  = $layout_settings->get_bem_name();
			$row_type  = $context->get_row_type();
			$classes[] = sprintf( '%s__%s', $bem_name, $row_type );
		}

		return $classes;
	}

	/**
	 * @return string[]
	 */
	protected static function compose_field_wrapper_classes( Item_Context $context, bool $is_inside_row_wrapper ): array {
		$layout_settings = $context->get_layout_settings();
		$bem_name        = $layout_settings->get_bem_name();
		$field_settings  = $context->get_field_settings();
		$row_suffix      = $context->get_row_suffix();
		$field_class     = $is_inside_row_wrapper ?
			sprintf( '%s__%s-field', $bem_name, $field_settings->id ) :
			self::generate_field_class(
				$layout_settings,
				$field_settings,
				$row_suffix
			);
		$classes         = array( $field_class );

		if ( $layout_settings->is_with_common_classes ) {
			$classes[] = sprintf( '%s__field', $bem_name );
		}

		return $classes;
	}

	/**
	 * @return array<int,string|Variable_Token>
	 */
	protected static function resolve_root_parts( Layout_Settings $layout_settings, Variable_Token $variable ): array {
		$bem_name     = $layout_settings->get_bem_name();
		$classes_item = $variable
			->clone()
			->add_item_path( 'classes' );
		$parts        = array(
			$classes_item,
			$bem_name,
		);

		// not necessary if the bemName is defined.
		$is_id_required = ! $layout_settings->has_unique_bem_name();

		if ( $is_id_required ) {
			$id_item = $variable
				->clone()
				->add_item_path( 'id' );
			$parts[] = sprintf( ' %s--id--', $bem_name );
			$parts[] = $id_item;
		}

		// a multiple Layout has no single object, so no object id.
		if ( ! $layout_settings->is_multiple() ) {
			$object_id_item = $variable
				->clone()
				->add_item_path( 'object_id' );
			$parts[]        = sprintf( ' %s--object-id--', $bem_name );
			$parts[]        = $object_id_item;
		}

		return $parts;
	}

	/**
	 * @param string[] $generated_classes
	 */
	protected static function merge_classes( array $generated_classes, string $pattern_class ): string {
		$classes = array_filter(
			array( ...$generated_classes, $pattern_class ),
			static fn( string $class_name ): bool => '' !== $class_name
		);

		return join( ' ', $classes );
	}
}
