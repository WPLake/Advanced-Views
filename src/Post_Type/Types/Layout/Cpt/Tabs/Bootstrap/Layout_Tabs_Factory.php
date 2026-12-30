<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Fs_Only_Item_Finder;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Multilingual_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Links_File;
use Org\Wplake\Advanced_Views\Post_Type\Bootstrap\Cpt_Storage_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Derived_File_Composer;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local\Fs_Only_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Overview\Layout_Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Bulk_Validation_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;

final class Layout_Tabs_Factory extends Factory_Base {
	public function fs_only_tab(): Fs_Only_Tab {
		$cpt_table           = $this->resolve( Layout_Cpt_Table::class );
		$settings_storage    = $this->resolve( Layout_Settings_Storage::class );
		$html_renderer       = $this->resolve( Html_Renderer::class );
		$row_title           = $this->resolve( Row_Title_Composer::class );
		$fs_only_item_finder = $this->resolve( Fs_Only_Item_Finder::class );

		return new Fs_Only_Tab(
			$cpt_table,
			$settings_storage,
			$html_renderer,
			$row_title,
			$fs_only_item_finder
		);
	}

	public function bulk_validation_tab(): Layout_Bulk_Validation_Tab {
		$cpt_table        = $this->resolve( Layout_Cpt_Table::class );
		$settings_storage = $this->resolve( Layout_Settings_Storage::class );
		$fs_only_tab      = $this->fs_only_tab();
		$layout_factory   = $this->resolve( Layout_Factory::class );
		$row_title        = $this->resolve( Row_Title_Composer::class );

		return new Layout_Bulk_Validation_Tab(
			$cpt_table,
			$settings_storage,
			$fs_only_tab,
			$layout_factory,
			$row_title
		);
	}

	public function pre_built_tab(): Layout_Pre_Built_Tab {
		$logger                     = $this->resolve( Logger::class );
		$html_renderer              = $this->resolve( Html_Renderer::class );
		$provider_cluster           = $this->resolve( Field_Provider_Cluster::class );
		$group_porter               = $this->resolve( Related_Group_Porter::class );
		$pre_built_settings_storage = $this->pre_built_settings_storage();

		$cpt_table        = $this->resolve( Layout_Cpt_Table::class );
		$settings_storage = $this->resolve( Layout_Settings_Storage::class );
		$migrator         = $this->resolve( Cpt_Settings_Migrator::class );
		$row_title        = $this->resolve( Row_Title_Composer::class );

		return new Layout_Pre_Built_Tab(
			$cpt_table,
			$settings_storage,
			$pre_built_settings_storage,
			$provider_cluster,
			$group_porter,
			$migrator,
			$logger,
			$html_renderer,
			$row_title
		);
	}

	protected function pre_built_settings_storage(): Layout_Settings_Storage {
		$logger          = $this->resolve( Logger::class );
		$layout_cpt      = $this->resolve( Layout_Cpt::class );
		$engines_storage = $this->resolve( Engines_Storage::class );
		$layout_settings = $this->resolve( Layout_Settings::class );

		$storage_factory       = $this->resolve( Cpt_Storage_Factory::class );
		$theme_store           = $storage_factory->pre_built_theme_store();
		$file_store            = $storage_factory->field_file_store( $layout_cpt, $theme_store );
		$item_index            = $storage_factory->item_index(
			$file_store,
			$layout_cpt,
			true
		);
		$fs_fields             = new Layout_Fs_Fields( $engines_storage );
		$multilingual_file     = new Multilingual_File( $engines_storage );
		$links_file            = new Links_File();
		$derived_file_composer = new Layout_Derived_File_Composer( $multilingual_file, $links_file );

		return new Layout_Settings_Storage(
			$logger,
			$file_store,
			$fs_fields,
			$item_index,
			$derived_file_composer,
			$layout_settings
		);
	}
}
