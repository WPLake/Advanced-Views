<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Post_Comments_Context implements Field_Context_Provider {
	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = self::get_nested_variables( $field_context );

		return Variable_Description::object()
			->description( __( 'Comments of the WordPress post.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_comment_variables( Field_Context $field_context ): array {
		if ( $field_context->get_field_settings()->has_external_layout() ) {
			return array(
				Post_Comments_Field::COMMENT_ID => Variable_Description::string()
					->description( __( 'Comment ID.', 'acf-views' ) ),
			);
		}

		return array(
			Post_Comments_Field::AUTHOR_NAME => Variable_Description::string()
				->description( __( 'Name of the comment author.', 'acf-views' ) ),
			Post_Comments_Field::CONTENT => Variable_Description::string()
				->description( __( 'Text of the comment.', 'acf-views' ) ),
		);
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables( Field_Context $field_context ): array {
		$comment_variables = self::get_comment_variables( $field_context );

		return array(
			Markup_Field::VALUE     => Variable_Description::list()
				->description( __( 'Approved comments of the post.', 'acf-views' ) )
				->nested( $comment_variables ),
			Markup_Field::VIEW_ID   => Variable_Description::string()
				->description( __( 'Deprecated alias of layout_id.', 'acf-views' ) ),
			Markup_Field::LAYOUT_ID => Variable_Description::string()
				->description( __( 'ID of the Layout displaying the items.', 'acf-views' ) ),
		);
	}
}
