<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

class Link_Field implements Markup_Field {
	use Markup_Field_Base;


	const TARGET     = 'target';
	const TITLE      = 'title';
	const LINK_LABEL = 'linkLabel';
	// keys of the source link value.
	const URL = 'url';

	public function get_field_description(): string {
		return 'Link with its URL, text and target.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Link_Template();
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Link_Variable();
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Link_Settings();
	}

	public function get_context_provider(): Field_Context_Provider {
		return new Link_Context();
	}
}
