<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Bridge\Controllers;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Psr\Container\ContainerInterface;

/**
 * Resolves the theme's container, which is passed to the controllers.
 */
final class Container_Resolver {
	public static function resolve_container(): ?ContainerInterface {
		$container = Plugin::apply_filters(
			array(
				'advanced_views/container',
				'acf_views/container',
			),
			null
		);

		return $container instanceof ContainerInterface ?
			$container :
			null;
	}
}
