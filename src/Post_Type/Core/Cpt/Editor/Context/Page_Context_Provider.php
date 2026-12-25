<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context;

defined( 'ABSPATH' ) || exit;

use WP_Post;

interface Page_Context_Provider {
	/**
	 * @return array<string,mixed> the provider's own keys of the edit page's JS data
	 */
	public function get_page_js_context( WP_Post $post ): array;
}
