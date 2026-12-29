<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Attachment_Video;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\Context\Template_Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Field_Template_Provider;
use function Org\Wplake\Advanced_Views\Template\Html\tag;

final class Post_Attachment_Video_Template implements Field_Template_Provider {
	use Template_Provider_Base;

	public function compose_html( string $field_id, Template_Field_Meta $markup_field_data ): array {
		$token_factory = $markup_field_data->get_token_factory();

		$src_var  = $token_factory
			->variable( $field_id )
			->add_item_path( Markup_Field::VALUE );
		$type_var = $token_factory
			->variable( $field_id )
			->add_item_path( Post_Attachment_Video::MIME_TYPE );

		$video_class = $this->get_field_class( 'element', $markup_field_data );

		$video_attributes  = array(
			'class'    => $video_class,
			'controls' => true,
		);
		$source_attributes = array(
			'src'  => $src_var,
			'type' => $type_var,
		);

		$source_tag = tag( 'source' )->attributes( $source_attributes );
		$video_tag  = tag( 'video' )
			->attributes( $video_attributes )
			->content( $source_tag );

		return array( $video_tag );
	}

	public function is_with_field_wrapper(
		Layout_Settings $layout_settings,
		Field_Settings $field_settings,
		Field_Meta $field_meta
	): bool {
		return false;
	}
}
