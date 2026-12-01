<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Source_Argument;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parser\Common_Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;

/**
 * Turns the shortcode arguments into a validated Source of one item type: the absent arguments give the context
 * fallback, an invalid one gives null.
 */
interface Source_Parser {
	/**
	 * @param array<string,mixed> $args
	 *
	 * @return Layout_Source|null Null if the arguments are invalid.
	 */
	public function parse_single_source( array $args ): ?Layout_Source;

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return Layout_Source|null Null if the arguments are invalid.
	 */
	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source;
}
