<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Acf\Groups;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Group;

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
	 * @instructions Specific post types, to all items of which the shortcode should be mounted. <br> Leave empty if you want to add to specific items only.
	 * @var string[]
	 */
	public array $post_types;
	/**
	 * @a-type post_object
	 * @return_format id
	 * @label Specific Posts Only
	 * @multiple 1
	 * @instructions Limit the mount point to only specific posts. <br> Leave empty if you want to add to all posts of a Post Type.
	 * @var int[]
	 */
	public array $posts;

	/**
	 * @a-type tab
	 * @label Settings
	 */
	public bool $settings_tab;
	/**
	 * @label Anchor Element
	 * @instructions To which unique Word, String or HTML piece to Mount to. <br> Together with the 'Mount Place' controls the placement. <br> Left empty to use all the content as an anchor.
	 */
	public string $mount_point;
	/**
	 * @a-type select
	 * @required 1
	 * @label Mount Position
	 * @instructions Where the shortcode should be mounted.
	 * @choices {"before":"Before","after":"After","instead":"Instead (replace)"}
	 * @default_value after
	 */
	public string $mount_position;
	/**
	 * @label Shortcode Attributes
	 * @instructions Add attributes to the shortcode, e.g. 'post-selections="x"'. <br> Note: only the 'id' attribute will be provided automatically.
	 */
	public string $shortcode_args;
}
