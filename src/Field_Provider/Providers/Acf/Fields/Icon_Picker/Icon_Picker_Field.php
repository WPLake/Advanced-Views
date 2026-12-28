<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Icon_Picker_Field implements Markup_Field {
	use Markup_Field_Base;


	const TYPE = 'type';

	private Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	public function get_field_description(): string {
		return 'Icon chosen in an icon picker.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Icon_Picker_Template( $this->image_field );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Icon_Picker_Variable( $this->image_field );
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Icon_Picker_Context( $this->image_field->get_context_provider() );
	}
}
