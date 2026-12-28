<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context\List_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Field;

class Select_Field extends List_Field {
	const LOOP_ITEM_NAME = 'choice_item';
	const TITLE          = 'title';
	const CHOICES        = 'choices';

	public function get_template_provider(): Template_Provider {
		return new Select_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Select_Variable_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new List_Context_Provider(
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
