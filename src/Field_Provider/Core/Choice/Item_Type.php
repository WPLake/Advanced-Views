<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Core\Choice;

defined( 'ABSPATH' ) || exit;

/**
 * The kinds of data a field group may belong to.
 */
final class Item_Type {
	const POST    = 'post';
	const USER    = 'user';
	const TERM    = 'term';
	const COMMENT = 'comment';
	const MENU    = 'menu';
	const OPTIONS = 'options';
	const CUSTOM  = 'custom';
}
