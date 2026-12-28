<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Post_Comments_Context implements Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		$comment_variables = $field_context->get_field_settings()->has_external_layout() ?
			array(
				Post_Comments_Field::COMMENT_ID => Variable_Description::string()
					->description( 'Comment ID.' ),
			) :
			array(
				Post_Comments_Field::AUTHOR_NAME => Variable_Description::string()
					->description( 'Name of the comment author.' ),
				Post_Comments_Field::CONTENT => Variable_Description::string()
					->description( 'Text of the comment.' ),
			);

		return array(
			Markup_Field::VALUE     => Variable_Description::list()
				->description( 'Approved comments of the post.' )
				->nested( $comment_variables ),
			Markup_Field::VIEW_ID   => Variable_Description::string()
				->description( 'ID of the Layout displaying the items.' ),
			Markup_Field::LAYOUT_ID => Variable_Description::string()
				->description( 'ID of the Layout displaying the items.' ),
		);
	}
}
