<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;

abstract class List_Field implements Markup_Field {
	use Markup_Field_Base;


	const LOOP_ITEM_NAME    = 'item';
	const OPTIONS_DELIMITER = 'options_delimiter';

	public function get_template_provider(): Template_Provider {
		return new List_Template_Provider();
	}

	public function get_settings_provider(): Settings_Provider {
		return new List_Settings_Provider();
	}
}
