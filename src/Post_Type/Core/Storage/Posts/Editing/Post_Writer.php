<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Plugin_Cpt;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;

defined( 'ABSPATH' ) || exit;

final class Post_Writer extends Loggable_Actor {
	private Plugin_Cpt $plugin_cpt;

	public function __construct(
		Logger $logger,
		Plugin_Cpt $plugin_cpt
	) {
		parent::__construct( $logger );

		$this->plugin_cpt = $plugin_cpt;
	}

	/**
	 * Direct DB write instead of wp_insert_post(), for the same reason as in update_post().
	 *
	 * @param array<string,string|int> $args
	 *
	 * @return int 0 on failure
	 */
	public function insert_post( array $args ): int {
		global $wpdb;

		$inserted = $wpdb->insert( $wpdb->posts, $args );

		if ( is_int( $inserted ) ) {
			$post_id = int( $wpdb->insert_id );

			$this->assign_guid( $post_id );
			$this->clear_post_caches( $post_id );

			$this->get_logger()
				->info( 'created a new post', array( 'args' => $args ) );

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

	/**
	 * Updates the post without executing SaveActions->maybeRenameTitle().
	 *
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

	public static function write_post_content( int $post_id, string $content ): void {
		global $wpdb;

		// phpcs:ignore
		$wpdb->update(
			$wpdb->posts,
			array( 'post_content' => $content ),
			array( 'ID' => $post_id )
		);
	}

	/**
	 * @param int[] $post_ids
	 */
	public static function clear_post_contents( array $post_ids ): void {
		global $wpdb;

		// wp doesn't support %s in the IN clause, so paste "hardy" (it's safe for integers).
		// no placeholders to bind here, so prepare() isn't applicable (it errors on a query with none).
		$post_ids_string = implode( ',', $post_ids );
		// phpcs:ignore
		$wpdb->query( "UPDATE {$wpdb->posts} SET post_content = '' WHERE ID IN ({$post_ids_string})" );

		foreach ( $post_ids as $post_id ) {
			clean_post_cache( $post_id );
		}
	}

	protected function assign_guid( int $post_id ): void {
		global $wpdb;

		$post_type = $this->plugin_cpt->cpt_name();
		$path      = sprintf(
			'?post_type=%s&p=%d',
			$post_type,
			$post_id
		);
		$guid      = home_url( $path );

		$wpdb->update(
			$wpdb->posts,
			array( 'guid' => $guid ),
			array( 'ID' => $post_id )
		);
	}

	protected function clear_post_caches( int $post_id ): void {
		clean_post_cache( $post_id );

		// the cached counts of the items list, which wp_insert_post() would clear.
		$post_type    = $this->plugin_cpt->cpt_name();
		$counts_key   = _count_posts_cache_key( $post_type );
		$readable_key = _count_posts_cache_key( $post_type, 'readable' );

		wp_cache_delete( $counts_key, 'counts' );
		wp_cache_delete( $readable_key, 'counts' );
	}
}
