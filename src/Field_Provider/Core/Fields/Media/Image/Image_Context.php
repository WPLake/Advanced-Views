<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Field_Types\Image_Field_Type;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Image_Context implements Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE       => Variable_Description::string()
				->description( 'URL of the image in the selected size. Empty when there is no image.' ),
			Image_Variable::ID          => Variable_Description::int()
				->description( 'Attachment ID.' ),
			Image_Field_Type::WIDTH       => Variable_Description::int()
				->description( 'Width in pixels.' ),
			Image_Field_Type::HEIGHT      => Variable_Description::int()
				->description( 'Height in pixels.' ),
			Image_Variable::ALT         => Variable_Description::string()
				->description( 'Alternative text.' ),
			Image_Field_Type::CAPTION     => Variable_Description::string()
				->description( 'Caption.' ),
			Image_Variable::DESCRIPTION => Variable_Description::string()
				->description( 'Description.' ),
			Image_Variable::SRCSET      => Variable_Description::string()
				->description( 'Responsive image candidates, empty when only one size is available.' ),
			Image_Variable::SIZES       => Variable_Description::string()
				->description( 'Display widths matching srcset.' ),
			Image_Variable::DECODING    => Variable_Description::string()
				->description( 'Decoding attribute, async by default.' ),
			Image_Variable::LOADING     => Variable_Description::string()
				->description( 'Loading attribute, lazy by default.' ),
			Image_Field_Type::FULL_SIZE   => Variable_Description::string()
				->description( 'URL of the full size image.' ),
			Image_Variable::SVG_CONTENT => Variable_Description::string()
				->description( 'Markup of an SVG image, empty for other formats.' ),
		);
	}
}
