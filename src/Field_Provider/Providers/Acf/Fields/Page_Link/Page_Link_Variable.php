<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Page_Link;

defined( 'ABSPATH' ) || exit;

use WP_Post;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Rendering\Field_Value\Raw_Field_Value;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\List\List_Variable;

final class Page_Link_Variable extends List_Variable {
	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_item_template_args( Raw_Field_Value $field_value ): array {
		$value     = $field_value->get_value();
		$id_or_url = self::get_id_or_url( $value );
		$post_info = self::get_post_info( $id_or_url );

		$field_value->set_value( $post_info );

		return $this->link_field
			->get_variable_provider()
			->get_template_variables( $field_value );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_validation_item_template_args( Raw_Field_Value $field_value ): array {
		return $this->link_field
			->get_variable_provider()
			->get_validation_template_variables( $field_value );
	}

	/**
	 * @param mixed $value
	 */
	protected static function get_id_or_url( $value ): string {
		$is_scalar = is_string( $value ) || is_numeric( $value );

		return $is_scalar ?
			(string) $value :
			'';
	}

	/**
	 * @return array{url: string, title: string}
	 */
	protected static function get_post_info( string $id_or_url ): array {
		$post = self::find_post( $id_or_url );

		if ( $post instanceof WP_Post ) {
			$title     = get_the_title( $post );
			$permalink = (string) get_permalink( $post->ID );

			return array(
				Link_Field::URL   => $permalink,
				// avoid double encoding in Twig.
				Link_Field::TITLE => html_entity_decode( $title, ENT_QUOTES ),
			);
		}

		return array(
			Link_Field::URL   => '',
			Link_Field::TITLE => '',
		);
	}

	protected static function find_post( string $id_or_url ): ?WP_Post {
		if ( is_numeric( $id_or_url ) ) {
			return get_post( (int) $id_or_url );
		}

		$site_url  = get_site_url();
		$post_slug = str_replace(
			$site_url,
			'',
			$id_or_url
		);
		$post_slug = trim( $post_slug, '/' );

		return get_page_by_path(
			$post_slug,
			OBJECT,
			array(
				'post',
				'page',
			)
		);
	}
}
