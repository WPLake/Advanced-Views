<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

class Link_Field implements Markup_Field {
	use Markup_Field_Base;


	const TARGET     = 'target';
	const TITLE      = 'title';
	const LINK_LABEL = 'linkLabel';
	// keys of the source link value.
	const URL = 'url';

	public function get_template_provider(): Template_Provider {
		return new Link_Template_Provider();
	}

	public function get_variable_provider(): Variable_Provider {
		return new Link_Variable_Provider();
	}

	public function get_settings_provider(): Settings_Provider {
		return new Link_Settings_Provider();
	}

	public function get_context_provider(): Context_Provider {
		return new Link_Context_Provider();
	}
}
