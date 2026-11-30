<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Source;
use WP_User;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'users' argument; a single-user Layout falls back to the current user.
 */
final class User_Source_Loader extends Source_Loader_Base {
	public function load_single_source( array $attrs ): Layout_Source {
		$first_id   = self::get_first_item( $attrs, 'users' );
		$is_present = strlen( $first_id ) > 0;

		// an invalid argument is not replaced with the current user, only an absent one is.
		$valid_id = $is_present ?
			$this->validate_id( $first_id ) :
			get_current_user_id();
		$user_id  = $valid_id ?? 0;

		return Layout_Source::make_item( Layout_Settings::ITEM_TYPE_USER, $user_id );
	}

	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		$ids      = self::get_list( $attrs, 'users' );
		$user_ids = $this->validate_ids( $ids );

		return Layout_Source::make_items( Layout_Settings::ITEM_TYPE_USER, $user_ids );
	}

	/**
	 * @param mixed $id
	 *
	 * @return int|null Null if the user doesn't exist
	 */
	protected function validate_id( $id ): ?int {
		$user_id = intOrNull( $id ) ?? 0;
		$user    = $user_id > 0 ?
			get_user_by( 'id', $user_id ) :
			null;

		return $user instanceof WP_User ?
			$user_id :
			null;
	}
}
