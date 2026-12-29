<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Instance_Container;
use Org\Wplake\Advanced_Views\Plugin\Core\Module\Bootstrap_Base;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Assets_Reducer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Editor_Enforcer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Page_Context_Localizer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\State_Route_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Repeater_Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Meta_Box\Layout_Git_Box;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Meta_Box\Layout_Meta_Boxes;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Cpt_Registrar as Layouts_Cpt_Hookable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Overview\Layout_Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Renderer;

final class Layout_Bootstrap extends Bootstrap_Base {
	public static function get_instance_factories( Instance_Container $container ): array {
		return array(
			Layout_Settings::class         => fn() => $container
				->resolve( Layout_Cpt_Factory::class )
				->layout_settings(),
			Item_Settings::class           => fn() => $container
				->resolve( Layout_Cpt_Factory::class )
				->item_settings(),
			Repeater_Field_Settings::class => fn() => $container
				->resolve( Layout_Cpt_Factory::class )
				->repeater_field_settings(),
			Layout_Settings_Storage::class => fn() => $container
				->resolve( Layout_Cpt_Factory::class )
				->settings_storage(),
		);
	}

	public static function get_actor_classes(): array {
		return array(
			Layout_Meta_Boxes::class,
			Layouts_Cpt_Hookable::class,
			Layout_Cpt_Table::class,
			Layout_Save_Actions::class,
			Layout_Shortcode_Renderer::class,
			Layout_Git_Box::class,
		);
	}

	public static function get_actor_factories( Instance_Container $container ): array {
		$factory = $container->resolve( Layout_Cpt_Factory::class );

		// Generic (not specific to this CPT) hookables, created directly as the container can't host them per module.
		return array(
			Cpt_Editor_Enforcer::class => fn() => $factory->editor_settings(),
			Cpt_Assets_Reducer::class            => fn() => $factory->assets_reducer(),
			Page_Context_Localizer::class        => fn() => $factory->page_context_localizer(),
			State_Route_Provider::class          => fn() => $factory->state_route_provider(),
		);
	}
}
