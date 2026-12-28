<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

defined( 'ABSPATH' ) || exit;

use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Comment;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Comments_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$layout_id = $field_settings->get_short_unique_acf_view_id();

		$args = array(
			Markup_Field::VALUE     => array(),
			Markup_Field::VIEW_ID   => $layout_id,
			Markup_Field::LAYOUT_ID => $layout_id,
		);

		$value = $field_value->get_value();
		$post  = self::get_post( $value );

		if ( is_object( $post ) ) {
			$args[ Markup_Field::VALUE ] = self::get_comment_items( $post, $field_settings );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$layout_id = $field_settings->get_short_unique_acf_view_id();
		$item_args = self::get_validation_item_twig_args( $field_settings );

		return array(
			Markup_Field::VALUE     => array(
				$item_args,
			),
			Markup_Field::VIEW_ID   => $layout_id,
			Markup_Field::LAYOUT_ID => $layout_id,
		);
	}

	/**
	 * @return array<int, array<string,string>>
	 */
	protected static function get_comment_items( WP_Post $post, Field_Settings $field_settings ): array {
		$query_args = array(
			'post_id' => $post->ID,
			'status'  => 'approve',
		);

		/**
		 * @var WP_Comment[] $comments
		 */
		$comments = get_comments( $query_args );
		$comments = self::group_comments_by_parent( $comments );
		$items    = array();

		foreach ( $comments as $comment ) {
			$items[] = self::get_item_twig_args( $comment, $field_settings );
		}

		return $items;
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_item_twig_args( WP_Comment $wp_comment, Field_Settings $field_settings ): array {
		if ( $field_settings->has_external_layout() ) {
			return array(
				Post_Comments_Field::COMMENT_ID => (string) $wp_comment->comment_ID,
			);
		}

		return array(
			// avoid double encoding in Twig.
			Post_Comments_Field::AUTHOR_NAME => html_entity_decode( $wp_comment->comment_author, ENT_QUOTES ),
			Post_Comments_Field::CONTENT     => html_entity_decode( $wp_comment->comment_content, ENT_QUOTES ),
		);
	}

	/**
	 * @return array<string,string>
	 */
	protected static function get_validation_item_twig_args( Field_Settings $field_settings ): array {
		if ( $field_settings->has_external_layout() ) {
			return array(
				Post_Comments_Field::COMMENT_ID => '1',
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
		$threads = self::get_comment_threads( $comments );
		$grouped = array();

		foreach ( $threads as $thread ) {
			// reverse 'one conversation messages', to reflect the historic order.
			$thread  = array_reverse( $thread );
			$grouped = array_merge( $grouped, $thread );
		}

		return $grouped;
	}

	/**
	 * @param WP_Comment[] $comments
	 *
	 * @return array<int|string, WP_Comment[]>
	 */
	protected static function get_comment_threads( array $comments ): array {
		$threads = array();

		foreach ( $comments as $comment ) {
			$top_comment = self::find_top_comment( $comments, $comment );
			$thread_id   = $top_comment->comment_ID ?? $comment->comment_ID;

			$threads[ $thread_id ] ??= array();
			$threads[ $thread_id ][] = $comment;
		}

		return $threads;
	}

	/**
	 * @param WP_Comment[] $comments
	 */
	protected static function find_top_comment( array $comments, WP_Comment $comment ): ?WP_Comment {
		$top_comment = '0' !== $comment->comment_parent ?
			self::find_comment( $comments, $comment->comment_parent ) :
			null;

		while ( $top_comment instanceof WP_Comment ) {
			if ( '0' === $top_comment->comment_parent ) {
				break;
			}

			$top_comment = self::find_comment( $comments, $top_comment->comment_parent );
		}

		return $top_comment;
	}

	/**
	 * @param WP_Comment[] $comments
	 */
	protected static function find_comment( array $comments, string $comment_id ): ?WP_Comment {
		foreach ( $comments as $comment ) {
			if ( $comment_id === $comment->comment_ID ) {
				return $comment;
			}
		}

		return null;
	}
}
