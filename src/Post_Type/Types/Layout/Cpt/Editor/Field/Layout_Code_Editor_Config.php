<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Code\Code_Editor_Config;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Assets\ACE_Mods;

final class Layout_Code_Editor_Config implements Code_Editor_Config {
	public function get_editors_js_data(): array {
		$template_tab = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_TEMPLATE_TAB );
		$frontend_tab = Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_FRONTEND_TAB );

		return array(
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_PHP_VARIABLES ),
				'tabIdSelector' => $template_tab,
				'isReadOnly'    => false,
				// null ensures engine is resolved automatically.
				'mode'          => null,
				'linkTitle'     => __( 'PHP Controller', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CUSTOM_MARKUP ),
				'tabIdSelector' => $template_tab,
				'isReadOnly'    => false,
				// this field mode depends on the instance settings.
				'mode'          => null,
				'linkTitle'     => __( 'Custom Template', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_MARKUP ),
				'tabIdSelector' => $template_tab,
				'isReadOnly'    => true,
				// this field mode depends on the instance settings.
				'mode'          => null,
				'linkTitle'     => __( 'Default Template', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_CSS_CODE ),
				'tabIdSelector' => $frontend_tab,
				'isReadOnly'    => false,
				'mode'          => ACE_Mods::CSS,
				'linkTitle'     => __( 'CSS Snippet', 'acf-views' ),
			),
			array(
				'idSelector'    => Layout_Settings::get_acf_field_id( Layout_Settings::FIELD_JS_CODE ),
				'tabIdSelector' => $frontend_tab,
				'isReadOnly'    => false,
				'mode'          => ACE_Mods::JAVASCRIPT,
				'linkTitle'     => __( 'JavaScript Snippet', 'acf-views' ),
			),
		);
	}

	public function get_joined_editors(): array {
		return array(
			array(
				Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP ),
				Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_MARKUP ),
			),
		);
	}

	public function get_editor_tab_labels(): array {
		return array(
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_MARKUP )        => __( 'Default Template', 'acf-views' ),
			Layout_Settings::getAcfFieldName( Layout_Settings::FIELD_CUSTOM_MARKUP ) => __( 'Custom Template', 'acf-views' ),
		);
	}
}
