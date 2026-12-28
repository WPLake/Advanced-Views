<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Pick;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File\File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object\Post_Object_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select\Select_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Settings\Field_Settings_Provider;

final class Pods_Pick_Field implements Markup_Field, Field_Context_Provider {
	use Markup_Field_Base;

	private Pods_Pick_Instance_Resolver $instance_resolver;

	public function __construct(
		Select_Field $select_field,
		User_Field $user_field,
		Post_Object_Field $post_object_field,
		Taxonomy_Field $taxonomy_field,
		File_Field $file_field
	) {
		$this->instance_resolver = new Pods_Pick_Instance_Resolver( $select_field, $user_field, $post_object_field, $taxonomy_field, $file_field );
	}

	public function get_field_description(): string {
		return 'Related items selected in the field.';
	}

	public function get_template_provider(): Field_Template_Provider {
		return new Pods_Pick_Template( $this->instance_resolver );
	}

	public function get_variable_provider(): Field_Variable_Provider {
		return new Pods_Pick_Variable( $this->instance_resolver );
	}

	public function get_settings_provider(): Field_Settings_Provider {
		return new Pods_Pick_Settings( $this->instance_resolver );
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
