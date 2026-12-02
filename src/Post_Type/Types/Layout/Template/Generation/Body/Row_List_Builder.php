<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Body\Row\Row_Builder;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\Generation\Policy\Row_Policy;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Nested\Tokens\IF_Token;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;

final class Row_List_Builder {
	private Row_Builder $row_builder;
	private Row_Policy $row_policy;

	public function __construct( Row_Builder $row_builder, Row_Policy $row_policy ) {
		$this->row_builder = $row_builder;
		$this->row_policy  = $row_policy;
	}

	/**
	 * @return IF_Token[]
	 */
	public function compose_rows( Layout_Settings $layout_settings ): array {
		$rows = array();

		foreach ( $layout_settings->items as $item ) {
			$row = $this->compose_item_row( $layout_settings, $item );

			if ( $row instanceof IF_Token ) {
				$rows[] = $row;
			}
		}

		return $rows;
	}

	protected function compose_item_row( Layout_Settings $layout_settings, Item_Settings $item ): ?IF_Token {
		$field_meta = $item->field->get_field_meta();
		$row_type   = $this->row_policy->resolve_row_type( $field_meta );

		if ( is_string( $row_type ) ) {
			$field_id = self::resolve_field_variable( $layout_settings, $item );

			return $this->row_builder->compose_row_if(
				$row_type,
				$layout_settings,
				$item,
				$item->field,
				$field_meta,
				$field_id
			);
		}

		return null;
	}

	/**
	 * The fields of a Multiple Layout live under the item variable (e.g. 'post.title'), the Single ones are top-level.
	 */
	protected static function resolve_field_variable( Layout_Settings $layout_settings, Item_Settings $item_settings ): string {
		$field_id = $item_settings->field->get_template_field_id();

		$path_parts = array(
			$layout_settings->item_type,
			$field_id,
		);

		return $layout_settings->is_multiple() ?
			join( Variable_Token::ITEM_PATH_SEPARATOR, $path_parts ) :
			$field_id;
	}
}
