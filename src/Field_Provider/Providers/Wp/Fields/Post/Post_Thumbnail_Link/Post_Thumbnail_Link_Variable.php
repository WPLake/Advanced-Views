<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Variable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Post_Thumbnail_Link_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		$link_variables = array(
			Link_Field::TARGET              => '_self',
			Post_Thumbnail_Link_Field::HREF => '',
		);

		return array_merge( Image_Variable::get_default_variables( $field_context ), $link_variables );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = static::get_default_variables( $field_value->get_context() );

		$args[ Link_Field::TARGET ] = $field_settings->is_link_target_blank ?
			'_blank' :
			'_self';

		$value = $field_value->get_value();
		$post  = self::get_post( $value );

		$image_id = 0;

		if ( is_object( $post ) ) {
			// @phpstan-ignore-next-line
			$args[ Post_Thumbnail_Link_Field::HREF ] = (string) get_the_permalink( $post );
			$image_id           = (int) get_post_thumbnail_id( $post );
		}

		$field_value->set_value( $image_id );

		$image_args = $this->image_field
			->get_variable_provider()
			->get_template_variables( $field_value );

		return array_merge( $args, $image_args );
	}
}
