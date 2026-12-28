<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base;


defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

interface Markup_Field {
	const VALUE     = 'value';
	const VIEW_ID   = 'view_id';
	const LAYOUT_ID = 'layout_id';
	const LABEL     = 'label';

	public function get_template_provider(): Template_Provider;

	public function get_variable_provider(): Variable_Provider;

	public function get_context_provider(): Context_Provider;

	public function get_settings_provider(): Settings_Provider;
}
