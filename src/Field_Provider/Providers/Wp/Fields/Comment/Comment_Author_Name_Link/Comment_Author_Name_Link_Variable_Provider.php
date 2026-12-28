<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Author_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

class Comment_Author_Name_Link_Variable_Provider implements Variable_Provider {
	use Wp_Object_Loader;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value   = $field_value->get_value();
		$comment = self::get_comment( $value );

		$field_args = array();

		if ( is_object( $comment ) ) {
			$author_name = get_comment_author( $comment );
			$author_url  = get_comment_author_url( $comment );

			$field_args = array(
				Link_Field::URL   => $author_url,
				// avoid double escaping in Twig.
				Link_Field::TITLE => html_entity_decode( $author_name, ENT_QUOTES ),
			);
		}

		$field_value->set_value( $field_args );

		return $this->link_field->get_variable_provider()->get_template_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		return $this->link_field->get_variable_provider()->get_validation_template_variables( $field_value );
	}
}
