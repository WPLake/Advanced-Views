<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Identity\Pub;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Identity\Plugin_Cpt;

interface Public_Cpt extends Plugin_Cpt {
	/**
	 * @return string[]
	 */
	public function shortcodes(): array;

	public function shortcode(): string;

	/**
	 * @return string[]
	 */
	public function rest_route_names(): array;
}
