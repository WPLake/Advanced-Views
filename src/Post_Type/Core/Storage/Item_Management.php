<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\intOrNull;

defined( 'ABSPATH' ) || exit;

abstract class Item_Management extends Loggable_Actor {
	private File_System $file_system;
	private Fs_Fields $fs_fields;
	private Db_Management $db_management;

	public function __construct(
		Logger $logger,
		File_System $file_system,
		Fs_Fields $fs_fields,
		Db_Management $db_management
	) {
		parent::__construct( $logger );

		$this->file_system   = $file_system;
		$this->fs_fields     = $fs_fields;
		$this->db_management = $db_management;
	}

	abstract public function replace( string $unique_id, Cpt_Settings $cpt_settings ): void;

	abstract public function get(
		string $unique_id,
		bool $is_force_from_db = false,
		bool $is_force_from_fs = false
	): Cpt_Settings;

	abstract public function create_new(
		string $post_status,
		string $title,
		?int $author_id = null,
		?string $unique_id = null
	): ?Cpt_Settings;

	public function get_unique_id_from_shortcode_id( string $id, string $post_type ): string {
		$post_ids = $this->db_management->get_post_ids();

		// A) already a full unique id (e.g. from the block editor, which stores/passes it as-is).
		// do not check trashedPostIds, as we don't allow to use trashed items in the shortcodes.
		if ( key_exists( $id, $post_ids ) ) {
			return $id;
		}

		// B) short unique id.
		$is_short_id = 13 === strlen( $id );

		if ( $is_short_id ) {
			return $this->get_unique_id_from_short_id( $id, $post_ids );
		}

		// C) digital post id (back compatibility).
		return self::get_post_name_from_post_id( $id, $post_type );
	}

	public function save( Cpt_Settings $cpt_settings, bool $is_force_to_db = false ): void {
		// trashed posts are saved to DB only.
		$post_id    = $cpt_settings->get_post_id();
		$is_trashed = $this->is_trashed_post( $post_id );

		// the inactive FS is the case of the deactivation of the Theme storage option.
		$theme_store  = $this->file_system->get_theme_store();
		$is_fs_active = $theme_store->is_active();

		$is_db_only = $is_force_to_db || $is_trashed || ! $is_fs_active;

		if ( $is_db_only ) {
			$this->save_to_db( $cpt_settings );

			return;
		}

		$this->save_to_fs( $cpt_settings );
	}

	public function rename( Cpt_Settings $cpt_settings, string $new_title ): void {
		$cpt_settings->title = $new_title;

		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$short_unique_id = $cpt_settings->get_unique_id( true );

			$this->file_system->rename_item( $short_unique_id, $new_title );
		}
	}

	// note: the post must already be trashed by WP.
	public function trash( int $post_id ): void {
		// fixes the __trashed slug and clears cache.
		$this->db_management->trash( $post_id );

		$log_context = array(
			'post_id' => $post_id,
		);

		$this->get_logger()
			->debug( 'trashed post', $log_context );

		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->move_trashed_item_from_fs_to_db( $post_id );
		}
	}

	// note: the post must be already unTrashed by WP.
	public function un_trash( int $post_id ): void {
		// 1. update cache in the dbManagement
		$this->db_management->un_trash( $post_id );

		$log_context = array(
			'post_id' => $post_id,
		);

		$this->get_logger()
			->debug( 'Un_trashed post', $log_context );

		// 2. save to FS (optionally)
		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->move_untrashed_item_from_db_to_fs( $post_id );
		}
	}

	public function delete_and_bypass_trash( Cpt_Settings $cpt_settings ): void {
		// 1. remove in FS (optionally)
		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$short_unique_id = $cpt_settings->get_unique_id( true );

			$this->file_system->delete_item( $short_unique_id );
		}

		$this->db_management->delete_and_bypass_trash( $cpt_settings );
	}

	public function get_file_system(): File_System {
		return $this->file_system;
	}

	public function get_db_management(): Db_Management {
		return $this->db_management;
	}

	public function get_fs_fields(): Fs_Fields {
		return $this->fs_fields;
	}

	abstract protected function get_unique_id_field_name(): string;

	abstract protected function get_title_field_name(): string;

	protected function load(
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

	protected function load_by_unique_id(
		Cpt_Settings $cpt_settings,
		string $unique_id,
		bool $is_force_from_db,
		bool $is_force_from_fs
	): void {
		$post_ids = $this->db_management->get_post_ids();
		$post_id  = intOrNull( $post_ids, $unique_id );

		// FS only items are listed with the 0 id, so the trashed list is checked for them too.
		$is_without_post = 0 === ( $post_id ?? 0 );
		$trashed_post_id = $is_without_post ?
			$this->get_trashed_post_id( $unique_id ) :
			null;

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

	protected function get_trashed_post_id( string $unique_id ): ?int {
		$trashed_post_ids = $this->db_management->get_trashed_post_ids();

		return intOrNull( $trashed_post_ids, $unique_id );
	}

	protected function is_trashed_post( int $post_id ): bool {
		$trashed_post_ids = $this->db_management->get_trashed_post_ids();
		$is_in_trash_list = in_array(
			$post_id,
			$trashed_post_ids,
			true
		);

		return 0 !== $post_id && $is_in_trash_list;
	}

	protected function load_from_source(
		Cpt_Settings $cpt_settings,
		string $unique_id,
		int $post_id,
		bool $is_force_from_db
	): void {
		$theme_store  = $this->file_system->get_theme_store();
		$is_fs_active = $theme_store->is_active();
		$is_fs_source = $is_fs_active && ! $is_force_from_db;

		if ( $is_fs_source ) {
			$this->load_from_fs( $cpt_settings, $unique_id, $post_id );

			return;
		}

		if ( 0 !== $post_id ) {
			$cpt_settings->loadFromPostContent( $post_id );
		}
	}

	protected function load_from_fs( Cpt_Settings $cpt_settings, string $unique_id, int $post_id ): void {
		$fs_field_values = $this->read_item_fields( $unique_id );
		$items_count     = count( $fs_field_values );

		// do not mark loaded, if the item is missing in the FS.
		if ( $items_count > 0 ) {
			$this->load_fs_field_values( $cpt_settings, $post_id, $fs_field_values );
		}
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function read_item_fields( string $unique_id ): array {
		$item_id             = $this->get_item_by_unique_id( $unique_id );
		$fs_field_file_names = $this->get_fs_field_file_names_to_read();

		return $this->file_system->read_fields_from_fs( $item_id, $fs_field_file_names );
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
	 * @return string[]
	 */
	protected function get_fs_field_file_names_to_read(): array {
		$file_names          = $this->fs_fields->get_data_file_names();
		$fallback_file_names = $this->fs_fields->get_fallback_fs_field_file_names();

		return array_merge( $file_names, $fallback_file_names );
	}

	// $uniqueId for import only
	protected function make_new(
		string $post_status,
		string $title,
		?int $author_id = null,
		?string $unique_id = null
	): string {
		$unique_id_prefix = $this->db_management->get_unique_id_prefix();

		$unique_id ??= uniqid( $unique_id_prefix );

		$post_id = $this->db_management->make_new_post(
			$unique_id,
			$post_status,
			$title,
			$author_id
		);

		if ( 0 !== $post_id ) {
			$this->save_minimal_data(
				$unique_id,
				$title,
				$post_id
			);

			return $unique_id;
		}

		return '';
	}

	// saves the minimum data, otherwise the next '->get()' call won't load the unique id.
	protected function save_minimal_data( string $unique_id, string $title, int $post_id ): void {
		$json        = $this->get_minimal_json( $unique_id, $title );
		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->write_minimal_data_to_fs( $unique_id, $title, $json );
		} else {
			$this->write_minimal_data_to_db( $post_id, $json );
		}
	}

	protected function write_minimal_data_to_fs( string $unique_id, string $title, string $json ): void {
		$item_id = $this->get_item_by_unique_id( $unique_id );

		$this->file_system->write_fields_to_fs(
			$item_id,
			$title,
			array( Fs_Fields::DATA_JSON => $json )
		);
	}

	protected function write_minimal_data_to_db( int $post_id, string $json ): void {
		global $wpdb;

		// don't use 'wp_update_post' to avoid the kses issue https://core.trac.wordpress.org/ticket/38715.
		// phpcs:ignore
		$wpdb->update(
			$wpdb->posts,
			array( 'post_content' => $json ),
			array( 'ID' => $post_id )
		);
	}

	protected function get_minimal_json( string $unique_id, string $title ): string {
		$unique_id_field_name = $this->get_unique_id_field_name();
		$title_field_name     = $this->get_title_field_name();
		$data                 = array(
			$unique_id_field_name => $unique_id,
			$title_field_name     => $title,
		);
		$json = wp_json_encode( $data );

		return is_string( $json ) ?
			$json :
			'';
	}

	protected function get_item_by_unique_id( string $unique_id ): string {
		$unique_id_prefix = $this->db_management->get_unique_id_prefix();

		return str_replace(
			$unique_id_prefix,
			'',
			$unique_id
		);
	}

	protected function move_trashed_item_from_fs_to_db( int $post_id ): void {
		$unique_id = self::get_untrashed_slug( $post_id );

		// force from FS, as atm in the DB the post_content is empty.
		$cpt_data = $this->get(
			$unique_id,
			false,
			true
		);

		$this->save( $cpt_data );

		$item_id = $this->get_item_by_unique_id( $unique_id );

		$this->file_system->delete_item( $item_id );
	}

	protected function move_untrashed_item_from_db_to_fs( int $post_id ): void {
		$unique_id = self::get_post_slug( $post_id );

		// force from DB, as trashed posts aren't present in FS.
		$cpt_data = $this->get( $unique_id, true );

		$this->save( $cpt_data );

		// make the post content empty.
		$this->db_management->update_post(
			array(
				'ID'           => $post_id,
				'post_content' => '',
			)
		);
	}

	protected function save_to_db( Cpt_Settings $cpt_settings ): void {
		$cpt_settings->saveToPostContent();

		$log_context = array(
			'post_id'   => $cpt_settings->get_post_id(),
			'unique_id' => $cpt_settings->get_unique_id(),
		);

		$this->get_logger()
			->debug( 'saved Cpt_Date item to the DB', $log_context );
	}

	protected function save_to_fs( Cpt_Settings $cpt_settings ): void {
		$unique_id = $cpt_settings->get_unique_id( true );
		$post_id   = $cpt_settings->get_post_id();

		$this->write_fs_fields( $cpt_settings, $unique_id );

		$log_context = array(
			'post_id'   => $post_id,
			'unique_id' => $cpt_settings->get_unique_id(),
		);

		$this->get_logger()
			->debug( 'saved Cpt_Date item to the FS', $log_context );

		// keep the exposed post fields actual, if the post is present.
		if ( 0 !== $post_id ) {
			$this->update_exposed_post_fields( $cpt_settings, $post_id );
		}
	}

	protected function write_fs_fields( Cpt_Settings $cpt_settings, string $unique_id ): void {
		$fs_field_values = $this->fs_fields->get_file_values( $cpt_settings );

		$written_file_names = $this->file_system->write_fields_to_fs(
			$unique_id,
			$cpt_settings->title,
			$fs_field_values
		);

		$obsolete_file_names = $this->get_obsolete_file_names(
			$cpt_settings,
			$fs_field_values,
			$written_file_names
		);

		$this->file_system->delete_fields_from_fs( $unique_id, $obsolete_file_names );
	}

	protected function update_exposed_post_fields( Cpt_Settings $cpt_settings, int $post_id ): void {
		$exposed_fields = $cpt_settings->get_exposed_post_fields();
		$post_data      = array_merge( $exposed_fields, array( 'ID' => $post_id ) );

		$this->db_management->update_post( $post_data );
	}

	/**
	 * @param array<string,int> $post_ids
	 */
	protected function get_unique_id_from_short_id( string $short_id, array $post_ids ): string {
		$unique_id_prefix = $this->db_management->get_unique_id_prefix();
		$unique_id        = $unique_id_prefix . $short_id;

		return key_exists( $unique_id, $post_ids ) ?
			$unique_id :
			'';
	}

	/**
	 * The empty and the old-format files are removed only once all the files are written,
	 * otherwise a failed write could leave the only copy of a value deleted.
	 *
	 * @param array<string,string> $fs_field_values
	 * @param string[]             $written_file_names
	 *
	 * @return string[]
	 */
	protected function get_obsolete_file_names( Cpt_Settings $cpt_settings, array $fs_field_values, array $written_file_names ): array {
		$field_file_names     = array_keys( $fs_field_values );
		$unwritten_file_names = array_diff( $field_file_names, $written_file_names );
		$is_all_written       = 0 === count( $unwritten_file_names );

		if ( $is_all_written ) {
			return $this->get_removable_file_names( $cpt_settings );
		}

		return array();
	}

	/**
	 * @return string[]
	 */
	protected function get_removable_file_names( Cpt_Settings $cpt_settings ): array {
		$empty_file_names    = $this->fs_fields->get_empty_fs_field_file_names( $cpt_settings );
		$fallback_file_names = $this->fs_fields->get_fallback_fs_field_file_names();

		return array_merge( $empty_file_names, $fallback_file_names );
	}

	protected static function get_post_slug( int $post_id ): string {
		$post = get_post( $post_id );

		return $post->post_name ?? '';
	}

	// the slug is restored by now, but the __trashed one can still be in the WP cache.
	protected static function get_untrashed_slug( int $post_id ): string {
		$post_slug = self::get_post_slug( $post_id );

		return str_replace(
			'__trashed',
			'',
			$post_slug
		);
	}

	protected static function get_post_name_from_post_id( string $id, string $post_type ): string {
		$post_id = int( $id );
		$post    = get_post( $post_id );

		$is_matching_post = $post instanceof WP_Post &&
			$post_type === $post->post_type &&
			'trash' !== $post->post_status;

		if ( $is_matching_post ) {
			return $post->post_name;
		}

		return '';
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
