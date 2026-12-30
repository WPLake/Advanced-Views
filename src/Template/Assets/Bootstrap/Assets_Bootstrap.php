<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Assets\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Assets\Admin_Assets;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Front_Asset_Loader;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Script\Interactivity_Loader;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Injector\Front_Page_Buffer;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Injector\Style_Injector;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Tailwind\Tailwind_Globals;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;

class Assets_Bootstrap extends Bootstrap_Base {
	public static function get_instance_factories( Instance_Container $container ): array {
		return array(
			Tailwind_Globals::class => fn() => $container->resolve( Assets_Factory::class )
				->tailwind_globals(),
			Admin_Assets::class     => fn() => $container->resolve( Assets_Factory::class )
				->admin_assets(),
		);
	}

	public static function get_actor_classes(): array {
		return array(
			Front_Page_Buffer::class,
			Front_Asset_Loader::class,
			Style_Injector::class,
			Admin_Assets::class,
			Interactivity_Loader::class,
		);
	}
}
