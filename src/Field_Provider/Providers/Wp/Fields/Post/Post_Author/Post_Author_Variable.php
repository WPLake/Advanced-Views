<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Author;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Wp_Object\Wp_Object_Loader;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Variable;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Post_Author_Variable extends User_Variable {
	use Wp_Object_Loader;

	/**
	 * @return array<string, mixed>
	 */
	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$post_id   = $field_value->get_value();
		$author_id = self::get_post_author_id( $post_id );

		$field_value->set_value( $author_id );

		$field_settings = $field_value
			->get_context()
			->get_field_settings();

		if ( $field_settings->has_external_layout() ) {
			return array(
				Markup_Field::VALUE => $field_value->get_value(),
			);
		}

		return parent::get_item_template_args( $field_value );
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
				Markup_Field::VALUE => $field_value->get_value(),
			);
		}

		return parent::get_validation_item_template_args( $field_value );
	}

	/**
	 * @param mixed $post_id
	 */
	protected static function get_post_author_id( $post_id ): ?int {
		$post = self::get_post( $post_id );

		if ( is_object( $post ) ) {
			return self::get_author_id( $post );
		}

		return null;
	}

	protected static function get_author_id( WP_Post $post ): ?int {
		$author_id = string( get_post_field( 'post_author', $post ) );
		$author    = strlen( $author_id ) > 0 ?
			get_user_by( 'ID', $author_id ) :
			null;

		return $author->ID ?? null;
	}
}
