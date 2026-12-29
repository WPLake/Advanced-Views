<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Settings_Provider_Base;

class Pods_Upload_Settings extends Settings_Provider_Base {
	private Pods_Upload_Instance_Resolver $instance_resolver;

	public function __construct( Pods_Upload_Instance_Resolver $instance_resolver ) {
		$this->instance_resolver = $instance_resolver;
	}

	public function get_conditional_fields( Field_Meta $field_meta ): array {
		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance->get_settings_provider()->get_conditional_fields( $field_meta );
	}

	public function get_front_assets( Field_Settings $field_settings ): array {
		$field_meta     = $field_settings->get_field_meta();
		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance->get_settings_provider()->get_front_assets( $field_settings );
	}
}
