<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Options\Options_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The 'options-page' argument, or the legacy 'object-id' one: 'options' or a slug of an options page (a post).
 */
final class Options_Source_Parser implements Source_Parser {
	const DEFAULT_PAGE = 'options';

	private Post_Source_Parser $post_source_parser;

	public function __construct( Post_Source_Parser $post_source_parser ) {
		$this->post_source_parser = $post_source_parser;
	}

	public function parse_single_source( array $args ): ?Layout_Source {
		$page = self::get_page( $args );

		if ( $this->is_page_existing( $page ) ) {
			return new Options_Source( $page );
		}

		return null;
	}

	public function parse_multi_source( array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		return null;
	}

	protected function is_page_existing( string $page ): bool {
		return self::DEFAULT_PAGE === $page ||
				$this->post_source_parser->find_post_id_by_slug( $page ) > 0;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function get_page( array $args ): string {
		$options_page = trim( string( $args, 'options-page' ) );
		$object_id    = trim( string( $args, 'object-id' ) );

		foreach ( array( $options_page, $object_id ) as $page ) {
			if ( strlen( $page ) > 0 ) {
				return $page;
			}
		}

		return self::DEFAULT_PAGE;
	}
}
