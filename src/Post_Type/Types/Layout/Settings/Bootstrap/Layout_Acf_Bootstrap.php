<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Bootstrap\Acf_Groups_Loader;
use Org\Wplake\Advanced_Views\Acf\Integration\Groups\Mount_Point_Settings_Integration;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Integrations\Field_Settings_Integration;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Field_Settings_Provider_Setup;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Integrations\Item_Settings_Integration;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Integrations\Layout_Settings_Integration;

class Layout_Acf_Bootstrap extends Bootstrap_Base {
	public static function get_actor_classes(): array {
		return array(
			Layout_Settings_Integration::class,
			Field_Settings_Integration::class,
			Item_Settings_Integration::class,
			Field_Settings_Provider_Setup::class,
		);
	}

	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Layout_Acf_Factory::class );

		return array(
			Acf_Groups_Loader::class                => fn() => $factory->groups_loader(),
			Mount_Point_Settings_Integration::class => fn() => $factory->mount_point_integration(),
		);
	}
}
