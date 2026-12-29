<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Context;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Variable\Field_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Field_Context;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable\Variable_Description;

defined( 'ABSPATH' ) || exit;

final class List_Context implements Field_Context_Provider {
	private string $description;
	/**
	 * @var array<string,Variable_Description>
	 */
	private array $item_variables;
	/**
	 * @var array<string,Variable_Description>
	 */
	private array $common_variables;
	/**
	 * @var array<string,Variable_Description>
	 */
	private array $external_item_variables;

	/**
	 * @param array<string,Variable_Description> $item_variables
	 * @param array<string,Variable_Description> $common_variables
	 * @param array<string,Variable_Description>|null $external_item_variables Used when an external Layout displays
	 *                                                                          the item, for fields supporting it
	 */
	public function __construct( string $description, array $item_variables, array $common_variables = array(), ?array $external_item_variables = null ) {
		$this->description             = $description;
		$this->item_variables          = $item_variables;
		$this->common_variables        = $common_variables;
		$this->external_item_variables = $external_item_variables ?? $item_variables;
	}

	public function describe_template_variable( Field_Context $field_context ): Variable_Description {
		$item_variables = $field_context->get_field_settings()->has_external_layout() ?
			$this->external_item_variables :
			$this->item_variables;
		$is_multiple    = $field_context->get_field_meta()->is_multiple();

		$variables = $is_multiple ?
			$this->get_multiple_variables( $item_variables ) :
			$this->get_single_variables( $item_variables );

		return Variable_Description::object()
			->description( $this->description )
			->nested( $variables );
	}

	/**
	 * @param array<string,Variable_Description> $item_variables
	 *
	 * @return array<string,Variable_Description>
	 */
	protected function get_multiple_variables( array $item_variables ): array {
		$list_variables = array(
			Markup_Field::VALUE           => Variable_Description::list()
				->description( __( 'Selected items.', 'acf-views' ) )
				->nested( $item_variables ),
			List_Field::OPTIONS_DELIMITER => Variable_Description::string()
				->description( __( 'Delimiter to print between the items.', 'acf-views' ) ),
		);

		return array_merge( $list_variables, $this->common_variables );
	}

	/**
	 * @param array<string,Variable_Description> $item_variables
	 *
	 * @return array<string,Variable_Description>
	 */
	protected function get_single_variables( array $item_variables ): array {
		$value_variables = array(
			Markup_Field::VALUE => Variable_Description::list()
				->description( __( 'Empty list when nothing is selected.', 'acf-views' ) ),
		);

		return array_merge(
			$value_variables,
			$item_variables,
			$this->common_variables
		);
	}
}
