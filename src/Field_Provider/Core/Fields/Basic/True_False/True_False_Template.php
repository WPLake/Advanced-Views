<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Basic\True_False;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use Org\Wplake\Advanced_Views\Template\Html\Composite_Attribute;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use function Org\Wplake\Advanced_Views\Template\Html\compose_attribute;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class True_False_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context   = $markup_field_data->get_context();
		$layout_settings = $field_context->get_layout_settings();

		if ( $layout_settings->is_classes_generation_enabled() ) {
			return $this->compose_state_tag( $field_id, $markup_field_data );
		}

		$div_tag = tag( 'div' );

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

	/**
	 * @return Html_Node[]
	 */
	protected function compose_state_tag( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$composed_class = $this->compose_state_class( $field_id, $markup_field_data );

		$div_tag = tag( 'div' )->attributes( array( 'class' => $composed_class ) );

		return array( $div_tag );
	}

	/**
	 * @return Composite_Attribute
	 */
	protected function compose_state_class( string $field_id, Template_Field_Meta $markup_field_data ) {
		$field_context   = $markup_field_data->get_context();
		$token_factory   = $markup_field_data->get_token_factory();
		$layout_settings = $field_context->get_layout_settings();
		$field_settings  = $field_context->get_field_settings();

		$state_var  = $token_factory
			->variable( $field_id )
			->add_item_path( True_False_Field::STATE );
		$item_class = $this->get_item_class(
			'true-false--state--:',
			$layout_settings,
			$field_settings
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

		$parts = self::interleave_state( $first_class_part, $item_class_parts, $state_var );

		return compose_attribute( $parts );
	}

	/**
	 * @param string[] $rest_parts
	 *
	 * @return array<int,string|Variable_Token>
	 */
	protected static function interleave_state( string $first_part, array $rest_parts, Variable_Token $state_var ): array {
		$parts = array( $first_part );

		foreach ( $rest_parts as $rest_part ) {
			$parts[] = $state_var;
			$parts[] = $rest_part;
		}

		return $parts;
	}
}
