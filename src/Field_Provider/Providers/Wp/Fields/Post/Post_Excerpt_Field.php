<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Custom_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Post_Excerpt_Field implements Markup_Field {
	use Markup_Field_Base;
	use Custom_Field;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		return array(
			$token_factory
				->variable( $field_id )
				->add_item_path( self::VALUE ),
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			self::VALUE => $field_value->get_context()->get_field_settings()->default_value,
		);

		$value = $field_value->get_value();
		$post  = self::get_post( $value );

		// it's important to check if the post type supports the excerpt (overall)
		// do not use has_excerpt(), because it checks only the 'excerpt' post field,
		// while user may want to see the wp generated excerpt (first sentences).
		$is_excerpt_supported = is_object( $post ) && post_type_supports( $post->post_type, 'excerpt' );

		if ( $is_excerpt_supported ) {
			// custom modification to avoid issues (see body for the details).
			$excerpt = $this->get_excerpt( $post->post_excerpt, $post );
			// to avoid double escaping.
			$excerpt   = html_entity_decode( $excerpt, ENT_QUOTES );
			$is_filled = strlen( $excerpt ) > 0;

			$args[ self::VALUE ] = $is_filled ?
				$excerpt :
				$args[ self::VALUE ];
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			self::VALUE => 'excerpt',
		);
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return true;
	}

	// custom modification to avoid issues (see body for the details).
	protected function get_excerpt( string $text, WP_Post $wp_post ): string {
		$raw_excerpt = $text;

		if ( '' === trim( $text ) ) {
			$wp_post = get_post( $wp_post );
			$text    = get_the_content( '', false, $wp_post );

			$text = strip_shortcodes( $text );
			$text = excerpt_remove_blocks( $text );
			$text = function_exists( 'excerpt_remove_footnotes' ) ?
				excerpt_remove_footnotes( $text ) :
			$text;

			/*
			 * Temporarily unhook wp_filter_content_tags() since any tags
			 * within the excerpt are stripped out. Modifying the tags here
			 * is wasteful and can lead to bugs in the image counting logic.
			 */
			// _removed

			// DO NOT APPLY THIS, otherwise it causes issues (IDK why, maybe because 'the_content' is called within the content of another post).
			/** This filter is documented in wp-includes/post-template.php */
			// _removed

			$text = str_replace( ']]>', ']]&gt;', $text );

			/**
			 * Only restore the filter callback if it was removed above. The logic
			 * to unhook and restore only applies on the default priority of 10,
			 * which is generally used for the filter callback in WordPress core.
			 */
			// _removed

			/**
			 * Filters the maximum number of words in a post excerpt.
			 *
			 * @param int $number The maximum number of words. Default 55.
			 *
			 * @since 2.7.0
			 */
			$excerpt_length = apply_filters( 'excerpt_length', 55 );

			/**
			 * Filters the string in the "more" link displayed after a trimmed excerpt.
			 *
			 * @param string $more_string The string shown within the more link.
			 *
			 * @since 2.9.0
			 */
			$excerpt_more = apply_filters( 'excerpt_more', ' [&hellip;]' );
			$text         = wp_trim_words( $text, $excerpt_length, $excerpt_more );
		} else {
			// custom addition. Some themes, like Avada allow to use their page builders in
			// the Woo Product Short Description field, which is a post excerpt,
			// and without removals it causes issues.
			$text = strip_shortcodes( $text );
		}

		/**
		 * Filters the trimmed excerpt string.
		 *
		 * @param string $text The trimmed text.
		 * @param string $raw_excerpt The text prior to trimming.
		 *
		 * @since 2.8.0
		 */
		return apply_filters( 'wp_trim_excerpt', $text, $raw_excerpt );
	}
}
