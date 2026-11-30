<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;

class Layout_Source {
	/**
	 * @var int|string Post id or 'options', 'user_x', 'term_x'
	 */
	public $id = '';
	public bool $is_block = false;
	/**
	 * @var int[]
	 */
	public array $post_ids = array();
	/**
	 * @var int[]
	 */
	public array $user_ids = array();
	/**
	 * @var int[]
	 */
	public array $term_ids = array();
	/**
	 * @var int[]
	 */
	public array $comment_ids = array();

	/**
	 * The items of a multiple-items Layout, menus are terms.
	 *
	 * @param int[] $item_ids
	 */
	public static function make_items( string $item_type, array $item_ids ): self {
		$source = new self();

		$setters = array(
			Layout_Settings::ITEM_TYPE_POST    => fn() => $source->post_ids = $item_ids,
			Layout_Settings::ITEM_TYPE_USER    => fn() => $source->user_ids = $item_ids,
			Layout_Settings::ITEM_TYPE_COMMENT => fn() => $source->comment_ids = $item_ids,
			Layout_Settings::ITEM_TYPE_TERM    => fn() => $source->term_ids = $item_ids,
			Layout_Settings::ITEM_TYPE_MENU    => fn() => $source->term_ids = $item_ids,
		);

		if ( key_exists( $item_type, $setters ) ) {
			$setters[ $item_type ]();
		}

		return $source;
	}

	public static function make_item( string $item_type, int $item_id ): self {
		$source = new self();

		$id_formats = array(
			Layout_Settings::ITEM_TYPE_USER    => 'user_%d',
			Layout_Settings::ITEM_TYPE_COMMENT => 'comment_%d',
			Layout_Settings::ITEM_TYPE_TERM    => 'term_%d',
			Layout_Settings::ITEM_TYPE_MENU    => 'term_%d',
		);
		$id_format  = $id_formats[ $item_type ] ?? '%d';

		$source->id = sprintf( $id_format, $item_id );

		$id_setters = array(
			Layout_Settings::ITEM_TYPE_USER    => fn() => $source->user_ids = array( $item_id ),
			Layout_Settings::ITEM_TYPE_COMMENT => fn() => $source->comment_ids = array( $item_id ),
			Layout_Settings::ITEM_TYPE_TERM    => fn() => $source->term_ids = array( $item_id ),
			Layout_Settings::ITEM_TYPE_MENU    => fn() => $source->term_ids = array( $item_id ),
		);

		if ( key_exists( $item_type, $id_setters ) ) {
			$id_setters[ $item_type ]();
		}

		return $source;
	}

	public function is_options(): bool {
		return 'options' === $this->id;
	}

	public function get_user_id(): ?int {
		return $this->user_ids[0] ?? null;
	}

	public function get_comment_id(): ?int {
		return $this->comment_ids[0] ?? null;
	}

	public function get_term_id(): ?int {
		return $this->term_ids[0] ?? null;
	}

	/**
	 * @return int[]
	 */
	public function get_item_ids( string $item_type ): array {
		$getters = array(
			Layout_Settings::ITEM_TYPE_POST    => fn(): array => $this->post_ids,
			Layout_Settings::ITEM_TYPE_USER    => fn(): array => $this->user_ids,
			Layout_Settings::ITEM_TYPE_COMMENT => fn(): array => $this->comment_ids,
			Layout_Settings::ITEM_TYPE_TERM    => fn(): array => $this->term_ids,
			Layout_Settings::ITEM_TYPE_MENU    => fn(): array => $this->term_ids,
		);

		return key_exists( $item_type, $getters ) ?
			$getters[ $item_type ]() :
			array();
	}
}
