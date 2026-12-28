<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

final class Icon_Picker_Field implements Markup_Field {
	use Markup_Field_Base;


	const TYPE = 'type';

	private Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	public function get_template_provider(): Template_Provider {
		return new Icon_Picker_Template_Provider( $this->image_field );
	}

	public function get_variable_provider(): Variable_Provider {
		return new Icon_Picker_Variable_Provider( $this->image_field );
	}

	public function get_context_provider(): Context_Provider {
		return new Icon_Picker_Context_Provider( $this->image_field->get_context_provider() );
	}
}
