<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context;

defined( 'ABSPATH' ) || exit;

use WP_Post;

interface State_Context_Provider {
	/**
	 * @return array<string,mixed> the provider's own keys of the refresh response, sent after each save
	 */
	public function get_state_context( WP_Post $post ): array;
}
