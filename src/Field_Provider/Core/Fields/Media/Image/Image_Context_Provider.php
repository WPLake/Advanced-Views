<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Field_Types\Image_Field_Type;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Image_Context_Provider implements Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE       => Variable_Description::string()
				->description( 'URL of the image in the selected size. Empty when there is no image.' ),
			Image_Variable_Provider::ID          => Variable_Description::int()
				->description( 'Attachment ID.' ),
			Image_Field_Type::WIDTH       => Variable_Description::int()
				->description( 'Width in pixels.' ),
			Image_Field_Type::HEIGHT      => Variable_Description::int()
				->description( 'Height in pixels.' ),
			Image_Variable_Provider::ALT         => Variable_Description::string()
				->description( 'Alternative text.' ),
			Image_Field_Type::CAPTION     => Variable_Description::string()
				->description( 'Caption.' ),
			Image_Variable_Provider::DESCRIPTION => Variable_Description::string()
				->description( 'Description.' ),
			Image_Variable_Provider::SRCSET      => Variable_Description::string()
				->description( 'Value of the srcset attribute.' ),
			Image_Variable_Provider::SIZES       => Variable_Description::string()
				->description( 'Value of the sizes attribute.' ),
			Image_Variable_Provider::DECODING    => Variable_Description::string()
				->description( 'Value of the decoding attribute.' ),
			Image_Variable_Provider::LOADING     => Variable_Description::string()
				->description( 'Value of the loading attribute.' ),
			Image_Field_Type::FULL_SIZE   => Variable_Description::string()
				->description( 'URL of the full size image.' ),
			Image_Variable_Provider::SVG_CONTENT => Variable_Description::string()
				->description( 'Markup of an SVG image, empty for other formats.' ),
		);
	}
}
