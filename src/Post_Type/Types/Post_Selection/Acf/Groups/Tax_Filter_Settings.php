<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Query\Core\Settings\Tax_Filter;

defined( 'ABSPATH' ) || exit;

class Tax_Filter_Settings extends Group implements Tax_Filter {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'tax-filter';

	/**
	 * @a-type select
	 * @ui 1
	 * @required 1
	 * @label Condition
	 * @instructions Controls how taxonomy rules will be joined within the taxonomy query
	 * @choices {"AND":"Match ALL","OR":"Match ANY"}
	 * @default_value AND
	 * @conditional_logic [[{"field": "local_acf_views_tax-filter__rules","operator": ">","value": "1"}]]
	 */
	public string $relation;
	/**
	 * @var Tax_Rule_Settings[]
	 * @item \Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Tax_Rule_Settings
	 * @label Taxonomy Filters
	 * @instructions Rules for the taxonomy query. Multiple rules are supported. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/filters/taxonomy-filters'>Read more</a> <br> If you want to see the query that was created by your input, update the Post Selection and reload the page. After have a look at the 'Query Preview' field in the 'Query' tab
	 * @button_label Add Rule
	 * @a-no-tab 1
	 * @layout block
	 */
	public array $rules;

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
