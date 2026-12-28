<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context\List_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Field;

class Select_Field extends List_Field {
	const LOOP_ITEM_NAME = 'choice_item';
	const TITLE          = 'title';
	const CHOICES        = 'choices';

	public function get_template_provider(): Field_Template_Provider {
		return new Select_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Select_Variable();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new List_Context(
			array(
				self::TITLE => Variable_Description::string()
					->description( 'Label of the choice.' ),
				self::VALUE => Variable_Description::string()
					->description( 'Value of the choice.' ),
			),
			array(
				self::TITLE => Variable_Description::string()
					->description( 'Label of the choice.' ),
				self::VALUE => Variable_Description::string()
					->description( 'Value of the choice.' ),
			),
			array(
				self::CHOICES => Variable_Description::object()
					->description( 'All the choices of the field: value => label.' ),
			)
		);
	}
}
