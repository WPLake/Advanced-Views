<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Source;

defined( 'ABSPATH' ) || exit;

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
	 * Raw, not yet resolved values (set by a Source_Loader's load step, consumed by its validate step).
	 *
	 * @var string[]
	 */
	public array $menu_slugs = array();
	/**
	 * @var string[]
	 */
	public array $selection_ids = array();
	public string $post_slug    = '';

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

	public function get_hash(): string {
		$properties = get_object_vars( $this );
		$json       = (string) wp_json_encode( $properties );

		return md5( $json );
	}
}
