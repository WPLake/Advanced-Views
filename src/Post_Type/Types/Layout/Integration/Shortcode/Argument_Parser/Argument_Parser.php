<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Argument_Parser;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Comment_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Custom_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Menu_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Post_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\Term_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Loaders\User_Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Source_Loader\Source_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Source;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arrayOrNull;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Parses the (normalized) shortcode attrs of a Layout into the Common_Arguments, and resolves its items.
 */
final class Argument_Parser {
	private Instance_Container $container;

	public function __construct( Instance_Container $container ) {
		$this->container = $container;
	}

	/**
	 * @param array<string,mixed> $attrs
	 */
	public function parse_common_arguments( array $attrs ): Common_Arguments {
		$queried_object_id = get_queried_object_id();
		$classes           = string( $attrs, 'class' );
		$custom_arguments  = self::parse_custom_arguments( $attrs );
		// for inner Views.
		$local_data = arrayOrNull( $attrs, 'local-data' );

		return ( new Common_Arguments() )
			->set_queried_object_id( $queried_object_id )
			->set_classes( $classes )
			->set_custom_arguments( $custom_arguments )
			->set_local_data( $local_data );
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @throws Argument_Exception If the items can't be resolved.
	 */
	public function resolve_source( Layout_Settings $layout_settings, array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		$loader_classes = self::loader_classes();
		$item_type      = $layout_settings->item_type;

		if ( key_exists( $item_type, $loader_classes ) ) {
			$source_loader = $this->container->resolve( $loader_classes[ $item_type ] );

			return self::load_source( $source_loader, $layout_settings, $attrs, $common_arguments );
		}

		$error_message = __( 'The Layout has an unknown item type', 'acf-views' );

		throw new Argument_Exception( $error_message );
	}

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @throws Argument_Exception If the source can't be loaded.
	 */
	protected static function load_source( Source_Loader $source_loader, Layout_Settings $layout_settings, array $attrs, Common_Arguments $common_arguments ): Layout_Source {
		return $layout_settings->is_multiple() ?
			$source_loader->load_multi_source( $attrs, $common_arguments ) :
			$source_loader->load_single_source( $attrs );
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

	/**
	 * @param array<string,mixed> $attrs
	 *
	 * @return mixed[]
	 */
	protected static function parse_custom_arguments( array $attrs ): array {
		$custom_arguments = $attrs['custom-arguments'] ?? '';

		// can be an array, if called from Bridge.
		if ( is_string( $custom_arguments ) ) {
			return wp_parse_args( $custom_arguments );
		}

		return is_array( $custom_arguments ) ?
			$custom_arguments :
			array();
	}
}
