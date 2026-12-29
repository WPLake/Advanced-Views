<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Link_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$target_var = $token_factory
			->variable( $field_id )
			->add_item_path( Link_Field::TARGET );

		$href_var = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );

		$link_label_var = $token_factory
			->variable( $field_id )
			->add_item_path( Link_Field::LINK_LABEL );

		$title_var = $token_factory
			->variable( $field_id )
			->add_item_path( Link_Field::TITLE );

		$link_attributes = array(
			'target' => $target_var,
			'class'  => $this->get_field_class( 'link', $markup_field_data ),
			'href'   => $href_var,
		);

		$link_content = $token_factory
			->comparison()
			->set_left_operand( $link_label_var )
			->set_comparison_empty()
			->set_right_operand( $title_var );

		$link_tag = tag( 'a' )
			->attributes( $link_attributes )
			->content( $link_content );

		return array( $link_tag );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return $layout_settings->is_with_unnecessary_wrappers;
	}
}
