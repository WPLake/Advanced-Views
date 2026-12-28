<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Content;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Text_Value_Resolver;
use WP_Comment;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Comment_Content_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;
	use Text_Value_Resolver;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = array(
			Markup_Field::VALUE => $field_settings->default_value,
		);

		$value   = $field_value->get_value();
		$comment = self::get_comment( $value );

		if ( is_object( $comment ) ) {
			$args[ Markup_Field::VALUE ] = self::get_content_value( $comment, $args[ Markup_Field::VALUE ] );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE => 'content',
		);
	}

	/**
	 * @param mixed $default_value
	 *
	 * @return mixed
	 */
	protected static function get_content_value( WP_Comment $comment, $default_value ) {
		// 1. avoid double encoding
		// 2. do not use get_comment_text() because it adds 'In reply to' text
		$value = self::resolve_decoded_value( $comment->comment_content, $default_value );

		// replace new lines with <br>.
		return str_replace(
			"\n",
			'<br>',
			$value
		);
	}
}
