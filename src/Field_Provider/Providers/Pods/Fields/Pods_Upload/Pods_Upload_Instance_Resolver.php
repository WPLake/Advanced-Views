<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File\File_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image\Image_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File\File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Picks the field instance matching the Pods return format, and adapts the value for it.
 */
class Pods_Upload_Instance_Resolver {
	private Markup_Field $image_field;

	private File_Field $file_field;

	private Gallery_Field $gallery_field;

	public function __construct( Markup_Field $image_field, File_Field $file_field, Gallery_Field $gallery_field ) {
		$this->image_field   = $image_field;
		$this->file_field    = $file_field;
		$this->gallery_field = $gallery_field;
	}

	public function get_field_instance( Field_Meta $field_meta ): Markup_Field {
		$return_format = $field_meta->get_return_format();
		$is_images     = in_array(
			$return_format,
			array(
				'images',
				'images-any',
			),
			true
		);

		if ( $is_images ) {
			return $field_meta->is_multiple() ?
				$this->gallery_field :
				$this->image_field;
		}

		return $this->file_field;
	}

	/**
	 * Static counterpart of get_field_instance(), keep them in sync.
	 *
	 * @return class-string<Field_Variable_Provider>
	 */
	public static function get_variable_class( Field_Meta $field_meta ): string {
		$is_images = in_array( $field_meta->get_return_format(), array( 'images', 'images-any' ), true );

		if ( $is_images ) {
			return $field_meta->is_multiple() ?
				Gallery_Variable::class :
				Image_Variable::class;
		}

		return File_Variable::class;
	}

	/**
	 * @param mixed $value
	 *
	 * @return int|int[]
	 */
	public static function get_normalized_value( $value, bool $is_multiple ) {
		if ( $is_multiple ) {
			return self::get_attachment_ids( $value );
		}

		return self::get_attachment_id( $value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return int[]
	 */
	protected static function get_attachment_ids( $value ): array {
		if ( is_array( $value ) ) {
			return array_map(
				fn( $item ) => self::get_attachment_id( $item ),
				$value
			);
		}

		return array();
	}

	/**
	 * @param mixed $value
	 */
	protected static function get_attachment_id( $value ): int {
		if ( is_array( $value ) ) {
			$id = int( $value, 'ID' );

			// in Pod Blocks 'id' is in lower case.
			return 0 !== $id ?
				$id :
				int( $value, 'id' );
		}

		return 0;
	}
}
