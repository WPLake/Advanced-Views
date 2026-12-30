<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields\Fs_Fields;
use WP_Filesystem_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, writes and deletes the field files of the items.
 */
final class Field_File_Store {
	private Item_Folders $item_folders;

	public function __construct( Item_Folders $item_folders ) {
		$this->item_folders = $item_folders;
	}

	public function get_item_folders(): Item_Folders {
		return $this->item_folders;
	}

	/**
	 * @param string[] $field_files
	 *
	 * @return array<string,mixed>
	 */
	public function read_fields_from_fs( string $item_id, array $field_files ): array {
		$item_folder_path = $this->get_existing_item_folder_path( $item_id );
		$is_found         = strlen( $item_folder_path ) > 0;

		if ( $is_found ) {
			return $this->read_files_from_folder( $item_folder_path, $field_files );
		}

		return array();
	}

	/**
	 * @param string[] $field_files
	 */
	public function delete_fields_from_fs( string $item_id, array $field_files ): void {
		$item_folder = $this->item_folders->get_item_folder_by_short_unique_id( $item_id );
		$has_folder  = strlen( $item_folder ) > 0;

		if ( $has_folder ) {
			$this->delete_files_from_item_folder( $item_folder, $field_files );
		}
	}

	/**
	 * @param array<string|int,string> $field_files
	 *
	 * @return string[]
	 */
	public function write_fields_to_fs(
		string $item_id,
		string $item_title,
		array $field_files
	): array {
		$theme_store          = $this->item_folders->get_theme_store();
		$base_folder          = $theme_store->get_base_folder();
		$type_folder          = $this->item_folders->get_type_folder_path( $base_folder );
		$has_base_folder      = strlen( $base_folder ) > 0;
		$is_type_folder_ready = $has_base_folder &&
			$this->create_folder_if_missing( $type_folder );

		if ( $is_type_folder_ready ) {
			return $this->write_item_fields(
				$type_folder,
				$item_id,
				$item_title,
				$field_files
			);
		}

		return array();
	}

	protected function get_wp_filesystem(): WP_Filesystem_Base {
		$theme_store = $this->item_folders->get_theme_store();

		return $theme_store->get_wp_filesystem();
	}

	protected function get_existing_item_folder_path( string $item_id ): string {
		$type_folder = $this->item_folders->get_existing_type_folder();
		$item_folder = $this->item_folders->get_item_folder_by_short_unique_id( $item_id );

		$is_known = strlen( $type_folder ) > 0 &&
			strlen( $item_folder ) > 0;

		if ( $is_known ) {
			$parts = array(
				$type_folder,
				$item_folder,
			);

			return join( '/', $parts );
		}

		return '';
	}

	/**
	 * @param string[] $field_files
	 *
	 * @return array<string,mixed>
	 */
	protected function read_files_from_folder( string $item_folder_path, array $field_files ): array {
		$fields = array();

		foreach ( $field_files as $field_file ) {
			$value = $this->read_field_value( $item_folder_path, $field_file );

			if ( null !== $value ) {
				$fields[ $field_file ] = $value;
			}
		}

		return $fields;
	}

	/**
	 * @return mixed null when the file can't be read
	 */
	protected function read_field_value( string $item_folder_path, string $field_file ) {
		$content = $this->read_file_content( $item_folder_path, $field_file );

		return is_string( $content ) ?
			self::get_field_value_from_file( $field_file, $content ) :
			null;
	}

	protected function read_file_content( string $item_folder_path, string $field_file ): ?string {
		$wp_filesystem = $this->get_wp_filesystem();
		$parts         = array(
			$item_folder_path,
			$field_file,
		);
		$file_path     = join( '/', $parts );

		$is_file = $wp_filesystem->is_file( $file_path );
		$content = $is_file ?
			$wp_filesystem->get_contents( $file_path ) :
			false;

		return is_string( $content ) ?
			$content :
			null;
	}

	protected function create_folder_if_missing( string $folder ): bool {
		$wp_filesystem = $this->get_wp_filesystem();

		if ( $wp_filesystem->is_dir( $folder ) ) {
			return true;
		}

		$is_created = $wp_filesystem->mkdir( $folder, 0755 );

		return false !== $is_created;
	}

	/**
	 * @param array<string|int,string> $field_files
	 *
	 * @return string[]
	 */
	protected function write_item_fields( string $type_folder, string $item_id, string $item_title, array $field_files ): array {
		$item_folder      = $this->item_folders->get_item_folder_by_short_unique_id( $item_id );
		$is_new_item      = 0 === strlen( $item_folder );
		$item_folder_name = self::resolve_item_folder_name(
			$item_folder,
			$item_id,
			$item_title
		);
		$path_parts       = array(
			$type_folder,
			$item_folder_name,
		);
		$item_folder_path = join( '/', $path_parts );

		$is_folder_ready = ! $is_new_item ||
			$this->create_item_folder(
				$item_folder_path,
				$item_id,
				$item_folder_name
			);

		if ( $is_folder_ready ) {
			return $this->write_files_to_folder( $item_folder_path, $field_files );
		}

		return array();
	}

	protected static function resolve_item_folder_name( string $item_folder, string $item_id, string $item_title ): string {
		$has_folder = strlen( $item_folder ) > 0;

		return $has_folder ?
			$item_folder :
			Item_Folders::get_new_item_folder_name( $item_title, $item_id );
	}

	protected function create_item_folder( string $item_folder_path, string $item_id, string $item_folder_name ): bool {
		$wp_filesystem = $this->get_wp_filesystem();
		$is_created    = false !== $wp_filesystem->mkdir( $item_folder_path, 0755 );

		if ( $is_created ) {
			// add the item to the cache.
			$this->item_folders->add_item_folder( $item_id, $item_folder_name );
		}

		return $is_created;
	}

	/**
	 * @param array<string|int,string> $field_files
	 *
	 * @return string[]
	 */
	protected function write_files_to_folder( string $item_folder_path, array $field_files ): array {
		$successfully_written = array();

		foreach ( $field_files as $field_file => $field_value ) {
			$parts      = array(
				$item_folder_path,
				$field_file,
			);
			$file_path  = join( '/', $parts );
			$is_written = $this->write_file( $file_path, $field_value );

			if ( $is_written ) {
				$successfully_written[] = (string) $field_file;
			}
		}

		return $successfully_written;
	}

	protected function write_file( string $file_path, string $content ): bool {
		// the file name may include a sub folder.
		$folder_path     = dirname( $file_path );
		$is_folder_ready = $this->create_folder_if_missing( $folder_path );

		if ( $is_folder_ready ) {
			$is_written = $this->get_wp_filesystem()
				->put_contents( $file_path, $content );

			return false !== $is_written;
		}

		return false;
	}

	/**
	 * @param string[] $field_files
	 */
	protected function delete_files_from_item_folder( string $item_folder, array $field_files ): void {
		$wp_filesystem = $this->get_wp_filesystem();
		$file_paths    = $this->get_existing_file_paths( $item_folder, $field_files );

		foreach ( $file_paths as $file_path ) {
			$wp_filesystem->delete( $file_path );
		}
	}

	/**
	 * @param string[] $field_files
	 *
	 * @return string[]
	 */
	protected function get_existing_file_paths( string $item_folder, array $field_files ): array {
		$wp_filesystem    = $this->get_wp_filesystem();
		$item_folder_path = $this->item_folders->get_item_folder_path( $item_folder );
		$file_paths       = array_map(
			fn( string $field_file ) => sprintf(
				'%s/%s',
				$item_folder_path,
				$field_file
			),
			$field_files
		);

		return array_filter(
			$file_paths,
			fn( string $file_path ) => $wp_filesystem->is_file( $file_path )
		);
	}

	/**
	 * @return mixed
	 */
	protected static function get_field_value_from_file( string $field_file, string $file_content ) {
		if ( Fs_Fields::DATA_JSON === $field_file ) {
			return self::decode_json_content( $file_content );
		}

		return $file_content;
	}

	/**
	 * @return mixed
	 */
	protected static function decode_json_content( string $content ) {
		$json = json_decode( $content, true );

		return $json ?? array();
	}
}
