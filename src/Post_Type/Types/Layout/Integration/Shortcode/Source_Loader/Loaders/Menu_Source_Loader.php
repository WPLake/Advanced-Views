<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Source;
use WP_Term;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The 'menus' argument (menu slugs); the items are the menus' terms. A single-menu Layout falls back to the queried term.
 */
final class Menu_Source_Loader extends Source_Loader_Base {
	public function load_single_source( array $attrs ): Layout_Source {
		$first_slug = self::get_first_item( $attrs, 'menus' );
		$is_present = strlen( $first_slug ) > 0;

		// an invalid argument is not replaced with the queried term, only an absent one is.
		$valid_id = $is_present ?
			$this->validate_id( $first_slug ) :
			self::get_queried_term_id();
		$menu_id  = $valid_id ?? 0;

		return Layout_Source::make_item( Layout_Settings::ITEM_TYPE_MENU, $menu_id );
	}

	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		$slugs    = self::get_list( $attrs, 'menus' );
		$menu_ids = $this->validate_ids( $slugs );

		return Layout_Source::make_items( Layout_Settings::ITEM_TYPE_MENU, $menu_ids );
	}

	/**
	 * @param mixed $id A menu slug
	 */
	protected function validate_id( $id ): ?int {
		$menu_slug = string( $id );
		$menu      = get_term_by( 'slug', $menu_slug, 'nav_menu' );

		return $menu instanceof WP_Term ?
			$menu->term_id :
			null;
	}

	protected static function get_queried_term_id(): int {
		$queried_object = get_queried_object();

		return $queried_object instanceof WP_Term ?
			$queried_object->term_id :
			0;
	}
}
