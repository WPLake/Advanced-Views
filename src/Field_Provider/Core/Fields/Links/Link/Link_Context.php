<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Link_Context implements Field_Context_Provider {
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
			Markup_Field::VALUE => Variable_Description::string()->example( Variable_Description::EXAMPLE_URL )
				->description( __( 'URL of the link. Empty when there is no link.', 'acf-views' ) ),
			Link_Field::TARGET => Variable_Description::string()
				->example( Variable_Description::EXAMPLE_TARGET )
				->description( __( 'Target attribute: _self or _blank.', 'acf-views' ) ),
			Link_Field::TITLE => Variable_Description::string()
				->description( __( 'Link title, shown as the text when linkLabel is empty.', 'acf-views' ) ),
			Link_Field::LINK_LABEL => Variable_Description::string()
				->description( __( 'Link text from the field settings, replaces the title when set.', 'acf-views' ) ),
		);
	}
}
