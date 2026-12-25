<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Plugin_Cpt;
use WP_Post;
use WP_Query;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class Db_Management extends Loggable_Actor {
	private File_System $file_system;
	private Plugin_Cpt $plugin_cpt;
	/**
	 * @var array<string,int> uniqueId => postId
	 */
	private array $post_ids;
	private bool $is_read_post_ids;
	/**
	 * Store separately, as we don't want these items to be listed in the field select lists.
	 * Their content is always stored in the DB, and they've the limited support (can't be used in the shortcode).
	 *
	 * @var array<string,int> uniqueId => postId
	 */
	private array $trashed_post_ids;
	private bool $is_external_storage;

	public function __construct(
		Logger $logger,
		File_System $file_system,
		Plugin_Cpt $plugin_cpt,
		bool $is_external_storage = false
	) {
		parent::__construct( $logger );

		$this->file_system = $file_system;
		$this->plugin_cpt  = $plugin_cpt;

		$this->post_ids            = array();
		$this->trashed_post_ids    = array();
		$this->is_read_post_ids    = false;
		$this->is_external_storage = $is_external_storage;
	}

	/**
	 * Drops the cached post ids, so the next read gets the actual ones (e.g. after the post type or folder renaming).
	 */
	public function reset_post_ids(): void {
		$this->post_ids         = array();
		$this->trashed_post_ids = array();
		$this->is_read_post_ids = false;
	}

	// updates the post without executing SaveActions->maybeRenameTitle().

	/**
	 * @param array<string|int,mixed> $post_fields
	 */
	public function update_post( array $post_fields ): void {
		global $wpdb;

		$post_id = int( $post_fields, 'ID' );
		unset( $post_fields['ID'] );

		/**
		 * Direct DB write instead of wp_update_post(): the latter fires the core save hooks, which
		 * rely on WP state (e.g. $wp_rewrite) that isn't ready yet on plugins_loaded (migrations, first installation).
		 */
		$post_fields['post_modified']     = current_time( 'mysql' );
		$post_fields['post_modified_gmt'] = current_time( 'mysql', true );

		$wpdb->update(
			$wpdb->posts,
			$post_fields,
			array( 'ID' => $post_id )
		);

		clean_post_cache( $post_id );

		$log_context = array(
			'post_fields' => $post_fields,
		);

		$this->get_logger()
			->debug( 'updated post', $log_context );
	}

	public function make_new_post(
		string $unique_id,
		string $post_status,
		string $title,
		?int $author_id = null
	): int {
		global $wpdb;

		$args = $this->get_new_post_fields( $unique_id, $post_status, $title, $author_id );

		// direct DB write instead of wp_insert_post(), for the same reason as in update_post().
		$inserted = $wpdb->insert( $wpdb->posts, $args );

		if ( is_int( $inserted ) ) {
			$post_id = int( $wpdb->insert_id );

			$this->assign_guid( $post_id );
			$this->clear_post_caches( $post_id );
			$this->register_new_post( $unique_id, $post_id, $args );

			return $post_id;
		}

		$log_context = array(
			'error_message' => $wpdb->last_error,
			'args'          => $args,
		);

		$this->get_logger()
			->warning( 'failed to create a new post', $log_context );

		return 0;
	}

	public function make_post_for_fs_only_item( Cpt_Settings $cpt_settings ): void {
		$unique_id = $cpt_settings->get_unique_id();
		$post_id   = $this->make_new_post(
			$unique_id,
			'publish',
			$cpt_settings->title
		);

		if ( 0 !== $post_id ) {
			$this->attach_fs_only_item( $cpt_settings, $post_id );
		}
	}

	/**
	 * @return  array<string,int> uniqueId => postId
	 */
	public function get_post_ids(): array {
		if ( ! $this->is_read_post_ids ) {
			$this->read_post_ids();
		}

		return $this->post_ids;
	}

	/**
	 * @return string[]
	 */
	public function get_unique_ids(): array {
		return array_keys( $this->get_post_ids() );
	}

	/**
	 * @return array<string,int> uniqueId => postId
	 */
	public function get_trashed_post_ids(): array {
		if ( false === $this->is_read_post_ids ) {
			$this->read_post_ids();
		}

		return $this->trashed_post_ids;
	}

	public function get_unique_id_prefix(): string {
		return $this->plugin_cpt->slug_prefix();
	}

	public function get_post_type(): string {
		return $this->plugin_cpt->cpt_name();
	}

	public function maybe_assign_unique_id( int $post_id, Cpt_Settings $cpt_settings ): void {
		$current_slug = get_post( $post_id )->post_name ?? '';
		$is_assigned  = $this->is_item_slug( $current_slug );

		if ( ! $is_assigned ) {
			$this->assign_unique_id( $post_id, $cpt_settings );
		}
	}

	// note: the post must already be trashed by WP.
	public function trash( int $post_id ): void {
		$slug = get_post( $post_id )->post_name ?? '';

		// 1. first of all restore the origin slug
		$unique_id = str_replace(
			'__trashed',
			'',
			$slug
		);

		$this->update_post(
			array(
				'ID'        => $post_id,
				'post_name' => $unique_id,
			)
		);

		// 2. update the cache (if present)
		if ( $this->is_read_post_ids ) {
			$this->move_cache_to_trash( $unique_id, $post_id );
		}

		$this->get_logger()
			->debug(
			'trashed post',
			array(
				'post_id'   => $post_id,
				'unique_id' => $unique_id,
			)
		);
	}

	// note: the post must be already unTrashed by WP.
	public function un_trash( int $post_id ): void {
		$unique_id = get_post( $post_id )->post_name ?? '';

		// 1. update cache (if present)
		// (it may be outdated, if the post was asked via ->get() before the wp untrash action)
		// Note: it's important to do it before the FS restore, so ->get() call there will work properly
		$is_cached_as_trashed = $this->is_read_post_ids &&
			key_exists( $unique_id, $this->trashed_post_ids );

		if ( $is_cached_as_trashed ) {
			$post_id = $this->trashed_post_ids[ $unique_id ];

			unset( $this->trashed_post_ids[ $unique_id ] );

			$this->post_ids[ $unique_id ] = $post_id;
		}

		$this->get_logger()
			->debug(
			'un_trashed post',
			array(
				'post_id'   => $post_id,
				'unique_id' => $unique_id,
			)
		);
	}

	public function delete_and_bypass_trash( Cpt_Settings $cpt_settings ): void {
		// 1. remove in DB (if post is present)
		$post_id = $cpt_settings->get_post_id();

		if ( 0 !== $post_id ) {
			wp_delete_post( $post_id, true );
		}

		// 2. remove in cache (if present)
		if ( $this->is_read_post_ids ) {
			$this->delete_from_cache( $cpt_settings->get_unique_id() );
		}
	}

	/**
	 * @return WP_Post[]
	 */
	public function get_all_posts(): array {
		$post_type  = $this->get_post_type();
		$query_args = array(
			'post_type'      => $post_type,
			// do not consider 'trash', as no FS option is available for them
			// (and we don't want to show these items in the field select lists)
			// we act with all the other statuses as with published.
			'post_status'    => array(
				'publish',
				'future',
				'draft',
				'pending',
				'private',
			),
			'posts_per_page' => - 1,
		);
		$wp_query   = new WP_Query( $query_args );

		/**
		 * @var WP_Post[] $posts
		 */
		$posts = $wp_query->get_posts();

		return $posts;
	}

	protected function read_post_ids(): void {
		$this->is_read_post_ids = true;

		// 1. read all the items from the FS initially, with 0 value for the postId
		// in this way we load the FS only items to our list
		$theme_store = $this->file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->post_ids = $this->get_fs_post_ids();
		}

		// do not query DB if it's an external storage (e.g. the Pre-Built folder).
		if ( ! $this->is_external_storage ) {
			$this->read_db_post_ids();
			$this->read_db_trashed_post_ids();
		}
	}

	/**
	 * @return array<string,int> uniqueId => 0
	 */
	protected function get_fs_post_ids(): array {
		$item_folders     = $this->file_system->get_item_folders();
		$short_unique_ids = array_keys( $item_folders );
		$unique_ids       = array_map(
			fn( string $short_unique_id ) => $this->get_unique_id_prefix() . $short_unique_id,
			$short_unique_ids
		);

		$ids_count = count( $unique_ids );
		$zeros     = array_fill( 0, $ids_count, 0 );
		// array_combine() returns false for empty arrays on PHP < 8.0.
		$post_ids = array_combine( $unique_ids, $zeros );

		return is_array( $post_ids ) ?
			$post_ids :
			array();
	}

	// fills post ids for the items which are present in the DB
	// (if Theme storage is disabled, then it'll be the only source).
	protected function read_db_post_ids(): void {
		$posts = $this->get_all_posts();

		foreach ( $posts as $post ) {
			$separator_position = strpos( $post->post_name, '_' );

			// ignore posts with broken slugs (auto-save or something else).
			if ( false === $separator_position ) {
				continue;
			}

			$this->post_ids[ $post->post_name ] = $post->ID;
		}
	}

	// stored separately, as we don't want these items to be listed in the field select lists.
	protected function read_db_trashed_post_ids(): void {
		$post_type  = $this->get_post_type();
		$query_args = array(
			'post_type'      => $post_type,
			'post_status'    => 'trash',
			'posts_per_page' => - 1,
		);
		$wp_query   = new WP_Query( $query_args );

		/**
		 * @var WP_Post[] $posts
		 */
		$posts = $wp_query->get_posts();

		foreach ( $posts as $post ) {
			$this->trashed_post_ids[ $post->post_name ] = $post->ID;
		}
	}

	// whether the post already has an assigned unique id.
	protected function is_item_slug( string $post_name ): bool {
		return 0 === strpos( $post_name, $this->get_unique_id_prefix() );
	}

	/**
	 * The text columns have no DB default, so they're all set.
	 *
	 * @return array<string,string|int>
	 */
	protected function get_new_post_fields( string $unique_id, string $post_status, string $title, ?int $author_id ): array {
		$date     = current_time( 'mysql' );
		$date_gmt = current_time( 'mysql', true );

		return array(
			'post_type'             => $this->get_post_type(),
			'post_name'             => $unique_id,
			'post_title'            => $title,
			'post_status'           => $post_status,
			'post_author'           => $author_id ?? get_current_user_id(),
			'post_date'             => $date,
			'post_date_gmt'         => $date_gmt,
			'post_modified'         => $date,
			'post_modified_gmt'     => $date_gmt,
			'post_content'          => '',
			'post_content_filtered' => '',
			'post_excerpt'          => '',
			'comment_status'        => 'closed',
			'ping_status'           => 'closed',
			'to_ping'               => '',
			'pinged'                => '',
		);
	}

	/**
	 * @param array<string,mixed> $args
	 */
	protected function register_new_post( string $unique_id, int $post_id, array $args ): void {
		// update cache (if present).
		if ( $this->is_read_post_ids ) {
			$this->post_ids[ $unique_id ] = $post_id;
		}

		$this->get_logger()
			->info( 'created a new post', array( 'args' => $args ) );
	}

	protected function assign_guid( int $post_id ): void {
		global $wpdb;

		$path = sprintf( '?post_type=%s&p=%d', $this->get_post_type(), $post_id );
		$guid = home_url( $path );

		$wpdb->update(
			$wpdb->posts,
			array( 'guid' => $guid ),
			array( 'ID' => $post_id )
		);
	}

	protected function clear_post_caches( int $post_id ): void {
		clean_post_cache( $post_id );

		// the cached counts of the items list, which wp_insert_post() would clear.
		$post_type    = $this->get_post_type();
		$counts_key   = _count_posts_cache_key( $post_type );
		$readable_key = _count_posts_cache_key( $post_type, 'readable' );

		wp_cache_delete( $counts_key, 'counts' );
		wp_cache_delete( $readable_key, 'counts' );
	}

	protected function attach_fs_only_item( Cpt_Settings $cpt_settings, int $post_id ): void {
		// now the cptData has the postId.
		$cpt_settings->setSource( $post_id );

		// update the cache.
		if ( $this->is_read_post_ids ) {
			$unique_id = $cpt_settings->get_unique_id();

			$this->post_ids[ $unique_id ] = $post_id;
		}

		// update the post fields.
		$exposed_fields = $cpt_settings->get_exposed_post_fields();
		$post_fields    = array_merge( $exposed_fields, array( 'ID' => $post_id ) );

		$this->update_post( $post_fields );
	}

	protected function assign_unique_id( int $post_id, Cpt_Settings $cpt_settings ): void {
		$unique_id_prefix = $this->get_unique_id_prefix();

		$cpt_settings->unique_id = uniqid( $unique_id_prefix );
		$cpt_settings->setSource( $post_id );

		$this->update_post(
			array(
				'ID'        => $post_id,
				'post_name' => $cpt_settings->unique_id,
			)
		);

		/**
		 * The cache is updated even if the IDs aren't read yet, otherwise a later read
		 * would miss the id (as the item is missing in FS).
		 */
		if ( $this->is_read_post_ids ) {
			$this->read_post_ids();
		}

		$this->post_ids[ $cpt_settings->unique_id ] = $post_id;
	}

	protected function delete_from_cache( string $unique_id ): void {
		if ( key_exists( $unique_id, $this->post_ids ) ) {
			unset( $this->post_ids[ $unique_id ] );
		}

		if ( key_exists( $unique_id, $this->trashed_post_ids ) ) {
			unset( $this->trashed_post_ids[ $unique_id ] );
		}

		$this->get_logger()
			->debug( 'deleted post', array( 'unique_id' => $unique_id ) );
	}

	protected function move_cache_to_trash( string $unique_id, int $post_id ): void {
		if ( key_exists( $unique_id, $this->post_ids ) ) {
			unset( $this->post_ids[ $unique_id ] );
		}

		$this->trashed_post_ids[ $unique_id ] = $post_id;
	}
}
