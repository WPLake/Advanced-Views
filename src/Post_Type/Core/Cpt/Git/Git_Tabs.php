<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Git;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Settings_Migrator;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Integration\Related_Groups\Related_Group_Porter;
use Org\Wplake\Advanced_Views\Plugin\Core\Avf_User;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import\External_Storage_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Import\Import_Result;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Api_Interface;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Repository_Item;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
abstract class Git_Tabs extends External_Storage_Tab {
	const TAB_PREFIX             = 'gitlab_';
	const KEY_PREFIX             = 'acf-views-import-';
	const KEY_BATCH_ACTION       = self::KEY_PREFIX . 'items';
	const KEY_SINGLE_ACTION      = self::KEY_PREFIX . 'id';
	const KEY_REMOTE_SOURCE      = self::KEY_PREFIX . 'remote-source';
	const KEY_RESULT_ITEMS       = self::KEY_PREFIX . 'result-items';
	const KEY_RESULT_GROUPS      = self::KEY_PREFIX . 'result-groups';
	const KEY_CACHE_CLEAR_ACTION = self::KEY_PREFIX . 'clear-cache';
	const KEY_CACHE_CLEARED      = self::KEY_PREFIX . 'cache-cleared';

	private Settings_Storage $settings;
	private Git_Api_Interface $git_api;
	private Cpt_Settings $cpt_settings;
	/**
	 * Used to avoid potential recursion (if user made the recursion setup)
	 *
	 * @var array<string, bool>
	 */
	private array $pulling_unique_ids;
	private Related_Group_Porter $group_porter;

	public function __construct(
		Cpt_Table $cpt_table,
		Settings_Storage $settings,
		Git_Api_Interface $git_api,
		Cpt_Settings $cpt_settings,
		Cpt_Settings_Storage $cpt_settings_storage,
		Cpt_Settings_Migrator $cpt_settings_migrator,
		Field_Provider_Cluster $provider_cluster,
		Related_Group_Porter $group_porter,
		Logger $logger,
		Html_Renderer $html_renderer,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct(
			$cpt_table,
			$cpt_settings_storage,
			$provider_cluster,
			$group_porter,
			$cpt_settings_migrator,
			$logger,
			$html_renderer,
			$row_title_composer
		);

		$this->settings           = $settings;
		$this->git_api            = $git_api;
		$this->cpt_settings       = $cpt_settings->getDeepClone();
		$this->pulling_unique_ids = array();
		$this->group_porter   = $group_porter;
	}

	/**
	 * @return Html_Node[]
	 */
	public function row_title_nodes( Tab_Data $tab_data, Cpt_Settings $cpt_settings ): array {
		$unique_id     = $cpt_settings->get_unique_id();
		$remote_source = $tab_data->get_remote_source();
		$nonce         = wp_create_nonce( 'bulk-posts' );
		$url_args      = array(
			self::KEY_SINGLE_ACTION => $unique_id,
			self::KEY_REMOTE_SOURCE => $remote_source,
			'_wpnonce'              => $nonce,
		);

		$cpt_table   = $this->get_cpt_table();
		$current_tab = $cpt_table->get_current_tab();
		$import_link = $cpt_table->get_tab_url( $current_tab, $url_args );
		$label       = __( 'Import', 'acf-views' );

		return $this->row_title_composer->row_title_nodes(
			$cpt_settings->title,
			'import',
			$import_link,
			$label
		);
	}

	public function add_tab(): void {
		$git_repositories = $this->settings->get_git_repositories();

		foreach ( $git_repositories as $git_repository ) {
			$tab_data = $this->create_tab_data( $git_repository );

			$this->get_cpt_table()
				->add_tab( $tab_data );
		}
	}

	public function maybe_perform_actions(): void {
		$this->maybe_perform_import();
		$this->maybe_perform_cache_clear();
	}

	public function maybe_show_action_result_message(): void {
		parent::maybe_show_action_result_message();

		$this->maybe_show_cache_cleared_message();
	}

	abstract protected function get_unique_id_prefix(): string;

	abstract protected function import_related_cpt_data_items(
		string $repository_id,
		string $repository_access_token,
		string $unique_id
	): Import_Result;

	/**
	 * @param array{id:string, accessToken:string, name:string} $git_repository
	 *
	 * @return Html_Node[]
	 */
	protected function description_nodes( array $git_repository ): array {
		$reset_cache_link = $this->get_reset_cache_link( $git_repository['id'] );

		$read_more_label = __( 'Read more', 'acf-views' );
		$here_label      = __( 'here', 'acf-views' );

		$read_more_link = tag( 'a' )
			->attributes(
				array(
					'target' => '_blank',
					'href'   => 'https://wplake.gitbook.io/advanced-views/features/workflow/cross-installation-components',
				)
			)
			->content(
				$read_more_label
			);

		$reset_link = tag( 'a' )
			->attributes( array( 'href' => $reset_cache_link ) )
			->content(
				$here_label
			);

		return array(
			__(
				'Save items to your repository to build your own library and reuse it on other websites.',
				'acf-views'
			),
			' ',
			$read_more_link,
			tag( 'br' ),
			__( 'If this repository was changed externally, click', 'acf-views' ),
			' ',
			$reset_link,
			' ',
			__( 'to clear the cache.', 'acf-views' ),
		);
	}

	protected function get_reset_cache_link( string $repository_id ): string {
		$cpt_table   = $this->get_cpt_table();
		$current_tab = $cpt_table->get_current_tab();
		$nonce       = wp_create_nonce( 'bulk-posts' );

		$url_args = array(
			self::KEY_CACHE_CLEAR_ACTION => 1,
			'_wpnonce'                   => $nonce,
			self::KEY_REMOTE_SOURCE      => $repository_id,
		);

		return $cpt_table->get_tab_url( $current_tab, $url_args );
	}

	/**
	 * @param array<string, string> $json_data_repository_items_info $shortUniqueId => $humanReadableName
	 *
	 * @return Cpt_Settings[]
	 */
	protected function get_cpt_data_items(
		array $json_data_repository_items_info,
		int $page_number,
		int $per_page
	): array {
		$cpt_data_items   = array();
		$unique_id_prefix = $this->get_unique_id_prefix();

		$offset     = ( $page_number - 1 ) * $per_page;
		$page_items = array_slice(
			$json_data_repository_items_info,
			$offset,
			$per_page,
			true
		);

		foreach ( $page_items as $short_unique_id => $human_readable_name ) {
			$unique_id        = $unique_id_prefix . $short_unique_id;
			$cpt_data_items[] = $this->create_virtual_item( $unique_id, $human_readable_name );
		}

		return $cpt_data_items;
	}

	/**
	 * @return Cpt_Settings[]
	 */
	protected function get_items( int $pagination_per_page, int &$total_items_count ): array {
		$repository = $this->find_current_repository();

		if ( is_array( $repository ) ) {
			return $this->get_repository_items( $repository, $pagination_per_page, $total_items_count );
		}

		return array();
	}

	/**
	 * @return array{id:string, accessToken:string, name:string}|null
	 */
	protected function find_current_repository(): ?array {
		$current_tab  = $this->get_cpt_table()
			->get_current_tab();
		$tab_position = strpos( $current_tab, self::TAB_PREFIX );

		if ( is_int( $tab_position ) ) {
			$repository_id = $this->get_current_tab_repository_id();

			return $this->settings->get_git_repository_info_by_id( $repository_id );
		}

		return null;
	}

	protected function get_current_tab_repository_id(): string {
		$current_tab = $this->get_cpt_table()
			->get_current_tab();

		return str_replace(
			self::TAB_PREFIX,
			'',
			$current_tab
		);
	}

	/**
	 * @param array{id:string, accessToken:string, name:string} $repository
	 *
	 * @return Cpt_Settings[]
	 */
	protected function get_repository_items( array $repository, int $pagination_per_page, int &$total_items_count ): array {
		$cpt_table = $this->get_cpt_table();
		$cpt_name  = $this->get_cpt_name();
		$search    = $cpt_table->get_current_search_value();

		$repository_items_info = $this->git_api->get_data_json_items_info(
			$cpt_name,
			$repository['id'],
			$repository['accessToken'],
			$search
		);

		$total_items_count = count( $repository_items_info );
		$page_number       = $cpt_table->get_current_page_number();

		return $this->get_cpt_data_items(
			$repository_items_info,
			$page_number,
			$pagination_per_page
		);
	}

	protected function create_virtual_item( string $unique_id, string $title ): Cpt_Settings {
		$virtual_cpt_data = $this->cpt_settings->getDeepClone();

		$virtual_cpt_data->title     = $title;
		$virtual_cpt_data->unique_id = $unique_id;

		return $virtual_cpt_data;
	}

	protected function get_tab(): ?Tab_Data {
		// nothing to do here.
		return null;
	}

	/**
	 * @param Git_Repository_Item[] $repository_item_files
	 */
	protected function import_cpt_data_with_all_related_items(
		string $repository_id,
		string $repository_access_token,
		string $unique_id,
		array $repository_item_files
	): ?Import_Result {
		// avoid recursion (only if the user made the recursion setup).
		$is_new_item = ! key_exists( $unique_id, $this->pulling_unique_ids );

		if ( $is_new_item ) {
			return $this->import_new_item(
				$repository_id,
				$repository_access_token,
				$unique_id,
				$repository_item_files
			);
		}

		return null;
	}

	/**
	 * @param Git_Repository_Item[] $repository_item_files
	 */
	protected function import_new_item(
		string $repository_id,
		string $repository_access_token,
		string $unique_id,
		array $repository_item_files
	): ?Import_Result {
		$import_result = $this->import_item(
			$repository_id,
			$repository_access_token,
			$unique_id,
			$repository_item_files
		);

		if ( $import_result instanceof Import_Result ) {
			$this->pulling_unique_ids[ $unique_id ] = true;

			$related_items_import_result = $this->import_related_cpt_data_items(
				$repository_id,
				$repository_access_token,
				$unique_id
			);

			unset( $this->pulling_unique_ids[ $unique_id ] );

			$import_result->merge( $related_items_import_result );
		}

		return $import_result;
	}

	/**
	 * @param Git_Repository_Item[] $repository_item_files
	 */
	protected function import_item(
		string $repository_id,
		string $repository_access_token,
		string $unique_id,
		array $repository_item_files
	): ?Import_Result {
		$field_values = $this->read_repository_files(
			$repository_id,
			$repository_access_token,
			$repository_item_files
		);

		return $this->import_cpt_data( $unique_id, $field_values );
	}

	/**
	 * @param Git_Repository_Item[] $repository_item_files
	 *
	 * @return array<string,string> file name => content
	 */
	protected function read_repository_files(
		string $repository_id,
		string $repository_access_token,
		array $repository_item_files
	): array {
		$field_values = array();

		foreach ( $repository_item_files as $repository_item_file ) {
			$file_content = $this->git_api->get_file_content(
				$repository_id,
				$repository_access_token,
				$repository_item_file->path
			);

			if ( is_string( $file_content ) ) {
				$field_values[ $repository_item_file->name ] = $file_content;
			}
		}

		return $field_values;
	}

	/**
	 * @param Git_Repository_Item[] $all_repository_items
	 * @param string[] $target_file_names
	 *
	 * @return Git_Repository_Item[]
	 */
	protected function get_repository_item_files(
		array $all_repository_items,
		array $target_file_names,
		string $unique_id
	): array {
		$unique_id_parts = explode( '_', $unique_id );
		$short_unique_id = $unique_id_parts[1] ?? '';
		$is_filled       = strlen( $short_unique_id ) > 0;

		if ( $is_filled ) {
			return self::filter_item_files(
				$all_repository_items,
				$target_file_names,
				$short_unique_id
			);
		}

		return array();
	}

	/**
	 * @param Git_Repository_Item[] $all_repository_items
	 * @param string[] $target_file_names
	 *
	 * @return Git_Repository_Item[]
	 */
	protected static function filter_item_files(
		array $all_repository_items,
		array $target_file_names,
		string $short_unique_id
	): array {
		$target_repository_items = array();

		// full: views/some-name_shortUniqueId/data.json
		// targetPiece: _shortUniqueId/.
		$target_path_piece = sprintf( '_%s/', $short_unique_id );

		foreach ( $all_repository_items as $repository_item ) {
			$is_target = self::is_target_file(
				$repository_item->path,
				$target_path_piece,
				$target_file_names
			);

			if ( $is_target ) {
				$target_repository_items[] = $repository_item;
			}
		}

		return $target_repository_items;
	}

	/**
	 * @param string[] $target_file_names
	 */
	protected static function is_target_file( string $path, string $target_path_piece, array $target_file_names ): bool {
		$piece_position = strpos( $path, $target_path_piece );

		$path_parts   = explode( '/', $path );
		$file_name    = end( $path_parts );
		$is_file_name = in_array(
			$file_name,
			$target_file_names,
			true
		);

		return is_int( $piece_position ) && $is_file_name;
	}

	/**
	 * @param string[] $unique_ids
	 */
	protected function import_items(
		string $repository_id,
		string $repository_access_token,
		array $unique_ids
	): Import_Result {
		$fs_field_file_names = $this->get_importable_file_names();

		$cpt_name             = $this->get_cpt_name();
		$all_repository_items = $this->git_api->get_all_items(
			$cpt_name,
			$repository_id,
			$repository_access_token
		);

		$import_result = new Import_Result();

		foreach ( $unique_ids as $unique_id ) {
			$repository_item_files = $this->get_repository_item_files(
				$all_repository_items,
				$fs_field_file_names,
				$unique_id
			);

			$item_import_result = $this->import_cpt_data_with_all_related_items(
				$repository_id,
				$repository_access_token,
				$unique_id,
				$repository_item_files
			);

			if ( $item_import_result instanceof Import_Result ) {
				$import_result->merge( $item_import_result );
			}
		}

		return $import_result;
	}

	/**
	 * @return string[]
	 */
	protected function get_importable_file_names(): array {
		$fs_fields = $this->get_cpt_data_storage()
			->get_fs_fields();

		// derived files are useless for us.
		$data_file_names = $fs_fields->get_data_file_names();
		// old-format files, used only if data.json misses the related field.
		$fallback_file_names = $fs_fields->get_fallback_fs_field_file_names();
		// include all vendor export files to the 'known' list of files.
		$export_file_names = $this->group_porter->get_export_file_names();

		return array_merge(
			$data_file_names,
			$fallback_file_names,
			$export_file_names
		);
	}

	protected function maybe_perform_import(): void {
		$unique_ids    = $this->get_action_unique_ids( self::KEY_SINGLE_ACTION, self::KEY_BATCH_ACTION );
		$repository_id = $this->get_action_repository_id();

		$ids_count         = count( $unique_ids );
		$is_repository_set = strlen( $repository_id ) > 0;
		$can_manage        = Avf_User::can_manage();

		$is_requested = $ids_count > 0 &&
			$is_repository_set &&
			$can_manage;

		if ( $is_requested ) {
			$this->perform_import( $repository_id, $unique_ids );
		}
	}

	protected function get_action_repository_id(): string {
		$repository_id = Query_Arguments::get_string_for_admin_action( self::KEY_REMOTE_SOURCE, 'bulk-posts' );
		$is_filled     = strlen( $repository_id ) > 0;

		// bulk actions don't have extra args, so we must use the current tab.
		return $is_filled ?
			$repository_id :
			$this->get_current_tab_repository_id();
	}

	/**
	 * @param string[] $unique_ids
	 */
	protected function perform_import( string $repository_id, array $unique_ids ): void {
		$repository_info = $this->settings->get_git_repository_info_by_id( $repository_id );
		$access_token    = $repository_info['accessToken'] ?? '';
		$is_token_set    = strlen( $access_token ) > 0;

		if ( $is_token_set ) {
			$import_result = $this->import_items( $repository_id, $access_token, $unique_ids );

			$cpt_table   = $this->get_cpt_table();
			$current_tab = $cpt_table->get_current_tab();
			$result_args = $import_result->get_query_string_args( self::KEY_RESULT_ITEMS, self::KEY_RESULT_GROUPS );

			$success_message_url = $cpt_table->get_tab_url( $current_tab, $result_args );

			wp_safe_redirect( $success_message_url );
			exit;
		}
	}

	protected function maybe_perform_cache_clear(): void {
		$cache_clear_action = Query_Arguments::get_string_for_admin_action(
			self::KEY_CACHE_CLEAR_ACTION,
			'bulk-posts'
		);

		$is_action_set = strlen( $cache_clear_action ) > 0;
		$can_manage    = Avf_User::can_manage();
		$is_requested  = $is_action_set && $can_manage;

		$repository_id = $is_requested ?
			Query_Arguments::get_string_for_admin_action( self::KEY_REMOTE_SOURCE, 'bulk-posts' ) :
			'';
		$is_filled     = strlen( $repository_id ) > 0;

		if ( $is_filled ) {
			$this->clear_repository_cache( $repository_id );
		}
	}

	protected function clear_repository_cache( string $repository_id ): void {
		$cpt_name = $this->get_cpt_name();

		$this->git_api->clear_cache( $cpt_name, $repository_id );

		$cpt_table   = $this->get_cpt_table();
		$current_tab = $cpt_table->get_current_tab();
		$url_args    = array(
			self::KEY_CACHE_CLEARED => 1,
		);

		$success_message_url = $cpt_table->get_tab_url( $current_tab, $url_args );

		wp_safe_redirect( $success_message_url );
		exit;
	}

	protected function maybe_show_cache_cleared_message(): void {
		$cache_cleared = Query_Arguments::get_string_for_non_action( self::KEY_CACHE_CLEARED );
		$is_cleared    = strlen( $cache_cleared ) > 0;

		if ( $is_cleared ) {
			$this->print_cache_cleared_message();
		}
	}

	protected function print_cache_cleared_message(): void {
		$message = __( 'Cache successfully cleared.', 'acf-views' );

		$paragraph = tag( 'p' )
			->content(
				$message
			);

		$tags = tag( 'div' )
			->attributes( array( 'class' => 'notice notice-success' ) )
			->content(
				$paragraph
			);

		$this->html_renderer->print_html( $tags );
	}

	/**
	 * @param array{id:string, accessToken:string, name:string} $git_repository
	 */
	protected function create_tab_data( array $git_repository ): Tab_Data {
		$total_items_count   = 0;
		$pagination_per_page = $this->get_pagination_per_page();

		$name         = self::TAB_PREFIX . $git_repository['id'];
		$description  = $this->description_nodes( $git_repository );
		$label        = __( 'gitlab', 'acf-views' );
		$items        = $this->get_items( $pagination_per_page, $total_items_count );
		$import_label = __( 'Import', 'acf-views' );
		$bulk_actions = array(
			self::KEY_BATCH_ACTION => $import_label,
		);

		$tab_data = new Tab_Data( $this );
		$tab_data->set_name( $name );
		$tab_data->set_label( $git_repository['name'] );
		$tab_data->set_description_nodes( $description );
		$tab_data->set_label_in_brackets( $label );
		$tab_data->set_items( $items );
		$tab_data->set_total_items_count( $total_items_count );
		$tab_data->set_remote_source( $git_repository['id'] );
		$tab_data->set_pagination_per_page( $pagination_per_page );
		$tab_data->set_bulk_actions( $bulk_actions );

		return $tab_data;
	}
}
