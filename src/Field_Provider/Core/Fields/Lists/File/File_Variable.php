<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\File;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Variable;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

class File_Variable extends List_Variable {
	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_template_variables( Raw_Field_Value $field_value ): array {
		$layout_id = $field_value
			->get_context()
			->get_field_settings()
			->get_short_unique_acf_view_id();

		$parent_variables = parent::get_template_variables( $field_value );

		return array_merge(
			$parent_variables,
			array(
				Markup_Field::VIEW_ID   => $layout_id,
				Markup_Field::LAYOUT_ID => $layout_id,
			)
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_validation_template_variables( Raw_Field_Value $field_value ): array {
		$layout_id = $field_value
			->get_context()
			->get_field_settings()
			->get_short_unique_acf_view_id();

		$parent_variables = parent::get_validation_template_variables( $field_value );

		return array_merge(
			$parent_variables,
			array(
				Markup_Field::VIEW_ID   => $layout_id,
				Markup_Field::LAYOUT_ID => $layout_id,
			)
		);
	}

	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$value          = $field_value->get_value();
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => int( $value ),
			);
		}

		$post_id    = is_numeric( $value ) ?
			(int) $value :
			0;
		$link_value = self::get_link_value( $post_id );

		$field_value->set_value( $link_value );

		return $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => 0,
			);
		}

		return $this->link_field
			->get_variable_provider()
			->get_validation_template_variables( $field_value );
	}

	/**
	 * @return array<string, string>
	 */
	protected static function get_link_value( int $post_id ): array {
		if ( 0 !== $post_id ) {
			$url = (string) wp_get_attachment_url( $post_id );

			return array(
				Link_Field::URL   => $url,
				Link_Field::TITLE => get_post( $post_id )->post_title ?? '',
			);
		}

		return array();
	}
}
