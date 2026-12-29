<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Woo\Fields\Woo_Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Context;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Woo_Gallery_Field extends Gallery_Field {
	public function get_variable_provider(): Field_Variable_Provider {
		return new Woo_Gallery_Variable( $this->image_field );
	}

	public function get_context_provider(): Field_Context_Provider {
		$image_provider = $this->image_field->get_context_provider();

		return new Gallery_Context( __( 'WooCommerce product gallery.', 'acf-views' ), $image_provider );
	}
}
