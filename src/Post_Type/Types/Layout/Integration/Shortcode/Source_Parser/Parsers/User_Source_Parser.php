<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\User\User_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'users' argument; a single-user Layout falls back to the current user.
 */
final class User_Source_Parser extends Source_Parser_Base {
	protected function get_argument_name(): string {
		return 'users';
	}

	protected function validate_item( string $item ): ?int {
		$user_id = intOrNull( $item ) ?? 0;
		$user    = $user_id > 0 ?
			get_user_by( 'id', $user_id ) :
			null;

		return false !== $user ?
			$user_id :
			null;
	}

	protected function create_source( array $item_ids ): Layout_Source {
		return new User_Source( $item_ids );
	}

	protected function get_fallback_item_id(): ?int {
		return get_current_user_id();
	}
}
