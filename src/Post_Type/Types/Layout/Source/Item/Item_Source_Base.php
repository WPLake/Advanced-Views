<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item;

defined( 'ABSPATH' ) || exit;

abstract class Item_Source_Base implements Item_Source {
	const META_PREFIX = '';

	protected int $item_id;

	public function __construct( int $item_id ) {
		$this->item_id = $item_id;
	}

	public function get_id(): int {
		return $this->item_id;
	}

	public function get_meta_id(): string {
		return static::META_PREFIX . $this->item_id;
	}
}
