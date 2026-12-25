<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Repeater_Field_Settings;
use Org\Wplake\Advanced_Views\Assets\ACE_Mods;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Dashboard\Html\Postbox_Printer;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Interactive_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Layout_Template_Generator;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Layout_Preview_Page;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\LLM\Layout_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Layout_Shortcode_Builder;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use WP_Post;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Layout_Interactive_Fields extends Cpt_Interactive_Fields {
	const REST_REFRESH_ROUTE = '/view-refresh';
	const TEMPLATE_CONTEXT   = 'template';
	const CHAT_GPT_URL       = 'https://chatgpt.com/';

	protected Layout_Settings_Storage $layout_settings_storage;
	protected Layout_Factory $layout_factory;
	protected Layout_Template_Generator $template_generator;
	protected Layout_Meta_Boxes $layout_meta_boxes;
	protected Layout_Git_Box $layout_git_box;
	protected Html_Renderer $html_renderer;
	protected Layout_Context_Provider $context_provider;

	public function __construct(
		Layout_Cpt $public_cpt,
		Postbox_Printer $postbox,
		Layout_Settings_Storage $layout_settings_storage,
		Layout_Factory $layout_factory,
		Template_Integration_Storage $template_integration_storage,
		Field_Provider_Cluster $provider_cluster,
		Settings_Storage $settings,
		Layout_Template_Generator $template_generator,
		Layout_Meta_Boxes $layout_meta_boxes,
		Layout_Git_Box $layout_git_box,
		Html_Renderer $html_renderer,
		Layout_Context_Provider $context_provider
	) {
		parent::__construct(
			$public_cpt,
			$postbox,
			$layout_factory,
			$template_integration_storage,
			$provider_cluster,
			$settings,
			$layout_settings_storage
		);

		$this->layout_settings_storage = $layout_settings_storage;
		$this->layout_factory          = $layout_factory;
		$this->template_generator      = $template_generator;
		$this->layout_meta_boxes       = $layout_meta_boxes;
		$this->layout_git_box          = $layout_git_box;
		$this->html_renderer           = $html_renderer;
		$this->context_provider        = $context_provider;
	}

	protected function get_interactive_response( WP_Post $post ): array {
		$layout_unique_id = $post->post_name;
		$layout_settings = $this->layout_settings_storage->get( $layout_unique_id );

		$parent_response        = parent::get_interactive_response( $post );
		$textarea_items         = $this->get_editor_field_values( $layout_settings );
		$elements               = $this->get_postbox_elements_response( $post, $layout_settings );
		$autocomplete_variables = $this->layout_factory->get_autocomplete_variables( $layout_unique_id );

		$layout_response = array(
			'textareaItems'         => $textarea_items,
			'elements'              => $elements,
			'lazyFields'            => $this->get_lazy_fields( $post ),
			'autocompleteVariables' => $autocomplete_variables,
		);

		return array_merge( $parent_response, $layout_response );
	}

	protected function get_lazy_fields( WP_Post $post ): array {
		$layout_settings = $this->layout_settings_storage->get( $post->post_name );

		if ( $layout_settings->isLoaded() ) {
			return array(
				'#av-layout-preview' => $this->compose_preview_iframe( $layout_settings ),
			);
		}

		return array();
	}

	protected function get_field_hints(): array {
		// the first of the joined template fields, as only its label stays visible.
		$field_name = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP );

		$selector = self::resolve_selector( $field_name );
		$hint     = $this->compose_context_hint( self::TEMPLATE_CONTEXT );
		$html     = $this->html_renderer->render_html( $hint );

		return array(
			$selector => $html,
		);
	}

	protected function get_contexts( WP_Post $post ): array {
		$layout_settings = $this->layout_settings_storage->get( $post->post_name );

		if ( $layout_settings->isLoaded() ) {
			return array(
				self::TEMPLATE_CONTEXT => $this->context_provider->get_ui_template_context( $layout_settings ),
			);
		}

		return array();
	}

	protected function compose_context_hint( string $context_key ): Html_Tag {
		$copy_link = self::compose_copy_link( $context_key );
		$chat_link = self::compose_chat_link();

		// translators: %1$s is the "context prompt" link, %2$s is the "ChatGPT" link.
		$sentence = __( 'Copy the %1$s and ask %2$s to make the change for you.', 'acf-views' );
		$tags     = array(
			'%1$s' => $copy_link,
			'%2$s' => $chat_link,
		);

		return self::compose_sentence( $sentence, $tags );
	}

	protected function get_editor_fields(): array {
		return array(
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_MARKUP ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CUSTOM_MARKUP ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CSS_CODE ),
			Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_JS_CODE ),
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
	 * @return array<string,mixed>
	 */
	protected function get_postbox_elements_response( WP_Post $post, Layout_Settings $layout_settings ): array {
		$unique_id         = $layout_settings->get_unique_id( true );
		$title             = $layout_settings->title;
		$is_internal_usage = $layout_settings->is_for_internal_usage_only();

		$shortcode_arguments = Layout_Shortcode_Builder::build_arguments( $layout_settings );

		$shortcodes         = $this->compose_shortcode_box( $layout_settings );
		$relations_meta_box = $this->compose_relations_box( $layout_settings );
		$git_elements       = $this->layout_git_box->get_box_element_response( $post );

		return array_merge(
			array(
				'#acf-views_shortcode .inside' => $shortcodes,
				'#acf-views_relations .inside' => $relations_meta_box,
			),
			$git_elements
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

	protected function get_editors_js_data(): array {
		return array(
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_PHP_VARIABLES ),
				'tabIdSelector' => Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TEMPLATE_TAB ),
				'isReadOnly'    => false,
				// null ensures engine is resolved automatically.
				'mode'          => null,
				'linkTitle'     => __( 'PHP Controller', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CUSTOM_MARKUP ),
				'tabIdSelector' => Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TEMPLATE_TAB ),
				'isReadOnly'    => false,
				// this field mode depends on the instance settings.
				'mode'          => null,
				'linkTitle'     => __( 'Custom Template', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_MARKUP ),
				'tabIdSelector' => Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TEMPLATE_TAB ),
				'isReadOnly'    => true,
				// this field mode depends on the instance settings.
				'mode'          => null,
				'linkTitle'     => __( 'Default Template', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CSS_CODE ),
				'tabIdSelector' => Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_FRONTEND_TAB ),
				'isReadOnly'    => false,
				'mode'          => ACE_Mods::CSS,
				'linkTitle'     => __( 'CSS Snippet', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_JS_CODE ),
				'tabIdSelector' => Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_FRONTEND_TAB ),
				'isReadOnly'    => false,
				'mode'          => ACE_Mods::JAVASCRIPT,
				'linkTitle'     => __( 'JavaScript Snippet', 'acf-views' ),
			),
		);
	}

	protected function get_joined_editors(): array {
		return array(
			array(
				Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP ),
				Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_MARKUP ),
			),
		);
	}

	protected function get_editor_tab_labels(): array {
		return array(
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_MARKUP )        => __( 'Default Template', 'acf-views' ),
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP ) => __( 'Custom Template', 'acf-views' ),
		);
	}

	protected function get_select_fields(): array {
		return array(
			array(
				'mainSelectId'      => Item_Settings::getAcfFieldName( Item_Settings::FIELD_GROUP ),
				'subSelectId'       => Field_Settings::getAcfFieldName( Field_Settings::FIELD_KEY ),
				'identifierInputId' => Field_Settings::getAcfFieldName( Field_Settings::FIELD_ID ),
			),
			array(
				'mainSelectId'      => Field_Settings::getAcfFieldName( Field_Settings::FIELD_KEY ),
				'subSelectId'       => Repeater_Field_Settings::getAcfFieldName( Repeater_Field_Settings::FIELD_KEY ),
				'identifierInputId' => Repeater_Field_Settings::getAcfFieldName( Repeater_Field_Settings::FIELD_ID ),
				'isFieldsOnly'      => true,
			),
		);
	}

	protected function compose_preview_iframe( Layout_Settings $layout_settings ): string {
		$url   = self::resolve_preview_url( $layout_settings );
		$title = __( 'Layout preview', 'acf-views' );

		$iframe = tag( 'iframe' )
			->attributes(
				array(
					'class' => 'av-layout-preview__frame',
					'src'   => $url,
					'title' => $title,
				)
			);

		return $this->html_renderer->render_html( $iframe );
	}

	protected static function resolve_preview_url( Layout_Settings $layout_settings ): string {
		$unique_id     = $layout_settings->get_unique_id( true );
		$arguments     = Layout_Shortcode_Builder::build_arguments( $layout_settings );
		$url_arguments = array_merge(
			array(
				'name' => $layout_settings->title,
				'id'   => $unique_id,
			),
			$arguments
		);

		return Layout_Preview_Page::build_preview_url( $url_arguments );
	}

	protected static function compose_copy_link( string $context_key ): Html_Tag {
		$copied_label = __( 'Copied', 'acf-views' );
		$attributes   = array(
			'href'              => '#',
			'data-context-link' => $context_key,
			'data-copied-label' => $copied_label,
		);
		$text         = __( 'context prompt', 'acf-views' );

		return tag( 'a' )
			->attributes( $attributes )
			->content( $text );
	}

	protected static function compose_chat_link(): Html_Tag {
		return tag( 'a' )
			->attributes(
				array(
					'href'   => self::CHAT_GPT_URL,
					'target' => '_blank',
					'rel'    => 'noopener noreferrer',
				)
			)
			->content( 'ChatGPT' );
	}

	/**
	 * @param array<string,Html_Tag> $tags placeholder => tag
	 */
	protected static function compose_sentence( string $sentence, array $tags ): Html_Tag {
		$parts = (array) preg_split(
			'/(%\d\$s)/',
			$sentence,
			-1,
			PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
		);
		$nodes = array_map(
			fn( $part ) => $tags[ (string) $part ] ?? (string) $part,
			$parts
		);

		return tag( 'span' )
			->content( ...$nodes );
	}
}
