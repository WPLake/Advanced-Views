<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Editor;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Selection_Meta_Boxes;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Selection_Cpt;
use WP_Post;

final class Selection_Postbox_Provider implements State_Context_Provider {
	protected Selection_Cpt $public_cpt;
	protected Postbox_Printer $postbox;
	protected Selection_Settings_Storage $selection_settings_storage;
	protected Selection_Meta_Boxes $selection_meta_boxes;

	public function __construct(
		Selection_Cpt $public_cpt,
		Postbox_Printer $postbox,
		Selection_Settings_Storage $selection_settings_storage,
		Selection_Meta_Boxes $selection_meta_boxes
	) {
		$this->public_cpt                 = $public_cpt;
		$this->postbox                    = $postbox;
		$this->selection_settings_storage = $selection_settings_storage;
		$this->selection_meta_boxes       = $selection_meta_boxes;
	}

	public function get_state_context( WP_Post $post ): array {
		$selection_settings = $this->selection_settings_storage->get( $post->post_name );

		return array(
			'elements' => $this->get_postbox_elements_response( $post, $selection_settings ),
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_postbox_elements_response( WP_Post $post, Post_Selection_Settings $selection_settings ): array {
		// the boxes exist only for templated Selections (see Selection_Meta_Boxes), otherwise the front reports them.
		return $selection_settings->has_template() ?
			$this->get_template_elements_response( $selection_settings ) :
			$this->get_query_only_elements_response( $post );
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_query_only_elements_response( WP_Post $post ): array {
		ob_start();
		$this->selection_meta_boxes->print_displaying_results_box( $post );
		$displaying_results = (string) ob_get_clean();

		$displaying_results_selector = Element_Selector::resolve_box_selector( 'acf-cards_displaying_results' );

		return array(
			$displaying_results_selector => $displaying_results,
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_template_elements_response( Post_Selection_Settings $selection_settings ): array {
		$shortcodes            = $this->compose_shortcode_box( $selection_settings );
		$related_view_meta_box = $this->compose_related_view_box( $selection_settings );

		$shortcode_selector     = Element_Selector::resolve_box_selector( 'acf-cards_shortcode_cpt' );
		$related_view_selector = Element_Selector::resolve_box_selector( 'acf-cards_related_view' );

		return array(
			$shortcode_selector     => $shortcodes,
			$related_view_selector => $related_view_meta_box,
		);
	}

	protected function compose_shortcode_box( Post_Selection_Settings $selection_settings ): string {
		$unique_id = $selection_settings->get_unique_id( true );

		ob_start();
		$this->postbox->print_postbox_shortcode(
			$unique_id,
			false,
			$this->public_cpt,
			$selection_settings->title,
			true
		);

		return (string) ob_get_clean();
	}

	protected function compose_related_view_box( Post_Selection_Settings $selection_settings ): string {
		ob_start();
		$this->selection_meta_boxes->print_related_acf_view_meta_box( $selection_settings );

		return (string) ob_get_clean();
	}
}
