<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Comment\Comment_Author_Name_Link;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Links\Link\Link_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Template\Template_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Variable_Provider;

final class Comment_Author_Name_Link_Field implements Markup_Field {
	use Markup_Field_Base;

	protected Link_Field $link_field;

	public function __construct( Link_Field $link_field ) {
		$this->link_field = $link_field;
	}

	public function get_template_provider(): Template_Provider {
		return new Comment_Author_Name_Link_Template_Provider( $this->link_field );
	}

	public function get_variable_provider(): Variable_Provider {
		return new Comment_Author_Name_Link_Variable_Provider( $this->link_field );
	}

	public function get_context_provider(): Context_Provider {
		return $this->link_field->get_context_provider();
	}
}
