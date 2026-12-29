<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Common;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;

defined( 'ABSPATH' ) || exit;

abstract class Item_Source_Base implements Item_Source {
	const META_PREFIX = '';

	protected int $item_id;
	protected int $legacy_user_id = 0;

	public function __construct( int $item_id ) {
		$this->item_id = $item_id;
	}

	public function get_id(): int {
		return $this->item_id;
	}

	public function get_meta_id(): string {
		return static::META_PREFIX . $this->item_id;
	}

	/**
	 * The user of the '$user$' fields for the legacy 'custom' Layouts (0 means none).
	 */
	public function set_legacy_user_id( int $user_id ): self {
		$this->legacy_user_id = $user_id;

		return $this;
	}

	public function get_legacy_user_id(): int {
		return $this->legacy_user_id;
	}
}
