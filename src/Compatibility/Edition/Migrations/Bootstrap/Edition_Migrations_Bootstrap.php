<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Edition\Migrations\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Edition\Core\Edition_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;

final class Edition_Migrations_Bootstrap extends Bootstrap_Base {
	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Edition_Migrations_Factory::class );

		/**
		 * Migrations depend on the instances registered in the container by later modules,
		 * so they are registered lazily, when the migrator is created.
		 */
		return array( Edition_Migrator::class => fn() => $factory->edition_migrator() );
	}
}
