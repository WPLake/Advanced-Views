<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Provisioning;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Filesystem_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Guards the theme storage folder: adds the protection files and guides, or warns when the folder isn't writable.
 */
final class Service_File_Provider {
	private Writable_Dir_Checker $dir_checker;
	private Plugin_Meta $plugin_meta;

	public function __construct( Html_Renderer $html_renderer, Plugin_Meta $plugin_meta ) {
		$this->dir_checker = new Writable_Dir_Checker( $html_renderer );
		$this->plugin_meta   = $plugin_meta;
	}

	public function protect_folder(
		string $base_folder,
		WP_Filesystem_Base $wp_filesystem,
		?Route_Detector $route_detector
	): void {
		// null if called from the SettingsPage.
		$is_check_failed = $route_detector instanceof Route_Detector &&
			Writable_Dir_Checker::is_write_check_failed( $base_folder, $route_detector );

		if ( ! $is_check_failed ) {
			$this->create_htaccess_file( $base_folder, $wp_filesystem );
			$this->create_gitignore_file( $base_folder, $wp_filesystem );

			return;
		}

		$this->dir_checker->show_warning( $base_folder );
	}

	/**
	 * Copies the AI agent guides from the plugin, overwriting the existing ones.
	 */
	public function write_guides( string $base_folder, WP_Filesystem_Base $wp_filesystem ): void {
		$source_folder = $this->plugin_meta->get_root_path( 'pre_built/agents' );
		$file_names    = array( 'AGENTS.md', 'CLAUDE.md' );

		foreach ( $file_names as $file_name ) {
			$source_file = sprintf( '%s/%s', $source_folder, $file_name );
			$guide_file  = sprintf( '%s/%s', $base_folder, $file_name );

			$wp_filesystem->copy( $source_file, $guide_file, true );
		}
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
