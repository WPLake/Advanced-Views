<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List;

defined( 'ABSPATH' ) || exit;

use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\arr;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Variable_Provider;

abstract class List_Variable implements Field_Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$is_multiple = $field_value
			->get_context()
			->get_field_meta()
			->is_multiple();

		return $is_multiple ?
			$this->get_multiple_variables( $field_value ) :
			$this->get_single_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$is_multiple = $field_value
			->get_context()
			->get_field_meta()
			->is_multiple();

		return $is_multiple ?
			$this->get_multiple_validation_variables( $field_value ) :
			$this->get_single_validation_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	abstract protected function get_item_template_args( Raw_Field_Value $field_value ): array;

	/**
	 * @return array<string, mixed>
	 */
	abstract protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array;



	/**
	 * @return array<string, mixed>
	 */
	protected function get_multiple_variables( Raw_Field_Value $field_value ): array {
		$field_context  = $field_value->get_context();
		$field_meta     = $field_context->get_field_meta();
		$field_settings = $field_context->get_field_settings();

		$args = array(
			Markup_Field::VALUE           => array(),
			List_Field::OPTIONS_DELIMITER => $field_settings->options_delimiter,
		);

		$raw_value = $field_value->get_value();
		$value     = self::get_value( $field_meta, $raw_value );
		$items     = arr( $value );

		foreach ( $items as $item ) {
			$field_value->set_value( $item );

			$args[ Markup_Field::VALUE ][] = $this->get_item_template_args( $field_value );
		}

		return $args;
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_single_variables( Raw_Field_Value $field_value ): array {
		$field_meta = $field_value
			->get_context()
			->get_field_meta();
		$raw_value  = $field_value->get_value();
		$value      = self::get_value( $field_meta, $raw_value );
		$is_empty   = array() === $value || '' === $value;

		$args = array(
			Markup_Field::VALUE => array(),
		);
		$item = $is_empty ?
			null :
			$value;

		return $this->merge_item_template_args( $args, $field_value, $item );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_multiple_validation_variables( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();
		$item_args      = $this->get_validation_item_template_args( $field_value );

		return array(
			Markup_Field::VALUE           => array( $item_args ),
			List_Field::OPTIONS_DELIMITER => $field_settings->options_delimiter,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_single_validation_variables( Raw_Field_Value $field_value ): array {
		$args = array(
			Markup_Field::VALUE => array(),
		);

		$item_args = $this->get_validation_item_template_args( $field_value );

		return array_merge( $args, $item_args );
	}

	/**
	 * @param array<string, mixed> $args
	 * @param mixed $value
	 *
	 * @return array<string, mixed>
	 */
	protected function merge_item_template_args( array $args, Raw_Field_Value $field_value, $value ): array {
		// it's a single item, so merge, not assign to the 'value' key.
		$field_value->set_value( $value );

		$item_args = $this->get_item_template_args( $field_value );

		return array_merge( $args, $item_args );
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected static function get_value( Field_Meta $field_meta, $value ) {
		if ( $field_meta->is_multiple() ) {
			return arr( $value );
		}

		$is_scalar = is_string( $value ) ||
			is_numeric( $value ) ||
			is_bool( $value );

		return $is_scalar ?
			$value :
			'';
	}

	/**
	 * @param array<string, mixed> $variables
	 *
	 * @return array<string, mixed>
	 */
	protected static function merge_layout_id( array $variables, Raw_Field_Value $field_value ): array {
		$layout_id = $field_value
			->get_context()
			->get_field_settings()
			->get_short_unique_acf_view_id();

		return array_merge(
			$variables,
			array(
				Markup_Field::VIEW_ID   => $layout_id,
				Markup_Field::LAYOUT_ID => $layout_id,
			)
		);
	}
}
