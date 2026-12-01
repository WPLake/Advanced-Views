<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\Comment_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\Legacy_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\Menu_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\Options_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\Term_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Parser\Parsers\User_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout\Layout_Source;

/**
 * Picks the Source_Parser of a Layout's item type.
 */
final class Source_Parser_Cluster {
	private Instance_Container $container;

	public function __construct( Instance_Container $container ) {
		$this->container = $container;
	}

	/**
	 * @param array<string,mixed> $args
	 *
	 * @return Layout_Source|null Null if the source can't be resolved.
	 */
	public function parse_source( Layout_Settings $layout_settings, array $args, Common_Arguments $common_arguments ): ?Layout_Source {
		$parser_classes = self::parser_classes();

		if ( key_exists( $layout_settings->item_type, $parser_classes ) ) {
			return $this->parse_source_with(
				$parser_classes[ $layout_settings->item_type ],
				$layout_settings,
				$args,
				$common_arguments
			);
		}

		return null;
	}

	/**
	 * @param class-string<Source_Parser> $parser_class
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
			$parser->parse_single_source( $args );
	}

	/**
	 * @return array<string,class-string<Source_Parser>>
	 */
	protected static function parser_classes(): array {
		return array(
			Layout_Settings::ITEM_TYPE_POST    => Post_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_USER    => User_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_TERM    => Term_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_COMMENT => Comment_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_MENU    => Menu_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_OPTIONS => Options_Source_Parser::class,
			Layout_Settings::ITEM_TYPE_CUSTOM  => Legacy_Source_Parser::class,
		);
	}
}
