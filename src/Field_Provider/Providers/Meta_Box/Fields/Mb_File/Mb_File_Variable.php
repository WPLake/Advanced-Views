<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_File;

defined( 'ABSPATH' ) || exit;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File\File_Variable;

final class Mb_File_Variable extends File_Variable {
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_meta = $field_value
			->get_context()
			->get_field_meta();
		$value      = $field_value->get_value();

		$ids = $field_meta->is_multiple() ?
			self::get_file_ids( $value ) :
			self::get_file_id( $value );

		$field_value->set_value( $ids );

		return parent::get_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return array<int, int|string>
	 */
	protected static function get_file_ids( $value ): array {
		// ids are array keys.
		$files = arr( $value );

		return array_keys( $files );
	}

	/**
	 * @param mixed $value
	 *
	 * @return int|string
	 */
	protected static function get_file_id( $value ) {
		// in this case we've only the url, without any extra info, so get the id from the url.
		$url       = is_string( $value ) ?
			$value :
			'';
		$is_filled = strlen( $url ) > 0;

		return $is_filled ?
			attachment_url_to_postid( $url ) :
			'';
	}
}
