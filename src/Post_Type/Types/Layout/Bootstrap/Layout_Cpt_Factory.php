<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Assets_Reducer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Gutenberg_Editor_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Db_Management;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\File_System;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Repeater_Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Creator;

final class Layout_Cpt_Factory extends Factory_Base {
	public function editor_settings(): Cpt_Gutenberg_Editor_Settings {
		$layouts_cpt = $this->resolve( Layout_Cpt::class );
		$cpt_name    = $layouts_cpt->cpt_name();

		$html_renderer = $this->resolve( Html_Renderer::class );

		return new Cpt_Gutenberg_Editor_Settings( $cpt_name, $html_renderer );
	}

	public function assets_reducer(): Cpt_Assets_Reducer {
		$settings_storage = $this->resolve( Settings_Storage::class );
		$layouts_cpt      = $this->resolve( Layout_Cpt::class );
		$cpt_name         = $layouts_cpt->cpt_name();

		$html_renderer = $this->resolve( Html_Renderer::class );

		return new Cpt_Assets_Reducer(
			$settings_storage,
			$cpt_name,
			$html_renderer
		);
	}

	public function layout_settings(): Layout_Settings {
		$creator = $this->resolve( Creator::class );

		return $creator->create( Layout_Settings::class );
	}

	public function item_settings(): Item_Settings {
		$creator = $this->resolve( Creator::class );

		return $creator->create( Item_Settings::class );
	}

	public function repeater_field_settings(): Repeater_Field_Settings {
		$creator = $this->resolve( Creator::class );

		return $creator->create( Repeater_Field_Settings::class );
	}

	public function settings_storage(): Layout_Settings_Storage {
		$logger        = $this->resolve( Logger::class );
		$layouts_cpt   = $this->resolve( Layout_Cpt::class );
		$folder_name   = $layouts_cpt->folder_name();
		$html_renderer = $this->resolve( Html_Renderer::class );
		$plugin        = $this->resolve( Plugin::class );
		$file_system   = new File_System(
			$logger,
			$folder_name,
			$html_renderer,
			$plugin
		);

		$fs_fields     = $this->resolve( Layout_Fs_Fields::class );
		$db_management = new Db_Management(
			$logger,
			$file_system,
			$layouts_cpt
		);
		$settings      = $this->resolve( Layout_Settings::class );

		return new Layout_Settings_Storage(
			$logger,
			$file_system,
			$fs_fields,
			$db_management,
			$settings
		);
	}
}
