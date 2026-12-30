<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Acf_Dependency;
use Org\Wplake\Advanced_Views\Plugin\Acf\Acf_Internal_Features;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Ajax_Select\Ajax_Select_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Ajax_Select\Ajax_Select_Registrar;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Groups\Tools_Settings_Integration;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Git_Repository;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Field\Field_Class_Decorator;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Field\Field_Default_Setter;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Field\Field_Pro_Marker;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Creator;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Interfaces\CreatorInterface;

final class Acf_Bootstrap extends Bootstrap_Base {
	public static function get_type_definitions(): array {
		return array( CreatorInterface::class => Creator::class );
	}

	public static function get_instance_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Acf_Factory::class );

		return array(
			Git_Repository::class      => fn() => $factory->git_repository(),
			Ajax_Select_Cluster::class => fn() => $factory->ajax_select_cluster(),
		);
	}

	public static function get_actor_classes(): array {
		return array(
			Acf_Dependency::class,
			Acf_Internal_Features::class,
			Tools_Settings_Integration::class,
			Ajax_Select_Registrar::class,
			Field_Pro_Marker::class,
			Field_Class_Decorator::class,
			Field_Default_Setter::class,
		);
	}

	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Acf_Factory::class );

		return array(
			Acf_Groups_Loader::class => fn() => $factory->groups_loader(),
		);
	}
}
