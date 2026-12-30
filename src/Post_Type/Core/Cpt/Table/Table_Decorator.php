<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table;

use Org\Wplake\Advanced_Views\Template\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor_Base;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use function Org\Wplake\Advanced_Views\Template\Html\raw_html;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

defined( 'ABSPATH' ) || exit;

/**
 * Adds everything around the native list table of a CPT: the script, the description and the search hint.
 * It's created by the Cpt_Table only when the CPT list page is open.
 *
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Table_Decorator extends Actor_Base {
	private Cpt_Table $cpt_table;
	private Html_Renderer $html_renderer;
	private Asset_Resolver $asset_resolver;

	public function __construct(
		Cpt_Table $cpt_table,
		Html_Renderer $html_renderer,
		Asset_Resolver $asset_resolver
	) {
		$this->cpt_table      = $cpt_table;
		$this->html_renderer  = $html_renderer;
		$this->asset_resolver = $asset_resolver;
	}

	public function decorate(): void {
		$views_filter = sprintf( 'views_edit-%s', $this->cpt_table->get_cpt_name() );

		self::add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_script' ) );
		// after the table's own handler (10), as it adds the tabs.
		self::add_filter( $views_filter, array( $this, 'print_description' ), 11 );
		self::add_filter( $views_filter, array( $this, 'print_search_hint' ), 11 );
	}

	/**
	 * @param string[] $views
	 *
	 * @return string[]
	 */
	public function print_description( array $views ): array {
		$description = $this->compose_description();

		if ( $description instanceof Html_Tag ) {
			$this->html_renderer->print_html( $description );
		}

		return $views;
	}

	/**
	 * @param string[] $views
	 *
	 * @return string[]
	 */
	public function print_search_hint( array $views ): array {
		$label = $this->get_search_hint_label();
		$rule  = sprintf( '#posts-filter .search-box::after{content:"%s";}', esc_html( $label ) );
		$css   = raw_html( $rule );

		$tags = tag( 'style' )
			->content( $css );

		$this->html_renderer->print_html( $tags );

		return $views;
	}

	public function enqueue_script(): void {
		$handle     = sprintf( '%s_table', $this->cpt_table->get_cpt_name() );
		$script_url = $this->asset_resolver->get_asset_url( 'js/admin/cpt-table.min.js' );
		$version    = $this->asset_resolver->get_version();
		$selector   = $this->get_copyable_selector();

		$script_data = array(
			'copyableSelector' => $selector,
			'copiedLabel'      => __( 'Copied!', 'acf-views' ),
		);

		wp_enqueue_script(
			$handle,
			$script_url,
			array(),
			$version,
			array( 'in_footer' => true )
		);
		wp_localize_script( $handle, 'avfCptTable', $script_data );
	}

	protected function compose_description(): ?Html_Tag {
		$description_nodes = $this->get_tab_description_nodes();
		$nodes_count       = count( $description_nodes );

		if ( $nodes_count > 0 ) {
			return tag( 'p' )
				->content( ...$description_nodes );
		}

		$post_type_description = $this->get_post_type_description();
		$is_description_filled = strlen( $post_type_description ) > 0;

		if ( $is_description_filled ) {
			// don't use esc_html as it contains links.
			$description = raw_html( $post_type_description );

			return tag( 'p' )
				->content( $description );
		}

		return null;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function get_tab_description_nodes(): array {
		$current_tab_data = $this->cpt_table->get_current_tab_data();

		return null !== $current_tab_data ?
			$current_tab_data->get_description_nodes() :
			array();
	}

	protected function get_post_type_description(): string {
		$wp_post_type = get_post_type_object( $this->cpt_table->get_cpt_name() );

		return null !== $wp_post_type ?
			$wp_post_type->description :
			'';
	}

	protected function get_search_hint_label(): string {
		$current_tab_data = $this->cpt_table->get_current_tab_data();

		// only primary search is available for custom items.
		return null !== $current_tab_data ?
			__( 'Search for name.', 'acf-views' ) :
			__( 'Search for name, description or id.', 'acf-views' );
	}

	protected function get_copyable_selector(): string {
		$columns   = $this->cpt_table->get_copyable_columns();
		$selectors = array_map(
			fn( string $column ) => sprintf( '.column-%s', $column ),
			$columns
		);

		return implode( ',', $selectors );
	}
}
