<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\compose_attribute;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

class True_False_Template_Provider implements Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context = $markup_field_data->get_context();

		if ( ! $field_context->get_layout_settings()->is_classes_generation_enabled() ) {
			return array( tag( 'div' ) );
		}

		$token_factory = $markup_field_data->get_token_factory();
		$state_var     = $token_factory
			->variable( $field_id )
			->add_item_path( True_False_Field::STATE );
		$item_class    = $this->get_item_class(
			'true-false--state--:',
			$field_context->get_layout_settings(),
			$field_context->get_field_settings()
		);

		// the state token goes in place of the ':' placeholder.
		$item_class_parts = explode( ':', $item_class );
		$field_class      = $this->get_field_class( 'true-false', $markup_field_data );
		$first_part       = array_shift( $item_class_parts );
		$first_class_part = join(
			' ',
			array(
				$field_class,
				$first_part,
			)
		);
		$parts            = array( $first_class_part );

		foreach ( $item_class_parts as $item_class_part ) {
			$parts[] = $state_var;
			$parts[] = $item_class_part;
		}

		$composed_class = compose_attribute( $parts );

		$div_tag = tag( 'div' )->attributes( array( 'class' => $composed_class ) );

		return array( $div_tag );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return $layout_settings->is_with_unnecessary_wrappers;
	}

	// mark that false value still is supported in markup.
	public function is_empty_value_supported_in_markup(): bool {
		return true;
	}
}
