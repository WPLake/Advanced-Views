<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Field\Field_Select_Config;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Meta_Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Tax_Field_Settings;

final class Selection_Field_Select_Config implements Field_Select_Config {
	public function get_select_fields(): array {
		return array(
			array(
				'mainSelectId'      => Post_Selection_Settings::getAcfFieldName(
					Post_Selection_Settings::FIELD_ORDER_BY_META_FIELD_GROUP
				),
				'subSelectId'       => Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_ORDER_BY_META_FIELD_KEY ),
				'identifierInputId' => '',
			),
			array(
				'mainSelectId'      => Meta_Field_Settings::getAcfFieldName( Meta_Field_Settings::FIELD_GROUP ),
				'subSelectId'       => Meta_Field_Settings::getAcfFieldName( Meta_Field_Settings::FIELD_FIELD_KEY ),
				'identifierInputId' => '',
			),
			array(
				'mainSelectId'      => Meta_Field_Settings::getAcfFieldName( Meta_Field_Settings::FIELD_DYNAMIC_POST_GROUP ),
				'subSelectId'       => Meta_Field_Settings::getAcfFieldName( Meta_Field_Settings::FIELD_DYNAMIC_POST_FIELD ),
				'identifierInputId' => '',
			),
			array(
				'mainSelectId'      => Tax_Field_Settings::getAcfFieldName( Tax_Field_Settings::FIELD_TAXONOMY ),
				'subSelectId'       => Tax_Field_Settings::getAcfFieldName( Tax_Field_Settings::FIELD_TERM ),
				'identifierInputId' => '',
			),
			array(
				'mainSelectId'      => Tax_Field_Settings::getAcfFieldName( Tax_Field_Settings::FIELD_META_GROUP ),
				'subSelectId'       => Tax_Field_Settings::getAcfFieldName( Tax_Field_Settings::FIELD_META_FIELD ),
				'identifierInputId' => '',
			),
		);
	}
}
