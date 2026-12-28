<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Value_Context implements Field_Context_Provider {
	private string $description;
	private Variable_Description $value_description;

	public function __construct( string $description, Variable_Description $value_description ) {
		$this->description       = $description;
		$this->value_description = $value_description;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = $this->get_nested_variables();

		return Variable_Description::object()
			->description( $this->description )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function get_nested_variables(): array {
		return array(
			Markup_Field::VALUE => $this->value_description,
		);
	}
}
