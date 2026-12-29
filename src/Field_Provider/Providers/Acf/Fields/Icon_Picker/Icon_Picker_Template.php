<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Acf\Fields\Icon_Picker;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Template\Html\Html_Tag;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Conditional\Comparison_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Branch;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

/**
 * @phpstan-import-type Html_Node from Html_Tag
 */
final class Icon_Picker_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	private Markup_Field $image_field;

	public function __construct( Markup_Field $image_field ) {
		$this->image_field = $image_field;
	}

	/**
	 * @return Html_Node[]
	 */
	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$dashicons_branch     = $this->compose_dashicons_branch( $field_id, $markup_field_data );
		$media_library_branch = $this->compose_media_library_branch( $field_id, $markup_field_data );
		$custom_image_branch  = $this->compose_custom_image_branch( $field_id, $markup_field_data );

		$if_token = $token_factory
			->if()
			->set_if_branch( $dashicons_branch )
			->set_elseif_branch( $media_library_branch )
			->set_else_branch( $custom_image_branch );

		return array( $if_token );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return false;
	}

	protected function compose_dashicons_branch( string $field_id, Template_Field_Meta $markup_field_data ): IF_Branch {
		$token_factory = $markup_field_data->get_token_factory();

		$condition = self::type_comparison( 'dashicons', $field_id, $markup_field_data );
		$body      = $this->compose_icon_markup( $field_id, $markup_field_data );

		return $token_factory
			->if_branch()
			->set_condition( $condition )
			->set_body( $body );
	}

	protected function compose_media_library_branch( string $field_id, Template_Field_Meta $markup_field_data ): IF_Branch {
		$token_factory = $markup_field_data->get_token_factory();

		$condition = self::type_comparison( 'media_library', $field_id, $markup_field_data );
		$body      = $this->compose_icon_image_markup( $field_id, $markup_field_data );

		return $token_factory
			->if_branch()
			->set_condition( $condition )
			->set_body( $body );
	}

	protected function compose_custom_image_branch( string $field_id, Template_Field_Meta $markup_field_data ): IF_Branch {
		$token_factory = $markup_field_data->get_token_factory();

		$body = $this->compose_custom_image_markup( $field_id, $markup_field_data );

		return $token_factory
			->if_branch()
			->set_body( $body );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_icon_markup( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$icon_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );

		$icon_class = $this->get_field_class( 'icon', $markup_field_data );

		$attributes = array(
			'class' => array(
				$icon_class,
				'dashicons',
				$icon_var,
			),
		);

		$tag = tag( 'i' )->attributes( $attributes );

		return array( $tag );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_icon_image_markup( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$image_template = $this->image_field->get_template_provider();

		return $image_template->compose_html( $field_id, $markup_field_data );
	}

	/**
	 * @return Html_Node[]
	 */
	protected function compose_custom_image_markup( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$src_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );

		$image_class = $this->get_field_class( 'icon', $markup_field_data );

		$attributes = array(
			'class'   => $image_class,
			'src'     => $src_var,
			'loading' => 'lazy',
			'alt'     => 'icon',
		);

		$tag = tag( 'img' )->attributes( $attributes );

		return array( $tag );
	}

	protected static function type_comparison( string $type, string $field_id, Template_Field_Meta $markup_field_data ): Comparison_Token {
		$token_factory = $markup_field_data->get_token_factory();
		$type_var      = $token_factory
			->variable( $field_id )
			->add_item_path( Icon_Picker_Field::TYPE );
		$type_literal  = $token_factory->literal( $type );

		return $token_factory
			->comparison()
			->set_left_operand( $type_var )
			->set_comparison_equal()
			->set_right_operand( $type_literal );
	}
}
