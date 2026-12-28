<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Term\Term_Description;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Term_Description_Variable_Provider implements Variable_Provider {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => $field_value->get_context()->get_field_settings()->default_value,
		);

		$value = $field_value->get_value();
		$term  = self::get_term( $value );

		if ( is_object( $term ) ) {
			$description = $term->description;
			$is_filled   = strlen( $description ) > 0;

			// decode to avoid double encoding in Twig.
			$args[ Markup_Field::VALUE ] = $is_filled ?
				html_entity_decode( $description, ENT_QUOTES ) :
				$args[ Markup_Field::VALUE ];
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return array(
			Markup_Field::VALUE => 'description',
		);
	}
}
