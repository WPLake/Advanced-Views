<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Icon_Picker_Context implements Field_Context_Provider {
	private Field_Context_Provider $image_provider;

	public function __construct( Field_Context_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = $this->get_nested_variables( $field_context );

		return Variable_Description::object()
			->description( 'Icon chosen in an icon picker.' )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function get_nested_variables( Field_Context $field_context ): array {
		$image           = $this->image_provider->describe_template_variable( $field_context );
		$image_variables = $image->nested ?? array();

		$icon_variables = array(
			Icon_Picker_Field::TYPE => Variable_Description::string()
				->description( 'Icon source: dashicons, url or media_library.' ),
			Markup_Field::VALUE => Variable_Description::string()
				->description( 'Dashicon name or image URL. The other image keys are set for media_library only.' ),
		);

		return array_merge( $image_variables, $icon_variables );
	}
}
