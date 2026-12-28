<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Author_Name;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Comment_Author_Name_Variable_Provider implements Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => $field_value->get_context()->get_field_settings()->default_value,
		);

		$value   = $field_value->get_value();
		$comment = self::get_comment( $value );

		if ( is_object( $comment ) ) {
			$author    = get_comment_author( $comment );
			$is_filled = strlen( $author ) > 0;

			// avoid double escaping.
			$args[ Markup_Field::VALUE ] = $is_filled ?
				html_entity_decode( $author, ENT_QUOTES ) :
				$args[ Markup_Field::VALUE ];
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE => 'Rene',
		);
	}
}
