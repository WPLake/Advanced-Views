<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Item_Folders;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Plugin_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Provision\Service_File_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;

/**
 * The parts every CPT settings storage is made of.
 */
final class Cpt_Storage_Factory extends Factory_Base {
	public function field_file_store( Plugin_Cpt $plugin_cpt, Theme_Store $theme_store ): Field_File_Store {
		$logger       = $this->resolve( Logger::class );
		$folder_name  = $plugin_cpt->folder_name();
		$item_folders = new Item_Folders(
			$logger,
			$folder_name,
			$theme_store
		);

		return new Field_File_Store( $item_folders );
	}

	public function item_index(
		Field_File_Store $file_store,
		Plugin_Cpt $plugin_cpt,
		bool $is_external_storage = false
	): Item_Index {
		$item_folders = $file_store->get_item_folders();

		return new Item_Index(
			$item_folders,
			$plugin_cpt,
			$is_external_storage
		);
	}

	public function pre_built_theme_store(): Theme_Store {
		$html_renderer  = $this->resolve( Html_Renderer::class );
		$plugin         = $this->resolve( Plugin::class );
		$plugin_meta    = $this->resolve( Plugin_Meta::class );
		$pre_built_path = $plugin_meta->get_root_path( 'pre_built' );
		$file_provider  = $this->resolve( Service_File_Provider::class );

		return new Theme_Store(
			$html_renderer,
			$plugin,
			$file_provider,
			$pre_built_path
		);
	}
}
