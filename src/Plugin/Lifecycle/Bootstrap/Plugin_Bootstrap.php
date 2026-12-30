<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Lifecycle\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Theme_Settings;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\State_Report;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Reports\Usage_Report;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Error_Recorder;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Environment;
use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Installation\Plugin_Translations;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Theme_Storage\Links_File_Refresher;
use Org\Wplake\Advanced_Views\Plugin\Settings\Page\Settings_Page;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Cache_Flusher;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Html_Escaper;
use Org\Wplake\Advanced_Views\Template\Html\Escaping\Html_Escaper;

final class Plugin_Bootstrap extends Bootstrap_Base {
	public static function get_type_definitions(): array {
		return array(
			Cpt_Theme_Settings::class => Settings_Storage::class,
			Html_Escaper::class       => WP_Html_Escaper::class,
		);
	}

	public static function get_instance_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Plugin_Factory::class );

		return array(
			Logger::class             => fn() => $factory->logger(),
			Error_Recorder::class     => fn() => Plugin_Factory::error_recorder(),
			Plugin::class             => fn() => $factory->plugin(),
			Cache_Flusher::class      => fn() => $factory->cache_flusher(),
			Usage_Report::class       => fn() => $factory->usage_report(),
			Plugin_Environment::class => fn() => $factory->plugin_environment(),
		);
	}

	public static function get_actor_classes(): array {
		return array(
			Plugin::class,
			State_Report::class,
			Usage_Report::class,
			Settings_Page::class,
		);
	}

	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Plugin_Factory::class );

		return array(
			Error_Recorder::class      => fn() => $container->resolve( Error_Recorder::class ),
			Plugin_Environment::class  => fn() => $container->resolve( Plugin_Environment::class ),
			Plugin_Translations::class => fn() => $factory->plugin_translations(),
			Links_File_Refresher::class => fn() => $factory->links_file_refresher(),
		);
	}
}
