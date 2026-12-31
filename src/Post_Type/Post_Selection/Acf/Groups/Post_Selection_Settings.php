<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta\Meta_Filter_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Tax\Tax_Filter_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Query_Settings;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Interfaces\FieldInfoInterface;

class Post_Selection_Settings extends Templated_Selection_Settings implements Query_Settings {
	// to fix the group name in case the class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'acf-card-data';
	const LOCATION_RULES    = array(
		array(
			'post_type == ' . Hard_Post_Selection_Cpt::NAME,
		),
	);

	const FIELD_MARKUP                    = 'markup';
	const FIELD_CSS_CODE                  = 'css_code';
	const FIELD_JS_CODE                   = 'js_code';
	const FIELD_QUERY_PREVIEW             = 'query_preview';
	const FIELD_PREVIEW_RESULTS           = 'preview_results';
	const FIELD_EXTRA_QUERY_ARGUMENTS     = 'extra_query_arguments';
	const FIELD_POST_TYPES                = 'post_types';
	const FIELD_POST_STATUSES             = 'post_statuses';
	const FIELD_ORDER_BY_META_FIELD_GROUP = 'order_by_meta_field_group';
	const FIELD_ORDER_BY_META_FIELD_KEY   = 'order_by_meta_field_key';
	const FIELD_CUSTOM_MARKUP             = 'custom_markup';
	const FIELD_ACF_VIEW_ID               = 'acf_view_id';
	const FIELD_BASIC_TAB                 = 'basic_tab';
	const FIELD_OUTPUT_TAB                = 'output_tab';
	const FIELD_PREVIEW_TAB               = 'preview_tab';
	const FIELD_TEMPLATE_TAB              = 'template_tab';
	const FIELD_CSS_AND_JS_TAB            = 'css_and_js_tab';
	const FIELD_DEVELOPER_TAB             = 'developer_tab';

	const UNIQUE_ID_PREFIX = 'card_';

	const ITEMS_SOURCE_CONTEXT_POSTS = 'context_posts';

	/**
	 * @label Selection Name
	 * @required 1
	 * @instructions The internal name of the Post Selection, visible on the list screen.
	 * @a-html-class advanced-views__title
	 * @a-order 10
	 */
	public string $title;
	/**
	 * @a-type tab
	 * @label Selection
	 * @a-order 20
	 */
	public bool $selection_tab;
	/**
	 * @label Posts Source
	 * @a-type select
	 * @instructions Posts Query: fetch posts by the filters in the tabs below. <br> Page context: use the posts of the page where this is inserted (archive, author, category).
	 * @choices {"posts_query":"Posts Query","context_posts":"Page context"}
	 * @default_value posts_query
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__has-template","operator": "==","value": "1"}]]
	 * @a-order 30
	 */
	public string $items_source;
	/**
	 * @a-type select
	 * @required 1
	 * @multiple 1
	 * @ui 1
	 * @label Post Types
	 * @instructions Only posts of the selected types are returned.
	 * @var string[]
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 40
	 */
	public array $post_types;
	/**
	 * @a-type select
	 * @required 1
	 * @multiple 1
	 * @ui 1
	 * @label Post Statuses
	 * @instructions Only posts with the selected statuses are returned.
	 * @default_value ["publish"]
	 * @var string[]
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 50
	 */
	public array $post_statuses;
	/**
	 * @required 1
	 * @label Posts Limit
	 * @instructions Maximum number of posts to return. Use -1 for no limit.
	 * @default_value -1
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 60
	 */
	public int $limit;
	/**
	 * @a-type post_object
	 * @return_format id
	 * @label Use Only These Posts
	 * @multiple 1
	 * @instructions Limits the query to the selected posts; the other filters apply within them. <br> Choose 'Order of selected posts' in 'Sort by' to keep your order.
	 * @var int[]
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 70
	 */
	public array $post_in;
	/**
	 * @a-type post_object
	 * @return_format id
	 * @label Exclude Posts
	 * @instructions Posts to skip, even if they match the filters. <br> Ignored when 'Use only these posts' is set.
	 * @multiple 1
	 * @var int[]
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 80
	 */
	public array $post_not_in;
	/**
	 * @a-type textarea
	 * @label Admin Note
	 * @instructions A private note, shown only in the Post Selections list.
	 * @a-order 85
	 */
	public string $description;
	/**
	 * @a-type tab
	 * @label Taxonomy Filters
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 90
	 */
	public bool $tax_filters_tab;
	/**
	 * @label Taxonomy Filters
	 * @a-no-tab 1
	 * @display seamless
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 100
	 */
	public Tax_Filter_Settings $tax_filter;

	/**
	 * @a-type tab
	 * @label Meta Filters
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 110
	 */
	public bool $meta_filters_tab;
	/**
	 * @a-no-tab 1
	 * @display seamless
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 120
	 */
	public Meta_Filter_Settings $meta_filter;

	/**
	 * @a-type tab
	 * @label Custom Filters
	 * @a-pro The field must be not required or have default value!
	 * @a-order 125
	 */
	public bool $developer_tab;
	/**
	 * @a-type textarea
	 * @label PHP Controller
	 * @instructions Return additional <a target='_blank' href='https://developer.wordpress.org/reference/classes/wp_query/#parameters'>WP_Query arguments</a>; they are merged over the filters above, so a returned key replaces the same one from the filters. <br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).
	 * @a-pro The field must be not required or have default value!
	 * @a-order 127
	 */
	public string $extra_query_arguments;

	/**
	 * @a-type tab
	 * @label Sorting
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 130
	 */
	public bool $sorting_tab;
	/**
	 * @a-type select
	 * @required 1
	 * @label Sort by
	 * @instructions Default: newest first (sticky posts may come first). <br> Meta value: sort by a custom field, chosen below. <br> Order of selected posts: keeps the order from 'Use only these posts'.
	 * @choices {"none":"Default","ID":"ID","menu_order":"Menu order","meta_value":"Meta value","meta_value_num":"Meta value (number)","author":"Author","title":"Title","name":"Slug","type":"Type","date":"Date","modified":"Modified","parent":"Parent","rand":"Random","comment_count":"Comment count","post__in":"Order of selected posts"}
	 * @default_value none
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 140
	 */
	public string $order_by;
	/**
	 * @a-type select
	 * @return_format value
	 * @required 1
	 * @ui 1
	 * @label Field Group
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__order-by","operator": "==","value": "meta_value"}],[{"field": "local_acf_views_acf-card-data__order-by","operator": "==","value": "meta_value_num"}]]
	 * @a-order 150
	 */
	public string $order_by_meta_field_group;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Field
	 * @required 1
	 * @instructions The field whose value is used for sorting. Posts without a value for it are left out of the results.
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__order-by","operator": "==","value": "meta_value"}],[{"field": "local_acf_views_acf-card-data__order-by","operator": "==","value": "meta_value_num"}]]
	 * @a-order 160
	 */
	public string $order_by_meta_field_key;
	/**
	 * @a-type select
	 * @required 1
	 * @label Sort Order
	 * @instructions Not applied for Random or Order of selected posts.
	 * @choices {"ASC":"Ascending","DESC":"Descending"}
	 * @default_value ASC
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 170
	 */
	public string $order;
	/**
	 * @label Ignore Sticky Posts
	 * @instructions Check to stop sticky posts from moving to the top of the first page. <a target='_blank' href='https://wordpress.org/support/article/sticky-posts/'>Learn more about Sticky Posts</a>.
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 180
	 */
	public bool $is_ignore_sticky_posts;

	/**
	 * @a-type tab
	 * @label Preview
	 * @a-order 181
	 */
	public bool $preview_tab;
	/**
	 * @a-type post_object
	 * @return_format 1
	 * @allow_null 1
	 * @label Context Post
	 * @instructions Optional. The post used as the page context in the preview, for Selections that depend on it (e.g. dynamic filter values). Update the Post Selection to refresh.
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 182
	 */
	public int $preview_context_post;
	/**
	 * @a-type message
	 * @label Results
	 * @instructions The first 20 matched posts.
	 * @message Click Save to preview the results.
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 183
	 */
	public string $preview_results;
	/**
	 * @a-type message
	 * @label WP_Query Preview
	 * @instructions The resulting WP_Query arguments (read-only). Update the Post Selection to refresh.
	 * @message Click Save to preview the query.
	 * @conditional_logic [[{"field": "local_acf_views_acf-card-data__items-source","operator": "!=","value": "context_posts"}]]
	 * @a-order 184
	 */
	public string $query_preview;

	/**
	 * @return array<string|int,mixed>
	 * @throws Exception
	 */
	public static function getGroupInfo(): array {
		$group_info = parent::getGroupInfo();
		$own_info   = array(
			'title' => __( 'Card settings', 'acf-views' ),
		);

		return array_merge( $group_info, $own_info );
	}

	/**
	 * @return string[]
	 */
	public function get_post_types(): array {
		return $this->post_types;
	}

	/**
	 * @return string[]
	 */
	public function get_post_statuses(): array {
		return $this->post_statuses;
	}

	public function is_ignore_sticky_posts(): bool {
		return $this->is_ignore_sticky_posts;
	}

	/**
	 * @return int[]
	 */
	public function get_post_in(): array {
		return $this->post_in;
	}

	/**
	 * @return int[]
	 */
	public function get_post_not_in(): array {
		return $this->post_not_in;
	}

	public function get_limit(): int {
		return $this->limit;
	}

	public function get_order(): string {
		return $this->order;
	}

	public function get_order_by(): string {
		return $this->order_by;
	}

	public function get_tax_filter(): Tax_Filter_Settings {
		return $this->tax_filter;
	}

	public function get_meta_filter(): Meta_Filter_Settings {
		return $this->meta_filter;
	}

	public function get_extra_query_arguments(): string {
		return $this->extra_query_arguments;
	}

	public function get_order_by_meta_acf_field_id(): string {
		return Field_Settings::get_field_id_by_key( $this->order_by_meta_field_key );
	}

	public function get_order_by_meta_field_key(): string {
		return $this->order_by_meta_field_key;
	}

	public function get_tag_name( string $prefix = '' ): string {
		$markup_name = Hard_Post_Selection_Cpt::markup_name();

		return parent::get_tag_name( $markup_name );
	}

	/**
	 * The Layout shortcode argument that uses the Selection as the source (a literal, as Layout is not an allowed dependency).
	 */
	public function get_layout_argument(): string {
		$unique_id = $this->get_unique_id( true );

		return sprintf( 'post-selections="%s"', $unique_id );
	}

	// @phpcs:ignore
	protected static function getFieldInfo( string $fieldName ): ?FieldInfoInterface {
		// @phpcs:ignore
		$field_info = parent::getFieldInfo( $fieldName );

		if ( $field_info instanceof FieldInfoInterface ) {
			self::customize_field_info( $field_info );
		}

		return $field_info;
	}

	protected static function customize_field_info( FieldInfoInterface $field_info ): void {
		switch ( $field_info->getName() ) {
			case self::FIELD_MARKUP:
				// the joined editor switcher tabs are the labels
				$field_info->setArgument( 'label', '' );
				break;
			case self::FIELD_EXTRA_QUERY_ARGUMENTS:
				$field_info->setArgument(
					'default_value',
					'<?php

declare(strict_types=1);
defined( "ABSPATH" ) || exit;

use Org\Wplake\Advanced_Views\Bridge\Controllers\Selection\Selection_Controller_Base;

return new class extends Selection_Controller_Base {

    public function get_query_arguments(): array
    {
        // https://developer.wordpress.org/reference/classes/wp_query/#parameters
        return [
            // "author" => get_current_user_id(),
        ];
    }

    public function filter_results(array $post_ids): array
    {
        // return $post_ids ?: [ 1 ]; // fallback posts
        return $post_ids;
    }

};
'
				);
				break;
		}
	}
}
