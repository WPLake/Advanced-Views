<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files;

use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

/**
 * The item folders of one type: finding, naming, renaming and removing them.
 */
final class Item_Folders extends Loggable_Actor {
	/**
	 * For cache purposes.
	 *
	 * @var array<string,string>
	 */
	private array $item_folders;
	private bool $is_read_item_folders;
	private string $items_folder_name;
	private Theme_Store $theme_store;

	public function __construct( Logger $logger, string $items_folder_name, Theme_Store $theme_store ) {
		parent::__construct( $logger );

		$this->items_folder_name    = $items_folder_name;
		$this->item_folders         = array();
		$this->is_read_item_folders = false;
		$this->theme_store          = $theme_store;
	}

	public static function get_new_item_folder_name( string $item_title, string $item_id ): string {
		$fs_title = self::get_fs_title( $item_title );

		return sprintf(
			'%s_%s',
			$fs_title,
			$item_id
		);
	}

	public static function get_fs_title( string $title ): string {
		$title    = strtolower( $title );
		$fs_title = preg_replace(
			'/[^a-z0-9]/',
			'-',
			$title
		);

		return is_string( $fs_title ) ?
			$fs_title :
			'';
	}

	public function get_item_folder_by_short_unique_id( string $item_id ): string {
		if ( false === $this->is_read_item_folders ) {
			$this->read_item_folders();
		}

		if ( key_exists( $item_id, $this->item_folders ) ) {
			return $this->item_folders[ $item_id ];
		}

		return '';
	}

	/**
	 * Drops the cached item folders, so the next read gets the actual ones (e.g. after the folder renaming).
	 */
	public function reset_item_folders(): void {
		$this->item_folders         = array();
		$this->is_read_item_folders = false;
	}

	/**
	 * @return array<string,string>
	 */
	public function get_item_folders(): array {
		if ( false === $this->is_read_item_folders ) {
			$this->read_item_folders();
		}

		return $this->item_folders;
	}

	// adds a just created folder to the cache.
	public function add_item_folder( string $short_unique_id, string $item_folder ): void {
		$this->item_folders[ $short_unique_id ] = $item_folder;
	}

	public function rename_item( string $short_unique_id, string $new_title ): void {
		$item_folder = $this->get_item_folder_by_short_unique_id( $short_unique_id );
		$has_folder  = strlen( $item_folder ) > 0;

		if ( $has_folder ) {
			$this->move_item_folder(
				$short_unique_id,
				$item_folder,
				$new_title
			);

			$this->get_logger()
				->debug(
					'renamed Cpt_Data item in the FS',
					array(
						'short_unique_id' => $short_unique_id,
						'new_title'       => $new_title,
					)
				);
		}
	}

	public function get_theme_store(): Theme_Store {
		return $this->theme_store;
	}

	public function delete_item( string $short_unique_id ): void {
		$item_folder = $this->get_item_folder_by_short_unique_id( $short_unique_id );
		$has_folder  = strlen( $item_folder ) > 0;

		if ( $has_folder ) {
			$this->remove_item_folder( $short_unique_id, $item_folder );

			$this->get_logger()
				->debug(
					'removed Cpt_Data item in the FS',
					array(
						'short_unique_id' => $short_unique_id,
					)
				);

			return;
		}

		$this->get_logger()
			->debug(
				'skipped removing Cpt_Data item in the FS, as it was not found in the FS',
				array(
					'short_unique_id' => $short_unique_id,
				)
			);
	}

	public function get_existing_type_folder(): string {
		$base_folder     = $this->theme_store->get_base_folder();
		$has_base_folder = strlen( $base_folder ) > 0;

		if ( $has_base_folder ) {
			$type_folder = $this->get_type_folder_path( $base_folder );

			return $this->filter_existing_folder( $type_folder );
		}

		return '';
	}

	public function get_type_folder_path( string $base_folder ): string {
		$parts = array(
			$base_folder,
			$this->items_folder_name,
		);

		return join( '/', $parts );
	}

	public function get_item_folder_path( string $item_folder ): string {
		$base_folder = $this->theme_store->get_base_folder();
		$parts       = array(
			$base_folder,
			$this->items_folder_name,
			$item_folder,
		);

		return join( '/', $parts );
	}

	protected function move_item_folder( string $short_unique_id, string $item_folder, string $new_title ): void {
		$new_item_folder      = self::get_new_item_folder_name( $new_title, $short_unique_id );
		$item_folder_path     = $this->get_item_folder_path( $item_folder );
		$new_item_folder_path = $this->get_item_folder_path( $new_item_folder );

		$this->theme_store->get_wp_filesystem()
			->move( $item_folder_path, $new_item_folder_path );

		// update the cache.
		$this->item_folders[ $short_unique_id ] = $new_item_folder;
	}

	protected function remove_item_folder( string $short_unique_id, string $item_folder ): void {
		$item_folder_path = $this->get_item_folder_path( $item_folder );

		$this->theme_store->get_wp_filesystem()
			->rmdir( $item_folder_path, true );

		unset( $this->item_folders[ $short_unique_id ] );
	}

	protected function read_item_folders(): void {
		$this->is_read_item_folders = true;
		$this->item_folders         = $this->get_fs_item_folders();
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_fs_item_folders(): array {
		$type_folder    = $this->get_existing_type_folder();
		$is_type_folder = strlen( $type_folder ) > 0;

		if ( $is_type_folder ) {
			$sub_folders = $this->get_sub_folders( $type_folder );

			return self::index_item_folders( $sub_folders );
		}

		return array();
	}

	protected function filter_existing_folder( string $folder ): string {
		$is_dir = $this->theme_store->get_wp_filesystem()
			->is_dir( $folder );

		return $is_dir ?
			$folder :
			'';
	}

	/**
	 * @return array<int|string,mixed>
	 */
	protected function get_sub_folders( string $type_folder ): array {
		$sub_folders = $this->theme_store->get_wp_filesystem()
			->dirlist( $type_folder, false );

		return is_array( $sub_folders ) ?
			$sub_folders :
			array();
	}

	/**
	 * @param array<int|string,mixed> $sub_folders
	 *
	 * @return array<string,string>
	 */
	protected static function index_item_folders( array $sub_folders ): array {
		$item_folders = array();

		foreach ( $sub_folders as $sub_folder_info ) {
			$folder_name  = string( $sub_folder_info, 'name' );
			$folder_info  = explode( '_', $folder_name );
			$parts_number = count( $folder_info );

			if ( 2 === $parts_number ) {
				$item_folders[ $folder_info[1] ] = $folder_name;
			}
		}

		return $item_folders;
	}
}
