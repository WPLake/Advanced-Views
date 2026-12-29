<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Attachment_Video;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Post_Attachment_Video_Context implements Field_Context_Provider {
	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = self::get_nested_variables();

		return Variable_Description::object()
			->description( __( 'Video of the WordPress attachment.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables(): array {
		return array(
			Markup_Field::VALUE => Variable_Description::string()->example( 'https://site.com/video.mp4' )
				->description( __( 'URL of the video. Empty when the attachment is not a video.', 'acf-views' ) ),
			Post_Attachment_Video::MIME_TYPE => Variable_Description::string()
				->example( 'video/mp4' )
				->description( __( 'MIME type of the video.', 'acf-views' ) ),
		);
	}
}
