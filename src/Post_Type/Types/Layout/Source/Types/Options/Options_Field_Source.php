<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Options;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Field\Field_Source;


final class Options_Field_Source implements Field_Source {
	private string $page;

	public function __construct( string $page ) {
		$this->page = $page;
	}

	public function get_item_id(): string {
		return $this->page;
	}

	public function get_meta_item_id(): string {
		return $this->page;
	}
}
