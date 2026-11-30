<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Argument_Exception;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Source;

interface Source_Loader {
	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @throws Argument_Exception If the source can't be loaded.
	 */
	public function load_single_source( array $attrs ): Layout_Source;

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @throws Argument_Exception If the source can't be loaded.
	 */
	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): Layout_Source;
}
