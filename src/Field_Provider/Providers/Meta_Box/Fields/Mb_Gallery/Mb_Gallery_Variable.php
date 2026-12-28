<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Gallery;

defined( 'ABSPATH' ) || exit;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Variable;

final class Mb_Gallery_Variable extends Gallery_Variable {
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value = $field_value->get_value();

		// ids are array keys.
		$files = arr( $value );
		$ids   = array_keys( $files );

		$field_value->set_value( $ids );

		return parent::get_template_variables( $field_value );
	}
}
