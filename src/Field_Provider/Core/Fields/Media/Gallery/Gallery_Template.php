<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\Gallery;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Gallery_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	protected Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$source_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );
		$item_var   = $token_factory->variable( 'image_item' );

		$item_id   = $item_var->get_name();
		$loop_body = $this->compose_item( $field_id, $item_id, $markup_field_data );

		$loop = $token_factory
			->loop()
			->set_source_variable( $source_var )
			->set_item_variable( $item_var )
			->set_body( $loop_body );

		return array( $loop );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return true;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item_markup( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$markup_field_data->set_is_with_field_wrapper( true );

		$image_template = $this->image_field->get_template_provider();

		return $image_template->compose_html( $item_id, $markup_field_data );
	}
}
