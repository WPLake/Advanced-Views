<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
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
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = array(
			Link_Field::TARGET              => $field_settings->is_link_target_blank ?
				'_blank' :
				'_self',
			Post_Thumbnail_Link_Field::HREF         => '',
		);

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

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		$args = array(
			Link_Field::TARGET              => $field_settings->is_link_target_blank ?
				'_blank' :
				'_self',
			Post_Thumbnail_Link_Field::HREF         => '',
		);

		$link_args = $this->image_field
			->get_variable_provider()
			->get_validation_template_variables( $field_value );

		return array_merge( $args, $link_args );
	}
}
