<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;

/**
 * Turns the shortcode arguments into a validated Source of one item type: the absent arguments give the context
 * fallback, an invalid one gives null.
 */
interface Source_Type_Parser {
	/**
	 * @param array<string,mixed> $args
	 *
	 * @return Layout_Source|null Null if the arguments are invalid.
	 */
	public function parse_single_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source;

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return Layout_Source|null Null if the arguments are invalid.
	 */
	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source;

	/**
	 * @return string[] The names of the shortcode arguments the parser reads.
	 */
	public static function get_supported_args(): array;
}
