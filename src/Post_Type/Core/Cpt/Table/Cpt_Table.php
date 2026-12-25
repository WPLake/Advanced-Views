<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Tab_Data;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Pub\Public_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use WP_List_Table;
use WP_Post;
use WP_Query;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;
use function Org\Wplake\Advanced_Views\Template\Html\tag;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
abstract class Cpt_Table extends Actor_Base implements Actor {
	const COLUMN_PREFIX = Hard_Layout_Cpt::NAME . '_';
	const NOTICE_ANCHOR_CLASS = 'av-notice-anchor';

	private Cpt_Settings_Storage $cpt_settings_storage;
	private Item_Cloner $item_cloner;
	private string $cpt_name;
	/**
	 * @var Tab_Data[]
	 */
	private array $tabs;
	/**
	 * @var callable[]
	 */
	private array $add_tab_callbacks;
	private ?string $current_tab;
	private ?int $current_page_number;
	private ?string $current_search_value;
	private ?int $pagination_per_page;
	protected Public_Cpt $public_plugin_cpt;
	protected Html_Renderer $html_renderer;
	protected Asset_Resolver $asset_resolver;

	public function __construct(
		Cpt_Settings_Storage $cpt_settings_storage,
		Public_Cpt $public_cpt,
		Html_Renderer $html_renderer,
		Asset_Resolver $asset_resolver
	) {
		$this->cpt_settings_storage = $cpt_settings_storage;
		$this->asset_resolver       = $asset_resolver;
		$this->public_plugin_cpt    = $public_cpt;
		$this->cpt_name             = $public_cpt->cpt_name();
		$this->tabs                 = array();
		$this->add_tab_callbacks    = array();

		$this->current_tab          = null;
		$this->current_page_number  = null;
		$this->current_search_value = null;
		$this->pagination_per_page  = null;
		$this->html_renderer        = $html_renderer;
		$this->item_cloner          = new Item_Cloner(
			$this,
			$cpt_settings_storage,
			$html_renderer
		);
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		$cpt_name     = $this->get_cpt_name();
		$columns_hook = sprintf( 'manage_%s_posts_columns', $cpt_name );

		self::add_filter( $columns_hook, array( $this, 'get_columns' ) );
		self::add_filter( $columns_hook, array( $this, 'rename_title_column' ) );

		if ( $route_detector->is_cpt_admin_route( $this->cpt_name, Route_Detector::CPT_LIST ) ) {
			$table_decorator = new Table_Decorator(
				$this,
				$this->html_renderer,
				$this->asset_resolver
			);
			$table_decorator->decorate();

			$views_hook = sprintf( 'views_edit-%s', $this->cpt_name );

			self::add_action( 'admin_init', array( $this, 'make_table_actions' ) );
			self::add_action( 'admin_notices', array( $this, 'show_action_result_message' ) );
			self::add_filter( 'admin_body_class', array( self::class, 'add_acf_class_to_body' ) );
			self::add_filter( $views_hook, array( $this, 'modify_table_header' ) );
		}

		$custom_column_hook = sprintf( 'manage_%s_posts_custom_column', $this->cpt_name );
		$bulk_actions_hook  = sprintf( 'bulk_actions-edit-%s', $this->cpt_name );

		self::add_action(
			$custom_column_hook,
			array( $this, 'print_table_column' ),
			10,
			2
		);
		self::add_action( 'pre_get_posts', array( $this, 'add_post_name_to_search' ) );

		self::add_filter(
			'post_row_actions',
			array( $this, 'get_row_actions' ),
			10,
			2
		);
		self::add_filter( $bulk_actions_hook, array( $this, 'get_bulk_table_actions' ) );
		self::add_filter(
			'get_the_excerpt',
			array( $this, 'hide_excerpt_from_extended_list_view' ),
			10,
			2
		);
	}

	/**
	 * Columns whose text is copied to the clipboard on click.
	 *
	 * @return string[]
	 */
	abstract public function get_copyable_columns(): array;

	abstract protected function get_unique_id_prefix(): string;

	/**
	 * @return Html_Node[]
	 */
	abstract protected function column_nodes( string $short_column_name, Cpt_Settings $cpt_settings ): array;

	// add the ACF's class to the body to have a nice look of the list table.
	public static function add_acf_class_to_body( string $classes ): string {
		return sprintf( '%s acf-internal-post-type', $classes );
	}

	/**
	 * @param array<string,string> $items
	 * @param array<string,string> $new_items
	 *
	 * @return array<string,string>
	 */
	public static function insert_into_array_after_key( array $items, string $key, array $new_items ): array {
		$keys  = array_keys( $items );
		$index = array_search( $key, $keys, true );

		$pos = is_int( $index ) ?
			$index + 1 :
			count( $items );

		$head = array_slice( $items, 0, $pos );
		$tail = array_slice( $items, $pos );

		return array_merge(
			$head,
			$new_items,
			$tail
		);
	}

	/**
	 * The key stays 'title', so the native sorting and row actions keep working.
	 *
	 * @param array<string,string> $columns
	 *
	 * @return array<string,string>
	 */
	public function rename_title_column( array $columns ): array {
		if ( key_exists( 'title', $columns ) ) {
			$columns['title'] = __( 'Name', 'acf-views' );
		}

		return $columns;
	}

	/**
	 * @param array<string,string> $columns
	 *
	 * @return array<string,string>
	 */
	abstract public function get_columns( array $columns ): array;

	/**
	 * @param array<string, string|int> $extra_args
	 */
	public function get_tab_url( string $post_status, array $extra_args = array() ): string {
		$path = sprintf( '/edit.php?post_type=%s', $this->cpt_name );
		$url  = get_admin_url( null, $path );

		// can be empty (we if we need to show the 'all' tab).
		$has_status = strlen( $post_status ) > 0;

		if ( $has_status ) {
			$extra_args['post_status'] = $post_status;
		}

		$has_extra_args = count( $extra_args ) > 0;

		if ( $has_extra_args ) {
			$url = add_query_arg( $extra_args, $url );
		}

		return $url;
	}

	public function add_post_name_to_search( WP_Query $wp_query ): void {
		$is_list_search = $this->is_list_search( $wp_query );
		$search         = string( $wp_query->query_vars, 's' );
		// short unique id.
		$is_short_id = $is_list_search &&
			13 === strlen( $search ) &&
			1 === preg_match( '/^[a-z0-9]+$/', $search );

		if ( $is_short_id ) {
			$post_name = $this->get_unique_id_prefix() . $search;

			$wp_query->set( 's', '' );
			$wp_query->set( 'name', $post_name );
		}
	}

	public function make_table_actions(): void {
		$this->item_cloner->maybe_clone_item();

		$file_system = $this->cpt_settings_storage->get_file_system();
		$theme_store = $file_system->get_theme_store();

		if ( $theme_store->is_active() ) {
			$this->cpt_settings_storage->delete_db_only_items();
			$this->cpt_settings_storage->rewrite_links_md_for_all_items();
		}
	}

	public function show_action_result_message(): void {
		$this->item_cloner->maybe_show_item_cloned_message();
	}

	/**
	 * @param array<string,string> $actions
	 *
	 * @return array<string,string>
	 */
	public function get_row_actions( array $actions, WP_Post $wp_post ): array {
		if ( $this->cpt_name === $wp_post->post_type ) {
			return $this->compose_row_actions( $actions, $wp_post->ID );
		}

		return $actions;
	}

	/**
	 * @param string[] $views
	 *
	 * @return string[]
	 */
	public function modify_table_header( array $views ): array {
		foreach ( $this->add_tab_callbacks as $add_tab_callback ) {
			call_user_func( $add_tab_callback );
		}

		$views = $this->add_tabs( $views );

		// do not replace if tab is active, but no items are available (to display the not found message).
		if ( $this->has_current_tab_items() ) {
			self::add_action( 'admin_footer', array( $this, 'replace_table_items_with_custom' ) );
		}

		return $views;
	}

	public function replace_table_items_with_custom(): void {
		$current_tab_data = $this->get_current_tab_data();

		if ( $current_tab_data instanceof Tab_Data ) {
			$this->print_custom_table( $current_tab_data );
		}
	}

	public function print_table_column( string $column_name, int $post_id ): void {
		$unique_id = get_post( $post_id )->post_name ?? '';
		$cpt_data  = $this->cpt_settings_storage->get( $unique_id );

		$nodes = $this->get_column_nodes( $column_name, $cpt_data );

		$this->html_renderer->print_html( ...$nodes );
	}

	/**
	 * @param array<string,string> $actions
	 *
	 * @return array<string,string>
	 */
	public function get_bulk_table_actions( array $actions ): array {
		$current_tab_data = $this->get_current_tab_data();

		return $current_tab_data instanceof Tab_Data ?
			$current_tab_data->get_bulk_actions() :
			$actions;
	}

	public function hide_excerpt_from_extended_list_view( string $excerpt, WP_Post $wp_post ): string {
		$is_hidden = $this->cpt_name === $wp_post->post_type &&
			$this->is_own_list_screen();

		return $is_hidden ?
			'' :
			$excerpt;
	}

	public function get_cpt_name(): string {
		return $this->cpt_name;
	}

	public function add_tab( Tab_Data $tab_data ): void {
		$this->tabs[] = $tab_data;
	}

	public function get_current_tab(): string {
		if ( null === $this->current_tab ) {
			$this->current_tab = Query_Arguments::get_string_for_non_action( 'post_status' );
		}

		return $this->current_tab;
	}

	public function get_current_page_number(): int {
		if ( null === $this->current_page_number ) {
			$page_number = Query_Arguments::get_int_for_non_action( 'paged' );

			$this->current_page_number = 0 === $page_number ?
				1 :
				$page_number;
		}

		return $this->current_page_number;
	}

	public function get_current_search_value(): string {
		if ( null === $this->current_search_value ) {
			$s = Query_Arguments::get_string_for_non_action( 's' );

			$this->current_search_value = strtolower( $s );
		}

		return $this->current_search_value;
	}

	public function get_pagination_per_page(): int {
		if ( null === $this->pagination_per_page ) {
			$this->pagination_per_page = self::get_list_table_per_page();
		}

		return $this->pagination_per_page;
	}

	public function get_current_tab_data(): ?Tab_Data {
		$current_tab = $this->get_current_tab();

		foreach ( $this->tabs as $tab ) {
			$tab_name = $tab->get_name();

			if ( $current_tab === $tab_name ) {
				return $tab;
			}
		}

		return null;
	}

	public function add_new_tab_callback( callable $new_tab_callback ): void {
		$this->add_tab_callbacks[] = $new_tab_callback;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function get_column_nodes( string $column_name, Cpt_Settings $cpt_settings ): array {
		$nodes          = $this->column_nodes( $column_name, $cpt_settings );
		$copyable       = $this->get_copyable_columns();
		$is_copyable    = in_array( $column_name, $copyable, true );
		$has_nodes      = count( $nodes ) > 0;
		$is_with_titled = $is_copyable && $has_nodes;

		return $is_with_titled ?
			self::compose_copyable_column( $nodes ) :
			$nodes;
	}

	protected function is_list_search( WP_Query $wp_query ): bool {
		$post_type = $wp_query->query_vars['post_type'] ?? '';
		$cpt_name  = $this->get_cpt_name();

		$is_list_search = is_admin() &&
			$cpt_name === $post_type &&
			$wp_query->is_main_query() &&
			$wp_query->is_search();

		return $is_list_search;
	}

	protected function is_own_list_screen(): bool {
		$request_uri   = Query_Arguments::get_string_for_non_action( 'REQUEST_URI', 'server' );
		$edit_position = strpos( $request_uri, '/edit.php' );
		$post_type     = Query_Arguments::get_string_for_non_action( 'post_type' );

		$is_own_screen = is_int( $edit_position ) &&
			$this->cpt_name === $post_type;

		return $is_own_screen;
	}

	/**
	 * @param array<string,string> $actions
	 *
	 * @return array<string,string>
	 */
	protected function compose_row_actions( array $actions, int $post_id ): array {
		$delete_label = __( 'Delete', 'acf-views' );
		$delete_text  = sprintf( '>%s<', $delete_label );
		$trash_action = $actions['trash'] ?? '';
		$trash        = str_replace(
			'>Trash<',
			$delete_text,
			$trash_action
		);

		// quick edit.
		unset( $actions['inline hide-if-no-js'], $actions['trash'] );

		$actions['clone'] = $this->item_cloner->compose_clone_link( $post_id );
		$actions['trash'] = $trash;

		return $actions;
	}

	protected function has_current_tab_items(): bool {
		$current_tab_data = $this->get_current_tab_data();
		$items            = $current_tab_data instanceof Tab_Data ?
			$current_tab_data->get_items() :
			array();

		return count( $items ) > 0;
	}

	/**
	 * @param string[] $views
	 *
	 * @return string[]
	 */
	protected function add_tabs( array $views ): array {
		foreach ( $this->tabs as $tab ) {
			$tab_name      = $tab->get_name();
			$current_tab   = $this->get_current_tab();
			$is_tab_active = $tab_name === $current_tab;

			$views[ $tab_name ] = $this->compose_tab_link( $tab, $is_tab_active );

			if ( $is_tab_active ) {
				$this->apply_tab_pagination( $tab );
			}
		}

		return $views;
	}

	protected function compose_tab_link( Tab_Data $tab_data, bool $is_active ): string {
		$attributes = $is_active ?
			array( 'class' => 'current' ) :
			array();
		$tab_name   = $tab_data->get_name();

		$attributes['href'] = $this->get_tab_url( $tab_name );

		$count_label = $tab_data->get_label_in_brackets();
		$has_count   = strlen( $count_label ) > 0;
		$count_nodes = $has_count ?
			self::compose_count_nodes( $count_label ) :
			array();
		$label       = $tab_data->get_label();

		$tab_link = tag( 'a' )
			->attributes( $attributes )
			->content(
				$label,
				...$count_nodes
			);

		return $this->html_renderer->render_html( $tab_link );
	}

	// modifies table pagination args to match JSON data.
	protected function apply_tab_pagination( Tab_Data $tab_data ): void {
		global $wp_list_table, $wp_query;

		$total_count = $tab_data->get_total_items_count();
		$per_page    = $tab_data->get_pagination_per_page();
		$pages_count = ceil( $total_count / $per_page );
		$pagination  = array(
			'total_items' => $total_count,
			'total_pages' => $pages_count,
			'per_page'    => $per_page,
		);

		$wp_list_table->set_pagination_args( $pagination );

		$items = $tab_data->get_items();

		// At least one post is needed to render bulk drop-down.
		$wp_query->post_count = count( $items ) > 0 ?
			1 :
			0;
	}

	protected function print_custom_table( Tab_Data $tab_data ): void {
		$rows  = $this->create_table_rows( $tab_data );
		$nodes = self::compose_custom_table( $rows );

		$this->html_renderer->print_html( ...$nodes );
	}

	/**
	 * @return Html_Tag[]
	 */
	protected function create_table_rows( Tab_Data $tab_data ): array {
		global $wp_list_table;

		$custom_table_items = $tab_data->get_items();

		// Get table columns.
		$columns = $wp_list_table->get_columns();
		$hidden  = get_hidden_columns( $wp_list_table->screen );

		$rows = array();

		foreach ( $custom_table_items as $cpt_data ) {
			$rows[] = $this->create_table_row(
				$tab_data,
				$cpt_data,
				$columns,
				$hidden
			);
		}

		return $rows;
	}

	/**
	 * @param array<string,string> $columns
	 * @param string[] $hidden_columns
	 */
	protected function create_table_row(
		Tab_Data $tab_data,
		Cpt_Settings $cpt_settings,
		array $columns,
		array $hidden_columns
	): Html_Tag {
		$cells = array();

		foreach ( $columns as $column_name => $column_label ) {
			$cells[] = $this->table_cell(
				$tab_data,
				$cpt_settings,
				$column_name,
				$column_label,
				$hidden_columns
			);
		}

		return tag( 'tr' )
			->content( ...$cells );
	}

	/**
	 * @param string[] $hidden_columns
	 */
	protected function table_cell(
		Tab_Data $tab_data,
		Cpt_Settings $cpt_settings,
		string $column_name,
		string $column_label,
		array $hidden_columns
	): Html_Tag {
		$classes = self::get_cell_classes(
			$column_name,
			$column_label,
			$hidden_columns
		);
		$content = $this->get_cell_content(
			$tab_data,
			$cpt_settings,
			$column_name
		);

		$is_checkbox = 'cb' === $column_name;
		$tag_name    = $is_checkbox ?
			'th' :
			'td';
		$colname     = $is_checkbox ?
			'' :
			$column_label;

		$attributes = array(
			'class'        => $classes,
			'data-colname' => $colname,
		);

		return tag( $tag_name )
			->attributes( $attributes )
			->content( ...$content );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function get_cell_content( Tab_Data $tab_data, Cpt_Settings $cpt_settings, string $column_name ): array {
		$content_resolvers = array(
			'cb'    => function () use ( $cpt_settings ) {
				$unique_id = $cpt_settings->get_unique_id();

				return self::checkbox_cell_content( $unique_id, $cpt_settings->title );
			},
			'title' => fn() => $tab_data->row_title_nodes( $cpt_settings ),
		);
		$resolve_content   = $content_resolvers[ $column_name ] ?? fn() => $this->get_column_nodes( $column_name, $cpt_settings );

		return $resolve_content();
	}

	/**
	 * @param Html_Node[] $nodes
	 *
	 * @return Html_Node[]
	 */
	protected static function compose_copyable_column( array $nodes ): array {
		$attributes = array(
			'class' => self::NOTICE_ANCHOR_CLASS,
			'title' => __( 'Click to copy', 'acf-views' ),
		);

		$wrapper = tag( 'p' )
			->attributes( $attributes )
			->content( ...$nodes );

		return array( $wrapper );
	}

	/**
	 * @param string[] $hidden_columns
	 *
	 * @return string[]
	 */
	protected static function get_cell_classes( string $column_name, string $column_label, array $hidden_columns ): array {
		$known_classes = array(
			'cb'    => 'check-column',
			'title' => sprintf( '%s column-%1$s column-primary', $column_name ),
		);
		$classes       = array( $known_classes[ $column_name ] ?? sprintf( '%s column-%1$s', $column_label ) );

		if ( in_array( $column_name, $hidden_columns, true ) ) {
			$classes[] = 'hidden';
		}

		return $classes;
	}

	/**
	 * @param Html_Tag[] $rows
	 *
	 * @return Html_Node[]
	 */
	protected static function compose_custom_table( array $rows ): array {
		// hide the origin items until the custom items are pasted via JS.
		$hide_css  = raw_html( '#the-list{opacity: 0; transition: opacity ease .1s;}' );
		$paste_js  = raw_html( 'jQuery(document).ready(function(){jQuery("#the-list").html(jQuery("#acf-views-the-list").children()).css("opacity","1");});' );

		$hide_style   = tag( 'style' )
			->content( $hide_css );
		$table_body   = tag( 'tbody' )
			->attributes( array( 'id' => 'acf-views-the-list' ) )
			->content( ...$rows );
		$table        = tag( 'table' )
			->content( $table_body );
		$rows_table   = tag( 'div' )
			->attributes( array( 'style' => array( 'display' => 'none' ) ) )
			->content( $table );
		$paste_script = tag( 'script' )
			->attributes( array( 'type' => 'text/javascript' ) )
			->content( $paste_js );

		return array(
			$hide_style,
			$rows_table,
			$paste_script,
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function compose_count_nodes( string $count_label ): array {
		$count_text = sprintf( '(%s)', $count_label );
		$count      = tag( 'span' )
			->attributes( array( 'class' => 'count' ) )
			->content( $count_text );

		return array(
			' ',
			$count,
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function checkbox_cell_content( string $unique_id, string $title ): array {
		$checkbox_id = sprintf( 'cb-select-%s', $unique_id );
		// translators: %s: item title.
		$select_label = __( 'Select %s', 'acf-views' );
		$select_text  = sprintf( $select_label, $title );

		$label_attributes = array(
			'for'   => $checkbox_id,
			'class' => 'screen-reader-text',
		);
		$label            = tag( 'label' )
			->attributes( $label_attributes )
			->content( $select_text );

		$checkbox_attributes = array(
			'id'    => $checkbox_id,
			'type'  => 'checkbox',
			'value' => $unique_id,
			'name'  => 'post[]',
		);
		$checkbox            = tag( 'input' )
			->attributes( $checkbox_attributes );

		return array(
			$label,
			$checkbox,
		);
	}

	protected static function get_list_table_per_page(): int {
		global $wp_list_table;

		$default = 10;

		if ( $wp_list_table instanceof WP_List_Table ) {
			$per_page = $wp_list_table->get_pagination_arg( 'per_page' );

			return 0 === $per_page ?
				$default :
				$per_page;
		}

		return $default;
	}

	/**
	 * @param 'modified'|'date' $date_type
	 *
	 * @return Html_Node[]
	 */
	protected static function get_date_column( Cpt_Settings $cpt_settings, string $date_type ): array {
		$timestamp = self::get_post_timestamp( $cpt_settings, $date_type );

		if ( is_int( $timestamp ) ) {
			return self::compose_date_column( $timestamp );
		}

		return array();
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function compose_date_column( int $timestamp ): array {
		$formatted_date = wp_date( 'Y-m-d', $timestamp );
		$date           = string( $formatted_date );
		$time_ago_text  = self::time_ago( $timestamp );

		$time_ago_attrs = array(
			'title' => $date,
			'style' => array(
				'text-decoration' => 'underline dotted',
			),
		);

		$time_ago = tag( 'span' )
			->attributes( $time_ago_attrs )
			->content( $time_ago_text );

		return array( $time_ago );
	}

	/**
	 * @param 'modified'|'date' $date_type
	 */
	protected static function get_post_timestamp( Cpt_Settings $cpt_settings, string $date_type ): ?int {
		$post_id = $cpt_settings->get_post_id();

		$post = 0 !== $post_id ?
			get_post( $post_id ) :
			null;

		$timestamp = $post instanceof WP_Post ?
			get_post_timestamp( $post, $date_type ) :
			false;

		return is_int( $timestamp ) ?
			$timestamp :
			null;
	}

	protected static function time_ago( int $timestamp ): string {
		$date  = wp_date( 'Y-m-d', $timestamp );
		$today = wp_date( 'Y-m-d' );

		if ( $date === $today ) {
			return __( 'today', 'acf-views' );
		}

		$time_diff = human_time_diff( $timestamp );

		// translators: %s - time difference, e.g. '2 weeks'.
		$template = __( '%s ago', 'acf-views' );

		return sprintf( $template, $time_diff );
	}
}
