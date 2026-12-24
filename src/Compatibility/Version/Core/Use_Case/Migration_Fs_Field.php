<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Core\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\File_System;
use WP_Filesystem_Base;

final class Migration_Fs_Field extends Migration_Base {
	private File_System $file_system;
	private string $from_name;
	private string $to_name;

	public function __construct( Logger $logger, File_System $file_system, string $from_name, string $to_name ) {
		parent::__construct( $logger );

		$this->file_system = $file_system;
		$this->from_name   = $from_name;
		$this->to_name     = $to_name;
	}

	public function migrate(): void {
		$this->rename_field_files();
	}

	protected function rename_field_files(): void {
		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$base_folder = $theme_store->get_base_folder();

			$renamed_items = $this->rename_file_recursively( $base_folder );
			$details       = array( 'renamed_items' => $renamed_items );
			$log_args      = $this->get_log_args( $details );

			$this->logger->info( 'Renamed files', $log_args );
		} else {
			$log_args = $this->get_log_args();

			$this->logger->info( 'File system is not active, skipping file renaming', $log_args );
		}
	}

	/**
	 * @return string[] renamed items
	 */
	protected function rename_file_recursively( string $folder ): array {
		$wp_filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		$file_items = $wp_filesystem->dirlist( $folder );

		$renamed_items = array();

		if ( is_array( $file_items ) ) {
			foreach ( $file_items as $file_item ) {
				$item_renamed  = $this->rename_file_item(
					$wp_filesystem,
					$folder,
					$file_item
				);
				$renamed_items = array_merge( $renamed_items, $item_renamed );
			}
		}

		return $renamed_items;
	}

	/**
	 * @param array<string,mixed> $file_item
	 *
	 * @return string[] renamed items
	 */
	protected function rename_file_item( WP_Filesystem_Base $wp_filesystem, string $folder, array $file_item ): array {
		$item_name = $file_item['name'];
		$item_path = sprintf( '%s/%s', $folder, $item_name );

		if ( 'd' === $file_item['type'] ) {
			return $this->rename_file_recursively( $item_path );
		}

		if ( $item_name === $this->from_name ) {
			$to_path = sprintf( '%s/%s', $folder, $this->to_name );

			$wp_filesystem->move( $item_path, $to_path );

			return array( $item_name );
		}

		return array();
	}

	/**
	 * @param array<string,mixed> $details
	 *
	 * @return array<string,mixed>
	 */
	protected function get_log_args( array $details = array() ): array {
		return array_merge(
			array(
				'from_name' => $this->from_name,
				'to_name'   => $this->to_name,
			),
			$details
		);
	}
}
