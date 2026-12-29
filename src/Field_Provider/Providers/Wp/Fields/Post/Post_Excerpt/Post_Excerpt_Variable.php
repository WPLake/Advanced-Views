<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Excerpt;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Text_Value_Resolver;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Excerpt_Variable implements Field_Variable_Provider {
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

		// it's important to check if the post type supports the excerpt (overall)
		// do not use has_excerpt(), because it checks only the 'excerpt' post field,
		// while user may want to see the wp generated excerpt (first sentences).
		$is_excerpt_supported = is_object( $post ) && post_type_supports( $post->post_type, 'excerpt' );

		if ( $is_excerpt_supported ) {
			$args[ Markup_Field::VALUE ] = self::get_excerpt_value( $post, $args[ Markup_Field::VALUE ] );
		}

		return $args;
	}

	// custom modification to avoid issues: no content tags filtering and no 'the_content' for the generated excerpt.
	protected static function get_excerpt( string $text, WP_Post $wp_post ): string {
		$raw_excerpt  = $text;
		$trimmed_text = trim( $text );
		$is_missing   = 0 === strlen( $trimmed_text );

		// some themes, like Avada, allow page builders in the Woo short description (which is the excerpt),
		// so shortcodes must be removed from a manual excerpt too.
		$text = $is_missing ?
			self::get_generated_excerpt( $wp_post ) :
			strip_shortcodes( $text );

		/** This filter is documented in wp-includes/formatting.php */
		return apply_filters(
			'wp_trim_excerpt',
			$text,
			$raw_excerpt
		);
	}

	protected static function get_generated_excerpt( WP_Post $wp_post ): string {
		$wp_post = get_post( $wp_post );
		$text    = get_the_content(
			'',
			false,
			$wp_post
		);

		$text = strip_shortcodes( $text );
		$text = excerpt_remove_blocks( $text );
		$text = function_exists( 'excerpt_remove_footnotes' ) ?
			excerpt_remove_footnotes( $text ) :
			$text;

		// 'the_content' is skipped on purpose, as it causes issues within the content of another post.
		$text = str_replace(
			']]>',
			']]&gt;',
			$text
		);

		/** This filter is documented in wp-includes/formatting.php */
		$excerpt_length = apply_filters( 'excerpt_length', 55 );
		/** This filter is documented in wp-includes/formatting.php */
		$excerpt_more = apply_filters( 'excerpt_more', ' [&hellip;]' );

		return wp_trim_words(
			$text,
			$excerpt_length,
			$excerpt_more
		);
	}

	/**
	 * @param mixed $default_value
	 *
	 * @return mixed
	 */
	protected static function get_excerpt_value( WP_Post $post, $default_value ) {
		// custom modification to avoid issues (see body for the details).
		$excerpt = self::get_excerpt( $post->post_excerpt, $post );
		
		return self::resolve_decoded_value( $excerpt, $default_value );
	}
}
