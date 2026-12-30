<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Meta_Rule;

defined( 'ABSPATH' ) || exit;

class Meta_Rule_Settings extends Group implements Meta_Rule {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'meta-rule';

	/**
	 * @var Meta_Field_Settings[]
	 * @item \Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta\Meta_Field_Settings
	 * @button_label Add Filter Condition
	 * @label Filter Conditions
	 * @instructions Field conditions of this filter.
	 * @a-no-tab 1
	 * @required 1
	 */
	public array $fields;
	/**
	 * @a-type select
	 * @ui 1
	 * @required 1
	 * @label Condition Policy
	 * @instructions All: a post must meet every condition above. Any: at least one is enough. <br> Filters themselves are combined by the outer 'Filter Policy' option.
	 * @choices {"AND":"Match All Conditions","OR":"Match Any Condition"}
	 * @default_value AND
	 * @conditional_logic [[{"field": "local_acf_views_meta-rule__fields","operator": ">","value": "1"}]]
	 */
	public string $relation;

	public function get_relation(): string {
		return $this->relation;
	}

	/**
	 * @return Meta_Field_Settings[]
	 */
	public function get_fields(): array {
		return $this->fields;
	}
}
