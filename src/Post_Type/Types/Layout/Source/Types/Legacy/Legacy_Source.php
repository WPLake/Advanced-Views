<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Legacy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;

/**
 * The source of the legacy 'custom' Layout: the routed source, whose items also get the user.
 */
final class Legacy_Source implements Layout_Source {
	private Layout_Source $source;
	private int $user_id;

	public function __construct( Layout_Source $source, int $user_id ) {
		$this->source  = $source;
		$this->user_id = $user_id;
	}

	public function get_item_ids(): array {
		return $this->source->get_item_ids();
	}

	public function get_item_source( int $item_id ): Item_Source {
		$item = $this->source->get_item_source( $item_id );

		if ( $item instanceof Item_Source_Base ) {
			$item->set_legacy_user_id( $this->user_id );
		}

		return $item;
	}

	public function get_hash(): string {
		return md5( 'Legacy_Source' . $this->user_id . $this->source->get_hash() );
	}
}
