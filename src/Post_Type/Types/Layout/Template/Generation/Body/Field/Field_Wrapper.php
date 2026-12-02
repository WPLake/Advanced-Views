<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Row\Context\Row_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy\Class_Generator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy\Inner_Row_Policy;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Adapters\Layout\Outers_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Field_Wrapper {
	/**
	 * @param Html_Node[] $nodes
	 *
	 * @return Html_Node[]
	 */
	public static function wrap_inners( Row_Context $context, array $nodes ): array {
		$patterns      = $context->get_pattern_container();
		$field_id      = $context->get_field_id();
		$row_type      = $context->get_row_type();
		$token_factory = $context->get_token_factory();

		$field_outers = $patterns->field_outers( $row_type, $token_factory, $field_id );

		return Outers_Builder::compose_outers(
			$field_outers,
			$nodes
		);
	}

	/**
	 * @param Html_Node[] $nodes
	 *
	 * @return Html_Node[]
	 */
	public static function wrap_field( Row_Context $context, array $nodes, bool $is_inside_row_wrapper ): array {
		$wrapper     = self::compose_wrapper( $context, $is_inside_row_wrapper );
		$wrapper_tag = $wrapper->content( ...$nodes );

		return array( $wrapper_tag );
	}

	protected static function compose_wrapper( Row_Context $context, bool $is_inside_row_wrapper ): Html_Tag {
		$tag   = Inner_Row_Policy::resolve_field_wrapper_tag( $context );
		$attrs = self::resolve_pattern_attributes( $context );
		unset( $attrs['class'] );

		$classes     = self::generate_class( $context, $is_inside_row_wrapper );
		$class_attrs = array( 'class' => $classes );
		$all_attrs   = array_merge( $class_attrs, $attrs );

		return tag( $tag )
			->attributes( $all_attrs );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected static function resolve_pattern_attributes( Row_Context $context ): array {
		$patterns = $context->get_pattern_container();
		$wrapper  = $patterns->field_wrapper(
			$context->get_row_type(),
			$context->get_token_factory(),
			$context->get_field_id()
		);

		return $wrapper instanceof Html_Tag ?
			$wrapper->get_attributes() :
			array();
	}

	protected static function generate_class( Row_Context $context, bool $is_inside_row_wrapper ): string {
		$pattern_attrs  = self::resolve_pattern_attributes( $context );
		$external_class = string( $pattern_attrs, 'class' );

		return Class_Generator::generate_field_class(
			$context->get_layout_settings(),
			$context->get_field_settings(),
			$context->get_row_suffix(),
			$is_inside_row_wrapper,
			$external_class
		);
	}
}
