<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Icon_Picker_Context_Provider implements Context_Provider {
	private Context_Provider $image_provider;

	public function __construct( Context_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		$variables = array(
			Icon_Picker_Field::TYPE => Variable_Description::string()
				->description( 'Icon source: dashicons, url or media_library.' ),
			Markup_Field::VALUE => Variable_Description::string()
				->description( 'Dashicon name or image URL. The other image keys are set for media_library only.' ),
		);

		return array_merge( $this->image_provider->describe_template_variables( $field_context ), $variables );
	}
}
