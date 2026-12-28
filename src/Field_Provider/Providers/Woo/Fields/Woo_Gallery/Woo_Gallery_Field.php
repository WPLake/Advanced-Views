<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Woo_Gallery_Field extends Gallery_Field {
	public function get_field_description(): string {
		return 'WooCommerce product gallery.';
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Woo_Gallery_Variable( $this->image_field );
	}
}
