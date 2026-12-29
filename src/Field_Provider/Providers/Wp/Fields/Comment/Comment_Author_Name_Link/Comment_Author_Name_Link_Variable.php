<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Author_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Comment_Author_Name_Link_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return Link_Variable::get_default_variables( $field_context );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value      = $field_value->get_value();
		$field_args = self::get_comment_link_args( $value );

		$field_value->set_value( $field_args );

		return $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return array<string, string>
	 */
	protected static function get_comment_link_args( $value ): array {
		$comment = self::get_comment( $value );

		if ( is_object( $comment ) ) {
			$author_name = get_comment_author( $comment );
			$author_url  = get_comment_author_url( $comment );

			return array(
				Link_Field::URL   => $author_url,
				// avoid double escaping in Twig.
				Link_Field::TITLE => html_entity_decode( $author_name, ENT_QUOTES ),
			);
		}

		return array();
	}
}
