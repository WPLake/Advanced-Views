<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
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
	private Plugin $plugin;

	public function __construct(
		Logger $logger,
		string $items_folder_name,
		Html_Renderer $html_renderer,
		Plugin $plugin,
		string $external_base_folder = ''
	) {
		parent::__construct( $logger );

		$this->items_folder_name       = $items_folder_name;
		$this->item_folders            = array();
		$this->base_folder             = $external_base_folder;
		$this->is_external_base_folder = strlen( $external_base_folder ) > 0;
		$this->is_base_folder_resolved = $this->is_external_base_folder;
		$this->is_read_item_folders    = false;
		$this->wp_filesystem_base      = null;
		$this->html_renderer           = $html_renderer;
		$this->plugin                  = $plugin;
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return true;
	}

	public static function get_fs_title( string $title ): string {
		$title    = strtolower( $title );
		$fs_title = preg_replace( '/[^a-z0-9]/', '-', $title );

		return is_string( $fs_title ) ?
			$fs_title :
			'';
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		// set only if it isn't an external folder.
		if ( ! $this->is_external_base_folder ) {
			$this->set_base_folder( $route_detector );
		}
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
		$type_folder          = $this->get_type_folder_path( $base_folder );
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

		if ( $has_base_folder ) {
			$this->protect_base_folder( $base_folder, $route_detector );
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
		return ! $this->plugin->is_pro_field_locked();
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

	protected function protect_base_folder( string $base_folder, ?Route_Detector $route_detector ): void {
		$is_check_failed = $this->is_writable_check_failed( $route_detector );

		if ( ! $is_check_failed ) {
			$this->create_protection_files( $base_folder );

			return;
		}

		$this->show_folder_is_not_writable_warning();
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

	protected function get_type_folder_path( string $base_folder ): string {
		$parts = array(
			$base_folder,
			$this->items_folder_name,
		);

		return join( '/', $parts );
	}

	protected function get_existing_type_folder(): string {
		$base_folder     = $this->get_base_folder();
		$has_base_folder = strlen( $base_folder ) > 0;

		if ( $has_base_folder ) {
			$type_folder = $this->get_type_folder_path( $base_folder );
			$is_dir      = $this->get_wp_filesystem()
				->is_dir( $type_folder );

			return $is_dir ?
				$type_folder :
				'';
		}

		return '';
	}

	/**
	 * @return array<int|string,mixed>
	 */
	protected function get_sub_folders( string $type_folder ): array {
		$sub_folders = $this->get_wp_filesystem()
			->dirlist( $type_folder, false );

		return is_array( $sub_folders ) ?
			$sub_folders :
			array();
	}

	protected function get_existing_item_folder_path( string $item_id ): string {
		$type_folder = $this->get_existing_type_folder();
		$item_folder = $this->get_item_folder_by_short_unique_id( $item_id );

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

	protected function get_new_item_folder_name( string $item_title, string $item_id ): string {
		$fs_title = self::get_fs_title( $item_title );

		return sprintf(
			'%s_%s',
			$fs_title,
			$item_id
		);
	}

	protected function create_item_folder( string $item_folder_path, string $item_id, string $item_folder_name ): bool {
		$wp_filesystem = $this->get_wp_filesystem();
		$is_created    = false !== $wp_filesystem->mkdir( $item_folder_path, 0755 );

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
			$parts      = array(
				$item_folder_path,
				$field_file,
			);
			$file_path  = join( '/', $parts );
			$is_written = false !== $wp_filesystem->put_contents( $file_path, $field_value );

			if ( $is_written ) {
				$successfully_written[] = (string) $field_file;
			}
		}

		return $successfully_written;
	}

	protected function move_item_folder( string $short_unique_id, string $item_folder, string $new_title ): void {
		$new_item_folder      = $this->get_new_item_folder_name( $new_title, $short_unique_id );
		$item_folder_path     = $this->get_item_folder_path( $item_folder );
		$new_item_folder_path = $this->get_item_folder_path( $new_item_folder );

		$this->get_wp_filesystem()
			->move( $item_folder_path, $new_item_folder_path );

		// update the cache.
		$this->item_folders[ $short_unique_id ] = $new_item_folder;
	}

	protected function remove_item_folder( string $short_unique_id, string $item_folder ): void {
		$item_folder_path = $this->get_item_folder_path( $item_folder );

		$this->get_wp_filesystem()
			->rmdir( $item_folder_path, true );

		unset( $this->item_folders[ $short_unique_id ] );
	}

	protected function get_item_folder_path( string $item_folder ): string {
		$base_folder = $this->get_base_folder();

		$parts       = array(
			$base_folder,
			$this->items_folder_name,
			$item_folder,
		);

		return join( '/', $parts );
	}

	protected function is_writable_check_failed( ?Route_Detector $route_detector ): bool {
		// null if called from the SettingsPage.
		$is_checked = $route_detector instanceof Route_Detector &&
			self::is_list_route( $route_detector );

		if ( $is_checked ) {
			$is_writable = $this->is_base_folder_writable();

			return ! $is_writable;
		}

		return false;
	}

	protected function create_protection_files( string $base_folder ): void {
		$wp_filesystem  = $this->get_wp_filesystem();
		$htaccess_file  = sprintf( '%s/.htaccess', $base_folder );
		$gitignore_file = sprintf( '%s/.gitignore', $base_folder );

		$has_htaccess = is_file( $htaccess_file );

		if ( ! $has_htaccess ) {
			$htaccess_file_content = "Order Deny,Allow\nDeny from all\n";

			$wp_filesystem->put_contents( $htaccess_file, $htaccess_file_content );
		}

		$has_gitignore = $wp_filesystem->is_file( $gitignore_file );

		if ( ! $has_gitignore ) {
			$gitignore_file_content = '**/links.md';

			$wp_filesystem->put_contents( $gitignore_file, $gitignore_file_content );
		}
	}

	protected function show_folder_is_not_writable_warning(): void {
		$print_notice = function (): void {
			// it's going to be checked in both CPTs, but we need only one notice.
			if ( false === self::$is_fs_not_writable_notice_shown ) {
				$this->print_not_writable_notice();
			}
		};

		self::add_action( 'admin_notices', $print_notice );
	}

	protected function print_not_writable_notice(): void {
		self::$is_fs_not_writable_notice_shown = true;

		$notice = $this->compose_not_writable_notice();

		$this->html_renderer->print_html( $notice );
	}

	protected function compose_not_writable_notice(): Html_Tag {
		$not_writable_label = __( 'The theme storage directory is not writable.', 'acf-views' );
		$base_folder        = $this->get_base_folder();
		$not_writable_text  = sprintf(
			'%s (path = %s)',
			$not_writable_label,
			$base_folder
		);
		$permissions_label  = __( 'Check and fix file permissions to work with Views and Cards.', 'acf-views' );
		$warning_label      = __(
			'Note: Do not disable the Theme storage feature before fixing it, otherwise your data will be lost.',
			'acf-views'
		);

		$line_break = tag( 'br' );
		$paragraph  = tag( 'p' )
			->content(
				$not_writable_text,
				$line_break,
				$permissions_label,
				$line_break,
				$warning_label
			);

		return tag( 'div' )
			->attributes( array( 'class' => 'notice notice-error' ) )
			->content( $paragraph );
	}

	protected function is_base_folder_writable(): bool {
		$base_folder   = $this->get_base_folder();
		$test_file     = sprintf( '%s/test.txt', $base_folder );
		$wp_filesystem = $this->get_wp_filesystem();

		// the best way to check is to make test write
		// (check of permissions or 'is_writable' is not enough, as it can be set to 777, but the folder can be owned by another user).

		$is_written = false !== $wp_filesystem->put_contents( $test_file, 'test' );

		if ( $is_written ) {
			$content = $wp_filesystem->get_contents( $test_file );

			$is_writable = 'test' === $content;

			$is_removed = $wp_filesystem->delete( $test_file );

			$is_confirmed = $is_writable &&
				$is_removed;

			return $is_confirmed;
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
			$parts     = array(
				$item_folder_path,
				$field_file,
			);
			$file_path = join( '/', $parts );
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

	/**
	 * Checked only for the list screens (for better performance).
	 */
	protected static function is_list_route( Route_Detector $route_detector ): bool {
		$layout_cpt_name    = Hard_Layout_Cpt::cpt_name();
		$selection_cpt_name = Hard_Post_Selection_Cpt::cpt_name();

		$is_layout_list    = $route_detector->is_cpt_admin_route( $layout_cpt_name, Route_Detector::CPT_LIST );
		$is_selection_list = $route_detector->is_cpt_admin_route( $selection_cpt_name, Route_Detector::CPT_LIST );

		$is_list = $is_layout_list || $is_selection_list;

		return $is_list;
	}
}
