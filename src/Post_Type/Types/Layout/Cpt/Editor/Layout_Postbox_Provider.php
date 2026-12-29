<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Element_Selector;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Meta_Box\Layout_Meta_Boxes;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use WP_Post;

final class Layout_Postbox_Provider implements State_Context_Provider {
	protected Layout_Cpt $public_cpt;
	protected Postbox_Printer $postbox;
	protected Layout_Settings_Storage $layout_settings_storage;
	protected Layout_Meta_Boxes $layout_meta_boxes;

	public function __construct(
		Layout_Cpt $public_cpt,
		Postbox_Printer $postbox,
		Layout_Settings_Storage $layout_settings_storage,
		Layout_Meta_Boxes $layout_meta_boxes
	) {
		$this->public_cpt              = $public_cpt;
		$this->postbox                 = $postbox;
		$this->layout_settings_storage = $layout_settings_storage;
		$this->layout_meta_boxes       = $layout_meta_boxes;
	}

	public function get_state_context( WP_Post $post ): array {
		$layout_settings = $this->layout_settings_storage->get( $post->post_name );

		return array(
			'elements' => $this->get_postbox_elements_response( $layout_settings ),
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected function get_postbox_elements_response( Layout_Settings $layout_settings ): array {
		$shortcodes         = $this->compose_shortcode_box( $layout_settings );
		$relations_meta_box = $this->compose_relations_box( $layout_settings );

		$shortcode_selector = Element_Selector::resolve_box_selector( 'acf-views_shortcode' );
		$relations_selector = Element_Selector::resolve_box_selector( 'acf-views_relations' );

		return array(
			$shortcode_selector => $shortcodes,
			$relations_selector => $relations_meta_box,
		);
	}

	protected function compose_shortcode_box( Layout_Settings $layout_settings ): string {
		$unique_id           = $layout_settings->get_unique_id( true );
		$title               = $layout_settings->title;
		$is_internal_usage   = $layout_settings->is_for_internal_usage_only();
		$shortcode_arguments = Layout_Shortcode_Builder::build_arguments( $layout_settings );

		ob_start();
		$this->postbox->print_postbox_shortcode(
			$unique_id,
			false,
			$this->public_cpt,
			$title,
			false,
			$is_internal_usage,
			$shortcode_arguments
		);

		return (string) ob_get_clean();
	}

	protected function compose_relations_box( Layout_Settings $layout_settings ): string {
		ob_start();
		$this->layout_meta_boxes->print_relations_meta_box( $layout_settings );

		return (string) ob_get_clean();
	}
}
