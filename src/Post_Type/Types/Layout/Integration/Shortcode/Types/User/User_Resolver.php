<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\User;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Resolver_Base;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * Validates the user items and gives the context one.
 */
final class User_Resolver extends Resolver_Base {
	public static function validate_item( string $item ): ?int {
		$user_id = intOrNull( $item ) ?? 0;
		$user    = $user_id > 0 ?
			get_user_by( 'id', $user_id ) :
			null;

		return false !== $user ?
			$user_id :
			null;
	}

	public static function get_context_id(): ?int {
		$user_id = get_current_user_id();

		return $user_id > 0 ?
			$user_id :
			null;
	}
}
