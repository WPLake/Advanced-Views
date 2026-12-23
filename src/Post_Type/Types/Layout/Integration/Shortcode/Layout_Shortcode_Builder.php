<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Comment\Comment_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Menu\Menu_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Options\Options_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term\Term_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\User\User_Source_Parser;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Translates the Embedding tab settings of a Layout into the shortcode arguments (without the 'id').
 */
final class Layout_Shortcode_Builder {
	/**
	 * @return array<string,string>
	 */
	public static function build_arguments( Layout_Settings $layout_settings ): array {
		if ( Layout_Settings::SOURCE_TYPE_DEFINED === $layout_settings->source_type ) {
			return self::build_defined_arguments( $layout_settings );
		}

		return array();
	}

	/**
	 * @return array<string,string>
	 */
	protected static function build_defined_arguments( Layout_Settings $layout_settings ): array {
		$type_arguments = self::get_type_arguments( $layout_settings );
		$arguments      = $type_arguments[ $layout_settings->item_type ] ?? array();
		$stringified    = array_map( array( self::class, 'stringify_argument' ), $arguments );

		return array_filter(
			$stringified,
			fn( string $value ): bool => strlen( $value ) > 0
		);
	}

	/**
	 * @return array<string,array<string,mixed>>
	 */
	protected static function get_type_arguments( Layout_Settings $layout_settings ): array {
		return array(
			Layout_Settings::ITEM_TYPE_POST    => array(
				Post_Source_Parser::POST_SELECTIONS_ARG => self::shorten_unique_ids( $layout_settings->source_post_selections ),
				Post_Source_Parser::POSTS_ARG           => $layout_settings->source_posts,
			),
			Layout_Settings::ITEM_TYPE_USER    => array(
				User_Source_Parser::USERS_ARG => $layout_settings->source_users,
			),
			Layout_Settings::ITEM_TYPE_TERM    => array(
				Term_Source_Parser::TAXONOMIES_ARG => $layout_settings->source_taxonomies,
				Term_Source_Parser::TERMS_ARG      => $layout_settings->source_terms,
			),
			Layout_Settings::ITEM_TYPE_COMMENT => array(
				Comment_Source_Parser::COMMENTS_ARG => $layout_settings->source_comments,
			),
			Layout_Settings::ITEM_TYPE_MENU    => array(
				Menu_Source_Parser::MENUS_ARG => $layout_settings->source_menus,
			),
			Layout_Settings::ITEM_TYPE_OPTIONS => array(
				Options_Source_Parser::OPTIONS_PAGE_ARG => $layout_settings->source_options_page,
			),
		);
	}

	/**
	 * The shortcode uses the short ids (without the prefix), same as the Selection shortcode itself.
	 *
	 * @param string[] $unique_ids
	 *
	 * @return string[]
	 */
	protected static function shorten_unique_ids( array $unique_ids ): array {
		return array_map( array( self::class, 'shorten_unique_id' ), $unique_ids );
	}

	protected static function shorten_unique_id( string $unique_id ): string {
		$parts = explode( '_', $unique_id );

		return $parts[1] ?? $unique_id;
	}

	/**
	 * @param mixed $value
	 */
	protected static function stringify_argument( $value ): string {
		if ( is_array( $value ) ) {
			$items = array_map( array( self::class, 'stringify_argument' ), $value );

			return implode( ',', $items );
		}

		return string( $value );
	}
}
