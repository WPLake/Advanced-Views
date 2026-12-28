<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Gallery_Context implements Field_Context_Provider {
	private Field_Context_Provider $image_provider;

	public function __construct( Field_Context_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE => Variable_Description::list()
				->description( 'Images of the gallery.' )
				->nested( $this->image_provider->describe_template_variables( $field_context ) ),
		);
	}
}
