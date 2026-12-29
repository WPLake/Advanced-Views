<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Gallery_Context implements Field_Context_Provider {
	private string $description;
	private Field_Context_Provider $image_provider;

	public function __construct( string $description, Field_Context_Provider $image_provider ) {
		$this->description = $description;
		$this->image_provider = $image_provider;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = $this->get_nested_variables( $field_context );

		return Variable_Description::object()
			->description( $this->description )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function get_nested_variables( Field_Context $field_context ): array {
		$image           = $this->image_provider->describe_template_variable( $field_context );
		$image_variables = $image->nested ?? array();

		return array(
			Markup_Field::VALUE => Variable_Description::list()
				->description( __( 'Images of the gallery.', 'acf-views' ) )
				->nested( $image_variables ),
		);
	}
}
