<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Attachment_Video;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Attachment_Video_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE              => '',
			Post_Attachment_Video::MIME_TYPE => '',
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value = $field_value->get_value();
		$post  = self::get_post( $value );

		$is_video = is_object( $post ) &&
					'attachment' === $post->post_type &&
					0 === strpos( $post->post_mime_type, 'video/' );

		$args = static::get_default_variables( $field_value->get_context() );

		if ( $is_video ) {
			$args[ Markup_Field::VALUE ]                = (string) wp_get_attachment_url( $post->ID );
			$args[ Post_Attachment_Video::MIME_TYPE ] = $post->post_mime_type;
		}

		return $args;
	}
}
