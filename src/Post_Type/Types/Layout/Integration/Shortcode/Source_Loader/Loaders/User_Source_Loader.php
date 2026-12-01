<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

/**
 * The 'users' argument; a single-user Layout falls back to the current user.
 */
final class User_Source_Loader extends Source_Loader_Base {
	public function load_single_source( array $attrs ): Layout_Source {
		$source = new Layout_Source();

		$source->user_ids = self::get_first_ids( $attrs, 'users' );

		return $source;
	}

	public function validate_single_source( Layout_Source $source ): Layout_Source {
		$first_id = $source->user_ids[0] ?? null;

		// an invalid argument is not replaced with the current user, only an absent one is.
		$valid_id = null !== $first_id ?
			$this->validate_id( $first_id ) :
			get_current_user_id();

		return $this->load_item_source( $valid_id ?? 0 );
	}

	public function load_multi_source( array $attrs ): Layout_Source {
		$source = new Layout_Source();

		$source->user_ids = self::parse_ids( self::get_list( $attrs, 'users' ) );

		return $source;
	}

	public function validate_multi_source( Layout_Source $source, Common_Arguments $common_arguments ): Layout_Source {
		$validated = new Layout_Source();

		$validated->user_ids = $this->validate_ids( $source->user_ids );

		return $validated;
	}

	public function load_item_source( int $item_id ): Layout_Source {
		$source = new Layout_Source();

		// todo meta-prefix must be decided by MetaAdapter
		$source->id       = 'user_' . $item_id;
		$source->user_ids = array( $item_id );

		return $source;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids( Layout_Source $source ): array {
		return $source->user_ids;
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

		return false !== $user ?
			$user_id :
			null;
	}
}
