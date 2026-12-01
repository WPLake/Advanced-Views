<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout;

defined( 'ABSPATH' ) || exit;

abstract class Layout_Source_Base implements Layout_Source {
	/**
	 * @var array<int>
	 */
	protected array $item_ids;

	/**
	 * @param array<int> $item_ids
	 */
	public function __construct( array $item_ids = array() ) {
		$this->item_ids = array_values( $item_ids );
	}

	public function get_item_ids(): array {
		return $this->item_ids;
	}

	public function get_hash(): string {
		$properties = get_object_vars( $this );
		$json       = (string) wp_json_encode( $properties );

		return md5( $json );
	}
}
