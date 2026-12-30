<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Post_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Provider\Post_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Selection\Selection_Query_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Assets_Reducer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Editor_Enforcer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Page_Context_Localizer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\State_Route_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Selection_Cpt_Registrar;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Meta_Box\Selection_Git_Box;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Meta_Box\Selection_Meta_Boxes;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Selection_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Selection_Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Integration\Post_Selection_Shortcode;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Selection_Post_Provider;

final class Post_Selection_Bootstrap extends Bootstrap_Base {
	public static function get_type_definitions(): array {
		return array(
			Post_Query_Builder::class => Selection_Query_Builder::class,
			Post_Provider::class      => Selection_Post_Provider::class,
		);
	}

	public static function get_instance_factories( Instance_Container $container ): array {
		return array(
			Post_Selection_Settings::class    => fn() => $container
				->resolve( Post_Selection_Cpt_Factory::class )
				->selection_settings(),
			Selection_Settings_Storage::class => fn() => $container
				->resolve( Post_Selection_Cpt_Factory::class )
				->settings_storage(),
		);
	}

	public static function get_actor_classes(): array {
		return array(
			Selection_Meta_Boxes::class,
			Selection_Cpt_Registrar::class,
			Selection_Cpt_Table::class,
			Selection_Save_Actions::class,
			Post_Selection_Shortcode::class,
			Selection_Git_Box::class,
		);
	}

	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Post_Selection_Cpt_Factory::class );

		// Generic (not specific to this CPT) hookables, created directly as the container can't host them per module.
		return array(
			Cpt_Editor_Enforcer::class => fn() => $factory->editor_settings(),
			Cpt_Assets_Reducer::class            => fn() => $factory->assets_reducer(),
			Page_Context_Localizer::class        => fn() => $factory->page_context_localizer(),
			State_Route_Provider::class          => fn() => $factory->state_route_provider(),
		);
	}
}
