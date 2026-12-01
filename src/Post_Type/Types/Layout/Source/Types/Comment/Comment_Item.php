<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Types\Comment;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source\Item\Item_Source_Base;


final class Comment_Item extends Item_Source_Base {
	const META_PREFIX = 'comment_';
}
