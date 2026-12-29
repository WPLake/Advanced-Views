<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local\Fs_Only_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Git_Tabs;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Bulk_Validation_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Pre_Built_Tab;

class Layout_Tabs_Bootstrap extends Bootstrap_Base {
	public static function get_instance_factories( Instance_Container $container ): array {
		return array(
			Layout_Pre_Built_Tab::class       => fn() =>
				$container->resolve( Layout_Tabs_Factory::class )
					->pre_built_tab(),
			Layout_Bulk_Validation_Tab::class => fn() =>
				$container->resolve( Layout_Tabs_Factory::class )
					->bulk_validation_tab(),
		);
	}

	public static function get_actor_classes(): array {
		return array(
			Layout_Bulk_Validation_Tab::class,
			Layout_Pre_Built_Tab::class,
			Layout_Git_Tabs::class,
		);
	}

	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Layout_Tabs_Factory::class );

		return array( Fs_Only_Tab::class => fn() => $factory->fs_only_tab() );
	}
}
