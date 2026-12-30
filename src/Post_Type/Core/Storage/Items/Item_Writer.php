<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Derived\Derived_File_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing\Item_Post_Editor;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;

defined( 'ABSPATH' ) || exit;

final class Item_Writer extends Loggable_Actor {
	private Field_File_Store $file_store;
	private Fs_Fields $fs_fields;
	private Derived_File_Composer $derived_file_composer;
	private Item_Index $item_index;
	private Item_Post_Editor $post_editor;

	public function __construct(
		Logger $logger,
		Field_File_Store $file_store,
		Fs_Fields $fs_fields,
		Derived_File_Composer $derived_file_composer,
		Item_Index $item_index,
		Item_Post_Editor $post_editor
	) {
		parent::__construct( $logger );

		$this->file_store            = $file_store;
		$this->fs_fields             = $fs_fields;
		$this->derived_file_composer = $derived_file_composer;
		$this->item_index            = $item_index;
		$this->post_editor           = $post_editor;
	}

	public function save( Cpt_Settings $cpt_settings, bool $is_force_to_db = false ): void {
		// trashed posts are saved to DB only.
		$post_id    = $cpt_settings->get_post_id();
		$is_trashed = $this->is_trashed_post( $post_id );

		// the inactive FS is the case of the deactivation of the Theme storage option.
		$is_fs_active = $this->is_fs_active();

		$is_db_only = $is_force_to_db || $is_trashed || ! $is_fs_active;

		if ( $is_db_only ) {
			$this->save_to_db( $cpt_settings );

			return;
		}

		$this->save_to_fs( $cpt_settings );
	}

	protected function is_fs_active(): bool {
		$item_folders = $this->file_store->get_item_folders();
		$theme_store  = $item_folders->get_theme_store();

		return $theme_store->is_active();
	}

	protected function is_trashed_post( int $post_id ): bool {
		$trashed_post_ids = $this->item_index->get_trashed_post_ids();
		$is_in_trash_list = in_array(
			$post_id,
			$trashed_post_ids,
			true
		);

		return 0 !== $post_id && $is_in_trash_list;
	}

	protected function save_to_db( Cpt_Settings $cpt_settings ): void {
		$cpt_settings->saveToPostContent();

		$log_context = array(
			'post_id'   => $cpt_settings->get_post_id(),
			'unique_id' => $cpt_settings->get_unique_id(),
		);

		$this->get_logger()
			->debug( 'saved Cpt_Date item to the DB', $log_context );
	}

	protected function save_to_fs( Cpt_Settings $cpt_settings ): void {
		$unique_id = $cpt_settings->get_unique_id( true );
		$post_id   = $cpt_settings->get_post_id();

		$this->write_fs_fields( $cpt_settings, $unique_id );

		$log_context = array(
			'post_id'   => $post_id,
			'unique_id' => $cpt_settings->get_unique_id(),
		);

		$this->get_logger()
			->debug( 'saved Cpt_Date item to the FS', $log_context );

		// keep the exposed post fields actual, if the post is present.
		if ( 0 !== $post_id ) {
			$this->update_exposed_post_fields( $cpt_settings, $post_id );
		}
	}

	protected function write_fs_fields( Cpt_Settings $cpt_settings, string $unique_id ): void {
		$fs_field_values = $this->get_fs_field_values( $cpt_settings );

		$written_file_names = $this->file_store->write_fields_to_fs(
			$unique_id,
			$cpt_settings->title,
			$fs_field_values
		);

		$obsolete_file_names = $this->get_obsolete_file_names(
			$cpt_settings,
			$fs_field_values,
			$written_file_names
		);

		$this->file_store->delete_fields_from_fs( $unique_id, $obsolete_file_names );
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_fs_field_values( Cpt_Settings $cpt_settings ): array {
		$derived_file_values = $this->derived_file_composer->get_derived_file_values( $cpt_settings );
		$data_file_values    = $this->fs_fields->get_data_file_values( $cpt_settings );

		return array_merge( $derived_file_values, $data_file_values );
	}

	protected function update_exposed_post_fields( Cpt_Settings $cpt_settings, int $post_id ): void {
		$exposed_fields = $cpt_settings->get_exposed_post_fields();
		$post_data      = array_merge( $exposed_fields, array( 'ID' => $post_id ) );

		$this->post_editor->update_post( $post_data );
	}

	/**
	 * The empty and the old-format files are removed only once all the files are written,
	 * otherwise a failed write could leave the only copy of a value deleted.
	 *
	 * @param array<string,string> $fs_field_values
	 * @param string[]             $written_file_names
	 *
	 * @return string[]
	 */
	protected function get_obsolete_file_names( Cpt_Settings $cpt_settings, array $fs_field_values, array $written_file_names ): array {
		$field_file_names     = array_keys( $fs_field_values );
		$unwritten_file_names = array_diff( $field_file_names, $written_file_names );
		$is_all_written       = 0 === count( $unwritten_file_names );

		if ( $is_all_written ) {
			return $this->get_removable_file_names( $cpt_settings );
		}

		return array();
	}

	/**
	 * @return string[]
	 */
	protected function get_removable_file_names( Cpt_Settings $cpt_settings ): array {
		$empty_file_names    = $this->fs_fields->get_empty_fs_field_file_names( $cpt_settings );
		$fallback_file_names = $this->fs_fields->get_fallback_fs_field_file_names();

		return array_merge( $empty_file_names, $fallback_file_names );
	}
}
