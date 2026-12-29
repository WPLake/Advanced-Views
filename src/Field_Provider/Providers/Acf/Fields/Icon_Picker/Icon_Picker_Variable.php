<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Variable;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Icon_Picker_Variable implements Field_Variable_Provider {
	private Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		$icon_variables = array(
			Icon_Picker_Field::TYPE => '',
			Markup_Field::VALUE     => '',
		);

		// the image keys are filled for the media library only.
		return array_merge( Image_Variable::get_default_variables( $field_context ), $icon_variables );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$args = static::get_default_variables( $field_value->get_context() );

		$value = $field_value->get_value();

		if ( is_array( $value ) ) {
			return $this->merge_icon_variables( $args, $field_value, $value );
		}

		return $args;
	}

	/**
	 * @param array<string, mixed> $args
	 * @param array<string|int, mixed> $value
	 *
	 * @return array<string, mixed>
	 */
	protected function merge_icon_variables( array $args, Raw_Field_Value $field_value, array $value ): array {
		$type       = string( $value, 'type' );
		$icon_value = string( $value, 'value' );

		$args[ Icon_Picker_Field::TYPE ] = $type;

		$text_merger = fn() => array_merge( $args, array( Markup_Field::VALUE => $icon_value ) );
		$mergers     = array(
			'dashicons'     => $text_merger,
			'url'           => $text_merger,
			'media_library' => fn() => $this->merge_image_variables( $args, $field_value, $icon_value ),
		);

		return key_exists( $type, $mergers ) ?
			$mergers[ $type ]() :
			$args;
	}

	/**
	 * @param array<string, mixed> $args
	 *
	 * @return array<string, mixed>
	 */
	protected function merge_image_variables( array $args, Raw_Field_Value $field_value, string $attachment_id ): array {
		$field_value->set_value( $attachment_id );

		$image_variables = $this->image_field
			->get_variable_provider()
			->get_template_variables( $field_value );

		return array_merge( $args, $image_variables );
	}
}
