<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Comment;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Common\Item_Source_Base;


final class Comment_Item extends Item_Source_Base {
	const META_PREFIX = 'comment_';
}
