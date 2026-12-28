<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Pods_Upload_Variable implements Field_Variable_Provider {
	private Pods_Upload_Instance_Resolver $instance_resolver;

	public function __construct( Pods_Upload_Instance_Resolver $instance_resolver ) {
		$this->instance_resolver = $instance_resolver;
	}

	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_context = $field_value->get_context();
		$field_meta    = $field_context->get_field_meta();
		$is_multiple   = $field_meta->is_multiple();
		$origin_value  = $field_value->get_value();

		$new_value = Pods_Upload_Instance_Resolver::get_normalized_value( $origin_value, $is_multiple );
		$field_value->set_value( $new_value );

		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$field_context  = $field_value->get_context();
		$field_meta     = $field_context->get_field_meta();
		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance
			->get_variable_provider()
			->get_validation_template_variables( $field_value );
	}
}
