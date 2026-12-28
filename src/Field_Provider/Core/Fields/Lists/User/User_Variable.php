<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_User;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Variable;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

class User_Variable extends List_Variable {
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

	/**
	 * @return array<string, mixed>
	 */
	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => $field_value->get_value(),
			);
		}

		$id = int( $field_value->get_value() );

		$user_info = self::get_user_info( $id );

		$field_value->set_value( $user_info );

		return $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array {
		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => '',
			);
		}

		return $this->link_field
			->get_variable_provider()
			->get_validation_template_variables( $field_value );
	}

	/**
	 * @return array{url: string, title: string}
	 */
	protected static function get_user_info( int $id ): array {
		$user_info = array(
			Link_Field::URL   => '',
			Link_Field::TITLE => '',
		);

		$user = get_user_by( 'ID', $id );

		if ( $user instanceof WP_User ) {
			return array(
				Link_Field::URL   => get_author_posts_url( $user->ID ),
				Link_Field::TITLE => $user->display_name,
			);
		}

		return $user_info;
	}
}
