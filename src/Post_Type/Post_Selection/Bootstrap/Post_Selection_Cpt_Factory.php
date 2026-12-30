<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Bootstrap\Cpt_Storage_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Derived\Selection_Derived_File_Composer;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Assets_Reducer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Edit_Screen\Cpt_Editor_Enforcer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Selection_Postbox_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Preview\Selection_Preview_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Page_Context_Localizer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\State_Route_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context_Provider_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Selection_Code_Editor_Config;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Field\Selection_Field_Select_Config;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Field\Selection_Value_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Meta_Box\Selection_Git_Box;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Hint\Selection_Hint_Provider;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Creator;

final class Post_Selection_Cpt_Factory extends Factory_Base {
	public function page_context_localizer(): Page_Context_Localizer {
		$public_cpt = $this->resolve( Selection_Cpt::class );
		$providers  = $this->page_context_providers();

		return new Page_Context_Localizer(
			$public_cpt,
			'/card-refresh',
			$providers
		);
	}

	public function state_route_provider(): State_Route_Provider {
		$public_cpt = $this->resolve( Selection_Cpt::class );
		$providers  = $this->state_context_providers();

		return new State_Route_Provider(
			$public_cpt,
			'/card-refresh',
			$providers
		);
	}

	public function editor_settings(): Cpt_Editor_Enforcer {
		$selections_cpt = $this->resolve( Selection_Cpt::class );
		$cpt_name       = $selections_cpt->cpt_name();

		$html_renderer = $this->resolve( Html_Renderer::class );

		return new Cpt_Editor_Enforcer( $cpt_name, $html_renderer );
	}

	public function assets_reducer(): Cpt_Assets_Reducer {
		$settings_storage = $this->resolve( Settings_Storage::class );
		$selections_cpt   = $this->resolve( Selection_Cpt::class );
		$cpt_name         = $selections_cpt->cpt_name();

		$html_renderer = $this->resolve( Html_Renderer::class );

		return new Cpt_Assets_Reducer(
			$settings_storage,
			$cpt_name,
			$html_renderer
		);
	}

	public function selection_settings(): Post_Selection_Settings {
		$creator = $this->resolve( Creator::class );

		return $creator->create( Post_Selection_Settings::class );
	}

	public function settings_storage(): Selection_Settings_Storage {
		$logger         = $this->resolve( Logger::class );
		$selections_cpt = $this->resolve( Selection_Cpt::class );
		$settings       = $this->resolve( Post_Selection_Settings::class );

		$storage_factory       = $this->resolve( Cpt_Storage_Factory::class );
		$theme_store           = $this->resolve( Theme_Store::class );
		$file_store            = $storage_factory->field_file_store( $selections_cpt, $theme_store );
		$item_index            = $storage_factory->item_index( $file_store, $selections_cpt );
		$fs_fields             = $this->resolve( Selection_Fs_Fields::class );
		$derived_file_composer = $this->resolve( Selection_Derived_File_Composer::class );

		return new Selection_Settings_Storage(
			$logger,
			$file_store,
			$fs_fields,
			$item_index,
			$derived_file_composer,
			$settings
		);
	}

	/**
	 * @return Page_Context_Provider[]
	 */
	protected function page_context_providers(): array {
		$provider_factory     = $this->resolve( Context_Provider_Factory::class );
		$instance_factory     = $this->resolve( Selection_Factory::class );
		$cpt_settings_storage = $this->resolve( Selection_Settings_Storage::class );
		$editor_config        = new Selection_Code_Editor_Config();
		$select_config        = new Selection_Field_Select_Config();

		$shared_providers = $provider_factory->create_page_providers(
			$instance_factory,
			$cpt_settings_storage,
			$editor_config,
			$select_config
		);

		$value_provider   = $this->resolve( Selection_Value_Provider::class );
		$preview_provider = $this->resolve( Selection_Preview_Provider::class );
		$hint_provider    = $this->resolve( Selection_Hint_Provider::class );

		$own_providers = array(
			$value_provider,
			$preview_provider,
			$hint_provider,
		);

		return array_merge( $shared_providers, $own_providers );
	}

	/**
	 * @return State_Context_Provider[]
	 */
	protected function state_context_providers(): array {
		$provider_factory     = $this->resolve( Context_Provider_Factory::class );
		$instance_factory     = $this->resolve( Selection_Factory::class );
		$cpt_settings_storage = $this->resolve( Selection_Settings_Storage::class );
		$editor_config        = new Selection_Code_Editor_Config();

		$shared_providers = $provider_factory->create_state_providers(
			$instance_factory,
			$cpt_settings_storage,
			$editor_config
		);

		$value_provider   = $this->resolve( Selection_Value_Provider::class );
		$preview_provider = $this->resolve( Selection_Preview_Provider::class );
		$postbox_provider = $this->resolve( Selection_Postbox_Provider::class );
		$git_box          = $this->resolve( Selection_Git_Box::class );
		$hint_provider    = $this->resolve( Selection_Hint_Provider::class );

		$own_providers = array(
			$value_provider,
			$preview_provider,
			$postbox_provider,
			$git_box,
			$hint_provider,
		);

		return array_merge( $shared_providers, $own_providers );
	}
}
