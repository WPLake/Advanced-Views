<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Assets_Reducer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Gutenberg_Editor_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Db_Management;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\File_System;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Post_Selection_Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Creator;

final class Post_Selection_Cpt_Factory extends Factory_Base {
	public function editor_settings(): Cpt_Gutenberg_Editor_Settings {
		$selections_cpt = $this->resolve( Selection_Cpt::class );
		$cpt_name       = $selections_cpt->cpt_name();

		$html_renderer = $this->resolve( Html_Renderer::class );

		return new Cpt_Gutenberg_Editor_Settings( $cpt_name, $html_renderer );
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
		$logger        = $this->resolve( Logger::class );
		$selections_cpt   = $this->resolve( Selection_Cpt::class );
		$folder_name   = $selections_cpt->folder_name();
		$html_renderer = $this->resolve( Html_Renderer::class );
		$plugin        = $this->resolve( Plugin::class );
		$file_system   = new File_System(
			$logger,
			$folder_name,
			$html_renderer,
			$plugin
		);

		$fs_fields     = $this->resolve( Post_Selection_Fs_Fields::class );
		$db_management = new Db_Management(
			$logger,
			$file_system,
			$selections_cpt
		);
		$settings      = $this->resolve( Post_Selection_Settings::class );

		return new Selection_Settings_Storage(
			$logger,
			$file_system,
			$fs_fields,
			$db_management,
			$settings
		);
	}
}
