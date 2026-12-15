<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Query\Core\Settings\Tax_Rule;

defined( 'ABSPATH' ) || exit;

class Tax_Rule_Settings extends Group implements Tax_Rule {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'tax-rule';

	/**
	 * @a-type select
	 * @ui 1
	 * @required 1
	 * @label Match Items
	 * @instructions ALL: a post must match every taxonomy below. ANY: at least one is enough. <br> Rules themselves are combined by the filter's 'Match rules' option.
	 * @choices {"AND":"Match ALL","OR":"Match ANY"}
	 * @default_value AND
	 * @conditional_logic [[{"field": "local_acf_views_tax-rule__taxonomies","operator": ">","value": "1"}]]
	 */
	public string $relation;
	/**
	 * @var Tax_Field_Settings[]
	 * @item \Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Tax_Field_Settings
	 * @button_label Add Taxonomy
	 * @label Taxonomies
	 * @instructions Taxonomy conditions grouped in this rule.
	 * @a-no-tab 1
	 * @required 1
	 */
	public array $taxonomies;

	public function get_relation(): string {
		return $this->relation;
	}

	/**
	 * @return Tax_Field_Settings[]
	 */
	public function get_terms(): array {
		return $this->taxonomies;
	}
}
