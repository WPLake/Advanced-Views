<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Upload;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File\File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery\Gallery_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Pods_Upload_Field implements Markup_Field, Field_Context_Provider {
	use Markup_Field_Base;

	private Pods_Upload_Instance_Resolver $instance_resolver;

	public function __construct( Markup_Field $image_field, File_Field $file_field, Gallery_Field $gallery_field ) {
		$this->instance_resolver = new Pods_Upload_Instance_Resolver( $image_field, $file_field, $gallery_field );
	}

	public function get_field_description(): string {
		return 'Uploaded files.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Pods_Upload_Template( $this->instance_resolver );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Pods_Upload_Variable( $this->instance_resolver );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Pods_Upload_Settings( $this->instance_resolver );
	}

	public function get_context_provider(): Field_Context_Provider {
		return $this;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		$field_meta = $field_context->get_field_meta();

		return $this->instance_resolver->get_field_instance( $field_meta )
			->get_context_provider()
			->describe_template_variables( $field_context );
	}
}
