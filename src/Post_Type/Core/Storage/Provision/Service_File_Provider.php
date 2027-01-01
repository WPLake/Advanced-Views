<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Provision;

use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use WP_Filesystem_Base;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

/**
 * Provides the theme storage folder with the plugin's service files.
 *
 * The templates are stored with "_" for "." in their names (the "_gitignore" template becomes ".gitignore"):
 * wordpress.org already seems to ignore dot-prefixed files, and may ignore AGENTS.md as is in the near future too.
 */
final class Service_File_Provider {
	private Plugin_Meta $plugin_meta;
	private string $inner_path;

	public function __construct( Plugin_Meta $plugin_meta, string $inner_path ) {
		$this->plugin_meta = $plugin_meta;
		$this->inner_path  = $inner_path;
	}

	/**
	 * Copies the files lying directly in the source folder, restoring the dots in their names.
	 */
	public static function copy_folder_files(
		WP_Filesystem_Base $wp_filesystem,
		string $source_folder,
		string $target_folder
	): void {
		$file_names = self::find_file_names( $wp_filesystem, $source_folder );

		foreach ( $file_names as $file_name ) {
			$source_file = sprintf(
				'%s/%s',
				$source_folder,
				$file_name
			);
			$target_file = self::resolve_target_file( $target_folder, $file_name );

			$wp_filesystem->copy(
				$source_file,
				$target_file,
				true
			);
		}
	}

	/**
	 * Copies the plugin's template files into the folder, overwriting the existing ones.
	 */
	public function copy_service_files( string $target_folder ): void {
		$template_folder = $this->plugin_meta->get_root_path( $this->inner_path );
		$wp_filesystem   = WP_Filesystem_Factory::get_wp_filesystem();

		self::copy_folder_files(
			$wp_filesystem,
			$template_folder,
			$target_folder
		);
	}

	/**
	 * @return string[] names of the files directly in the folder
	 */
	protected static function find_file_names( WP_Filesystem_Base $wp_filesystem, string $folder ): array {
		$entries = $wp_filesystem->dirlist( $folder );
		$entries = arr( $entries );
		$files   = array_filter(
			$entries,
			fn( $entry ) => 'f' === string( $entry, 'type' )
		);

		return array_keys( $files );
	}

	protected static function resolve_target_file( string $target_folder, string $template_name ): string {
		$target_name = str_replace(
			'_',
			'.',
			$template_name
		);

		return sprintf(
			'%s/%s',
			$target_folder,
			$target_name
		);
	}
}
