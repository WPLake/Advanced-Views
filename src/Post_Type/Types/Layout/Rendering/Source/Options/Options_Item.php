<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Options;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;


final class Options_Item implements Item_Source {
	private string $page;

	public function __construct( string $page ) {
		$this->page = $page;
	}

	public function get_id(): string {
		return $this->page;
	}

	public function get_meta_id(): string {
		return $this->page;
	}
}
