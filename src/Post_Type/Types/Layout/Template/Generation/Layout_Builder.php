<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Core\Web_Component\Cpt_Component_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Row\Row_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Structure\Row_Policy;
use Org\Wplake\Advanced_Views\Template\Html\Composite_Attribute;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Factory\Token_Factory_Storage;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\Loop_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Assignment_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;
use function Org\Wplake\Advanced_Views\Template\Html\compose_attribute;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Layout_Builder {
	private Row_Builder $row_builder;
	private Row_Policy $row_policy;
	private Token_Factory_Storage $token_factory_storage;

	public function __construct( Row_Builder $row_builder, Row_Policy $row_policy, Token_Factory_Storage $token_factory_storage ) {
		$this->row_builder           = $row_builder;
		$this->row_policy            = $row_policy;
		$this->token_factory_storage = $token_factory_storage;
	}

	public function compose_layout( Layout_Settings $layout_settings ): Html_Tag {
		$token_factory = $this->token_factory_storage->resolve_token_factory( $layout_settings->template_engine );

		$root_class = self::generate_root_class( $token_factory, $layout_settings );
		$rows       = $this->compose_rows( $layout_settings );
		$content    = $layout_settings->is_multiple() ?
			array( self::compose_items_loop( $token_factory, $layout_settings, $rows ) ) :
			$rows;

		return Cpt_Component_Factory::create_web_component( $layout_settings, $content )
			->attributes( array( 'class' => $root_class ) );
	}

	/**
	 * @return IF_Token[]
	 */
	protected function compose_rows( Layout_Settings $layout_settings ): array {
		$rows = array();

		foreach ( $layout_settings->items as $item ) {
			$row = $this->compose_item_row( $layout_settings, $item );

			if ( $row instanceof IF_Token ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	protected function compose_item_row( Layout_Settings $layout_settings, Item_Settings $item ): ?IF_Token {
		$field_meta = $item->field->get_field_meta();
		$row_type   = $this->row_policy->resolve_row_type( $field_meta );

		if ( is_string( $row_type ) ) {
			$is_shown_when_empty = $this->row_policy->is_shown_when_empty( $field_meta, $item->field );

			return $this->compose_row_if(
				$row_type,
				$is_shown_when_empty,
				$layout_settings,
				$item,
				$field_meta
			);
		}

		return null;
	}

	/**
	 * A top-level row of the layout: shown only if the field has a value (or always, if it's shown when empty).
	 */
	protected function compose_row_if(
		string $row_type,
		bool $is_shown_when_empty,
		Layout_Settings $layout_settings,
		Item_Settings $item_settings,
		Field_Meta $field_meta
	): IF_Token {
		$token_factory = $this->token_factory_storage->resolve_token_factory( $layout_settings->template_engine );
		$field_id      = self::resolve_field_variable( $layout_settings, $item_settings );

		$body = $this->row_builder->compose_row(
			$row_type,
			'',
			$layout_settings,
			$item_settings,
			$item_settings->field,
			$field_meta,
			$field_id
		);

		$value_var = $token_factory
			->variable( $field_id )
			->add_item_path( 'value' );
		$condition = $is_shown_when_empty ?
			$token_factory->literal( true ) :
			$value_var;

		$branch = $token_factory
			->if_branch()
			->set_condition( $condition )
			->set_body( $body );

		return $token_factory
			->if()
			->set_if_branch( $branch );
	}

	/**
	 * Each item is loaded lazily (its fields are exposed under the item variable), so the ids can be filtered above the loop.
	 *
	 * @param IF_Token[] $rows
	 */
	protected static function compose_items_loop( Token_Factory $token_factory, Layout_Settings $layout_settings, array $rows ): Loop_Token {
		$layout_name = Hard_Layout_Cpt::variable_name();

		$ids_var         = $token_factory
			->variable( $layout_name )
			->add_item_path( $layout_settings->get_items_variable() )
			->add_item_path( 'ids' );
		$item_id_var     = self::compose_item_id_variable( $token_factory, $layout_settings );
		$item_assignment = self::compose_item_assignment( $token_factory, $layout_settings );

		$item_attributes = self::generate_item_attributes( $layout_settings );
		$item_wrapper    = tag( 'div' )
			->attributes( $item_attributes )
			->content( ...$rows );

		return $token_factory
			->loop()
			->set_source_variable( $ids_var )
			->set_item_variable( $item_id_var )
			->set_body( array( $item_assignment, $item_wrapper ) );
	}

	protected static function compose_item_id_variable( Token_Factory $token_factory, Layout_Settings $layout_settings ): Variable_Token {
		$item_id_name = sprintf( '%s_id', $layout_settings->item_type );

		return $token_factory->variable( $item_id_name );
	}

	protected static function compose_item_assignment( Token_Factory $token_factory, Layout_Settings $layout_settings ): Assignment_Token {
		$layout_name = Hard_Layout_Cpt::variable_name();

		$item_id_var     = self::compose_item_id_variable( $token_factory, $layout_settings );
		$load_fields_var = $token_factory
			->variable( $layout_name )
			->add_item_path( 'load_fields' );
		$load_fields     = $token_factory
			->closure( $load_fields_var )
			->set_arguments( array( $item_id_var ) );
		$item_variable   = $token_factory->variable( $layout_settings->item_type );

		return $token_factory
			->assignment()
			->set_variable( $item_variable )
			->set_value( $load_fields );
	}

	/**
	 * @return array<string,string>
	 */
	protected static function generate_item_attributes( Layout_Settings $layout_settings ): array {
		if ( $layout_settings->is_classes_generation_enabled() ) {
			$bem_name = $layout_settings->get_bem_name();

			return array( 'class' => sprintf( '%s__item', $bem_name ) );
		}

		return array();
	}

	/**
	 * The fields of a Multiple Layout live under the item variable (e.g. 'post.title'), the Single ones are top-level.
	 */
	protected static function resolve_field_variable( Layout_Settings $layout_settings, Item_Settings $item_settings ): string {
		$field_id = $item_settings->field->get_template_field_id();

		return $layout_settings->is_multiple() ?
			join( Variable_Token::ITEM_PATH_SEPARATOR, array( $layout_settings->item_type, $field_id ) ) :
			$field_id;
	}

	protected static function generate_root_class( Token_Factory $token_factory, Layout_Settings $layout_settings ): Composite_Attribute {
		$parts = $layout_settings->is_classes_generation_enabled() ?
			self::resolve_root_parts( $token_factory, $layout_settings ) :
			array();

		return compose_attribute( $parts );
	}

	/**
	 * @return array<int,string|Variable_Token>
	 */
	protected static function resolve_root_parts( Token_Factory $token_factory, Layout_Settings $layout_settings ): array {
		$bem_name      = $layout_settings->get_bem_name();
		$variable_name = Hard_Layout_Cpt::variable_name();
		$parts         = array(
			$token_factory
				->variable( $variable_name )
				->add_item_path( 'classes' ),
			$bem_name,
		);

		// not necessary if the bemName is defined.
		$is_id_required = ! $layout_settings->has_unique_bem_name();

		if ( $is_id_required ) {
			$parts[] = sprintf( ' %s--id--', $bem_name );
			$parts[] = $token_factory
				->variable( $variable_name )
				->add_item_path( 'id' );
		}

		$parts[] = sprintf( ' %s--object-id--', $bem_name );
		$parts[] = $token_factory
			->variable( $variable_name )
			->add_item_path( 'object_id' );

		return $parts;
	}
}
