<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Protection;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Filesystem_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Guards the theme storage folder: adds the protection files, or warns when the folder isn't writable.
 */
final class Theme_Folder_Protector {
	private Folder_Write_Checker $write_checker;

	public function __construct( Html_Renderer $html_renderer ) {
		$this->write_checker = new Folder_Write_Checker( $html_renderer );
	}

	public function protect_folder(
		string $base_folder,
		WP_Filesystem_Base $wp_filesystem,
		?Route_Detector $route_detector
	): void {
		// null if called from the SettingsPage.
		$is_check_failed = $route_detector instanceof Route_Detector &&
			Folder_Write_Checker::is_write_check_failed( $base_folder, $route_detector );

		if ( ! $is_check_failed ) {
			$this->create_htaccess_file( $base_folder, $wp_filesystem );
			$this->create_gitignore_file( $base_folder, $wp_filesystem );

			return;
		}

		$this->write_checker->show_warning( $base_folder );
	}

	protected function create_htaccess_file( string $base_folder, WP_Filesystem_Base $wp_filesystem ): void {
		$htaccess_file = sprintf( '%s/.htaccess', $base_folder );
		$has_htaccess  = is_file( $htaccess_file );

		if ( ! $has_htaccess ) {
			$htaccess_file_content = "Order Deny,Allow\nDeny from all\n";

			$wp_filesystem->put_contents( $htaccess_file, $htaccess_file_content );
		}
	}

	protected function create_gitignore_file( string $base_folder, WP_Filesystem_Base $wp_filesystem ): void {
		$gitignore_file = sprintf( '%s/.gitignore', $base_folder );
		$has_gitignore  = $wp_filesystem->is_file( $gitignore_file );

		if ( ! $has_gitignore ) {
			$gitignore_file_content = '**/links.md';

			$wp_filesystem->put_contents( $gitignore_file, $gitignore_file_content );
		}
	}
}
