<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Items\Lifecycle;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Item_Folders;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Editing\Item_Post_Editor;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Posts\Index\Item_Index;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;

defined( 'ABSPATH' ) || exit;

final class Item_Trasher extends Loggable_Actor {
	private Cpt_Settings_Storage $storage;
	private Item_Folders $item_folders;
	private Item_Index $item_index;
	private Item_Post_Editor $post_editor;

	public function __construct(
		Logger $logger,
		Cpt_Settings_Storage $storage,
		Item_Folders $item_folders,
		Item_Index $item_index,
		Item_Post_Editor $post_editor
	) {
		parent::__construct( $logger );

		$this->storage      = $storage;
		$this->item_folders = $item_folders;
		$this->item_index   = $item_index;
		$this->post_editor  = $post_editor;
	}

	// note: the post must already be trashed by WP.
	public function trash( int $post_id ): void {
		// fixes the __trashed slug and clears cache.
		$this->post_editor->trash( $post_id );

		$log_context = array(
			'post_id' => $post_id,
		);

		$this->get_logger()
			->debug( 'trashed post', $log_context );

		$theme_store = $this->item_folders->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->move_trashed_item_from_fs_to_db( $post_id );
		}
	}

	// note: the post must be already unTrashed by WP.
	public function un_trash( int $post_id ): void {
		// 1. update cache in the dbManagement
		$this->post_editor->un_trash( $post_id );

		$log_context = array(
			'post_id' => $post_id,
		);

		$this->get_logger()
			->debug( 'Un_trashed post', $log_context );

		// 2. save to FS (optionally)
		$theme_store = $this->item_folders->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->move_untrashed_item_from_db_to_fs( $post_id );
		}
	}

	public function delete_and_bypass_trash( Cpt_Settings $cpt_settings ): void {
		// 1. remove in FS (optionally)
		$theme_store = $this->item_folders->get_theme_store();

		if ( $theme_store->is_active() ) {
			$short_unique_id = $cpt_settings->get_unique_id( true );

			$this->item_folders->delete_item( $short_unique_id );
		}

		$this->post_editor->delete_and_bypass_trash( $cpt_settings );
	}

	protected function move_trashed_item_from_fs_to_db( int $post_id ): void {
		$unique_id = self::get_untrashed_slug( $post_id );

		// force from FS, as atm in the DB the post_content is empty.
		$cpt_data = $this->storage->get(
			$unique_id,
			false,
			true
		);

		$this->storage->save( $cpt_data );

		$item_id = $this->item_index->get_short_unique_id( $unique_id );

		$this->item_folders->delete_item( $item_id );
	}

	protected function move_untrashed_item_from_db_to_fs( int $post_id ): void {
		$unique_id = self::get_post_slug( $post_id );

		// force from DB, as trashed posts aren't present in FS.
		$cpt_data = $this->storage->get( $unique_id, true );

		$this->storage->save( $cpt_data );

		// make the post content empty.
		$this->post_editor->update_post(
			array(
				'ID'           => $post_id,
				'post_content' => '',
			)
		);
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
}
