<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Item_Variable_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

final class Pods_Upload_Variable implements Field_Variable_Provider, Item_Variable_Provider {
	private Pods_Upload_Instance_Resolver $instance_resolver;

	public function __construct( Pods_Upload_Instance_Resolver $instance_resolver ) {
		$this->instance_resolver = $instance_resolver;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_variables( Field_Context $field_context ): array {
		$variable_class = Pods_Upload_Instance_Resolver::get_variable_class( $field_context->get_field_meta() );

		return $variable_class::get_default_variables( $field_context );
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function get_default_item_variables( Field_Context $field_context ): array {
		$variable_class = Pods_Upload_Instance_Resolver::get_variable_class( $field_context->get_field_meta() );

		// a single image has no items.
		return is_subclass_of( $variable_class, Item_Variable_Provider::class ) ?
			$variable_class::get_default_item_variables( $field_context ) :
			array();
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
}
