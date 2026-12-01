<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Source_Mapper;

/**
 * Two steps: load_* only reads the arguments (no WordPress calls), validate_* checks them against the site and
 * applies the request context defaults.
 */
interface Source_Loader extends Source_Mapper {
	/**
	 * @param array<string,mixed> $attrs
	 */
	public function load_single_source( array $attrs ): Layout_Source;

	/**
	 * @return Layout_Source|null Null if the source can't be resolved.
	 */
	public function validate_single_source( Layout_Source $source ): ?Layout_Source;

	/**
	 * @param array<string,mixed> $attrs
	 */
	public function load_multi_source( array $attrs ): Layout_Source;

	/**
	 * @return Layout_Source|null Null if the source can't be resolved.
	 */
	public function validate_multi_source( Layout_Source $source, Common_Arguments $common_arguments ): ?Layout_Source;
}
