<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument\Menu;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument\Resolver_Base;
use WP_Term;

/**
 * Validates the menu items and gives the context one.
 */
final class Menu_Resolver extends Resolver_Base {
	public static function validate_item( string $item ): ?int {
		$menu = get_term_by( 'slug', $item, 'nav_menu' );

		return $menu instanceof WP_Term ?
			$menu->term_id :
			null;
	}

	public static function get_context_id(): int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}
}
