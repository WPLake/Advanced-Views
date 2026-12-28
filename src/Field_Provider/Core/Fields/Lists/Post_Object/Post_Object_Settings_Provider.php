<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Settings_Provider;

class Post_Object_Settings_Provider extends List_Settings_Provider {
	public function get_front_assets( Field_Settings $field_settings ): array {
		$parent_assets = parent::get_front_assets( $field_settings );

		return $this->get_link_front_assets( $parent_assets, $field_settings );
	}

	/**
	 * @return string[]
	 */
	public function get_conditional_fields( Field_Meta $field_meta ): array {
		$parent_fields = parent::get_conditional_fields( $field_meta );

		return $this->get_link_conditional_fields( $parent_fields, $field_meta );
	}
}
