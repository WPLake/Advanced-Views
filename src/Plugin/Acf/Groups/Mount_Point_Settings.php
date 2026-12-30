<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Groups;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;

defined( 'ABSPATH' ) || exit;

class Mount_Point_Settings extends Group {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME = self::GROUP_NAME_PREFIX . 'mount-point';

	const FIELD_POST_TYPES       = 'post_types';
	const MOUNT_POSITION_BEFORE  = 'before';
	const MOUNT_POSITION_AFTER   = 'after';
	const MOUNT_POSITION_INSTEAD = 'instead';

	/**
	 * @a-type tab
	 * @label Location
	 */
	public bool $location_tab;
	/**
	 * @a-type select
	 * @multiple 1
	 * @ui 1
	 * @label All Posts of selected Post Types
	 * @instructions Bind to every post of the selected post types. A post matching either this field or 'Specific Posts' gets the Layout. <br> Leave empty to use only the specific posts.
	 * @var string[]
	 */
	public array $post_types;
	/**
	 * @a-type post_object
	 * @return_format id
	 * @label Specific Posts
	 * @multiple 1
	 * @instructions Bind to these individual posts, independently of the "All Posts" setting.
	 * @var int[]
	 */
	public array $posts;

	/**
	 * @a-type tab
	 * @label Settings
	 */
	public bool $settings_tab;
	/**
	 * @label Anchor String
	 * @instructions A word or HTML fragment in the post content to bind next to. <br> Only its first occurrence is used, and the row is skipped if it isn't found. <br> Leave empty to use the whole post content.
	 */
	public string $mount_point;
	/**
	 * @a-type select
	 * @required 1
	 * @label Binding Position
	 * @instructions Before or after the anchor string, or Instead, which replaces it with the Layout.
	 * @choices {"before":"Before the Anchor","after":"After the Anchor","instead":"Instead of the Anchor (replace)"}
	 * @default_value after
	 */
	public string $mount_position;
	/**
	 * @label Shortcode Attributes
	 * @instructions Add attributes to the shortcode, e.g. 'post-selections="x"'. <br> Note: only the 'id' attribute will be provided automatically.
	 */
	public string $shortcode_args;
}
