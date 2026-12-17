<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Source_Parser_Router;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term\Term_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;

/**
 * Picks the Source_Type_Parser of a Layout's item type.
 */
final class Source_Parser {
	private Instance_Container $container;
	private Source_Parser_Router $parser_router;
	private Shortcode_Gutenberg_Block $shortcode_block;

	public function __construct(
		Instance_Container $container,
		Source_Parser_Router $parser_router,
		Shortcode_Gutenberg_Block $shortcode_block
	) {
		$this->container       = $container;
		$this->parser_router   = $parser_router;
		$this->shortcode_block = $shortcode_block;
	}

	/**
	 * @return string[]
	 */
	public static function get_supported_args(): array {
		$args           = Source_Parser_Router::get_supported_args();
		$parser_classes = Source_Parser_Router::get_parser_classes();

		foreach ( $parser_classes as $parser_class ) {
			$parser_args = $parser_class::get_supported_args();
			$args        = array_merge( $args, $parser_args );
		}

		$unique_args = array_unique( $args );

		return array_values( $unique_args );
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return Layout_Source|null Null if the source can't be resolved.
	 */
	public function parse_source( Layout_Settings $layout_settings, array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$parser_class = $this->get_parser_class( $layout_settings, $args );

		if ( is_string( $parser_class ) ) {
			return $this->parse_source_with(
				$parser_class,
				$layout_settings,
				$args,
				$common_arguments
			);
		}

		return null;
	}

	/**
	 * @param class-string<Source_Type_Parser> $parser_class
	 * @param array<string,mixed>         $args
	 */
	protected function parse_source_with(
		string $parser_class,
		Layout_Settings $layout_settings,
		array $args,
		Common_Arguments $common_arguments
	): ?Layout_Source {
		$parser = $this->container->resolve( $parser_class );

		return $layout_settings->is_multiple() ?
			$parser->parse_multi_source( $args, $common_arguments ) :
			$parser->parse_single_source( $args, $common_arguments );
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return class-string<Source_Type_Parser>|null
	 */
	protected function get_parser_class( Layout_Settings $layout_settings, array $args ): ?string {
		$is_legacy          = Layout_Settings::ITEM_TYPE_CUSTOM === $layout_settings->item_type;
		$is_legacy_multiple = $is_legacy && $layout_settings->is_multiple();

		// the legacy type supports only single sources.
		if ( $is_legacy_multiple ) {
			return null;
		}

		$routed_class = $this->parser_router->get_parser_class( $layout_settings, $args );

		if ( is_string( $routed_class ) ) {
			return $routed_class;
		}

		if ( $is_legacy ) {
			return $this->get_legacy_default_parser_class();
		}

		return null;
	}

	/**
	 * The term on a taxonomy page (outside the Gutenberg query loop), the context post otherwise.
	 *
	 * @return class-string<Source_Type_Parser>
	 */
	protected function get_legacy_default_parser_class(): string {
		$is_term_mode = is_tax() && ! $this->shortcode_block->is_context_post_set();

		return $is_term_mode ?
			Term_Source_Parser::class :
			Post_Source_Parser::class;
	}
}
