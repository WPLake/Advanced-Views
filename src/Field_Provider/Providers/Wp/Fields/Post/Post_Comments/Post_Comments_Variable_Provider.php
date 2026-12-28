<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Comment;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Post_Comments_Variable_Provider implements Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_context  = $field_value->get_context();
		$field_settings = $field_context->get_field_settings();

		$layout_id = $field_settings->get_short_unique_acf_view_id();

		$args = array(
			Markup_Field::VALUE     => array(),
			Markup_Field::VIEW_ID   => $layout_id,
			Markup_Field::LAYOUT_ID => $layout_id,
		);

		$value = $field_value->get_value();
		$post  = self::get_post( $value );

		if ( is_object( $post ) ) {
			// get all post comments.
			/**
			 * @var WP_Comment[] $comments
			 */
			$comments = get_comments(
				array(
					'post_id' => $post->ID,
					'status'  => 'approve',
				)
			);

			$comments = self::group_comments_by_parent( $comments );

			foreach ( $comments as $comment ) {
				$args[ Markup_Field::VALUE ][] = self::get_item_twig_args( $comment, $field_settings );
			}
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$field_context  = $field_value->get_context();
		$field_settings = $field_context->get_field_settings();

		$layout_id = $field_settings->get_short_unique_acf_view_id();
		$item_args = self::get_item_twig_args( null, $field_settings, true );

		return array(
			Markup_Field::VALUE     => array(
				$item_args,
			),
			Markup_Field::VIEW_ID   => $layout_id,
			Markup_Field::LAYOUT_ID => $layout_id,
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_item_twig_args(
		?WP_Comment $wp_comment,
		Field_Settings $field_settings,
		bool $is_for_validation = false
	): array {
		if ( $field_settings->has_external_layout() ) {
			if ( $is_for_validation ) {
				return array(
					Post_Comments_Field::COMMENT_ID => '1',
				);
			}

			$comment_id = $wp_comment instanceof WP_Comment ?
				$wp_comment->comment_ID :
				0;

			return array(
				Post_Comments_Field::COMMENT_ID => (string) $comment_id,
			);
		}

		$is_real_comment = ! $is_for_validation && $wp_comment instanceof WP_Comment;

		if ( $is_real_comment ) {
			return array(
				// avoid double encoding in Twig.
				Post_Comments_Field::AUTHOR_NAME => html_entity_decode( $wp_comment->comment_author, ENT_QUOTES ),
				Post_Comments_Field::CONTENT     => html_entity_decode( $wp_comment->comment_content, ENT_QUOTES ),
			);
		}

		return array(
			Post_Comments_Field::AUTHOR_NAME => 'Name',
			Post_Comments_Field::CONTENT     => 'Comment content',
		);
	}

	/**
	 * @param WP_Comment[] $comments
	 *
	 * @return WP_Comment[]
	 */
	protected static function group_comments_by_parent( array $comments ): array {
		$grouped_comments = array();

		$get_comment_by_id = function ( $comment_id ) use ( $comments ): ?WP_Comment {
			// search commend in array by id.

			foreach ( $comments as $comment ) {
				if ( $comment->comment_ID !== $comment_id ) {
					continue;
				}

				return $comment;
			}

			return null;
		};

		foreach ( $comments as $comment ) {
			$top_comment = '0' !== $comment->comment_parent ?
				$get_comment_by_id( $comment->comment_parent ) :
				null;

			while ( $top_comment instanceof WP_Comment ) {
				if ( '0' === $top_comment->comment_parent ) {
					break;
				}

				$top_comment = $get_comment_by_id( $top_comment->comment_parent );
			}

			$comment_key                        = $top_comment->comment_ID ?? $comment->comment_ID;
			$grouped_comments[ $comment_key ] ??= array();
			$grouped_comments[ $comment_key ][] = $comment;
		}

		$grouped = array();

		foreach ( $grouped_comments as $grouped_thread ) {
			// reverse 'one conversation messages', to reflect the historic order.
			$grouped_thread = array_reverse( $grouped_thread );
			$grouped        = array_merge( $grouped, $grouped_thread );
		}

		return $grouped;
	}
}
