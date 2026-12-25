<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Layout_Template_Generator;
use WP_Post;

final class Layout_Value_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Layout_Settings_Storage $layout_settings_storage;
	protected Layout_Template_Generator $template_generator;

	public function __construct(
		Layout_Settings_Storage $layout_settings_storage,
		Layout_Template_Generator $template_generator
	) {
		$this->layout_settings_storage = $layout_settings_storage;
		$this->template_generator      = $template_generator;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'textareaItemsToRefresh' => self::compose_editor_fields(),
		);
	}

	public function get_state_context( WP_Post $post ): array {
		$layout_settings = $this->layout_settings_storage->get( $post->post_name );

		return array(
			'textareaItems' => $this->get_editor_field_values( $layout_settings ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_editor_field_values( Layout_Settings $layout_settings ): array {
		$markup = $this->template_generator->generate_default_template( $layout_settings );

		return array(
			// id => value.
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_MARKUP )   => $markup,
			// custom markup value is the same as on the client.
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CUSTOM_MARKUP )   => null,
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CSS_CODE ) => $layout_settings->get_css_code( Layout_Settings::CODE_MODE_EDIT ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_JS_CODE )  => $layout_settings->get_js_code(),
		);
	}

	/**
	 * @return string[]
	 */
	protected static function compose_editor_fields(): array {
		return array(
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_MARKUP ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CUSTOM_MARKUP ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CSS_CODE ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_JS_CODE ),
		);
	}
}
