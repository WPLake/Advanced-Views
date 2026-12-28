<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Comments;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Integration\Shortcode\Types\Comment\Comment_Source_Parser;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Post_Comments_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$value_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );

		$item_var = $token_factory->variable( 'comment_item' );

		$item_name  = $item_var->get_name();
		$item_nodes = $this->compose_item( $field_id, $item_name, $markup_field_data );

		$loop = $token_factory
			->loop()
			->set_source_variable( $value_var )
			->set_item_variable( $item_var )
			->set_body( $item_nodes );

		return array( $loop );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return true;
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_internal_item_layout( string $item_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$comment_attributes = array( 'class' => $this->get_field_class( 'comment', $markup_field_data ) );
		$author_attributes  = array( 'class' => $this->get_field_class( 'comment-author-name', $markup_field_data ) );
		$content_attributes = array( 'class' => $this->get_field_class( 'comment-content', $markup_field_data ) );

		$author_name_var = $token_factory
			->variable( $item_id )
			->add_item_path( Post_Comments_Field::AUTHOR_NAME );
		$author_name     = tag( 'div' )
			->attributes( $author_attributes )
			->content( $author_name_var );

		// escaped by default, even we query approved comments -
		// reason is that HTML expectations in comments is rather an exception, than a rule.
		$content_var = $token_factory
			->variable( 'comment_item' )
			->add_item_path( Post_Comments_Field::CONTENT );
		$content     = tag( 'div' )
			->attributes( $content_attributes )
			->content( $content_var );

		$tags = tag( 'div' )
			->attributes( $comment_attributes )
			->content( $author_name, $content );

		return array( $tags );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_external_item_layout( string $field_id, string $item_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$id_var         = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::LAYOUT_ID );
		$comment_id_var = $token_factory
			->variable( $item_id )
			->add_item_path( Post_Comments_Field::COMMENT_ID );

		$cpt_name = Hard_Layout_Cpt::cpt_name();

		$shortcode = $token_factory
			->shortcode( $cpt_name )
			->set_attributes(
				array(
					'id'                                => $id_var,
					Comment_Source_Parser::COMMENTS_ARG => $comment_id_var,
				)
			);

		return array( $shortcode );
	}
}
