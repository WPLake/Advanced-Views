<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Content;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Text_Value_Resolver;
use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Content_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;
	use Text_Value_Resolver;

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE => '',
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = static::get_default_variables( $field_value->get_context() );

		$args[ Markup_Field::VALUE ] = $field_settings->default_value;

		$value = $field_value->get_value();
		$post  = self::get_post( $value );

		if ( is_object( $post ) ) {
			$args[ Markup_Field::VALUE ] = self::get_content_value( $post, $args[ Markup_Field::VALUE ] );
		}

		return $args;
	}

	/**
	 * @param mixed $default_value
	 *
	 * @return mixed
	 */
	protected static function get_content_value( WP_Post $post, $default_value ) {
		// to avoid double escaping.
		$content = html_entity_decode( $post->post_content, ENT_QUOTES );
		// renders shortcodes and ACF Gutenberg blocks.
		$content = apply_filters( 'the_content', $content );

		return self::resolve_text_value( $content, $default_value );
	}
}
