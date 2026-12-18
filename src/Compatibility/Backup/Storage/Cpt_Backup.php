<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup\Storage;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use WP_Post;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * The only place that touches the backup posts: the slug is the backed up version, the content is the export JSON.
 *
 * The automatic backup (add_new_backup) never overwrites an existing one of the same version, as it may be the
 * original pre-migration data (e.g. after the manual 'Upgrade from Version' re-run).
 * The manual backup (rewrite_backup) rewrites the existing one.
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
	 * Skipped (returns false) if a backup of the version exists already.
	 */
	public function add_new_backup( string $version, string $json ): bool {
		$is_new = ! in_array( $version, $this->get_versions(), true );

		if ( $is_new ) {
			return $this->create_backup( $version, $json, array() );
		}

		return false;
	}

	/**
	 * Rewrites the existing backup of the version (if any). The old one is removed only after the new one is stored.
	 */
	public function rewrite_backup( string $version, string $json ): bool {
		$posts    = self::get_posts( 'publish' );
		$outdated = array_filter( $posts, fn( WP_Post $post ) => $version === $post->post_name );

		return $this->create_backup( $version, $json, $outdated );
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

	/**
	 * @return array<string,string> version => the backup date (site timezone), newest first
	 */
	public function get_version_dates(): array {
		$posts = self::get_posts( 'publish' );
		$dates = array();

		foreach ( $posts as $post ) {
			$date                      = mysql2date( 'Y-m-d H:i', $post->post_date, false );
			$dates[ $post->post_name ] = string( $date );
		}

		return $dates;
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

	/**
	 * @param WP_Post[] $replaced_posts the backups of the same version to remove once the new one is stored
	 */
	protected function create_backup( string $version, string $json, array $replaced_posts ): bool {
		// leftovers of an interrupted run (non-published rows), otherwise the slug would be duplicated.
		$leftovers = self::get_posts( 'any' );
		$leftovers = array_filter(
			$leftovers,
			fn( WP_Post $post ) => 'publish' !== $post->post_status
		);

		self::delete_posts( $leftovers );

		$is_inserted = self::insert_backup( $version, $json );

		if ( $is_inserted ) {
			self::delete_posts( $replaced_posts );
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
	 * Direct DB queries, as the WP functions fire hooks that need globals unavailable at the 'plugins_loaded' hook
	 * (e.g. $wp_rewrite), and as they'd apply kses to the content (https://core.trac.wordpress.org/ticket/38715).
	 * A single query is also atomic: the row appears in the list only with the content in place.
	 */
	protected static function insert_backup( string $version, string $json ): bool {
		global $wpdb;

		$now     = current_time( 'mysql' );
		$now_gmt = current_time( 'mysql', true );
		$data    = array(
			'post_author'           => 0,
			'post_date'             => $now,
			'post_date_gmt'         => $now_gmt,
			'post_content'          => $json,
			'post_title'            => $version,
			'post_excerpt'          => '',
			'post_status'           => 'publish',
			'comment_status'        => 'closed',
			'ping_status'           => 'closed',
			'post_password'         => '',
			'post_name'             => $version,
			'to_ping'               => '',
			'pinged'                => '',
			'post_modified'         => $now,
			'post_modified_gmt'     => $now_gmt,
			'post_content_filtered' => '',
			'post_parent'           => 0,
			'guid'                  => '',
			'menu_order'            => 0,
			'post_type'             => self::CPT_NAME,
			'post_mime_type'        => '',
			'comment_count'         => 0,
		);

		// phpcs:ignore
		$inserted_rows = $wpdb->insert( $wpdb->posts, $data );

		clean_post_cache( $wpdb->insert_id );

		return 1 === $inserted_rows;
	}

	/**
	 * @param WP_Post[] $posts
	 */
	protected static function delete_posts( array $posts ): void {
		global $wpdb;

		foreach ( $posts as $post ) {
			// phpcs:ignore
			$wpdb->delete( $wpdb->posts, array( 'ID' => $post->ID ) );
			clean_post_cache( $post->ID );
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

		return get_posts( $query_args );
	}
}
