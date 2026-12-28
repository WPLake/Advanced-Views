<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Variable_Provider;

class Mb_Gallery_Variable_Provider extends Gallery_Variable_Provider {
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$value = $field_value->get_value();

		// ids are array keys.
		$ids = is_array( $value ) ?
			array_keys( $value ) :
			array();

		$field_value->set_value( $ids );

		return parent::get_template_variables( $field_value );
	}
}
