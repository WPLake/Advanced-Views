<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;

class Pods_Upload_Template_Provider implements Template_Provider {
	use Template_Provider_Base;

	private Pods_Upload_Instance_Resolver $instance_resolver;

	public function __construct( Pods_Upload_Instance_Resolver $instance_resolver ) {
		$this->instance_resolver = $instance_resolver;
	}

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context  = $markup_field_data->get_context();
		$field_meta     = $field_context->get_field_meta();
		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance->get_template_provider()->compose_html( $field_id, $markup_field_data );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance->get_template_provider()->is_with_field_wrapper(
			$layout_settings,
			$field_settings,
			$field_meta
		);
	}
}
