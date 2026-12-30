<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Meta_Filter;

defined( 'ABSPATH' ) || exit;

class Meta_Filter_Settings extends Group implements Meta_Filter {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'meta-filter';

	/**
	 * @var Meta_Rule_Settings[]
	 * @item \Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta\Meta_Rule_Settings
	 * @label Meta Filters
	 * @instructions Filters define which posts match. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/filters/meta-filters'>Read more</a> <br> To see the resulting query, update the Post Selection and check 'Query arguments' in the 'Preview' tab.
	 * @button_label Add Meta Filter
	 * @a-no-tab 1
	 * @layout block
	 */
	public array $rules;
	/**
	 * @a-type select
	 * @ui 1
	 * @required 1
	 * @label Filter Policy
	 * @instructions All: a post must satisfy every filter. Any: at least one filter is enough.
	 * @choices {"AND":"Match All Filters","OR":"Match Any Filter"}
	 * @default_value AND
	 * @conditional_logic [[{"field": "local_acf_views_meta-filter__rules","operator": ">","value": "1"}]]
	 */
	public string $relation;

	public function get_relation(): string {
		return $this->relation;
	}

	/**
	 * @return Meta_Rule_Settings[]
	 */
	public function get_rules(): array {
		return $this->rules;
	}
}
