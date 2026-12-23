<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Acf\Groups\Mount_Point_Settings;
use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Interfaces\FieldInfoInterface;

class Layout_Settings extends Cpt_Settings {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME          = self::GROUP_NAME_PREFIX . 'view';
	const LOCATION_RULES             = array(
		array(
			'post_type == ' . Hard_Layout_Cpt::NAME,
		),
	);
	const FIELD_GROUP                = 'group';
	const FIELD_PARENT_FIELD         = 'parent_field';
	const FIELD_MARKUP               = 'markup';
	const FIELD_CSS_CODE             = 'css_code';
	const FIELD_JS_CODE              = 'js_code';
	const FIELD_CUSTOM_MARKUP        = 'custom_markup';
	const FIELD_PHP_VARIABLES        = 'php_variables';
	const FIELD_TEMPLATE_TAB         = 'template_tab';
	const FIELD_FRONTEND_TAB         = 'frontend_tab';
	const FIELD_PREVIEW_TAB          = 'preview_tab';
	const FIELD_SOURCE_TAXONOMIES    = 'source_taxonomies';
	const FIELD_SOURCE_MENUS         = 'source_menus';
	const FIELD_SOURCE_ROLES_WITH    = 'source_roles_with';
	const FIELD_SOURCE_ROLES_WITHOUT = 'source_roles_without';
	const ITEM_TYPE_POST             = 'post';
	const ITEM_TYPE_USER             = 'user';
	const ITEM_TYPE_TERM             = 'term';
	const ITEM_TYPE_COMMENT          = 'comment';
	const ITEM_TYPE_MENU             = 'menu';
	const ITEM_TYPE_OPTIONS          = 'options';
	const ITEM_TYPE_CUSTOM           = 'custom';
	const ITEM_FORMAT_SINGLE         = 'single';
	const ITEM_FORMAT_MULTIPLE       = 'multiple';
	/**
	 * Item type => the template variable holding the items of a multiple-items Layout.
	 */
	const ITEMS_VARIABLES             = array(
		self::ITEM_TYPE_POST    => 'posts',
		self::ITEM_TYPE_USER    => 'users',
		self::ITEM_TYPE_TERM    => 'terms',
		self::ITEM_TYPE_COMMENT => 'comments',
		self::ITEM_TYPE_MENU    => 'menus',
	);
	const SOURCE_TYPE_CONTEXT         = 'context';
	const SOURCE_TYPE_DEFINED         = 'defined';
	const POST_FIELD_IS_HAS_GUTENBERG = 'post_mime_type';
	// keep the WP format 'image/jpg' to use WP_Query without issues.
	const POST_VALUE_IS_HAS_GUTENBERG = 'block/block';
	const UNIQUE_ID_PREFIX            = 'view_';
	const MAGIC_CSS_SELECTOR          = 'layout';

	/**
	 * @label Layout Name
	 * @required 1
	 * @instructions The internal name of the Layout, visible on the list screen.
	 * @a-html-class advanced-views__title
	 */
	public string $title;

	/**
	 * @a-type tab
	 * @label Layout
	 */
	public bool $layout_tab;

	/**
	 * @a-type select
	 * @label Type
	 * @instructions The kind of data the Layout displays.
	 * @choices {"post":"Post (of any type)","user":"User","term":"Term (of any taxonomy)","comment":"Comment","menu":"Menu","options":"Options Page","custom":"Custom (e.g. nested repeater row)"}
	 * @default_value post
	 */
	public string $item_type;
	/**
	 * @a-type select
	 * @label Display Format
	 * @instructions Single: renders one item. <br> Multiple: renders all items from a list.
	 * @choices {"single":"Single Item","multiple":"Multiple Items"}
	 * @default_value single
	 * @conditional_logic [[{"field": "local_acf_views_view__item-type","operator": "!=","value": "custom"}, {"field": "local_acf_views_view__item-type","operator": "!=","value": "options"}]]
	 */
	public string $item_format;

	/**
	 * @item \Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Item_Settings
	 * @var Item_Settings[]
	 * @label Item Fields
	 * @instructions Assigned fields automatically loaded into the template. <br> Tip: drag the number column to reorder.
	 * @button_label Add Field
	 * @collapsed local_acf_views_field__key
	 * @a-no-tab 1
	 */
	public array $items;

	/**
	 * @a-type textarea
	 * @label Admin Note
	 * @instructions Add a short note about this Layout's purpose. <br> Note: only shown on the Layouts list in the admin.
	 */
	public string $description;
	/**
	 * @a-type select
	 * @label Register Custom Gutenberg Block
	 * @instructions Registers this Layout as its own <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/features/custom-gutenberg-blocks'>custom Gutenberg block</a>, built with the selected vendor (ACF, Meta Box or Pods). <br><br> Note: this is separate from the built-in Advanced Views block.
	 * @choices {"off":"Off","acf":"ACF Block","meta-box":"Meta Box Block","pods":"Pods Block"}
	 * @default_value off
	 * @conditional_logic [[{"field": "local_acf_views_view__item-type","operator": "==","value": "custom"}]]
	 * @a-pro The field must be not required or have default value!
	 */
	public string $gutenberg_block_vendor;
	/**
	 * @a-type select
	 * @return_format value
	 * @allow_null 1
	 * @ui 1
	 * @label Parent Field Group (only for nested Repeater or Flexible)
	 * @instructions Choose a Parent group when setting up Nested repeater or Flexible layout.
	 * @conditional_logic [[{"field": "local_acf_views_view__item-type","operator": "==","value": "custom"}]]
	 */
	public string $group;
	/**
	 * @a-type select
	 * @return_format value
	 * @allow_null 1
	 * @label Parent Field
	 * @instructions The <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/layout/group-field'>group</a>, <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/layout/repeater-field'>repeater</a> or <a target='_blank' href='https://wplake.gitbook.io/advanced-views/field-types/layout/flexible-field'>flexible</a> field this Layout renders. Fill it in only for nested (internal) Layouts.
	 * @a-pro The field must be not required or have default value!
	 * @conditional_logic [[{"field": "local_acf_views_view__group","operator": "!=","value": ""}, {"field": "local_acf_views_view__item-type","operator": "==","value": "custom"}]]
	 */
	public string $parent_field;

	/**
	 * @a-type tab
	 * @label Template
	 */
	public bool $template_tab;
	/**
	 * @a-type textarea
	 * @label (read-only)
	 * @instructions The Default Template is regenerated on every save and used until you write a Custom Template. Use it as a reference for your own. <br><br> <strong>Full-Screen Mode:</strong> Click the brackets icon on the right to expand the editor. <br> <strong>Format Code:</strong> Press <strong>Ctrl (Cmd) + Alt + L</strong> to automatically format the code. <br> <strong>Search &amp; Replace:</strong> Press <strong>Ctrl + F</strong> to search for or replace text.
	 */
	public string $custom_markup;
	/**
	 * @a-type textarea
	 * @disabled 1
	 * @a-html-class acf-views__field--joined-hidden
	 */
	public string $markup;
	/**
	 * @a-type textarea
	 * @label PHP Controller
	 * @instructions By customizing the PHP Controller instance you can add extra variables to the template and define the AJAX and REST API handlers. <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/code-fields/layout-controller'>Read more</a> <br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).
	 */
	public string $php_variables;
	/**
	 * @a-type true_false
	 * @label Render When All Field Values Are Empty
	 * @instructions By default the Layout is skipped when none of its fields has a value. <br> Enable it to render anyway, e.g. when the template has its own logic or output.
	 */
	public bool $is_render_when_empty;
	/**
	 * @a-type select
	 * @label Template Engine
	 * @instructions Choose one of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/features/smart-templates'>supported template engines</a>, which will be used for this Layout.
	 * @default_value twig
	 */
	public string $template_engine;
	/**
	 * @a-type select
	 * @label Web Component Type
	 * @instructions Wraps the Layout in a <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/code-fields/javascript-code'>web component</a> (custom element), so the JavaScript code can use <code>this</code> for the current instance. The Shadow DOM options also isolate the CSS. <br><br> Set it to 'None' to use the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/component-options/interactivity-api'>WP Interactivity API</a>.
	 * @choices {"classic":"Classic (no CSS isolation)","shadow_root_template":"Declarative Shadow DOM (CSS isolated, server-side)","shadow_dom":"JS Shadow DOM (CSS isolated, client-side)","none":"None"}
	 * @default_value classic
	 */
	public string $web_component;
	/**
	 * @a-type true_false
	 * @label Preserve Unnecessary Wrappers
	 * @instructions By default, empty wrappers in the markup are skipped to optimize the output. For example, the '__row' wrapper will be skipped if there is no field label. <br> Enable this feature if you need all the wrappers in the output.
	 */
	public bool $is_with_unnecessary_wrappers;
	/**
	 * @a-type accordion
	 * @label Class Naming
	 * @open 0
	 * @multi_expand 0
	 * @endpoint 0
	 */
	public bool $classes_accordion;
	/**
	 * @a-type select
	 * @label Classes Generation
	 * @instructions Whether the Default Template gets BEM classes.
	 * @choices {"bem":"BEM style","none":"None"}
	 * @default_value bem
	 */
	public string $classes_generation;
	/**
	 * @label BEM Block Name
	 * @instructions The <a target='_blank' href='https://getbem.com/introduction/'>BEM</a> block name used in the markup and in the CSS shortcuts. Leave empty for the default ('avf-layout').
	 */
	public string $bem_name;
	/**
	 * @label CSS Classes
	 * @instructions Add a class name without a dot (e.g. “class-name”) or multiple classes with single space as a delimiter (e.g. “class-name1 class-name2”). <br> These classes are added to the wrapping HTML element. <a target='_blank' href='https://www.w3schools.com/cssref/sel_class.asp'>Learn more about CSS Classes</a>.
	 */
	public string $css_classes;
	/**
	 * @a-type true_false
	 * @label Add Type-Based Classes
	 * @instructions By default, the field name is added as a prefix to all inner classes. For example, the image within the 'avatar' field will have the '__avatar-image' class. <br> Enabling this setting adds the generic class as well, such as '__image'. This feature can be useful if you want to apply styles based on field types.
	 */
	public bool $is_with_common_classes;
	/**
	 * @a-type accordion
	 * @endpoint 1
	 */
	public bool $classes_accordion_end;
	/**
	 * @a-type true_false
	 * @label Use the Post ID as the Layout ID in the Markup (Legacy)
	 * @instructions Note: For backward compatibility purposes only. Enable this option if you have external CSS selectors that rely on outdated digital IDs.
	 * @a-deprecated This argument is used just to hide the field from the UI
	 */
	public bool $is_markup_with_digital_id;

	/**
	 * @a-type tab
	 * @label Frontend
	 */
	public bool $frontend_tab;
	/**
	 * @a-type textarea
	 * @label CSS Snippet
	 * @instructions Your CSS rules. They are added within &lt;style&gt;&lt;/style&gt; tags only to pages that contain this Layout. <br><br> Press Ctrl (Cmd) + Alt + L to format the code; Ctrl + F to search/replace; Ctrl + Space for autocomplete. <br><br> Magic shortcuts: <br><br>  1. '#layout' as a unique instance selector, will be replaced with '.avf-layout--id--{x}' <br> 2. '#layout__' as a full element selector, so '#layout__element' will be replaced with '.avf-layout--id--{x} .avf-layout__element' <br> 3. '#this' as a short element selector, so '#this__element' will be replaced with '.avf-layout__element' <br> Note: all the shortcuts are compatible with the BEM name option.
	 */
	public string $css_code;
	/**
	 * @a-type textarea
	 * @label JavaScript Snippet
	 * @instructions Your JavaScript code: configure libraries or add custom logic. <br><br> By default the Layout is a <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/code-fields/javascript-code'>web component</a>: the code runs once per instance, and <code>this</code> is the current instance. <br><br> If the Web Component Type is 'None', the code is plain JavaScript, e.g. for the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/layouts/component-options/interactivity-api'>WP Interactivity API</a>. <br><br> It is added within &lt;script type='module'&gt;&lt;/script&gt; tags only to pages that contain this Layout. <br><br> Press Ctrl (Cmd) + Alt + L to format the code. Press Ctrl + F to search (or replace).
	 * @a-pro The field must be not required or have default value!
	 */
	public string $js_code;

	/**
	 * @a-type tab
	 * @label Preview
	 */
	public bool $preview_tab;
	/**
	 * @a-type message
	 * @label Preview Notes
	 * @message The preview uses the current shortcode configuration – <strong>see the "Embedding" tab</strong>. <br> Click Save to refresh the preview. You can resize the preview box by dragging its bottom-right corner. <br><br> <strong>Limitations</strong>: <br> 1. Contextless: unlike the frontend, the preview does not have access to a context post, so <strong>define a source explicitly</strong>. <br> 2. This preview is a visualizer: it doesn’t include the site styles, so the front look will differ in styles.
	 */
	public string $preview_info;
	/**
	 * @a-type message
	 * @label Preview
	 * @message <div id="av-layout-preview"></div>
	 */
	public string $preview_container;

	/**
	 * @a-type tab
	 * @label Permissions
	 * @a-order 2
	 */
	public bool $permissions_tab;
	/**
	 * @a-type message
	 * @label Permissions
	 * @message You can restrict the Layout's visibility by user role: role-based access is checked server-side, before rendering, ensuring that no HTML is ever delivered to other users. <br> By default, the Layout is visible to all the users.
	 * @a-order 2
	 */
	public string $visibility_fields;
	/**
	 * @a-type select
	 * @multiple 1
	 * @ui 1
	 * @return_format value
	 * @label Show Only To Roles
	 * @instructions The Layout is shown only to users with the selected roles. Leave empty for no restriction.
	 * @var string[]
	 * @a-order 2
	 */
	public array $source_roles_with;
	/**
	 * @a-type select
	 * @multiple 1
	 * @ui 1
	 * @return_format value
	 * @label Hide from Roles
	 * @instructions The Layout is hidden from users with the selected roles. Leave empty for no restriction.
	 * @var string[]
	 * @a-order 2
	 */
	public array $source_roles_without;

	/**
	 * @a-type tab
	 * @label Binding
	 * @a-order 2
	 */
	public bool $persistent_mounting_tab;
	/**
	 * @a-type message
	 * @label Binding Notes
	 * @message Embedding a shortcode is the recommended integration method. However, placing it in the exact location may sometimes be difficult — <br> for example, when a plugin or page builder doesn’t allow editing a particular section or provide a suitable hook. <br><br> Bindings provide an alternative by defining locations where the Layout shortcode is automatically inserted <a target='_blank' href='https://developer.wordpress.org/reference/hooks/the_content/'>during page rendering</a>.
	 * @a-order 2
	 */
	public string $mount_info;
	/**
	 * @item \Org\Wplake\Advanced_Views\Acf\Groups\Mount_Point_Settings
	 * @var Mount_Point_Settings[]
	 * @label Bindings
	 * @instructions Automatically inserts this Layout's shortcode into the content (<code>the_content</code>) of single posts, in the main loop only. Use it where you can't place the shortcode by hand. <a target="_blank" href="https://wplake.gitbook.io/advanced-views/display-content/mount-points-pro">Read more</a>
	 * @button_label Add Binding
	 * @a-no-tab 1
	 * @layout block
	 * @a-order 2
	 */
	public array $mount_points;

	/**
	 * @a-type tab
	 * @label Embedding
	 * @a-order 2
	 */
	public bool $embedding_shortcode;
	/**
	 * @a-type message
	 * @label Embedding Notes
	 * @message Layout embedding happens via a shortcode, and its arguments control the data source, allowing the same Layout to be loaded from different sources. <br> After saving and copying the shortcode from the sidebar, you can change the settings again: the same Layout can be loaded from various sources and have multiple shortcode versions.
	 * @a-order 2
	 */
	public string $shortcode_arguments;
	/**
	 * @a-type select
	 * @label Source Type
	 * @instructions 'Context-driven' takes the item(s) from the current context (the current page, user or loop item, the main query posts). 'Defined' sets the source explicitly in the shortcode.
	 * @choices {"context":"Context-driven","defined":"Defined"}
	 * @default_value context
	 * @conditional_logic [[{"field": "local_acf_views_view__item-type","operator": "!=","value": "custom"}]]
	 * @a-order 2
	 */
	public string $source_type;
	/**
	 * @label Options Page
	 * @instructions Slug of the options page to load the fields from. Leave empty to use the default 'options' page.
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "options"}]]
	 * @a-order 2
	 */
	public string $source_options_page;
	/**
	 * @a-type av_ajax_select
	 * @source post-selections
	 * @multiple 1
	 * @label Post Selections
	 * @instructions The posts of the selected Post Selections are displayed in the given order, without de-duplication. Can't be combined with the 'Posts' field.
	 * @var string[]
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "post"}]]
	 * @a-order 2
	 */
	public array $source_post_selections;
	/**
	 * @a-type post_object
	 * @return_format id
	 * @multiple 1
	 * @label Posts
	 * @instructions Specific posts (Pages, CPT items, Products). Can't be combined with the 'Post Selections' field.
	 * @var int[]
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "post"}]]
	 * @a-order 2
	 */
	public array $source_posts;
	/**
	 * @a-type user
	 * @return_format id
	 * @multiple 1
	 * @label Users
	 * @instructions Specific users.
	 * @var int[]
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "user"}]]
	 * @a-order 2
	 */
	public array $source_users;
	/**
	 * @a-type select
	 * @multiple 1
	 * @ui 1
	 * @return_format value
	 * @label Taxonomies
	 * @instructions All the terms of the selected taxonomies are displayed, in the given order. Can't be combined with the 'Term IDs' field.
	 * @var string[]
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "term"}]]
	 * @a-order 2
	 */
	public array $source_taxonomies;
	/**
	 * @label Term IDs
	 * @instructions Specific taxonomy term IDs. Can't be combined with the 'Taxonomies' field. Separate multiple IDs with a comma, e.g. 12,34,56.
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "term"}]]
	 * @a-order 2
	 */
	public string $source_terms;
	/**
	 * @label Comment IDs
	 * @instructions Specific comment IDs. Separate multiple IDs with a comma, e.g. 12,34,56.
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "comment"}]]
	 * @a-order 2
	 */
	public string $source_comments;
	/**
	 * @a-type select
	 * @multiple 1
	 * @ui 1
	 * @return_format value
	 * @label Menus
	 * @instructions Specific menus.
	 * @var string[]
	 * @conditional_logic [[{"field": "local_acf_views_view__source-type","operator": "==","value": "defined"}, {"field": "local_acf_views_view__item-type","operator": "==","value": "menu"}]]
	 * @a-order 2
	 */
	public array $source_menus;

	/**
	 * @label With Gutenberg Block
	 * @instructions This field is deprecated.
	 * @a-pro The field must be not required or have default value!
	 * @a-deprecated IT'S INVISIBLE FIELD FOR BACK COMPATIBILITY ONLY
	 */
	public bool $is_has_gutenberg_block;
	/**
	 * @a-type true_false
	 * @label Use the Post ID in the Gutenberg Block's Name
	 * @instructions Note: For backward compatibility purposes only.
	 * @a-deprecated IT'S INVISIBLE FIELD FOR BACK COMPATIBILITY ONLY
	 */
	public bool $is_gutenberg_block_with_digital_id;

	/**
	 * @return array<string|int,mixed>
	 * @throws Exception
	 */
	public static function getGroupInfo(): array {
		return array_merge(
			parent::getGroupInfo(),
			array(
				'title' => __( 'View settings', 'acf-views' ),
			)
		);
	}

	// @phpcs:ignore
	protected static function getFieldInfo( string $fieldName ): ?FieldInfoInterface {
		// @phpcs:ignore
		$field_info = parent::getFieldInfo( $fieldName );

		if ( is_null( $field_info ) ) {
			return null;
		}

		switch ( $field_info->getName() ) {
			case self::FIELD_MARKUP:
				// the joined editor switcher tabs are the labels
				$field_info->setArgument( 'label', '' );
				break;
			case self::FIELD_PHP_VARIABLES:
				$field_info->setArgument(
					'default_value',
					'<?php

declare(strict_types=1);
defined( "ABSPATH" ) || exit;

use Org\Wplake\Advanced_Views\Bridge\Controllers\Layout\Layout_Controller_Base;

return new class extends Layout_Controller_Base {
    /**
     * @return array<string,mixed>
     */
    public function get_variables(): array
    {
        return [
            // "custom_variable" => get_post_meta($this->get_object_id(), "your_field", true),
        ];
    }
};
'
				);
				break;
		}

		return $field_info;
	}

	/**
	 * @return string[]
	 */
	public function get_used_meta_group_ids(): array {
		$field_groups = array();

		foreach ( $this->items as $item ) {
			$field_group = explode( '|', $item->field->key )[0];

			// ignore 'magic' groups.
			if ( 0 !== strpos( $field_group, '$' ) ) {
				$field_groups[] = $field_group;
			}

			foreach ( $item->repeater_fields as $repeater_field ) {
				$sub_field_group = explode( '|', $repeater_field->key )[0];

				// ignore 'magic' groups.
				if ( 0 !== strpos( $sub_field_group, '$' ) ) {
					$field_groups[] = $sub_field_group;
				}
			}
		}

		$field_groups = array_unique( $field_groups );

		return $field_groups;
	}

	public function get_css_code( string $mode ): string {
		$aliases  = array( 'view', self::MAGIC_CSS_SELECTOR );
		$css_code = $this->css_code;

		foreach ( $aliases as $alias ) {
			$css_code = $this->resolved_css_code( $css_code, $mode, $alias );
		}

		return $css_code;
	}

	public function is_classes_generation_enabled(): bool {
		return self::CLASS_GENERATION_NONE !== $this->classes_generation;
	}

	public function has_unique_bem_name(): bool {
		$bem_name = trim( $this->bem_name );

		return strlen( $bem_name ) > 0 &&
				! in_array( $bem_name, array( 'acf-view', Hard_Layout_Cpt::cpt_name() ), true );
	}

	/**
	 * @return array<string,string[]>
	 */
	public function get_multilingual_strings(): array {
		$strings = $this->get_multilingual_strings_from_fields();

		return $this->get_multilingual_strings_from_sub_fields( $strings );
	}

	/**
	 * @return array<string|int,mixed>
	 */
	public function get_exposed_post_fields(): array {
		$is_has_gutenberg_block = 'off' !== $this->gutenberg_block_vendor;

		return array_merge(
			parent::get_exposed_post_fields(),
			array(
				static::POST_FIELD_IS_HAS_GUTENBERG => $is_has_gutenberg_block ?
					static::POST_VALUE_IS_HAS_GUTENBERG :
					'',
			)
		);
	}

	/**
	 * @return string[]
	 */
	public function get_roles_with(): array {
		return $this->source_roles_with;
	}

	/**
	 * @return string[]
	 */
	public function get_roles_without(): array {
		return $this->source_roles_without;
	}

	public function get_bem_name(): string {
		$bem_name  = trim( $this->bem_name );
		$is_filled = strlen( $bem_name ) > 0;

		if ( $is_filled ) {
			$sanitized = self::sanitize_bem_name( $bem_name );

			return is_string( $sanitized ) ?
				$sanitized :
				Hard_Layout_Cpt::markup_name();
		}

		return Hard_Layout_Cpt::cpt_name();
	}

	public function get_tag_name( string $prefix = '' ): string {
		return parent::get_tag_name( Hard_Layout_Cpt::markup_name() );
	}

	public function get_item_selector(
		Field_Settings $field,
		string $target,
		bool $is_inner_target = false,
		bool $is_skip_view = false
	): string {
		$markup_id = $this->get_markup_id();

		$selector = '';

		if ( ! $is_skip_view ) {
			$selector .= '' !== $this->bem_name ?
				'.' . $this->bem_name :
				sprintf(
					'.%s--id--%s',
					$this->get_bem_name(),
					$markup_id
				);
			$selector .= ' ';
		}

		$selector .= sprintf(
			'.%s__%s',
			esc_html( $this->get_bem_name() ),
			esc_html( $field->id )
		);

		// target can be empty, in case we need the field itself.
		if ( ( ! $this->is_with_unnecessary_wrappers &&
				'' === $field->label &&
				! $is_inner_target ) ||
			'' === $target ) {
			return $selector;
		}

		$selector = $this->is_with_common_classes ?
			sprintf(
				'%s .%s__%s',
				esc_html( $selector ),
				esc_html( $this->get_bem_name() ),
				$target
			) :
			sprintf(
				'%s .%s__%s-%s',
				esc_html( $selector ),
				esc_html( $this->get_bem_name() ),
				$field->id,
				$target
			);

		return $selector;
	}

	/**
	 * @return Field_Settings[]
	 */
	public function get_fields_with_view_link(): array {
		$fields_with_active_view_link = array();

		foreach ( $this->items as $item ) {
			if ( '' !== $item->field->acf_view_id ) {
				$fields_with_active_view_link[] = $item->field;
				continue;
			}

			foreach ( $item->repeater_fields as $repeater_field ) {
				if ( '' === $repeater_field->acf_view_id ) {
					continue;
				}

				$fields_with_active_view_link[] = $repeater_field;
			}
		}

		return $fields_with_active_view_link;
	}

	public function is_for_internal_usage_only(): bool {
		return '' !== $this->parent_field;
	}

	public function is_multiple(): bool {
		$is_multiple_format = self::ITEM_FORMAT_MULTIPLE === $this->item_format;
		$is_typed           = ! in_array( $this->item_type, array( self::ITEM_TYPE_CUSTOM, self::ITEM_TYPE_OPTIONS ), true );

		return $is_multiple_format && $is_typed;
	}

	public function get_items_variable(): string {
		return self::ITEMS_VARIABLES[ $this->item_type ] ?? '';
	}

	public function allows_empty_rendering(): bool {
		if ( $this->is_render_when_empty ) {
			return true;
		}

		// automatically allow rendering for custom-data Layouts.
		return 0 === count( $this->items ) &&
			$this->has_custom_markup();
	}

	/**
	 * @return array<string,string[]>
	 */
	protected function get_multilingual_strings_from_fields(): array {
		$labels = array();

		foreach ( $this->items as $item ) {
			if ( '' !== $item->field->label ) {
				$labels[] = $item->field->label;
			}
			if ( '' !== $item->field->link_label ) {
				$labels[] = $item->field->link_label;
			}
			if ( '' !== $item->field->map_marker_icon_title ) {
				$labels[] = $item->field->map_marker_icon_title;
			}
		}

		return array() !== $labels ?
			array(
				Plugin::get_theme_text_domain() => array_unique( $labels ),
			) :
			array();
	}

	/**
	 * @param array<string,string[]> $ml_strings
	 *
	 * @return array<string,string[]>
	 */
	protected function get_multilingual_strings_from_sub_fields( array $ml_strings ): array {
		$theme_text_domain                = Plugin::get_theme_text_domain();
		$ml_strings[ $theme_text_domain ] = $ml_strings[ $theme_text_domain ] ?? array();

		foreach ( $this->items as $item ) {
			foreach ( $item->repeater_fields as $repeater_field ) {
				if ( '' !== $repeater_field->label ) {
					$ml_strings[ $theme_text_domain ][] = $repeater_field->label;
				}

				if ( '' !== $repeater_field->link_label ) {
					$ml_strings[ $theme_text_domain ][] = $repeater_field->link_label;
				}

				if ( '' !== $repeater_field->map_marker_icon_title ) {
					$ml_strings[ $theme_text_domain ][] = $repeater_field->map_marker_icon_title;
				}
			}
		}

		$ml_strings[ $theme_text_domain ] = array_unique( $ml_strings[ $theme_text_domain ] );

		// do not keep empty.
		if ( array() === $ml_strings[ $theme_text_domain ] ) {
			unset( $ml_strings[ $theme_text_domain ] );
		}

		return $ml_strings;
	}
}
