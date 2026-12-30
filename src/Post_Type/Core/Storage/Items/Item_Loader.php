<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Field_File_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

defined( 'ABSPATH' ) || exit;

final class Item_Loader {
	private Field_File_Store $file_store;
	private Fs_Fields $fs_fields;
	private Item_Index $item_index;

	public function __construct(
		Field_File_Store $file_store,
		Fs_Fields $fs_fields,
		Item_Index $item_index
	) {
		$this->file_store = $file_store;
		$this->fs_fields  = $fs_fields;
		$this->item_index = $item_index;
	}

	public function load(
		Cpt_Settings $cpt_settings,
		string $unique_id,
		bool $is_force_from_db = false,
		bool $is_force_from_fs = false
	): void {
		// a not yet saved post has no slug, so it must not resolve to any item.
		$is_saved = strlen( $unique_id ) > 0;

		if ( $is_saved ) {
			$this->load_by_unique_id(
				$cpt_settings,
				$unique_id,
				$is_force_from_db,
				$is_force_from_fs
			);
		}
	}

	public function is_readable_fs_item( string $unique_id ): bool {
		$item_id         = $this->item_index->get_short_unique_id( $unique_id );
		$fs_field_values = $this->file_store->read_fields_from_fs( $item_id, array( Fs_Fields::DATA_JSON ) );

		$data_json  = self::get_fs_data_json( $fs_field_values );
		$data_count = count( $data_json );

		return $data_count > 0;
	}

	protected function load_by_unique_id(
		Cpt_Settings $cpt_settings,
		string $unique_id,
		bool $is_force_from_db,
		bool $is_force_from_fs
	): void {
		$post_ids = $this->item_index->get_post_ids();
		$post_id  = intOrNull( $post_ids, $unique_id );

		$trashed_post_id = $this->get_trashed_post_id( $unique_id, $post_id );

		if ( is_int( $trashed_post_id ) ) {
			// trashed items are loaded from the DB, unless forced from FS (which the trashing process needs).
			$this->load_from_source(
				$cpt_settings,
				$unique_id,
				$trashed_post_id,
				! $is_force_from_fs
			);
		} elseif ( is_int( $post_id ) ) {
			$this->load_from_source(
				$cpt_settings,
				$unique_id,
				$post_id,
				$is_force_from_db
			);
		}
	}

	protected function get_trashed_post_id( string $unique_id, ?int $post_id ): ?int {
		// FS only items are listed with the 0 id, so the trashed list is checked for them too.
		$listed_post_id = $post_id ?? 0;

		if ( 0 === $listed_post_id ) {
			$trashed_post_ids = $this->item_index->get_trashed_post_ids();

			return intOrNull( $trashed_post_ids, $unique_id );
		}

		return null;
	}

	protected function is_fs_active(): bool {
		$item_folders = $this->file_store->get_item_folders();
		$theme_store  = $item_folders->get_theme_store();

		return $theme_store->is_active();
	}

	protected function load_from_source(
		Cpt_Settings $cpt_settings,
		string $unique_id,
		int $post_id,
		bool $is_force_from_db
	): void {
		$is_fs_active = $this->is_fs_active();
		$is_fs_source = $is_fs_active && ! $is_force_from_db;

		if ( $is_fs_source ) {
			$this->load_from_fs(
				$cpt_settings,
				$unique_id,
				$post_id
			);

			return;
		}

		if ( 0 !== $post_id ) {
			$cpt_settings->loadFromPostContent( $post_id );
		}
	}

	protected function load_from_fs( Cpt_Settings $cpt_settings, string $unique_id, int $post_id ): void {
		$fs_field_values = $this->read_item_fields( $cpt_settings, $unique_id );
		$items_count     = count( $fs_field_values );

		// do not mark loaded, if the item is missing in the FS.
		if ( $items_count > 0 ) {
			$this->load_fs_field_values(
				$cpt_settings,
				$post_id,
				$fs_field_values
			);
		}
	}

	/**
	 * data.json is read first, as it tells which template engine files are needed.
	 *
	 * @return array<string,mixed>
	 */
	protected function read_item_fields( Cpt_Settings $cpt_settings, string $unique_id ): array {
		$item_id     = $this->item_index->get_short_unique_id( $unique_id );
		$data_values = $this->file_store->read_fields_from_fs( $item_id, array( Fs_Fields::DATA_JSON ) );
		$data_json   = self::get_fs_data_json( $data_values );
		$file_names  = $this->fs_fields->get_item_file_names( $cpt_settings, $data_json );
		$file_values = $this->file_store->read_fields_from_fs( $item_id, $file_names );

		return array_merge( $data_values, $file_values );
	}

	/**
	 * @param array<string,mixed> $fs_field_values
	 */
	protected function load_fs_field_values( Cpt_Settings $cpt_settings, int $post_id, array $fs_field_values ): void {
		$json = self::get_fs_data_json( $fs_field_values );

		$cpt_settings->load(
			$post_id,
			'',
			$json
		);

		unset( $fs_field_values[ Fs_Fields::DATA_JSON ] );

		$this->fs_fields->set_fs_fields( $cpt_settings, $fs_field_values );

		$this->fs_fields->set_fallback_fs_fields(
			$cpt_settings,
			$fs_field_values,
			$json
		);
	}

	/**
	 * @param array<string,mixed> $fs_field_values
	 *
	 * @return array<string,mixed>
	 */
	protected static function get_fs_data_json( array $fs_field_values ): array {
		$json = $fs_field_values[ Fs_Fields::DATA_JSON ] ?? array();

		return is_array( $json ) ?
			$json :
			array();
	}
}
