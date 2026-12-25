<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Code_Editor_Config;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Assets\ACE_Mods;

final class Selection_Code_Editor_Config implements Code_Editor_Config {
	public function get_editors_js_data(): array {
		$template_tab = Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_TEMPLATE_TAB );
		$assets_tab   = Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_CSS_AND_JS_TAB );

		return array(
			array(
				'idSelector'    => Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_EXTRA_QUERY_ARGUMENTS ),
				'tabIdSelector' => Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_DEVELOPER_TAB ),
				'isReadOnly'    => false,
				// null ensures engine is resolved automatically.
				'mode'          => null,
				'linkTitle'     => __( 'PHP Controller', 'acf-views' ),
			),
			array(
				'idSelector'    => Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_CUSTOM_MARKUP ),
				'tabIdSelector' => $template_tab,
				'isReadOnly'    => false,
				// this field mode depends on the instance settings.
				'mode'          => null,
				'linkTitle'     => __( 'Custom Template', 'acf-views' ),
			),
			array(
				'idSelector'    => Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_MARKUP ),
				'tabIdSelector' => $template_tab,
				'isReadOnly'    => true,
				// this field mode depends on the instance settings.
				'mode'          => null,
				'linkTitle'     => __( 'Default Template', 'acf-views' ),
			),
			array(
				'idSelector'    => Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_CSS_CODE ),
				'tabIdSelector' => $assets_tab,
				'isReadOnly'    => false,
				'mode'          => ACE_Mods::CSS,
				'linkTitle'     => __( 'CSS Snippet', 'acf-views' ),
			),
			array(
				'idSelector'    => Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_JS_CODE ),
				'tabIdSelector' => $assets_tab,
				'isReadOnly'    => false,
				'mode'          => ACE_Mods::JAVASCRIPT,
				'linkTitle'     => __( 'JavaScript Snippet', 'acf-views' ),
			),
			array(
				'idSelector'    => Post_Selection_Settings::get_acf_field_id( Post_Selection_Settings::FIELD_QUERY_PREVIEW ),
				'tabIdSelector' => Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_PREVIEW_TAB ),
				'isReadOnly'    => true,
				'mode'          => ACE_Mods::TWIG,
				'linkTitle'     => __( 'Query Preview', 'acf-views' ),
			),
		);
	}

	public function get_joined_editors(): array {
		return array(
			array(
				Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_CUSTOM_MARKUP ),
				Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_MARKUP ),
			),
		);
	}

	public function get_editor_tab_labels(): array {
		return array(
			Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_MARKUP )        => __( 'Default Template', 'acf-views' ),
			Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_CUSTOM_MARKUP ) => __( 'Custom Template', 'acf-views' ),
		);
	}
}
