<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Field\Field_Select_Config;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Repeater_Field_Settings;

final class Layout_Field_Select_Config implements Field_Select_Config {
	public function get_select_fields(): array {
		$field_key = Field_Settings::getAcfFieldName( Field_Settings::FIELD_KEY );

		return array(
			array(
				'mainSelectId'      => Item_Settings::getAcfFieldName( Item_Settings::FIELD_GROUP ),
				'subSelectId'       => $field_key,
				'identifierInputId' => Field_Settings::getAcfFieldName( Field_Settings::FIELD_ID ),
			),
			array(
				'mainSelectId'      => $field_key,
				'subSelectId'       => Repeater_Field_Settings::getAcfFieldName( Repeater_Field_Settings::FIELD_KEY ),
				'identifierInputId' => Repeater_Field_Settings::getAcfFieldName( Repeater_Field_Settings::FIELD_ID ),
				'isFieldsOnly'      => true,
			),
		);
	}
}
