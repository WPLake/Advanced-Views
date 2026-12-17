<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\User;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\User\User_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

/**
 * The 'users' argument; a single-user Layout falls back to the current user.
 */
final class User_Source_Parser implements Source_Type_Parser {
	const USERS_ARG   = 'users';
	const USER_ID_ARG = 'user-id';

	public static function get_supported_args(): array {
		return array(
			self::USERS_ARG,
			self::USER_ID_ARG,
		);
	}

	public function parse_single_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$item_id = self::get_single_item_id( $args );

		if ( is_int( $item_id ) ) {
			return new User_Source( array( $item_id ) );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$items    = List_Parser::get_list( $args, self::USERS_ARG );
		$item_ids = User_Resolver::validate_items( $items );

		return new User_Source( $item_ids );
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function get_single_item_id( array $args ): ?int {
		$items = List_Parser::get_list( $args, array( self::USERS_ARG, self::USER_ID_ARG ) );
		$item  = stringOrNull( $items, 0 );

		// an invalid argument is not replaced with the context item, only an absent one is.
		return is_string( $item ) ?
			User_Resolver::validate_item( $item ) :
			User_Resolver::get_context_id();
	}
}
