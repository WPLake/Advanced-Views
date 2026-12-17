<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Menu;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Menu\Menu_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

/**
 * The 'menus' argument (menu slugs); the items are the menus' terms. A single-menu Layout falls back to the queried term.
 */
final class Menu_Source_Parser implements Source_Type_Parser {
	const MENUS_ARG     = 'menus';
	const MENU_SLUG_ARG = 'menu-slug';

	public static function get_supported_args(): array {
		return array(
			self::MENUS_ARG,
			self::MENU_SLUG_ARG,
		);
	}

	public function parse_single_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$item_id = self::get_single_item_id( $args );

		if ( is_int( $item_id ) ) {
			return new Menu_Source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$items    = List_Parser::get_list( $args, self::MENUS_ARG );
		$item_ids = Menu_Resolver::validate_items( $items );

		return new Menu_Source( $item_ids );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function get_single_item_id( array $args ): ?int {
		$items = List_Parser::get_list( $args, array( self::MENUS_ARG, self::MENU_SLUG_ARG ) );
		$item  = stringOrNull( $items, 0 );

		// an invalid argument is not replaced with the context item, only an absent one is.
		return is_string( $item ) ?
			Menu_Resolver::validate_item( $item ) :
			Menu_Resolver::get_context_id();
	}
}
