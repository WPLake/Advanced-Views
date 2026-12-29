<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Options;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Item_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Common\Layout_Source_Base;


/**
 * An options page isn't an entity with numeric ids, so there are no item ids.
 */
final class Options_Source extends Layout_Source_Base {
	protected string $page;

	public function __construct( string $page ) {
		parent::__construct();

		$this->page = $page;
	}

	public function get_item_source( int $item_id ): Item_Source {
		return new Options_Item( $this->page );
	}
}
