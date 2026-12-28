<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Term\Term_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable;

final class Term_Name_Link_Variable extends Link_Variable {
	use Wp_Object_Loader;

	/**
	 * @return array<string, string>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value      = $field_value->get_value();
		$field_args = self::get_term_link_args( $value );

		$field_value->set_value( $field_args );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return array<string, string>
	 */
	protected static function get_term_link_args( $value ): array {
		$term = self::get_term( $value );

		if ( is_object( $term ) ) {
			$term_link = get_term_link( $term );
			// can be WP_Error.
			$term_link = is_string( $term_link ) ?
				$term_link :
				'';

			return array(
				Term_Name_Link_Field::URL   => $term_link,
				// decode to avoid double encoding in Twig.
				Term_Name_Link_Field::TITLE => html_entity_decode( $term->name, ENT_QUOTES ),
			);
		}

		return array();
	}
}
