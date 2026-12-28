<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

abstract class List_Variable_Provider implements Variable_Provider {
	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$field_context = $field_value->get_context();
		$field_meta    = $field_context->get_field_meta();
		$is_multiple   = $field_meta->is_multiple();

		$args = array(
			Markup_Field::VALUE => array(),
		);

		if ( $is_multiple ) {
			$args[ List_Field::OPTIONS_DELIMITER ] = $field_context->get_field_settings()->options_delimiter;
		}

		$raw_value = $field_value->get_value();
		$value     = $this->get_value( $field_meta, $raw_value );
		$is_empty  = array() === $value || '' === $value;

		if ( $is_empty ) {
			return $is_multiple ?
				$args :
				$this->merge_item_template_args( $args, $field_value, null );
		}

		if ( $is_multiple ) {
			$items = (array) $value;

			foreach ( $items as $item ) {
				$field_value->set_value( $item );

				$args[ Markup_Field::VALUE ][] = $this->get_item_template_args( $field_value );
			}

			return $args;
		}

		return $this->merge_item_template_args( $args, $field_value, $value );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$field_context = $field_value->get_context();
		$is_multiple   = $field_context->get_field_meta()->is_multiple();

		$args = array(
			Markup_Field::VALUE => array(),
		);

		if ( $is_multiple ) {
			$args[ List_Field::OPTIONS_DELIMITER ] = $field_context->get_field_settings()->options_delimiter;
		}

		$item_args = $this->get_validation_item_template_args( $field_value );

		if ( $is_multiple ) {
			return array_merge(
				$args,
				array(
					Markup_Field::VALUE => array( $item_args ),
				)
			);
		}

		return array_merge( $args, $item_args );
	}

	/**
	 * @return array<string, mixed>
	 */
	abstract protected function get_item_template_args( Raw_Field_Value $field_value ): array;

	/**
	 * @return array<string, mixed>
	 */
	abstract protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array;

	// separate method, so it can be overridden in the child classes.

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected function get_value( Field_Meta $field_meta, $value ) {
		if ( $field_meta->is_multiple() ) {
			if ( is_array( $value ) ) {
				return $value;
			}

			return array();
		}

		if ( is_string( $value ) ||
			is_numeric( $value ) ||
			is_bool( $value ) ) {
			return $value;
		}

		return '';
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
}
