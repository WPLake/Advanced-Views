<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Item_Folders;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items\Item_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items\Item_Writer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items\Lifecycle\Item_Creator;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items\Lifecycle\Item_Trasher;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing\Item_Post_Editor;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Shortcode_Id_Resolver;

defined( 'ABSPATH' ) || exit;

abstract class Cpt_Settings_Storage extends Loggable_Actor {
	private Field_File_Store $file_store;
	private Item_Folders $item_folders;
	private Fs_Fields $fs_fields;
	private Item_Index $item_index;
	private Item_Post_Editor $post_editor;
	private Item_Loader $item_loader;
	private Item_Writer $item_writer;
	private Item_Creator $item_creator;
	private Item_Trasher $item_trasher;
	private Shortcode_Id_Resolver $shortcode_id_resolver;

	public function __construct(
		Logger $logger,
		Field_File_Store $file_store,
		Fs_Fields $fs_fields,
		Item_Index $item_index,
		Derived_File_Composer $derived_file_composer
	) {
		parent::__construct( $logger );

		$this->file_store   = $file_store;
		$this->item_folders = $file_store->get_item_folders();
		$this->fs_fields    = $fs_fields;
		$this->item_index   = $item_index;

		$plugin_cpt        = $item_index->get_plugin_cpt();
		$this->post_editor = new Item_Post_Editor(
			$logger,
			$item_index,
			$plugin_cpt
		);

		$this->item_loader           = new Item_Loader(
			$file_store,
			$fs_fields,
			$item_index
		);
		$this->item_writer           = new Item_Writer(
			$logger,
			$file_store,
			$fs_fields,
			$derived_file_composer,
			$item_index,
			$this->post_editor
		);
		$this->item_creator          = new Item_Creator(
			$file_store,
			$item_index,
			$this->post_editor
		);
		$this->item_trasher          = new Item_Trasher(
			$logger,
			$this,
			$this->item_folders,
			$item_index,
			$this->post_editor
		);
		$this->shortcode_id_resolver = new Shortcode_Id_Resolver( $item_index );
	}

	/**
	 * Drops the loaded items and the cached item lists (post ids and folders), so the next get() reads them again
	 * (e.g. after the post type and folders renaming).
	 */
	abstract public function reset_cache(): self;

	abstract public function replace( string $unique_id, Cpt_Settings $cpt_settings ): void;

	abstract public function get(
		string $unique_id,
		bool $is_force_from_db = false,
		bool $is_force_from_fs = false
	): Cpt_Settings;

	abstract public function create_new(
		string $post_status,
		string $title,
		?int $author_id = null,
		?string $unique_id = null
	): ?Cpt_Settings;

	/**
	 * @return array<string,string>
	 */
	public function get_item_names(): array {
		$list     = array();
		$post_ids = $this->item_index->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$list[ $unique_id ] = $this->get_item_name( $unique_id, $post_id );
		}

		return $list;
	}

	/**
	 * @return Cpt_Settings[]
	 */
	public function get_all(): array {
		$items    = array();
		$post_ids = $this->item_index->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$items[ $unique_id ] = $this->get( $unique_id );
		}

		return $items;
	}

	public function get_unique_id_from_shortcode_id( string $id, string $post_type ): string {
		return $this->shortcode_id_resolver->resolve_unique_id( $id, $post_type );
	}

	public function save( Cpt_Settings $cpt_settings, bool $is_force_to_db = false ): bool {
		return $this->item_writer->save( $cpt_settings, $is_force_to_db );
	}

	public function rename( Cpt_Settings $cpt_settings, string $new_title ): void {
		$cpt_settings->title = $new_title;

		$theme_store = $this->get_theme_store();

		if ( $theme_store->is_active() ) {
			$short_unique_id = $cpt_settings->get_unique_id( true );

			$this->item_folders->rename_item( $short_unique_id, $new_title );
		}
	}

	// note: the post must already be trashed by WP.
	public function trash( int $post_id ): void {
		$this->item_trasher->trash( $post_id );
	}

	// note: the post must be already unTrashed by WP.
	public function un_trash( int $post_id ): void {
		$this->item_trasher->un_trash( $post_id );
	}

	public function delete_and_bypass_trash( Cpt_Settings $cpt_settings ): void {
		$this->item_trasher->delete_and_bypass_trash( $cpt_settings );
	}

	public function delete_all_items(): void {
		$post_ids = $this->item_index->get_post_ids();

		foreach ( $post_ids as $unique_id => $post_id ) {
			$cpt_data = $this->get( $unique_id );

			$this->delete_and_bypass_trash( $cpt_data );
		}
	}

	public function is_readable_fs_item( string $unique_id ): bool {
		return $this->item_loader->is_readable_fs_item( $unique_id );
	}

	public function get_theme_store(): Theme_Store {
		return $this->item_folders->get_theme_store();
	}

	public function get_item_folders(): Item_Folders {
		return $this->item_folders;
	}

	public function get_field_file_store(): Field_File_Store {
		return $this->file_store;
	}

	public function get_item_index(): Item_Index {
		return $this->item_index;
	}

	public function get_item_post_editor(): Item_Post_Editor {
		return $this->post_editor;
	}

	public function get_fs_fields(): Fs_Fields {
		return $this->fs_fields;
	}

	abstract protected function get_unique_id_field_name(): string;

	abstract protected function get_title_field_name(): string;

	protected function load(
		Cpt_Settings $cpt_settings,
		string $unique_id,
		bool $is_force_from_db = false,
		bool $is_force_from_fs = false
	): void {
		$this->item_loader->load(
			$cpt_settings,
			$unique_id,
			$is_force_from_db,
			$is_force_from_fs
		);
	}

	// $unique_id is for import only.
	protected function make_new(
		string $post_status,
		string $title,
		?int $author_id = null,
		?string $unique_id = null
	): string {
		$unique_id_field_name = $this->get_unique_id_field_name();
		$title_field_name     = $this->get_title_field_name();

		return $this->item_creator->make_new(
			$post_status,
			$title,
			$author_id,
			$unique_id,
			$unique_id_field_name,
			$title_field_name
		);
	}

	protected function reset_item_lists(): void {
		$this->item_index->reset_post_ids();
		$this->item_folders->reset_item_folders();
	}

	protected function get_item_name( string $unique_id, int $post_id ): string {
		// use get_the_title if post is available,
		// as it's better than parsing the whole json and create items for the title only.
		return 0 !== $post_id ?
			get_the_title( $post_id ) :
			$this->get( $unique_id )->title;
	}
}
