<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Author_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;

final class Comment_Author_Name_Link_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$link_template = $this->link_field->get_template_provider();

		return $link_template->compose_html( $field_id, $markup_field_data );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		$link_template        = $this->link_field->get_template_provider();
		$is_with_link_wrapper = $link_template->is_with_field_wrapper( $layout_settings, $field_settings, $field_meta );
		$is_with_wrapper      = $layout_settings->is_with_unnecessary_wrappers || $is_with_link_wrapper;

		return $is_with_wrapper;
	}
}
