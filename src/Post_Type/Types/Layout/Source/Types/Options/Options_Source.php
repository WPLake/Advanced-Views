<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Options;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Field\Field_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source_Base;


/**
 * An options page isn't an entity with numeric ids, so there are no item ids.
 */
final class Options_Source extends Layout_Source_Base {
	protected string $page;

	public function __construct( string $page ) {
		parent::__construct();

		$this->page = $page;
	}

	public function get_field_source( int $item_id ): Field_Source {
		return new Options_Field_Source( $this->page );
	}
}
