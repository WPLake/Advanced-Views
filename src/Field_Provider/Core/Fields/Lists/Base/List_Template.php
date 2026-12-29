<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Branch;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\Loop_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
class List_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	const LOOP_ITEM_NAME = 'item';

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context = $markup_field_data->get_context();
		$field_meta    = $field_context->get_field_meta();

		if ( $field_meta->is_multiple() ) {
			$item_loop = $this->compose_item_loop( $field_id, $markup_field_data );

			return array( $item_loop );
		}

		return $this->compose_inner_item( $field_id, $markup_field_data );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		$is_multiple     = $field_meta->is_multiple();
		$is_with_wrapper = $layout_settings->is_with_unnecessary_wrappers || $is_multiple;

		return $is_with_wrapper;
	}

	protected function compose_item_loop( string $field_id, Template_Field_Meta $markup_field_data ): Loop_Token {
		$token_factory = $markup_field_data->get_token_factory();

		$source_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );
		$item_var   = $token_factory->variable( static::LOOP_ITEM_NAME );

		$loop = $token_factory
			->loop()
			->set_source_variable( $source_var )
			->set_item_variable( $item_var );

		$index_var = $loop->get_index_variable();
		$loop_body = $this->compose_loop_body( $index_var, $field_id, $markup_field_data );

		return $loop->set_body( $loop_body );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_loop_body( Variable_Token $index_var, string $field_id, Template_Field_Meta $markup_field_data ): array {
		$inner_item       = $this->compose_inner_item( $field_id, $markup_field_data );
		$field_context    = $markup_field_data->get_context();
		$field_settings   = $field_context->get_field_settings();
		$is_delimiter_set = strlen( $field_settings->options_delimiter ) > 0;

		if ( $is_delimiter_set ) {
			$delimiter_if = $this->compose_delimiter_if( $index_var, $field_id, $markup_field_data );

			return array_merge( array( $delimiter_if ), $inner_item );
		}

		return $inner_item;
	}

	protected function compose_delimiter_if( Variable_Token $index_var, string $field_id, Template_Field_Meta $markup_field_data ): IF_Token {
		$token_factory    = $markup_field_data->get_token_factory();
		$delimiter_branch = $this->compose_delimiter_branch( $index_var, $field_id, $markup_field_data );

		return $token_factory
			->if()
			->set_if_branch( $delimiter_branch );
	}

	protected function compose_delimiter_branch( Variable_Token $index_var, string $field_id, Template_Field_Meta $markup_field_data ): IF_Branch {
		$token_factory = $markup_field_data->get_token_factory();

		$zero = $token_factory->literal( 0 );

		$secondary_element_comparison = $token_factory
			->comparison()
			->set_left_operand( $index_var )
			->set_comparison_greater()
			->set_right_operand( $zero );

		$body = $this->compose_item_delimiter( $field_id, $markup_field_data );

		return $token_factory
			->if_branch()
			->set_condition( $secondary_element_comparison )
			->set_body( $body );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_item_delimiter( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context = $markup_field_data->get_context();

		$token_factory   = $markup_field_data->get_token_factory();
		$layout_settings = $field_context->get_layout_settings();
		$field_settings  = $field_context->get_field_settings();

		$item_class = $this->get_item_class(
			'delimiter',
			$layout_settings,
			$field_settings
		);

		$delimiter_var = $token_factory
			->variable( $field_id )
			->add_item_path( List_Field::OPTIONS_DELIMITER );

		$delimiter_tag = tag( 'span' )
			->attributes( array( 'class' => $item_class ) )
			->content( $delimiter_var );

		return array( $delimiter_tag );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_inner_item( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$field_context = $markup_field_data->get_context();
		$field_meta    = $field_context->get_field_meta();

		$item_id = $field_meta->is_multiple() ?
			static::LOOP_ITEM_NAME :
			$field_id;

		return $this->compose_item( $field_id, $item_id, $markup_field_data );
	}

	/**
	 * @return Html_Node[]
	 */
	protected static function compose_external_layout_shortcode(
		string $field_id,
		Template_Field_Meta $markup_field_data,
		string $argument = Post_Source_Parser::POSTS_ARG
	): array {
		$token_factory = $markup_field_data->get_token_factory();
		$field_context = $markup_field_data->get_context();
		$field_meta    = $field_context->get_field_meta();

		$object_id_source = $field_meta->is_multiple() ?
			static::LOOP_ITEM_NAME :
			$field_id;

		$id_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::LAYOUT_ID );

		$object_id_var = $token_factory
			->variable( $object_id_source )
			->add_item_path( Markup_Field::VALUE );

		$cpt_name = Hard_Layout_Cpt::cpt_name();

		$shortcode = $token_factory
			->shortcode( $cpt_name )
			->set_attributes(
				array(
					'id'      => $id_var,
					$argument => $object_id_var,
				)
			);

		return array( $shortcode );
	}
}
