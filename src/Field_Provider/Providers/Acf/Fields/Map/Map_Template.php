<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Map;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Branch;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\Loop_Token;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class Map_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$factory       = $markup_field_data->get_token_factory();
		$field_context = $markup_field_data->get_context();
		$field_meta    = $field_context->get_field_meta();
		$type          = $field_meta->get_type();

		if ( 'open_street_map' === $type ) {
			$map_var = $factory
				->variable( $field_id )
				->add_item_path( Map_Field::MAP )
				->display_as_raw( true );

			return array( $map_var );
		}

		return $this->compose_map_canvas( $field_id, $markup_field_data );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		$type            = $field_meta->get_type();
		$is_with_wrapper = $layout_settings->is_with_unnecessary_wrappers || 'open_street_map' === $type;

		return $is_with_wrapper;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_map_canvas( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$factory        = $markup_field_data->get_token_factory();
		$attributes_map = array(
			'data-zoom'       => Map_Field::ZOOM,
			'data-center-lat' => Map_Field::CENTER_LAT,
			'data-center-lng' => Map_Field::CENTER_LNG,
		);

		$div_attributes = array(
			'class' => $this->get_field_class( 'map', $markup_field_data ),
			'style' => array(
				'width'  => '100%',
				'height' => '400px',
			),
		);

		foreach ( $attributes_map as $attribute_name => $key ) {
			$div_attributes[ $attribute_name ] = $factory
				->variable( $field_id )
				->add_item_path( $key );
		}

		$content_nodes = $this->compose_content( $field_id, $markup_field_data );

		$div_tag = tag( 'div' )
			->attributes( $div_attributes )
			->content( ...$content_nodes );

		return array( $div_tag );
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_marker_attributes(
		string $field_id,
		string $item_id,
		Template_Field_Meta $markup_field_data
	): array {
		$field_context   = $markup_field_data->get_context();
		$token_factory   = $markup_field_data->get_token_factory();
		$layout_settings = $field_context->get_layout_settings();
		$field_settings  = $field_context->get_field_settings();

		$lat_var = $token_factory
			->variable( $item_id )
			->add_item_path( Map_Field::LAT );
		$lng_var = $token_factory
			->variable( $item_id )
			->add_item_path( Map_Field::LNG );

		return array(
			'class'    => $this->get_item_class( 'map-marker', $layout_settings, $field_settings ),
			'data-lat' => $lat_var,
			'data-lng' => $lng_var,
		);
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_content( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context  = $markup_field_data->get_context();
		$field_meta     = $field_context->get_field_meta();
		$field_settings = $field_context->get_field_settings();

		if ( $field_meta->is_multiple() ) {
			$item_loop = $this->compose_item_loop( $field_id, $markup_field_data );

			return array( $item_loop );
		}

		if ( $field_settings->is_visible_when_empty ) {
			$conditional_item = $this->compose_conditional_item( $field_id, $field_id, $markup_field_data );

			return array( $conditional_item );
		}

		return $this->compose_inner_item( $field_id, $field_id, $markup_field_data );
	}

	protected function compose_item_loop( string $field_id, Template_Field_Meta $markup_field_data ): Loop_Token {
		$token_factory = $markup_field_data->get_token_factory();

		$source_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );
		$item_var   = $token_factory->variable( 'marker' );

		$item_name = $item_var->get_name();
		$loop_body = $this->compose_inner_item( $field_id, $item_name, $markup_field_data );

		return $token_factory
			->loop()
			->set_source_variable( $source_var )
			->set_item_variable( $item_var )
			->set_body( $loop_body );
	}

	protected function compose_conditional_item( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): IF_Token {
		$token_factory = $markup_field_data->get_token_factory();

		$item_branch = $this->compose_item_branch( $field_id, $item_id, $markup_field_data );

		return $token_factory
			->if()
			->set_if_branch( $item_branch );
	}

	protected function compose_item_branch( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): IF_Branch {
		$token_factory = $markup_field_data->get_token_factory();
		$value_var     = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );

		$body = $this->compose_inner_item( $field_id, $item_id, $markup_field_data );

		return $token_factory
			->if_branch()
			->set_condition( $value_var )
			->set_body( $body );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_inner_item( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$marker_attrs = $this->get_marker_attributes( $field_id, $item_id, $markup_field_data );

		$tags = tag( 'div' )
			->attributes( $marker_attrs );

		return array( $tags );
	}
}
