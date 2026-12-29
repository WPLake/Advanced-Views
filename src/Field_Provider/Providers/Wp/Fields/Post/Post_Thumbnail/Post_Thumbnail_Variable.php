<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Variable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;

defined( 'ABSPATH' ) || exit;

final class Post_Thumbnail_Variable implements Field_Variable_Provider {
	use Wp_Object_Loader;

	private Field_Variable_Provider $image_provider;

	public function __construct( Field_Variable_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		return Image_Variable::get_default_variables( $field_context );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value    = $field_value->get_value();
		$image_id = self::get_image_id( $value );

		$field_value->set_value( $image_id );

		return $this->image_provider->get_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 */
	protected static function get_image_id( $value ): int {
		$post = self::get_post( $value );

		if ( is_object( $post ) ) {
			return 'attachment' === $post->post_type ?
				$post->ID :
				(int) get_post_thumbnail_id( $post );
		}

		return 0;
	}
}
