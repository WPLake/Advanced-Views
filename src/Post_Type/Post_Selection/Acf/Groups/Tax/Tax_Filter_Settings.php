<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Tax;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Tax_Filter;

defined( 'ABSPATH' ) || exit;

class Tax_Filter_Settings extends Group implements Tax_Filter {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'tax-filter';

	/**
	 * @var Tax_Rule_Settings[]
	 * @item \Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Tax\Tax_Rule_Settings
	 * @label Taxonomy Filters
	 * @instructions Filters define which posts match. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/filters/taxonomy-filters'>Read more</a> <br> To see the resulting query, update the Post Selection and check 'Query arguments' in the 'Preview' tab.
	 * @button_label Add Taxonomy Filter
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
	 * @conditional_logic [[{"field": "local_acf_views_tax-filter__rules","operator": ">","value": "1"}]]
	 */
	public string $relation;

	public function get_relation(): string {
		return $this->relation;
	}

	/**
	 * @return Tax_Rule_Settings[]
	 */
	public function get_rules(): array {
		return $this->rules;
	}
}
