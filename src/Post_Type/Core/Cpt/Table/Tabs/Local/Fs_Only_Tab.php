<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local;

use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Sync\Fs_Only_Item_Finder;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Cpt_Table_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Fs_Only_Tab extends Cpt_Table_Tab {

	const NAME               = 'fs_only';
	const KEY_PREFIX         = 'acf-views-sync-';
	const KEY_BATCH_ACTION   = self::KEY_PREFIX . 'items';
	const KEY_SINGLE_ACTION  = self::KEY_PREFIX . 'id';
	const KEY_RESULT_MESSAGE = self::KEY_PREFIX . 'result-ids';

	private Cpt_Settings_Storage $cpt_settings_storage;
	private Fs_Only_Item_Finder $fs_only_item_finder;
	protected Html_Renderer $html_renderer;

	public function __construct( Cpt_Table $cpt_table, Cpt_Settings_Storage $cpt_settings_storage, Html_Renderer $html_renderer, Row_Title_Composer $row_title_composer, Fs_Only_Item_Finder $fs_only_item_finder ) {
		parent::__construct( $cpt_table, $row_title_composer );

		$this->cpt_settings_storage = $cpt_settings_storage;
		$this->html_renderer        = $html_renderer;
		$this->fs_only_item_finder  = $fs_only_item_finder;
	}

	protected function get_tab(): ?Tab_Data {
		$cpt_table    = $this->get_cpt_table();
		$search_value = $cpt_table->get_current_search_value();
		$current_tab  = $cpt_table->get_current_tab();

		$fs_only_items_count = $this->fs_only_item_finder->get_fs_only_items_count(
			$this->cpt_settings_storage,
			$search_value
		);

		// do not show tab when there are no FS-only items
		// (but still show if the tab is active, it may be a search request that gives empty result).
		$is_active_tab = self::NAME === $current_tab;
		$is_shown      = 0 !== $fs_only_items_count || $is_active_tab;

		if ( $is_shown ) {
			$items = $is_active_tab ?
				$this->get_current_page_items( $search_value ) :
				array();

			return $this->compose_tab_data( $fs_only_items_count, $items );
		}

		return null;
	}

	/**
	 * @return array<string, string> key => label
	 */
	public function get_bulk_actions(): array {
		return array(
			self::KEY_BATCH_ACTION => __( 'Sync', 'acf-views' ),
		);
	}

	public function maybe_perform_actions(): void {
		$unique_ids = $this->get_action_unique_ids( self::KEY_SINGLE_ACTION, self::KEY_BATCH_ACTION );
		$ids_count  = count( $unique_ids );
		$can_manage = Avf_User::can_manage();

		$is_permitted = $ids_count > 0 && $can_manage;

		if ( $is_permitted ) {
			$this->sync_items( $unique_ids );
			$this->redirect_with_result( $unique_ids );
		}
	}

	public function maybe_show_action_result_message(): void {
		$post_type  = Query_Arguments::get_string_for_non_action( 'post_type' );
		$result_ids = Query_Arguments::get_string_for_non_action( self::KEY_RESULT_MESSAGE );
		$cpt_name   = $this->get_cpt_name();

		$is_result = $cpt_name === $post_type &&
			strlen( $result_ids ) > 0;

		if ( $is_result ) {
			$unique_ids = explode( ',', $result_ids );
			$notice     = $this->compose_result_notice( $unique_ids );

			$this->html_renderer->print_html( $notice );
		}
	}

	/**
	 * @return Html_Node[]
	 */
	public function row_title_nodes( Tab_Data $tab_data, Cpt_Settings $cpt_settings ): array {
		$unique_id  = $cpt_settings->get_unique_id();
		$nonce      = wp_create_nonce( 'bulk-posts' );
		$query_args = array(
			self::KEY_SINGLE_ACTION => $unique_id,
			'_wpnonce'              => $nonce,
		);
		$url        = add_query_arg( $query_args );
		$sync_label = __( 'Sync', 'acf-views' );

		return $this->row_title_composer->row_title_nodes(
			$cpt_settings->title,
			'sync',
			$url,
			$sync_label
		);
	}

	/**
	 * @param Cpt_Settings[] $items
	 */
	protected function compose_tab_data( int $fs_only_items_count, array $items ): Tab_Data {
		$label        = __( 'Theme only', 'acf-views' );
		$description  = self::description_nodes();
		$bulk_actions = $this->get_bulk_actions();

		$tab_data = new Tab_Data( $this );
		$tab_data->set_name( self::NAME );
		$tab_data->set_label( $label );

		$tab_data->set_description_nodes( $description );
		$tab_data->set_label_in_brackets( (string) $fs_only_items_count );
		$tab_data->set_bulk_actions( $bulk_actions );
		$tab_data->set_total_items_count( $fs_only_items_count );
		$tab_data->set_items( $items );

		return $tab_data;
	}

	/**
	 * @return Cpt_Settings[]
	 */
	protected function get_current_page_items( string $search_value ): array {
		$page_number = $this->get_cpt_table()->get_current_page_number();
		$per_page    = $this->get_pagination_per_page();

		return $this->fs_only_item_finder->get_fs_only_items(
			$this->cpt_settings_storage,
			$search_value,
			$page_number,
			$per_page
		);
	}

	/**
	 * @param string[] $unique_ids
	 */
	protected function sync_items( array $unique_ids ): void {
		foreach ( $unique_ids as $unique_id ) {
			// on batch action (e.g. for template validation) user can select 'sync' for non-FS-only items
			// we must ignore them.
			$is_fs_only = Fs_Only_Item_Finder::is_fs_only_item( $this->cpt_settings_storage, $unique_id );

			if ( $is_fs_only ) {
				$cpt_data = $this->cpt_settings_storage->get( $unique_id );

				$this->cpt_settings_storage->get_item_post_editor()
					->make_post_for_fs_only_item( $cpt_data );
			}
		}
	}

	/**
	 * @param string[] $unique_ids
	 */
	protected function redirect_with_result( array $unique_ids ): void {
		$result_ids = implode( ',', $unique_ids );
		$cpt_name   = $this->get_cpt_name();
		$query_args = array(
			self::KEY_RESULT_MESSAGE => $result_ids,
			'post_type'              => $cpt_name,
		);
		$list_url   = admin_url( 'edit.php' );

		$redirect_url = add_query_arg( $query_args, $list_url );

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * @param string[] $unique_ids
	 */
	protected function compose_result_notice( array $unique_ids ): Html_Tag {
		$item_links    = $this->compose_item_links( $unique_ids );
		$synced_amount = count( $unique_ids );
		$synced_label  = __( 'items successfully synced', 'acf-views' );
		$synced_text   = sprintf(
			'%d %s',
			$synced_amount,
			$synced_label
		);

		$synced_message = tag( 'p' )
			->content(
				$synced_text
			);
		$links_message  = tag( 'p' )
			->content( ...$item_links );

		return tag( 'div' )
			->attributes( array( 'class' => 'notice notice-success' ) )
			->content(
				$synced_message,
				$links_message
			);
	}

	/**
	 * @param string[] $unique_ids
	 *
	 * @return Html_Node[]
	 */
	protected function compose_item_links( array $unique_ids ): array {
		$item_links = array();

		foreach ( $unique_ids as $unique_id ) {
			$cpt_data    = $this->cpt_settings_storage->get( $unique_id );
			$links_count = count( $item_links );

			// the 'br' goes between the links.
			if ( $links_count > 0 ) {
				$item_links[] = tag( 'br' );
			}

			$item_links[] = self::compose_item_link( $cpt_data );
		}

		return $item_links;
	}

	protected static function compose_item_link( Cpt_Settings $cpt_settings ): Html_Tag {
		$edit_link       = $cpt_settings->get_edit_post_link();
		$link_attributes = array(
			'href'   => $edit_link,
			'target' => '_blank',
		);

		return tag( 'a' )
			->attributes( $link_attributes )
			->content( $cpt_settings->title );
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function description_nodes(): array {
		$read_more_label = __( 'Read more', 'acf-views' );

		$read_more_link = tag( 'a' )
			->attributes(
				array(
					'target' => '_blank',
					'href'   => 'https://wplake.gitbook.io/advanced-views/features/file-system-storage',
				)
			)
			->content(
				$read_more_label
			);

		return array(
			__(
				'These items exist only as files in your theme, so they cannot be edited in the UI.',
				'acf-views'
			),
			tag( 'br' ),
			__(
				'To edit one, import it with the "Sync" row action or the bulk action.',
				'acf-views'
			),
			tag( 'br' ),
			__(
				'Afterwards it is editable in the UI, and its data is still stored in the files.',
				'acf-views'
			),
			' ',
			$read_more_link,
		);
	}
}
