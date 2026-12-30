<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items\Lifecycle;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing\Item_Post_Editor;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing\Post_Writer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;

defined( 'ABSPATH' ) || exit;

/**
 * Creates new items with the minimal data.
 */
final class Item_Creator {
	private Field_File_Store $file_store;
	private Item_Index $item_index;
	private Item_Post_Editor $post_editor;

	public function __construct( Field_File_Store $file_store, Item_Index $item_index, Item_Post_Editor $post_editor ) {
		$this->file_store  = $file_store;
		$this->item_index  = $item_index;
		$this->post_editor = $post_editor;
	}

	// $unique_id is for import only.
	public function make_new(
		string $post_status,
		string $title,
		?int $author_id,
		?string $unique_id,
		string $unique_id_field_name,
		string $title_field_name
	): string {
		$unique_id_prefix = $this->item_index->get_unique_id_prefix();

		$unique_id ??= uniqid( $unique_id_prefix );

		$post_id = $this->post_editor->make_new_post(
			$unique_id,
			$post_status,
			$title,
			$author_id
		);

		if ( 0 !== $post_id ) {
			$data = array(
				$unique_id_field_name => $unique_id,
				$title_field_name     => $title,
			);

			$this->save_minimal_data(
				$unique_id,
				$title,
				$post_id,
				$data
			);

			return $unique_id;
		}

		return '';
	}

	/**
	 * Saves the minimum data, otherwise the next get() call won't load the unique id.
	 *
	 * @param array<string,string> $data
	 */
	protected function save_minimal_data( string $unique_id, string $title, int $post_id, array $data ): void {
		$json = self::encode_minimal_json( $data );

		if ( $this->is_fs_active() ) {
			$this->write_minimal_data_to_fs(
				$unique_id,
				$title,
				$json
			);
		} else {
			// don't use 'wp_update_post' to avoid the kses issue https://core.trac.wordpress.org/ticket/38715.
			Post_Writer::write_post_content( $post_id, $json );
		}
	}

	protected function is_fs_active(): bool {
		$item_folders = $this->file_store->get_item_folders();
		$theme_store  = $item_folders->get_theme_store();

		return $theme_store->is_active();
	}

	protected function write_minimal_data_to_fs( string $unique_id, string $title, string $json ): void {
		$item_id = $this->item_index->get_short_unique_id( $unique_id );

		$this->file_store->write_fields_to_fs(
			$item_id,
			$title,
			array( Fs_Fields::DATA_JSON => $json )
		);
	}

	/**
	 * @param array<string,string> $data
	 */
	protected static function encode_minimal_json( array $data ): string {
		$json = wp_json_encode( $data );

		return is_string( $json ) ?
			$json :
			'';
	}
}
