<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Tabs\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Fs_Only_Item_Finder;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Multilingual_File;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Formats\Links_File;
use Org\Wplake\Advanced_Views\Post_Type\Bootstrap\Cpt_Storage_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File_Composer;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local\Fs_Only_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs\Layout_Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Table\Selection_Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Post_Selection_Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Tabs\Post_Selection_Pre_Built_Tab;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Engines_Storage;

final class Selection_Tabs_Factory extends Factory_Base {
	public function fs_only_tab(): Fs_Only_Tab {
		$cpt_table           = $this->resolve( Selection_Cpt_Table::class );
		$settings_storage    = $this->resolve( Selection_Settings_Storage::class );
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

	public function pre_built_tab(): Post_Selection_Pre_Built_Tab {
		$logger                     = $this->resolve( Logger::class );
		$html_renderer              = $this->resolve( Html_Renderer::class );
		$provider_cluster           = $this->resolve( Field_Provider_Cluster::class );
		$group_porter               = $this->resolve( Related_Group_Porter::class );
		$pre_built_settings_storage = $this->pre_built_settings_storage();

		$cpt_table             = $this->resolve( Selection_Cpt_Table::class );
		$settings_storage      = $this->resolve( Selection_Settings_Storage::class );
		$migrator              = $this->resolve( Cpt_Settings_Migrator::class );
		$layouts_pre_built_tab = $this->resolve( Layout_Pre_Built_Tab::class );
		$row_title             = $this->resolve( Row_Title_Composer::class );

		return new Post_Selection_Pre_Built_Tab(
			$cpt_table,
			$settings_storage,
			$pre_built_settings_storage,
			$provider_cluster,
			$group_porter,
			$migrator,
			$logger,
			$layouts_pre_built_tab,
			$html_renderer,
			$row_title
		);
	}

	protected function pre_built_settings_storage(): Selection_Settings_Storage {
		$logger             = $this->resolve( Logger::class );
		$selections_cpt     = $this->resolve( Selection_Cpt::class );
		$engines_storage    = $this->resolve( Engines_Storage::class );
		$selection_settings = $this->resolve( Post_Selection_Settings::class );

		$storage_factory       = $this->resolve( Cpt_Storage_Factory::class );
		$theme_store           = $storage_factory->pre_built_theme_store();
		$file_store            = $storage_factory->field_file_store( $selections_cpt, $theme_store );
		$item_index            = $storage_factory->item_index(
			$file_store,
			$selections_cpt,
			true
		);
		$fs_fields             = new Post_Selection_Fs_Fields( $engines_storage );
		$multilingual_file     = new Multilingual_File( $engines_storage );
		$links_file            = new Links_File();
		$derived_file_composer = new Derived_File_Composer( $multilingual_file, $links_file );

		return new Selection_Settings_Storage(
			$logger,
			$file_store,
			$fs_fields,
			$item_index,
			$derived_file_composer,
			$selection_settings
		);
	}
}
