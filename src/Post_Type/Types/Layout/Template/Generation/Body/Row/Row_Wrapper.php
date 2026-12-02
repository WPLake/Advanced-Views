<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Row;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Row\Context\Row_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy\Class_Generator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy\Inner_Row_Policy;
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
	public static function wrap_row( Row_Context $context, array $nodes ): array {
		$wrapper = self::compose_wrapper( $context );

		return array( $wrapper->content( ...$nodes ) );
	}

	protected static function compose_wrapper( Row_Context $context ): Html_Tag {
		$classes = self::generate_class( $context );
		$tag     = Inner_Row_Policy::resolve_row_wrapper_tag( $context );

		$attributes = array( 'class' => $classes );

		return tag( $tag )
			->attributes( $attributes );
	}

	protected static function generate_class( Row_Context $context ): string {
		$patterns = $context->get_pattern_container();

		$row_wrapper    = $patterns->row_wrapper(
			$context->get_row_type(),
			$context->get_token_factory(),
			$context->get_field_id()
		);
		$wrapper_attrs  = $row_wrapper instanceof Html_Tag ?
			$row_wrapper->get_attributes() :
			array();
		$external_class = string( $wrapper_attrs, 'class' );

		return Class_Generator::generate_row_class(
			$context->get_layout_settings(),
			$context->get_field_settings(),
			$context->get_row_type(),
			$context->get_row_suffix(),
			$external_class
		);
	}
}
