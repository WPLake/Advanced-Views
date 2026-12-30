<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Provider;

use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context;

defined( 'ABSPATH' ) || exit;

interface Post_Provider {
	/**
	 * @param string $unique_id The unique id of the source, as stored (e.g. the Selection one with or without the prefix)
	 *
	 * @return int[] post IDs in the query order, empty if the source is not found
	 */
	public function get_posts( string $unique_id, Query_Context $context ): array;
}
