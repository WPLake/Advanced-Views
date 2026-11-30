<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Source_Mapper;

interface Source_Loader extends Source_Mapper {
	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return Layout_Source|null Null if the source can't be loaded.
	 */
	public function load_single_source( array $attrs ): ?Layout_Source;

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return Layout_Source|null Null if the source can't be loaded.
	 */
	public function load_multi_source( array $attrs, Common_Arguments $common_arguments ): ?Layout_Source;
}
