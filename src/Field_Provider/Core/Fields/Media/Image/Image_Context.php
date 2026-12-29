<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Image;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Field_Types\Image_Field_Type;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Image_Context implements Field_Context_Provider {
	private string $description;

	public function __construct( string $description ) {
		$this->description = $description;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = self::get_nested_variables();

		return Variable_Description::object()
			->description( $this->description )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected static function get_nested_variables(): array {
		return array(
			Markup_Field::VALUE       => Variable_Description::string()->example( Variable_Description::EXAMPLE_URL )
				->description( __( 'URL of the image in the selected size. Empty when there is no image.', 'acf-views' ) ),
			Image_Variable::ID          => Variable_Description::int()
				->description( __( 'Attachment ID.', 'acf-views' ) ),
			Image_Field_Type::WIDTH       => Variable_Description::int()
				->description( __( 'Width in pixels.', 'acf-views' ) ),
			Image_Field_Type::HEIGHT      => Variable_Description::int()
				->description( __( 'Height in pixels.', 'acf-views' ) ),
			Image_Variable::ALT         => Variable_Description::string()
				->description( __( 'Alternative text.', 'acf-views' ) ),
			Image_Field_Type::CAPTION     => Variable_Description::string()
				->description( __( 'Caption.', 'acf-views' ) ),
			Image_Variable::DESCRIPTION => Variable_Description::string()
				->description( __( 'Description.', 'acf-views' ) ),
			Image_Variable::SRCSET      => Variable_Description::string()->example( Variable_Description::EXAMPLE_URL . ' 1w' )
				->description( __( 'Responsive image candidates, empty when only one size is available.', 'acf-views' ) ),
			Image_Variable::SIZES       => Variable_Description::string()
				->example( '(max-width: 1px) 1vw' )
				->description( __( 'Display widths matching srcset.', 'acf-views' ) ),
			Image_Variable::DECODING    => Variable_Description::string()
				->example( 'async' )
				->description( __( 'Decoding attribute, async by default.', 'acf-views' ) ),
			Image_Variable::LOADING     => Variable_Description::string()
				->example( 'lazy' )
				->description( __( 'Loading attribute, lazy by default.', 'acf-views' ) ),
			Image_Field_Type::FULL_SIZE   => Variable_Description::string()->example( Variable_Description::EXAMPLE_URL )
				->description( __( 'URL of the full size image.', 'acf-views' ) ),
			Image_Variable::SVG_CONTENT => Variable_Description::string()
				->example( '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24"></svg>' )
				->description( __( 'Markup of an SVG image, empty for other formats.', 'acf-views' ) ),
		);
	}
}
