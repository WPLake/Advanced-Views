<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Field_Choice_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Item_Type;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use WP_Post;

final class Layout_Group_Filter_Provider implements Page_Context_Provider {
	protected Field_Choice_Provider $choice_provider;

	public function __construct( Field_Choice_Provider $choice_provider ) {
		$this->choice_provider = $choice_provider;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'groupFilter' => array(
				'typeSelectId'   => Layout_Settings::getAcfFieldName( 'item_type' ),
				'groupSelectId'  => Item_Settings::getAcfFieldName( Item_Settings::FIELD_GROUP ),
				'groupItemTypes' => $this->compose_group_item_types(),
			),
		);
	}

	/**
	 * A custom Layout isn't bound to a data kind, so it keeps every group.
	 *
	 * @return array<string, string[]>
	 */
	protected function compose_group_item_types(): array {
		$group_item_types = $this->choice_provider->get_group_item_types();

		return array_map(
			fn( array $item_types ) => array_merge( $item_types, array( Item_Type::CUSTOM ) ),
			$group_item_types
		);
	}
}
