<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Attachment_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable;

final class Post_Attachment_Link_Variable extends Link_Variable {
	use Wp_Object_Loader;

	/**
	 * @return array<string, string>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value      = $field_value->get_value();
		$field_args = self::get_attachment_args( $value );

		$field_value->set_value( $field_args );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return array<string, string>
	 */
	protected static function get_attachment_args( $value ): array {
		$post          = self::get_post( $value );
		$is_attachment = is_object( $post ) && 'attachment' === $post->post_type;

		if ( $is_attachment ) {
			$title     = get_the_title( $post );
			$is_filled = strlen( $title ) > 0;

			// decode to avoid double encoding in Twig.
			$title = $is_filled ?
				html_entity_decode( $title, ENT_QUOTES ) :
				$title;

			return array(
				Post_Attachment_Link::TITLE => $title,
				Post_Attachment_Link::URL   => (string) wp_get_attachment_url( $post->ID ),
			);
		}

		return array();
	}
}
