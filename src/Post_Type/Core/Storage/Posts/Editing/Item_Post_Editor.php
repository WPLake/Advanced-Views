<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Plugin_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;

defined( 'ABSPATH' ) || exit;

/**
 * Creates, updates, trashes and deletes the item posts, keeping the index actual.
 */
final class Item_Post_Editor extends Loggable_Actor {
	private Item_Index $item_index;
	private Post_Writer $post_writer;

	public function __construct( Logger $logger, Item_Index $item_index, Plugin_Cpt $plugin_cpt ) {
		parent::__construct( $logger );

		$this->item_index  = $item_index;
		$this->post_writer = new Post_Writer( $logger, $plugin_cpt );
	}

	/**
	 * @param array<string|int,mixed> $post_fields
	 */
	public function update_post( array $post_fields ): void {
		$this->post_writer->update_post( $post_fields );
	}

	public function make_new_post(
		string $unique_id,
		string $post_status,
		string $title,
		?int $author_id = null,
		string $post_content = ''
	): int {
		$args    = $this->get_new_post_fields(
			$unique_id,
			$post_status,
			$title,
			$author_id,
			$post_content
		);
		$post_id = $this->post_writer->insert_post( $args );

		if ( 0 !== $post_id ) {
			$this->item_index->cache_post_id( $unique_id, $post_id );
		}

		return $post_id;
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

	public function maybe_assign_unique_id( int $post_id, Cpt_Settings $cpt_settings ): void {
		$current_slug = get_post( $post_id )->post_name ?? '';
		$is_assigned  = $this->item_index->is_item_slug( $current_slug );

		if ( ! $is_assigned ) {
			$this->assign_unique_id( $post_id, $cpt_settings );
		}
	}

	/**
	 * Note: the post must already be trashed by WP.
	 *
	 * @return string the unique id of the trashed item
	 */
	public function trash( int $post_id ): string {
		// 1. first of all restore the origin slug
		$unique_id = self::get_untrashed_slug( $post_id );

		$this->update_post(
			array(
				'ID'        => $post_id,
				'post_name' => $unique_id,
			)
		);

		// 2. update the cache (if present)
		$this->item_index->cache_trashed_post_id( $unique_id, $post_id );

		$this->get_logger()
			->debug(
				'trashed post',
				array(
					'post_id'   => $post_id,
					'unique_id' => $unique_id,
				)
			);

		return $unique_id;
	}

	// note: the post must be already unTrashed by WP.
	public function un_trash( int $post_id ): void {
		$unique_id = get_post( $post_id )->post_name ?? '';

		// 1. update cache (if present)
		// (it may be outdated, if the post was asked via ->get() before the wp untrash action)
		// Note: it's important to do it before the FS restore, so ->get() call there will work properly
		$this->item_index->cache_untrashed_post_id( $unique_id );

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
		$unique_id = $cpt_settings->get_unique_id();

		if ( $this->item_index->forget_post_id( $unique_id ) ) {
			$this->get_logger()
				->debug( 'deleted post', array( 'unique_id' => $unique_id ) );
		}
	}

	/**
	 * The text columns have no DB default, so they're all set.
	 *
	 * @return array<string,string|int>
	 */
	protected function get_new_post_fields( string $unique_id, string $post_status, string $title, ?int $author_id, string $post_content ): array {
		$date     = current_time( 'mysql' );
		$date_gmt = current_time( 'mysql', true );

		return array(
			'post_type'             => $this->item_index->get_post_type(),
			'post_name'             => $unique_id,
			'post_title'            => $title,
			'post_status'           => $post_status,
			'post_author'           => $author_id ?? get_current_user_id(),
			'post_date'             => $date,
			'post_date_gmt'         => $date_gmt,
			'post_modified'         => $date,
			'post_modified_gmt'     => $date_gmt,
			'post_content'          => $post_content,
			'post_content_filtered' => '',
			'post_excerpt'          => '',
			'comment_status'        => 'closed',
			'ping_status'           => 'closed',
			'to_ping'               => '',
			'pinged'                => '',
		);
	}

	protected function attach_fs_only_item( Cpt_Settings $cpt_settings, int $post_id ): void {
		// now the cptData has the postId.
		$cpt_settings->setSource( $post_id );

		// update the post fields.
		$exposed_fields = $cpt_settings->get_exposed_post_fields();
		$post_fields    = array_merge( $exposed_fields, array( 'ID' => $post_id ) );

		$this->update_post( $post_fields );
	}

	protected function assign_unique_id( int $post_id, Cpt_Settings $cpt_settings ): void {
		$unique_id_prefix = $this->item_index->get_unique_id_prefix();

		$cpt_settings->unique_id = uniqid( $unique_id_prefix );
		$cpt_settings->setSource( $post_id );

		$this->update_post(
			array(
				'ID'        => $post_id,
				'post_name' => $cpt_settings->unique_id,
			)
		);

		$this->item_index->index_assigned_post_id( $cpt_settings->unique_id, $post_id );
	}

	protected static function get_untrashed_slug( int $post_id ): string {
		$slug = get_post( $post_id )->post_name ?? '';

		return str_replace(
			'__trashed',
			'',
			$slug
		);
	}
}
