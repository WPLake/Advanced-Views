<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Variable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Variable;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class Post_Object_Variable extends List_Variable {
	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		$variables = parent::get_default_variables( $field_context );

		return self::merge_default_layout_id( $variables );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_item_variables( Field_Context $field_context ): array {
		if ( $field_context->get_field_settings()->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => 0,
			);
		}

		return Link_Variable::get_default_variables( $field_context );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$parent_variables = parent::get_template_variables( $field_value );

		return self::merge_layout_id( $parent_variables, $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => $field_value->get_value(),
			);
		}

		$value = $field_value->get_value();
		$value = is_numeric( $value ) ?
			int( $value ) :
			null;

		$link_args = self::get_post_info( $value );

		$field_value->set_value( $link_args );

		return $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	/**
	 * @return array{url: string, title: string}
	 */
	protected static function get_post_info( ?int $id ): array {
		$post = is_int( $id ) ?
			get_post( $id ) :
			null;

		if ( $post instanceof WP_Post ) {
			$title = get_the_title( $post );

			return array(
				Link_Field::URL   => (string) get_permalink( $post->ID ),
				// avoid double encoding in the template.
				Link_Field::TITLE => html_entity_decode( $title, ENT_QUOTES ),
			);
		}

		return array(
			Link_Field::URL   => '',
			Link_Field::TITLE => '',
		);
	}
}
