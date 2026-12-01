<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser\Common_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Comment_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Custom_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Menu_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Post_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Term_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\User_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Layout_Source;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Source_Mapper_Provider;

/**
 * Picks the Source_Loader of a Layout's item type.
 */
final class Source_Loader_Cluster implements Source_Mapper_Provider {
	private Instance_Container $container;

	public function __construct( Instance_Container $container ) {
		$this->container = $container;
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return Layout_Source|null Null if the source can't be resolved.
	 */
	public function resolve_source( Layout_Settings $layout_settings, array $attrs, Common_Arguments $common_arguments ): ?Layout_Source {
		$source_loader = $this->resolve_source_mapper( $layout_settings->item_type );

		if ( $source_loader instanceof Source_Loader ) {
			return $layout_settings->is_multiple() ?
				$source_loader->validate_multi_source(
					$source_loader->load_multi_source( $attrs ),
					$common_arguments
				) :
				$source_loader->validate_single_source( $source_loader->load_single_source( $attrs ) );
		}

		return null;
	}

	public function resolve_source_mapper( string $item_type ): ?Source_Loader {
		$loader_classes = self::loader_classes();

		if ( key_exists( $item_type, $loader_classes ) ) {
			return $this->container->resolve( $loader_classes[ $item_type ] );
		}

		return null;
	}

	/**
	 * @return array<string,class-string<Source_Loader>>
	 */
	protected static function loader_classes(): array {
		return array(
			Layout_Settings::ITEM_TYPE_POST    => Post_Source_Loader::class,
			Layout_Settings::ITEM_TYPE_USER    => User_Source_Loader::class,
			Layout_Settings::ITEM_TYPE_TERM    => Term_Source_Loader::class,
			Layout_Settings::ITEM_TYPE_COMMENT => Comment_Source_Loader::class,
			Layout_Settings::ITEM_TYPE_MENU    => Menu_Source_Loader::class,
			Layout_Settings::ITEM_TYPE_CUSTOM  => Custom_Source_Loader::class,
		);
	}
}
