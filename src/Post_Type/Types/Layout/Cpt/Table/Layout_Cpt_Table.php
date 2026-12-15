<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Table;

defined( 'ABSPATH' ) || exit;

use Closure;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Relations\Relation_Html_Printer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Query;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\any;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class Layout_Cpt_Table extends Cpt_Table {
	const COLUMN_TYPE          = self::COLUMN_PREFIX . 'type';
	const COLUMN_DESCRIPTION   = self::COLUMN_PREFIX . 'description';
	const COLUMN_SHORTCODE     = self::COLUMN_PREFIX . 'shortcode';
	const COLUMN_LAST_MODIFIED = self::COLUMN_PREFIX . 'lastModified';
	const COLUMN_RELATIONS     = self::COLUMN_PREFIX . 'relations';
	const RELATIONS_BR_COUNT   = 1;

	private Postbox_Printer $postbox;
	private Relation_Html_Printer $relation_printer;

	public function __construct(
		Layout_Settings_Storage $cpt_settings_storage,
		Layout_Cpt $public_cpt,
		Postbox_Printer $postbox,
		Relation_Html_Printer $relation_printer,
		Html_Renderer $html_renderer,
		Asset_Resolver $asset_resolver
	) {
		parent::__construct( $cpt_settings_storage, $public_cpt, $html_renderer, $asset_resolver );

		$this->postbox          = $postbox;
		$this->relation_printer = $relation_printer;
	}

	/**
	 * @param array<string, string> $columns
	 *
	 * @return array<string, string>
	 */
	public static function get_sortable_columns( array $columns ): array {
		$sortable_columns = array(
			self::COLUMN_LAST_MODIFIED => self::COLUMN_LAST_MODIFIED,
		);

		return array_merge( $columns, $sortable_columns );
	}

	public static function add_sortable_columns_to_request( WP_Query $wp_query ): void {
		if ( is_admin() ) {
			self::apply_order_by( $wp_query );
		}
	}

	/**
	 * @param array<string,string> $columns
	 *
	 * @return array<string,string>
	 */
	public function get_columns( array $columns ): array {
		unset( $columns['date'] );

		$own_columns = array(
			self::COLUMN_DESCRIPTION   => __( 'Description', 'acf-views' ),
			self::COLUMN_RELATIONS     => __( 'Relations', 'acf-views' ),
			self::COLUMN_SHORTCODE     => __( 'Embed the Layout', 'acf-views' ),
			self::COLUMN_LAST_MODIFIED => __( 'Modified', 'acf-views' ),
		);
		$type_column = array( self::COLUMN_TYPE => __( 'Type', 'acf-views' ) );

		$title_end_position = self::get_title_end_position( $columns );
		$before_columns     = array_slice( $columns, 0, $title_end_position, true );
		$after_columns      = array_slice( $columns, $title_end_position, null, true );

		return array_merge(
			$before_columns,
			$type_column,
			$after_columns,
			$own_columns
		);
	}

	public function set_route_hooks( Route_Detector $route_detector ): void {
		parent::set_route_hooks( $route_detector );

		self::add_action( 'pre_get_posts', array( $this, 'add_sortable_columns_to_request' ) );

		self::add_filter(
			sprintf( 'manage_edit-%s_sortable_columns', $this->get_cpt_name() ),
			array( $this, 'get_sortable_columns' )
		);
	}

	public function get_copyable_columns(): array {
		return array( self::COLUMN_SHORTCODE );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function column_nodes( string $short_column_name, Cpt_Settings $cpt_settings ): array {
		if ( $cpt_settings instanceof Layout_Settings ) {
			return $this->layout_column_nodes( $short_column_name, $cpt_settings );
		}

		return array();
	}

	/**
	 * @return Html_Node[]
	 */
	protected function layout_column_nodes( string $short_column_name, Layout_Settings $layout_settings ): array {
		$column_resolvers = $this->get_column_resolvers( $layout_settings );
		$column_resolver  = any( $column_resolvers, $short_column_name );

		if ( is_callable( $column_resolver ) ) {
			return $column_resolver();
		}

		return array();
	}

	/**
	 * @return array<string, Closure(): Html_Node[]>
	 */
	protected function get_column_resolvers( Layout_Settings $view_data ): array {
		return array(
			self::COLUMN_TYPE          => fn() => array( self::type_label( $view_data ) ),
			self::COLUMN_DESCRIPTION   => fn() => array( $view_data->description ),
			self::COLUMN_SHORTCODE     => fn() => $this->shortcode_nodes( $view_data ),
			self::COLUMN_RELATIONS     => fn() => $this->relation_nodes( $view_data ),
			self::COLUMN_LAST_MODIFIED => fn() => self::get_date_column( $view_data, 'modified' ),
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected function shortcode_nodes( Layout_Settings $layout_settings ): array {
		$unique_id        = $layout_settings->get_unique_id( true );
		$is_internal_only = $layout_settings->is_for_internal_usage_only();

		return $this->postbox->postbox_shortcode_nodes(
			$unique_id,
			true,
			$this->public_plugin_cpt,
			$layout_settings->title,
			false,
			$is_internal_only
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected function relation_nodes( Layout_Settings $layout_settings ): array {
		return $this->relation_printer->compose_relation_nodes( $layout_settings, self::RELATIONS_BR_COUNT );
	}

	protected function get_unique_id_prefix(): string {
		return Layout_Settings::UNIQUE_ID_PREFIX;
	}

	protected static function apply_order_by( WP_Query $wp_query ): void {
		$order_by = $wp_query->get( 'orderby' );

		switch ( $order_by ) {
			case self::COLUMN_LAST_MODIFIED:
				$wp_query->set( 'orderby', 'post_modified' );
				break;
		}
	}

	/**
	 * @param array<string,string> $columns
	 */
	protected static function get_title_end_position( array $columns ): int {
		$column_names   = array_keys( $columns );
		$title_position = array_search( 'title', $column_names, true );

		return is_int( $title_position ) ?
			$title_position + 1 :
			count( $columns );
	}

	protected static function type_label( Layout_Settings $layout_settings ): string {
		$typeless_types = array( Layout_Settings::ITEM_TYPE_CUSTOM, Layout_Settings::ITEM_TYPE_OPTIONS );
		$is_typeless    = in_array( $layout_settings->item_type, $typeless_types, true );
		$parts          = $is_typeless ?
			array( $layout_settings->item_type ) :
			array( $layout_settings->item_format, $layout_settings->item_type );
		$capitalized    = array_map( 'ucfirst', $parts );

		return implode( ' ', $capitalized );
	}
}
