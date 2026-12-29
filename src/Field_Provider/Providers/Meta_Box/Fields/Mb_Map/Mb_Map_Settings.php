<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Meta_Box\Fields\Mb_Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider_Base;

class Mb_Map_Settings extends Settings_Provider_Base {
	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		return array(
			Field_Settings::FIELD_MAP_MARKER_ICON,
			Field_Settings::FIELD_MAP_MARKER_ICON_TITLE,
		);
	}
}
