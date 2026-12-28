<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Items;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Post\Post_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Composite_Attribute;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Branch;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Statement_Token;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\compose_attribute;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Menu_Items_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$value_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );
		$item_var  = $token_factory->variable( 'menu_item' );

		$item_name = $item_var->get_name();
		$loop_body = $this->compose_loop_body( $field_id, $item_name, $markup_field_data );

		$loop = $token_factory
			->loop()
			->set_source_variable( $value_var )
			->set_item_variable( $item_var )
			->set_body( $loop_body );

		return array( $loop );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return true;
	}

	public function get_custom_field_wrapper_tag(): string {
		return 'ul';
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_internal_item_layout( string $item_id, Template_Field_Meta $markup_field_data ): array {
		$link_template = $this->link_field->get_template_provider();

		return $link_template->compose_html( $item_id, $markup_field_data );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_external_item_layout( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$id_var        = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::LAYOUT_ID );
		$object_id_var = $token_factory
			->variable( $item_id )
			->add_item_path( Markup_Field::VALUE );

		$cpt_name = Hard_Layout_Cpt::cpt_name();

		$shortcode = $token_factory
			->shortcode( $cpt_name )
			->set_attributes(
				array(
					'id'                          => $id_var,
					Post_Source_Parser::POSTS_ARG => $object_id_var,
				)
			);

		return array( $shortcode );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_loop_body( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$is_active_var        = $token_factory
			->variable( $item_id )
			->add_item_path( Menu_Items_Field::IS_ACTIVE );
		$is_child_active_var  = $token_factory
			->variable( $item_id )
			->add_item_path( Menu_Items_Field::IS_CHILD_ACTIVE );
		$is_active_comparison = $token_factory
			->comparison()
			->set_left_operand( $is_active_var )
			->set_comparison_or()
			->set_right_operand( $is_child_active_var );
		$children_branch      = $this->children_branch( $field_id, $item_id, $markup_field_data );
		$children_if          = $token_factory
			->if()
			->set_if_branch( $children_branch );

		$item_class = $this->compose_class( 'menu-item', 'menu-item--active', $is_active_comparison, $markup_field_data );
		$item_nodes = $this->compose_item_markup( $field_id, $item_id, $markup_field_data );

		$content_nodes = array_merge( $item_nodes, array( $children_if ) );

		$item = tag( 'li' )
			->attributes( array( 'class' => $item_class ) )
			->content( ...$content_nodes );

		return array( $item );
	}

	protected function children_branch( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): IF_Branch {
		$token_factory = $markup_field_data->get_token_factory();

		$children_var = $token_factory
			->variable( $item_id )
			->add_item_path( Menu_Items_Field::CHILDREN );

		$body = $this->compose_children( $field_id, $item_id, $markup_field_data );

		return $token_factory
			->if_branch()
			->set_condition( $children_var )
			->set_body( $body );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_children( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$field_context = $markup_field_data->get_context();

		$token_factory   = $markup_field_data->get_token_factory();
		$layout_settings = $field_context->get_layout_settings();
		$field_settings  = $field_context->get_field_settings();

		$item_class = $this->get_item_class(
			'sub-menu',
			$layout_settings,
			$field_settings
		);

		$children_var      = $token_factory
			->variable( $item_id )
			->add_item_path( Menu_Items_Field::CHILDREN );
		$sub_menu_item_var = $token_factory->variable( 'sub_menu_item' );

		$sub_menu_item_name = $sub_menu_item_var->get_name();
		$loop_body          = $this->compose_sub_loop_body( $field_id, $sub_menu_item_name, $markup_field_data );

		$loop = $token_factory
			->loop()
			->set_source_variable( $children_var )
			->set_item_variable( $sub_menu_item_var )
			->set_body( $loop_body );

		$tags = tag( 'ul' )
			->attributes( array( 'class' => $item_class ) )
			->content( $loop );

		return array( $tags );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_sub_loop_body( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$is_active_var = $token_factory
			->variable( $item_id )
			->add_item_path( Menu_Items_Field::IS_ACTIVE );

		$item_class = $this->compose_class( 'sub-menu-item', 'sub-menu-item--active', $is_active_var, $markup_field_data );
		$item_nodes = $this->compose_item_markup( $field_id, $item_id, $markup_field_data );

		$item = tag( 'li' )
			->attributes( array( 'class' => $item_class ) )
			->content( ...$item_nodes );

		return array( $item );
	}

	/**
	 * @return Composite_Attribute|string
	 */
	protected function compose_class(
		string $base_suffix,
		string $conditional_suffix,
		Statement_Token $condition,
		Template_Field_Meta $markup_field_data
	) {
		$field_context = $markup_field_data->get_context();
		$layout_data   = $field_context->get_layout_settings();

		if ( $layout_data->is_classes_generation_enabled() ) {
			return $this->compose_active_class( $base_suffix, $conditional_suffix, $condition, $markup_field_data );
		}

		return '';
	}

	protected function compose_active_class(
		string $base_suffix,
		string $conditional_suffix,
		Statement_Token $condition,
		Template_Field_Meta $markup_field_data
	): Composite_Attribute {
		$field_context = $markup_field_data->get_context();
		$token_factory = $markup_field_data->get_token_factory();
		$layout_data   = $field_context->get_layout_settings();
		$field_data    = $field_context->get_field_settings();

		$base_class        = $this->get_item_class( $base_suffix, $layout_data, $field_data );
		$conditional_class = $this->get_item_class( $conditional_suffix, $layout_data, $field_data );

		$accept_text   = sprintf( ' %s', $conditional_class );
		$accept_value  = $token_factory->literal( $accept_text );
		$decline_value = $token_factory->literal( '' );

		$active_class = $token_factory
			->conditional_value()
			->set_comparison( $condition )
			->set_accept_value( $accept_value )
			->set_decline_value( $decline_value );

		return compose_attribute( array( $base_class, $active_class ) );
	}
}
