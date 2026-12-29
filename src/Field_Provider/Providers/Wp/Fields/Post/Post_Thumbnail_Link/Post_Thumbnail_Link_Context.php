<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail_Link;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Context\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Field_Context\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Generation\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Post_Thumbnail_Link_Context implements Field_Context_Provider {
	private Field_Context_Provider $image_provider;

	public function __construct( Field_Context_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$variables = $this->get_nested_variables( $field_context );

		return Variable_Description::object()
			->description( __( 'WordPress post featured image linking to the post.', 'acf-views' ) )
			->nested( $variables );
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	protected function get_nested_variables( Field_Context $field_context ): array {
		$image           = $this->image_provider->describe_template_variable( $field_context );
		$image_variables = $image->nested ?? array();

		$link_variables = array(
			Link_Field::TARGET => Variable_Description::string()
				->example( Variable_Description::EXAMPLE_TARGET )
				->description( __( 'Target attribute: _self or _blank.', 'acf-views' ) ),
			Post_Thumbnail_Link_Field::HREF => Variable_Description::string()->example( Variable_Description::EXAMPLE_URL )
				->description( __( 'Permalink of the post.', 'acf-views' ) ),
		);

		return array_merge( $image_variables, $link_variables );
	}
}
