<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;

final class Pods_Upload_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	private Pods_Upload_Instance_Resolver $instance_resolver;

	public function __construct( Pods_Upload_Instance_Resolver $instance_resolver ) {
		$this->instance_resolver = $instance_resolver;
	}

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context  = $markup_field_data->get_context();
		$field_meta     = $field_context->get_field_meta();
		$field_template = $this->get_field_template( $field_meta );

		return $field_template->compose_html( $field_id, $markup_field_data );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		$field_template = $this->get_field_template( $field_meta );

		return $field_template->is_with_field_wrapper(
			$layout_settings,
			$field_settings,
			$field_meta
		);
	}

	protected function get_field_template( Field_Meta $field_meta ): Field_Template_Provider {
		$field_instance = $this->instance_resolver->get_field_instance( $field_meta );

		return $field_instance->get_template_provider();
	}
}
