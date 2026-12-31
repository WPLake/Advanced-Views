<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\State_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Query_Preview_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Template\Selection_Markup;
use WP_Post;

final class Selection_Value_Provider implements Page_Context_Provider, State_Context_Provider {
	protected Selection_Settings_Storage $selection_settings_storage;
	protected Selection_Markup $selection_markup;
	protected Query_Preview_Composer $query_preview_composer;

	public function __construct(
		Selection_Settings_Storage $selection_settings_storage,
		Selection_Markup $selection_markup,
		Query_Preview_Composer $query_preview_composer
	) {
		$this->selection_settings_storage = $selection_settings_storage;
		$this->selection_markup           = $selection_markup;
		$this->query_preview_composer     = $query_preview_composer;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'textareaItemsToRefresh' => self::compose_editor_fields(),
		);
	}

	public function get_state_context( WP_Post $post ): array {
		$selection_settings = $this->selection_settings_storage->get( $post->post_name );

		return array(
			'textareaItems' => $this->get_editor_field_values( $selection_settings ),
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_editor_field_values( Post_Selection_Settings $selection_settings ): array {
		$markup = $this->compose_markup( $selection_settings );

		return array(
			// id => value.
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_MARKUP )   => $markup,
			// custom markup value is the same as on the client.
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_CUSTOM_MARKUP )   => null,
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_CSS_CODE ) =>
				$selection_settings->get_css_code( Post_Selection_Settings::CODE_MODE_EDIT ),
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_JS_CODE )  =>
				$selection_settings->get_js_code(),
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_QUERY_PREVIEW ) =>
				$this->query_preview_composer->compose_editor_preview( $selection_settings ),
		);
	}

	protected function compose_markup( Post_Selection_Settings $selection_settings ): string {
		ob_start();
		$this->selection_markup->print_full_markup( $selection_settings );

		return (string) ob_get_clean();
	}

	/**
	 * @return string[]
	 */
	protected static function compose_editor_fields(): array {
		return array(
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_MARKUP ),
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_CUSTOM_MARKUP ),
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_CSS_CODE ),
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_JS_CODE ),
			Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_QUERY_PREVIEW ),
		);
	}
}
