<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Row;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Layout_Class_Generator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Item_Context;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Row_Wrapper {
	/**
	 * @param Html_Node[] $nodes
	 *
	 * @return Html_Node[]
	 */
	public static function wrap_row( Item_Context $context, array $nodes ): array {
		$wrapper = self::compose_wrapper( $context );

		return array( $wrapper->content( ...$nodes ) );
	}

	protected static function compose_wrapper( Item_Context $context ): Html_Tag {
		$pattern_wrapper = $context->get_pattern_row_wrapper();
		$pattern_class   = self::resolve_pattern_class( $pattern_wrapper );
		$classes         = Layout_Class_Generator::generate_row_class( $context, $pattern_class );
		$attributes      = array( 'class' => $classes );

		$tag = $pattern_wrapper instanceof Html_Tag ?
			$pattern_wrapper->get_name() :
			'div';

		return tag( $tag )
			->attributes( $attributes );
	}

	protected static function resolve_pattern_class( ?Html_Tag $pattern_wrapper ): string {
		$attributes = $pattern_wrapper instanceof Html_Tag ?
			$pattern_wrapper->get_attributes() :
			array();

		return string( $attributes, 'class' );
	}
}
