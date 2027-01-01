<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Provision\Service_File_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Provision\Writable_Dir_Checker;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Filesystem_Base;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

/**
 * The base folder of the theme storage (or an external one): resolving, provisioning and disposing it.
 */
final class Theme_Store implements Actor {
	private string $base_folder;
	private bool $is_external_base_folder;
	private bool $is_base_folder_resolved;
	private ?WP_Filesystem_Base $wp_filesystem_base;
	private Plugin $plugin;
	private Service_File_Provider $file_provider;
	private Writable_Dir_Checker $dir_checker;

	public function __construct(
		Html_Renderer $html_renderer,
		Plugin $plugin,
		Service_File_Provider $file_provider,
		string $external_base_folder = ''
	) {
		$this->base_folder             = $external_base_folder;
		$this->is_external_base_folder = strlen( $external_base_folder ) > 0;
		$this->is_base_folder_resolved = $this->is_external_base_folder;
		$this->wp_filesystem_base      = null;
		$this->plugin                  = $plugin;
		$this->file_provider           = $file_provider;
		$this->dir_checker             = new Writable_Dir_Checker( $html_renderer );
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// set only if it isn't an external folder.
		if ( ! $this->is_external_base_folder ) {
			$this->set_base_folder( $route_detector );
		}
	}

	/**
	 * Built from the DB value, as the theme isn't loaded yet at the plugin load time.
	 */
	public function get_target_base_folder(): string {
		$option     = get_option( 'stylesheet' );
		$stylesheet = string( $option );
		$theme_root = get_theme_root( $stylesheet );

		return sprintf(
			'%s/%s/advanced-views',
			$theme_root,
			$stylesheet
		);
	}

	public function get_base_folder(): string {
		if ( ! $this->is_base_folder_resolved ) {
			$this->resolve_base_folder();
		}

		return $this->base_folder;
	}

	public function set_base_folder( ?Route_Detector $route_detector = null ): void {
		$this->resolve_base_folder();

		$base_folder     = $this->get_base_folder();
		$has_base_folder = strlen( $base_folder ) > 0;

		// null if called from the SettingsPage.
		$is_checkable = $has_base_folder && $route_detector instanceof Route_Detector;

		if ( $is_checkable ) {
			$this->dir_checker->check_write_access( $base_folder, $route_detector );
		}
	}

	/**
	 * Copies the plugin's template files into the folder, overwriting the existing ones. Skipped when the storage is off.
	 */
	public function copy_template_files(): void {
		if ( $this->is_active() ) {
			$base_folder = $this->get_base_folder();

			$this->file_provider->copy_service_files( $base_folder );
		}
	}

	public function is_active(): bool {
		$base_folder = $this->get_base_folder();

		return strlen( $base_folder ) > 0;
	}

	/**
	 * Whether the theme storage may be switched: a Pro feature, requiring an active license.
	 */
	public function is_available(): bool {
		return $this->plugin->is_activated_pro();
	}

	/**
	 * Drops the cached theme folder, so the next read checks the disk again.
	 */
	public function reset_base_folder(): self {
		if ( ! $this->is_external_base_folder ) {
			$this->base_folder             = '';
			$this->is_base_folder_resolved = false;

			// another request may have renamed or removed the folder.
			clearstatcache();
		}

		return $this;
	}

	/**
	 * Renames the base folder to "<name>-disabled_<timestamp>". Nothing is ever overwritten.
	 */
	public function archive_base_folder( string $collision_suffix ): bool {
		$base_folder    = $this->get_base_folder();
		$wp_filesystem  = $this->get_wp_filesystem();
		$archive_folder = $this->get_archive_folder( $base_folder, $collision_suffix );

		return $wp_filesystem->move( $base_folder, $archive_folder );
	}

	public function remove_base_folder(): bool {
		$base_folder = $this->get_base_folder();

		return $this->get_wp_filesystem()
			->rmdir( $base_folder, true );
	}

	public function get_wp_filesystem(): WP_Filesystem_Base {
		if ( null === $this->wp_filesystem_base ) {
			$this->wp_filesystem_base = WP_Filesystem_Factory::get_wp_filesystem();
		}

		return $this->wp_filesystem_base;
	}

	protected function get_archive_folder( string $base_folder, string $collision_suffix ): string {
		$timestamp      = time();
		$archive_folder = sprintf(
			'%s-disabled_%d',
			$base_folder,
			$timestamp
		);
		$is_taken       = $this->get_wp_filesystem()
			->exists( $archive_folder );

		return $is_taken ?
			sprintf( '%s_%s', $archive_folder, $collision_suffix ) :
			$archive_folder;
	}

	protected function resolve_base_folder(): void {
		if ( ! $this->is_external_base_folder ) {
			$this->resolve_theme_base_folder();
		}
	}

	protected function resolve_theme_base_folder(): void {
		$target_base_folder = $this->get_target_base_folder();
		$is_dir             = $this->get_wp_filesystem()
			->is_dir( $target_base_folder );

		$this->is_base_folder_resolved = true;
		$this->base_folder             = $is_dir ?
			$target_base_folder :
			'';
	}
}
