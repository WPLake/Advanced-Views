<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Item_Folders;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Plugin_Cpt;
use WP_Post;
use WP_Query;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Reads and caches the ids of the items: the posts, the trashed ones and the FS only ones.
 */
final class Item_Index {
	private Item_Folders $item_folders;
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
		Item_Folders $item_folders,
		Plugin_Cpt $plugin_cpt,
		bool $is_external_storage = false
	) {
		$this->item_folders = $item_folders;
		$this->plugin_cpt   = $plugin_cpt;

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
		$post_ids = $this->get_post_ids();

		return array_keys( $post_ids );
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

	public function get_short_unique_id( string $unique_id ): string {
		$unique_id_prefix = $this->get_unique_id_prefix();

		return str_replace(
			$unique_id_prefix,
			'',
			$unique_id
		);
	}

	public function get_post_type(): string {
		return $this->plugin_cpt->cpt_name();
	}

	/**
	 * @return string[]
	 */
	public function get_fs_only_unique_ids(): array {
		$post_ids         = $this->get_post_ids();
		$fs_only_post_ids = array_filter(
			$post_ids,
			fn( int $post_id ): bool => 0 === $post_id
		);

		return array_keys( $fs_only_post_ids );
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
		$posts = $wp_query->posts;

		return $posts;
	}

	public function get_plugin_cpt(): Plugin_Cpt {
		return $this->plugin_cpt;
	}

	public function cache_post_id( string $unique_id, int $post_id ): void {
		if ( $this->is_read_post_ids ) {
			$this->post_ids[ $unique_id ] = $post_id;
		}
	}

	/**
	 * The cache is updated even if the IDs aren't read yet, otherwise a later read
	 * would miss the id (as the item is missing in FS).
	 */
	public function index_assigned_post_id( string $unique_id, int $post_id ): void {
		if ( ! $this->is_read_post_ids ) {
			$this->read_post_ids();
		}

		$this->post_ids[ $unique_id ] = $post_id;
	}

	public function cache_trashed_post_id( string $unique_id, int $post_id ): void {
		if ( $this->is_read_post_ids ) {
			unset( $this->post_ids[ $unique_id ] );

			$this->trashed_post_ids[ $unique_id ] = $post_id;
		}
	}

	public function cache_untrashed_post_id( string $unique_id ): void {
		$is_cached_as_trashed = $this->is_read_post_ids &&
			key_exists( $unique_id, $this->trashed_post_ids );

		if ( $is_cached_as_trashed ) {
			$post_id = $this->trashed_post_ids[ $unique_id ];

			unset( $this->trashed_post_ids[ $unique_id ] );

			$this->post_ids[ $unique_id ] = $post_id;
		}
	}

	/**
	 * @return bool false when nothing is cached yet
	 */
	public function forget_post_id( string $unique_id ): bool {
		if ( $this->is_read_post_ids ) {
			unset( $this->post_ids[ $unique_id ], $this->trashed_post_ids[ $unique_id ] );

			return true;
		}

		return false;
	}

	// whether the post already has an assigned unique id.
	public function is_item_slug( string $post_name ): bool {
		return 0 === strpos( $post_name, $this->get_unique_id_prefix() );
	}

	protected function read_post_ids(): void {
		$this->is_read_post_ids = true;

		// 1. read all the items from the FS initially, with 0 value for the postId
		// in this way we load the FS only items to our list
		$theme_store = $this->item_folders->get_theme_store();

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
		$item_folders     = $this->item_folders->get_item_folders();
		$short_unique_ids = array_keys( $item_folders );
		$unique_id_prefix = $this->get_unique_id_prefix();
		$unique_ids       = array_map(
			fn( string $short_unique_id ) => $unique_id_prefix . $short_unique_id,
			$short_unique_ids
		);

		$ids_count = count( $unique_ids );
		$zeros     = array_fill(
			0,
			$ids_count,
			0
		);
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
			if ( is_int( $separator_position ) ) {
				$this->post_ids[ $post->post_name ] = $post->ID;
			}
		}
	}

	// stored separately, as we don't want these items to be listed in the field select lists.
	protected function read_db_trashed_post_ids(): void {
		$posts = $this->get_trashed_posts();

		foreach ( $posts as $post ) {
			$this->trashed_post_ids[ $post->post_name ] = $post->ID;
		}
	}

	/**
	 * @return WP_Post[]
	 */
	protected function get_trashed_posts(): array {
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
		$posts = $wp_query->posts;

		return $posts;
	}
}
