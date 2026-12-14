<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Meta_Boxes;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Relations\Relation_Html_Printer;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use WP_Post;

class Layout_Meta_Boxes extends Cpt_Meta_Boxes {
	const META_BOX_BR_COUNT = 2;

	private Relation_Html_Printer $relation_printer;
	private Layout_Settings_Storage $layouts_settings_storage;
	private Layout_Cpt $layouts_cpt;

	public function __construct(
		Postbox_Printer $postbox,
		Plugin $plugin,
		Layout_Settings_Storage $layouts_settings_storage,
		Relation_Html_Printer $relation_printer,
		Layout_Cpt $public_cpt,
		Html_Renderer $html_renderer
	) {
		parent::__construct( $postbox, $plugin, $html_renderer );

		$this->layouts_settings_storage = $layouts_settings_storage;
		$this->relation_printer         = $relation_printer;
		$this->layouts_cpt              = $public_cpt;
	}

	public function print_relations_meta_box( Layout_Settings $layout_settings ): void {
		$nodes = $this->relation_printer->compose_relation_nodes( $layout_settings, self::META_BOX_BR_COUNT );

		$this->html_renderer->print_html( ...$nodes );
	}

	public function add_meta_boxes(): void {
		$cpt_name  = $this->get_cpt_name();
		$cpt_names = array( $cpt_name );

		add_meta_box(
			'acf-views_shortcode',
			__( 'Embed the Layout', 'acf-views' ),
			fn( $post ) => $this->print_embed_meta_box( $post ),
			$cpt_names,
			'side',
			'high'
		);

		add_meta_box(
			'acf-views_relations',
			__( 'Layout relations', 'acf-views' ),
			fn( WP_Post $wp_post ) => $this->print_relations_meta_box_for_post( $wp_post ),
			$cpt_names,
			'side',
			'core'
		);

		parent::add_meta_boxes();
	}

	protected function get_cpt_name(): string {
		return Hard_Layout_Cpt::cpt_name();
	}

	/**
	 * @param WP_Post|null $post
	 */
	protected function print_embed_meta_box( $post ): void {
		$is_published = $post instanceof WP_Post &&
			'publish' === $post->post_status;

		if ( $is_published ) {
			$this->print_shortcode_postbox( $post );

			return;
		}

		$message = $this->get_unpublished_message();

		echo esc_html( $message );
	}

	protected function get_unpublished_message(): string {
		$singular_name = $this->layouts_cpt
			->labels()
			->singular_name();
		// translators: %s - singular name of the CPT.
		$message_template = __( 'Your %s shortcode is available after publishing.', 'acf-views' );

		return sprintf( $message_template, $singular_name );
	}

	protected function print_shortcode_postbox( WP_Post $post ): void {
		$view_data            = $this->layouts_settings_storage->get( $post->post_name );
		$short_view_unique_id = $view_data->get_unique_id( true );
		$title                = get_the_title( $post );
		$is_internal_usage    = $view_data->is_for_internal_usage_only();
		$postbox              = $this->get_postbox();

		$postbox->print_postbox_shortcode(
			$short_view_unique_id,
			false,
			$this->layouts_cpt,
			$title,
			false,
			$is_internal_usage
		);
	}

	protected function print_relations_meta_box_for_post( WP_Post $wp_post ): void {
		$layout_settings = $this->layouts_settings_storage->get( $wp_post->post_name );

		$this->print_relations_meta_box( $layout_settings );
	}
}
