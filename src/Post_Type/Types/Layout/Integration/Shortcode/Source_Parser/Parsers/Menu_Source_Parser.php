<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Menu\Menu_Source;
use WP_Term;

/**
 * The 'menus' argument (menu slugs); the items are the menus' terms. A single-menu Layout falls back to the queried term.
 */
final class Menu_Source_Parser extends Source_Parser_Base {
	protected function get_argument_name(): string {
		return 'menus';
	}

	protected function validate_item( string $item ): ?int {
		$menu = get_term_by( 'slug', $item, 'nav_menu' );

		return $menu instanceof WP_Term ?
			$menu->term_id :
			null;
	}

	protected function create_source( array $item_ids ): Layout_Source {
		return new Menu_Source( $item_ids );
	}

	protected function get_fallback_item_id(): ?int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}
}
