<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Thumbnail_Link;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class Post_Thumbnail_Link_Context implements Field_Context_Provider {
	private Field_Context_Provider $image_provider;

	public function __construct( Field_Context_Provider $image_provider ) {
		$this->image_provider = $image_provider;
	}

	/**
	 * @return array<string,Variable_Description>
	 */
	public function describe_template_variables( Field_Context $field_context ): array {
		$link_variables = array(
			Link_Field::TARGET => Variable_Description::string()
				->description( 'Value of the target attribute: _self or _blank.' ),
			Post_Thumbnail_Link_Field::HREF => Variable_Description::string()
				->description( 'Permalink of the post.' ),
		);

		return array_merge( $this->image_provider->describe_template_variables( $field_context ), $link_variables );
	}
}
