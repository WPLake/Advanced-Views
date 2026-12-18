<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup\Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * The only place that touches the backup posts: the slug is the backed up version, the content is the export JSON.
 */
final class Cpt_Backup extends Actor_Base implements Actor {
	const CPT_NAME = 'acf-views-backup';

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_complete_cycle_request();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		self::add_action( 'init', array( $this, 'register_cpt' ) );
	}

	public function register_cpt(): void {
		$cpt_args = array(
			'public'              => false,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'has_archive'         => false,
			'delete_with_user'    => false,
			'exclude_from_search' => true,
			'can_export'          => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title' ),
		);

		register_post_type( self::CPT_NAME, $cpt_args );
	}

	/**
	 * Never overwrites: an existing backup of the version is kept as is.
	 */
	public function save_backup( string $version, string $json ): bool {
		$versions = $this->get_versions();
		$is_new   = ! in_array( $version, $versions, true );

		if ( $is_new ) {
			return $this->create_backup( $version, $json );
		}

		return false;
	}

	/**
	 * @return string[] newest first
	 */
	public function get_versions(): array {
		$posts = self::get_posts( 'publish' );

		return array_map(
			fn( WP_Post $post ) => $post->post_name,
			$posts
		);
	}

	public function get_backup_content( string $version ): ?string {
		$posts = self::get_posts( 'publish' );

		foreach ( $posts as $post ) {
			if ( $version === $post->post_name ) {
				return $post->post_content;
			}
		}

		return null;
	}

	public function delete_all_backups(): void {
		$posts = self::get_posts( 'any' );

		self::delete_posts( $posts );
	}

	protected function create_backup( string $version, string $json ): bool {
		$drafts = self::get_posts( 'draft' );

		self::delete_posts( $drafts );

		$post_id     = self::insert_draft( $version );
		$is_inserted = $post_id > 0;

		if ( $is_inserted ) {
			self::publish_backup( $post_id, $json );
			$this->prune_backups();
		}

		return $is_inserted;
	}

	protected function prune_backups(): void {
		$versions           = $this->get_versions();
		$versions_to_remove = Backup_Policy::get_versions_to_remove( $versions );
		$posts              = self::get_posts( 'publish' );

		$posts_to_remove = array_filter(
			$posts,
			fn( WP_Post $post ) => in_array( $post->post_name, $versions_to_remove, true )
		);

		self::delete_posts( $posts_to_remove );
	}

	/**
	 * Created as a draft, as the content is set directly (to avoid the kses issue https://core.trac.wordpress.org/ticket/38715).
	 */
	protected static function insert_draft( string $version ): int {
		$post_args = array(
			'post_type'   => self::CPT_NAME,
			'post_status' => 'draft',
			'post_title'  => $version,
			'post_name'   => $version,
		);

		$post_id = wp_insert_post( $post_args );

		return int( $post_id );
	}

	/**
	 * Published only when the content is in place, so the incomplete backups are never listed.
	 */
	protected static function publish_backup( int $post_id, string $json ): void {
		global $wpdb;

		$data  = array(
			'post_content' => $json,
			'post_status'  => 'publish',
		);
		$where = array( 'ID' => $post_id );

		// phpcs:ignore
		$wpdb->update( $wpdb->posts, $data, $where );
		clean_post_cache( $post_id );
	}

	/**
	 * @param WP_Post[] $posts
	 */
	protected static function delete_posts( array $posts ): void {
		foreach ( $posts as $post ) {
			wp_delete_post( $post->ID, true );
		}
	}

	/**
	 * @return WP_Post[] newest first
	 */
	protected static function get_posts( string $status ): array {
		$query_args = array(
			'post_type'   => self::CPT_NAME,
			'post_status' => $status,
			'numberposts' => - 1,
			'orderby'     => 'ID',
			'order'       => 'DESC',
		);

		$posts = get_posts( $query_args );

		return array_filter( $posts, fn( $post ) => $post instanceof WP_Post );
	}
}
