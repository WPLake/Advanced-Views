<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Item_Type;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Gutenberg\Shortcode_Gutenberg_Block;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Argument\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\List_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Parsing\Source\Source_Type_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Source_Parser_Router;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Term\Term_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\User\User_Resolver;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\User\User_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Legacy\Legacy_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\stringOrNull;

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
			return $this->parse_typed_source(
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
	protected function parse_typed_source(
		string $parser_class,
		Layout_Settings $layout_settings,
		array $args,
		Common_Arguments $common_arguments
	): ?Layout_Source {
		$source = $this->parse_source_with(
			$parser_class,
			$layout_settings,
			$args,
			$common_arguments
		);

		$is_legacy  = self::is_legacy( $layout_settings );
		$is_wrapped = $is_legacy && $source instanceof Layout_Source;

		return $is_wrapped ?
			self::create_legacy_source( $source, $args ) :
			$source;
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
		$is_legacy          = self::is_legacy( $layout_settings );
		$is_multiple        = $layout_settings->is_multiple();
		$is_legacy_multiple = $is_legacy && $is_multiple;

		// the legacy type supports only single sources.
		if ( ! $is_legacy_multiple ) {
			return $this->get_single_parser_class( $layout_settings, $args );
		}

		return null;
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return class-string<Source_Type_Parser>|null
	 */
	protected function get_single_parser_class( Layout_Settings $layout_settings, array $args ): ?string {
		$routed_class = $this->parser_router->get_parser_class( $layout_settings, $args );

		if ( is_string( $routed_class ) ) {
			return $routed_class;
		}

		return self::is_legacy( $layout_settings ) ?
			$this->get_legacy_default_parser_class() :
			null;
	}

	/**
	 * The 'user-id' argument, the current user as the fallback (an invalid argument isn't replaced).
	 *
	 * @param array<string,mixed> $args
	 */
	protected static function get_legacy_user_id( array $args ): int {
		$items = List_Parser::get_list( $args, User_Source_Parser::USER_ID_ARG );
		$item  = stringOrNull( $items, 0 );

		$user_id = is_string( $item ) ?
			User_Resolver::validate_item( $item ) :
			User_Resolver::get_context_id();

		return $user_id ?? 0;
	}

	/**
	 * The term on a taxonomy page (outside the Gutenberg query loop), the context post otherwise.
	 *
	 * @return class-string<Source_Type_Parser>
	 */
	protected function get_legacy_default_parser_class(): string {
		$is_taxonomy_page    = is_tax();
		$is_context_post_set = $this->shortcode_block->is_context_post_set();
		$is_term_mode        = $is_taxonomy_page && ! $is_context_post_set;

		return $is_term_mode ?
			Term_Source_Parser::class :
			Post_Source_Parser::class;
	}

	protected static function is_legacy( Layout_Settings $layout_settings ): bool {
		return Item_Type::CUSTOM === $layout_settings->item_type;
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected static function create_legacy_source( Layout_Source $source, array $args ): Legacy_Source {
		$user_id = self::get_legacy_user_id( $args );

		return new Legacy_Source( $source, $user_id );
	}
}
