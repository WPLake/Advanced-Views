<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Filesystem_Base;

use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

class File_System extends Loggable_Actor implements Actor {
	private static bool $is_fs_not_writable_notice_shown = false;

	/**
	 * For cache purposes.
	 *
	 * @var array<string,string>
	 */
	private array $item_folders;
	private bool $is_read_item_folders;
	private string $base_folder;
	private bool $is_external_base_folder;
	private bool $is_base_folder_resolved;
	private string $items_folder_name;
	private ?WP_Filesystem_Base $wp_filesystem_base;
	protected Html_Renderer $html_renderer;

	public function __construct( Logger $logger, string $items_folder_name, Html_Renderer $html_renderer, string $external_base_folder = '' ) {
		parent::__construct( $logger );

		$this->items_folder_name       = $items_folder_name;
		$this->item_folders            = array();
		$this->base_folder             = $external_base_folder;
		$this->is_external_base_folder = '' !== $external_base_folder;
		$this->is_base_folder_resolved = $this->is_external_base_folder;
		$this->is_read_item_folders    = false;
		$this->wp_filesystem_base      = null;
		$this->html_renderer           = $html_renderer;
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

	public function get_fs_title( string $title ): string {
		$title    = strtolower( $title );
		$fs_title = preg_replace( '/[^a-z0-9]/', '-', $title );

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
		$item_folder = $this->get_item_folder_by_short_unique_id( $item_id );
		$has_folder  = strlen( $item_folder ) > 0;

		if ( $has_folder ) {
			$this->delete_files_from_item_folder( $item_folder, $field_files );
		}
	}

	public function rename_item( string $short_unique_id, string $new_title ): void {
		$item_folder = $this->get_item_folder_by_short_unique_id( $short_unique_id );
		$has_folder  = strlen( $item_folder ) > 0;

		if ( $has_folder ) {
			$this->move_item_folder( $short_unique_id, $item_folder, $new_title );

			$this->get_logger()->debug(
				'renamed Cpt_Data item in the FS',
				array(
					'short_unique_id' => $short_unique_id,
					'new_title'       => $new_title,
				)
			);
		}
	}

	public function delete_item( string $short_unique_id ): void {
		$item_folder = $this->get_item_folder_by_short_unique_id( $short_unique_id );
		$has_folder  = strlen( $item_folder ) > 0;

		if ( $has_folder ) {
			$this->remove_item_folder( $short_unique_id, $item_folder );

			$this->get_logger()->debug(
				'removed Cpt_Data item in the FS',
				array(
					'short_unique_id' => $short_unique_id,
				)
			);

			return;
		}

		$this->get_logger()->debug(
			'skipped removing Cpt_Data item in the FS, as it was not found in the FS',
			array(
				'short_unique_id' => $short_unique_id,
			)
		);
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
		$base_folder          = $this->get_base_folder();
		$type_folder          = join( '/', array( $base_folder, $this->items_folder_name ) );
		$has_base_folder      = strlen( $base_folder ) > 0;
		$is_type_folder_ready = $has_base_folder &&
			$this->create_folder_if_missing( $type_folder );

		if ( $is_type_folder_ready ) {
			return $this->write_item_fields( $type_folder, $item_id, $item_title, $field_files );
		}

		return array();
	}

	/**
	 * Built from the DB value, as the theme isn't loaded yet at the plugin load time.
	 */
	public function get_target_base_folder(): string {
		$stylesheet = string( get_option( 'stylesheet' ) );

		return get_theme_root( $stylesheet ) . '/' . $stylesheet . '/advanced-views';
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

		if ( ! $has_base_folder ) {
			return;
		}

		if ( $this->is_writable_check_failed( $route_detector ) ) {
			$this->show_folder_is_not_writable_warning();

			return;
		}

		$this->create_protection_files( $base_folder );
	}

	public function is_active(): bool {
		$base_folder = $this->get_base_folder();

		return strlen( $base_folder ) > 0;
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

	public function get_wp_filesystem(): WP_Filesystem_Base {
		if ( null === $this->wp_filesystem_base ) {
			$this->wp_filesystem_base = WP_Filesystem_Factory::get_wp_filesystem();
		}

		return $this->wp_filesystem_base;
	}

	protected function resolve_base_folder(): void {
		if ( $this->is_external_base_folder ) {
			return;
		}

		$target_base_folder = $this->get_target_base_folder();
		$is_dir             = $this->get_wp_filesystem()->is_dir( $target_base_folder );

		$this->is_base_folder_resolved = true;
		$this->base_folder             = $is_dir ?
			$target_base_folder :
			'';
	}

	protected function read_item_folders(): void {
		$this->is_read_item_folders = true;
		$this->item_folders         = array();

		$base_folder = $this->get_base_folder();

		if ( 0 === strlen( $base_folder ) ) {
			return;
		}

		$type_folder   = join( '/', array( $base_folder, $this->items_folder_name ) );
		$wp_filesystem = $this->get_wp_filesystem();

		if ( false === $wp_filesystem->is_dir( $type_folder ) ) {
			return;
		}

		$sub_folders = $wp_filesystem->dirlist( $type_folder, false );
		$sub_folders = false !== $sub_folders ?
			$sub_folders :
			array();

		foreach ( $sub_folders as $sub_folder_info ) {
			$folder_name = string( $sub_folder_info, 'name' );

			$folder_info = explode( '_', $folder_name );

			if ( 2 !== count( $folder_info ) ) {
				continue;
			}

			$folder_id = $folder_info[1];

			$this->item_folders[ $folder_id ] = $folder_name;
		}
	}

	protected function get_existing_item_folder_path( string $item_id ): string {
		$base_folder = $this->get_base_folder();
		$type_folder = join( '/', array( $base_folder, $this->items_folder_name ) );
		$item_folder = $this->get_item_folder_by_short_unique_id( $item_id );

		$is_known = strlen( $base_folder ) > 0 &&
			strlen( $item_folder ) > 0;

		if ( $is_known ) {
			$is_type_folder = $this->get_wp_filesystem()->is_dir( $type_folder );

			return $is_type_folder ?
				join( '/', array( $type_folder, $item_folder ) ) :
				'';
		}

		return '';
	}

	/**
	 * @param string[] $field_files
	 *
	 * @return array<string,mixed>
	 */
	protected function read_files_from_folder( string $item_folder_path, array $field_files ): array {
		$wp_filesystem = $this->get_wp_filesystem();
		$fields        = array();

		foreach ( $field_files as $field_file ) {
			$file_path = join( '/', array( $item_folder_path, $field_file ) );

			if ( false === $wp_filesystem->is_file( $file_path ) ) {
				continue;
			}

			$content = $wp_filesystem->get_contents( $file_path );

			if ( false === $content ) {
				continue;
			}

			$fields[ $field_file ] = self::get_field_value_from_file( $field_file, $content );
		}

		return $fields;
	}

	protected function create_folder_if_missing( string $folder ): bool {
		$wp_filesystem = $this->get_wp_filesystem();

		if ( $wp_filesystem->is_dir( $folder ) ) {
			return true;
		}

		return false !== $wp_filesystem->mkdir( $folder, 0755 );
	}

	/**
	 * @param array<string|int,string> $field_files
	 *
	 * @return string[]
	 */
	protected function write_item_fields( string $type_folder, string $item_id, string $item_title, array $field_files ): array {
		$item_folder      = $this->get_item_folder_by_short_unique_id( $item_id );
		$is_new_item      = 0 === strlen( $item_folder );
		$new_folder       = $this->get_new_item_folder_name( $item_title, $item_id );
		$item_folder_name = $is_new_item ?
			$new_folder :
			$item_folder;
		$item_folder_path = join( '/', array( $type_folder, $item_folder_name ) );

		$is_folder_ready = ! $is_new_item ||
			$this->create_item_folder( $item_folder_path, $item_id, $item_folder_name );

		if ( $is_folder_ready ) {
			return $this->write_files_to_folder( $item_folder_path, $field_files );
		}

		return array();
	}

	protected function get_new_item_folder_name( string $item_title, string $item_id ): string {
		$fs_title = $this->get_fs_title( $item_title );

		return sprintf( '%s_%s', $fs_title, $item_id );
	}

	protected function create_item_folder( string $item_folder_path, string $item_id, string $item_folder_name ): bool {
		$is_created = false !== $this->get_wp_filesystem()->mkdir( $item_folder_path, 0755 );

		if ( $is_created ) {
			// add the item to the cache.
			$this->item_folders[ $item_id ] = $item_folder_name;
		}

		return $is_created;
	}

	/**
	 * @param array<string|int,string> $field_files
	 *
	 * @return string[]
	 */
	protected function write_files_to_folder( string $item_folder_path, array $field_files ): array {
		$wp_filesystem        = $this->get_wp_filesystem();
		$successfully_written = array();

		foreach ( $field_files as $field_file => $field_value ) {
			$file_path = join( '/', array( $item_folder_path, $field_file ) );

			if ( false !== $wp_filesystem->put_contents( $file_path, $field_value ) ) {
				$successfully_written[] = (string) $field_file;
			}
		}

		return $successfully_written;
	}

	protected function move_item_folder( string $short_unique_id, string $item_folder, string $new_title ): void {
		$new_item_folder      = sprintf( '%s_%s', $this->get_fs_title( $new_title ), $short_unique_id );
		$item_folder_path     = $this->get_item_folder_path( $item_folder );
		$new_item_folder_path = $this->get_item_folder_path( $new_item_folder );

		$this->get_wp_filesystem()->move( $item_folder_path, $new_item_folder_path );

		// update the cache.
		$this->item_folders[ $short_unique_id ] = $new_item_folder;
	}

	protected function remove_item_folder( string $short_unique_id, string $item_folder ): void {
		$item_folder_path = $this->get_item_folder_path( $item_folder );

		$this->get_wp_filesystem()->rmdir( $item_folder_path, true );

		unset( $this->item_folders[ $short_unique_id ] );
	}

	protected function get_item_folder_path( string $item_folder ): string {
		$base_folder = $this->get_base_folder();

		return join( '/', array( $base_folder, $this->items_folder_name, $item_folder ) );
	}

	protected function is_writable_check_failed( ?Route_Detector $route_detector ): bool {
		// null if called from the SettingsPage.
		if ( $route_detector instanceof Route_Detector ) {
			return $this->is_list_route( $route_detector ) &&
				false === $this->is_base_folder_writable();
		}

		return false;
	}

	/**
	 * Checked only for the list screens (for better performance).
	 */
	protected function is_list_route( Route_Detector $route_detector ): bool {
		$is_layout_list    = $route_detector->is_cpt_admin_route( Hard_Layout_Cpt::cpt_name(), Route_Detector::CPT_LIST );
		$is_selection_list = $route_detector->is_cpt_admin_route( Hard_Post_Selection_Cpt::cpt_name(), Route_Detector::CPT_LIST );

		return $is_layout_list || $is_selection_list;
	}

	protected function create_protection_files( string $base_folder ): void {
		$wp_filesystem  = $this->get_wp_filesystem();
		$htaccess_file  = sprintf( '%s/.htaccess', $base_folder );
		$gitignore_file = sprintf( '%s/.gitignore', $base_folder );

		if ( false === is_file( $htaccess_file ) ) {
			$htaccess_file_content = "Order Deny,Allow\nDeny from all\n";

			$wp_filesystem->put_contents( $htaccess_file, $htaccess_file_content );
		}

		if ( false === $wp_filesystem->is_file( $gitignore_file ) ) {
			$gitignore_file_content = '**/links.md';

			$wp_filesystem->put_contents( $gitignore_file, $gitignore_file_content );
		}
	}

	protected function show_folder_is_not_writable_warning(): void {
		$print_notice = function (): void {
			// it's going to be checked in both CPTs, but we need only one notice.
			if ( false === self::$is_fs_not_writable_notice_shown ) {
				self::$is_fs_not_writable_notice_shown = true;

				$notice = $this->compose_not_writable_notice();

				$this->html_renderer->print_html( $notice );
			}
		};

		self::add_action( 'admin_notices', $print_notice );
	}

	protected function compose_not_writable_notice(): Html_Tag {
		$not_writable_label = __( 'The theme storage directory is not writable.', 'acf-views' );
		$not_writable_text  = sprintf( '%s (path = %s)', $not_writable_label, $this->get_base_folder() );
		$permissions_label  = __( 'Check and fix file permissions to work with Views and Cards.', 'acf-views' );
		$warning_label      = __(
			'Note: Do not disable the Theme storage feature before fixing it, otherwise your data will be lost.',
			'acf-views'
		);

		$paragraph = tag( 'p' )
			->content(
				$not_writable_text,
				tag( 'br' ),
				$permissions_label,
				tag( 'br' ),
				$warning_label
			);

		return tag( 'div' )
			->attributes( array( 'class' => 'notice notice-error' ) )
			->content( $paragraph );
	}

	protected function is_base_folder_writable(): bool {
		$test_file     = sprintf( '%s/test.txt', $this->get_base_folder() );
		$wp_filesystem = $this->get_wp_filesystem();

		// the best way to check is to make test write
		// (check of permissions or 'is_writable' is not enough, as it can be set to 777, but the folder can be owned by another user).

		$is_written = false !== $wp_filesystem->put_contents( $test_file, 'test' );

		if ( $is_written ) {
			$content = $wp_filesystem->get_contents( $test_file );

			$is_writable = 'test' === $content;

			$is_removed = $wp_filesystem->delete( $test_file );

			return $is_writable &&
				$is_removed;
		}

		return false;
	}

	/**
	 * @param string[] $field_files
	 */
	protected function delete_files_from_item_folder( string $item_folder, array $field_files ): void {
		$wp_filesystem    = $this->get_wp_filesystem();
		$item_folder_path = $this->get_item_folder_path( $item_folder );

		foreach ( $field_files as $field_file ) {
			$file_path = join( '/', array( $item_folder_path, $field_file ) );
			$is_file   = $wp_filesystem->is_file( $file_path );

			if ( $is_file ) {
				$wp_filesystem->delete( $file_path );
			}
		}
	}

	/**
	 * @return mixed
	 */
	protected static function get_field_value_from_file( string $field_file, string $file_content ) {
		if ( Fs_Fields::DATA_JSON !== $field_file ) {
			return $file_content;
		}

		$json = json_decode( $file_content, true );

		return $json ?? array();
	}
}
