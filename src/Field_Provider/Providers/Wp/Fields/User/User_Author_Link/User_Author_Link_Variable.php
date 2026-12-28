<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\User\User_Author_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable;

final class User_Author_Link_Variable extends Link_Variable {
	use Wp_Object_Loader;

	/**
	 * @return array<string, string>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value      = $field_value->get_value();
		$field_args = self::get_author_link_args( $value );

		$field_value->set_value( $field_args );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return array<string, string>
	 */
	protected static function get_author_link_args( $value ): array {
		$user = self::get_user( $value );

		if ( is_object( $user ) ) {
			return array(
				User_Author_Link_Field::URL   => get_author_posts_url( $user->ID ),
				// decode to avoid double encoding in Twig.
				User_Author_Link_Field::TITLE => html_entity_decode( $user->display_name, ENT_QUOTES ),
			);
		}

		return array();
	}
}
