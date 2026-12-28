<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Link_Context implements Field_Context_Provider {
	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		return array(
			Markup_Field::VALUE => Variable_Description::string()
				->description( 'URL of the link. Empty when there is no link.' ),
			Link_Field::TARGET => Variable_Description::string()
				->description( 'Target attribute: _self or _blank.' ),
			Link_Field::TITLE => Variable_Description::string()
				->description( 'Link title, shown as the text when linkLabel is empty.' ),
			Link_Field::LINK_LABEL => Variable_Description::string()
				->description( 'Link text from the field settings, replaces the title when set.' ),
		);
	}
}
