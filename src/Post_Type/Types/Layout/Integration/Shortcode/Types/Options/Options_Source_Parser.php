<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Options;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Options\Options_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The 'options-page' argument, or the legacy 'object-id' one: 'options' or a slug of an options page; the value isn't validated.
 */
final class Options_Source_Parser implements Source_Type_Parser {
	const DEFAULT_PAGE     = 'options';
	const OPTIONS_PAGE_ARG = 'options-page';

	public static function get_supported_args(): array {
		return array( self::OPTIONS_PAGE_ARG );
	}

	public function parse_single_source( array $args, Common_Arguments $common_arguments ): Layout_Source {
		$page = self::get_page( $args );

		return new Options_Source( $page );
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		return null;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function get_page( array $args ): string {
		$raw_options_page = string( $args, self::OPTIONS_PAGE_ARG );
		$raw_object_id    = string( $args, 'object-id' );

		$options_page = trim( $raw_options_page );
		$object_id    = trim( $raw_object_id );

		foreach ( array( $options_page, $object_id ) as $page ) {
			$is_filled = strlen( $page ) > 0;

			if ( $is_filled ) {
				return $page;
			}
		}

		return self::DEFAULT_PAGE;
	}
}
