<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Comment\Comment_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Menu\Menu_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Options\Options_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term\Term_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\User\User_Source_Parser;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

/**
 * Routes a Layout to the Source_Type_Parser class of its item type. For the legacy 'custom' type
 * the class is detected by the 'object-id' (and related) shortcode arguments.
 */
final class Source_Parser_Router {
	const OBJECT_ID_ARG = 'object-id';

	/**
	 * @return array<class-string<Source_Type_Parser>>
	 */
	public static function get_parser_classes(): array {
		$type_classes   = self::type_classes();
		$unique_classes = array_unique( $type_classes );

		return array_values( $unique_classes );
	}

	/**
	 * @return string[] The arguments the routing itself reads.
	 */
	public static function get_supported_args(): array {
		return array( self::OBJECT_ID_ARG );
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return class-string<Source_Type_Parser>|null Null if the item type is unknown, or a legacy one has no 'object-id'
	 *                                          (the context default is up to the caller).
	 */
	public function get_parser_class( Layout_Settings $layout_settings, array $args ): ?string {
		if ( Layout_Settings::ITEM_TYPE_CUSTOM === $layout_settings->item_type ) {
			return self::get_legacy_parser_class( $args );
		}

		$type_classes = self::type_classes();

		return $type_classes[ $layout_settings->item_type ] ?? null;
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return class-string<Source_Type_Parser>|null
	 */
	protected static function get_legacy_parser_class( array $args ): ?string {
		$raw_object_id = string( $args, self::OBJECT_ID_ARG );
		$object_id     = trim( $raw_object_id );

		$object_id_classes = self::object_id_classes();
		$keyword_class     = $object_id_classes[ $object_id ] ?? null;

		if ( is_string( $keyword_class ) ) {
			return $keyword_class;
		}

		// the 'object-id' decides: a non-keyword value is a post ID or an options page slug.
		if ( is_numeric( $object_id ) ) {
			return Post_Source_Parser::class;
		}

		return self::has_options_slug( $args, $object_id ) ?
			Options_Source_Parser::class :
			null;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function has_options_slug( array $args, string $object_id ): bool {
		$options_page       = stringOrNull( $args, 'options-page' );
		$has_options_page   = is_string( $options_page );
		$is_object_id_empty = 0 === strlen( $object_id );

		// the slug is also the only option when just the 'options-page' argument is given.
		return ! $is_object_id_empty || $has_options_page;
	}

	/**
	 * @return array<string,class-string<Source_Type_Parser>>
	 */
	protected static function type_classes(): array {
		return array(
			Layout_Settings::ITEM_TYPE_POST    => Post_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_USER    => User_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_TERM    => Term_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_COMMENT => Comment_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_MENU    => Menu_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_OPTIONS => Options_Source_Parser::class,
		);
	}

	/**
	 * @return array<string,class-string<Source_Type_Parser>>
	 */
	protected static function object_id_classes(): array {
		return array(
			'post'    => Post_Source_Parser::class,
			'user'    => User_Source_Parser::class,
			'$user$'  => User_Source_Parser::class,
			'term'    => Term_Source_Parser::class,
			'$term$'  => Term_Source_Parser::class,
			'comment' => Comment_Source_Parser::class,
			'menu'    => Menu_Source_Parser::class,
			'options' => Options_Source_Parser::class,
		);
	}
}
