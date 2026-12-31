<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context;

defined( 'ABSPATH' ) || exit;

final class Query_Context {
	private int $page_number = 1;
	/**
	 * @var array<string, mixed>
	 */
	private array $custom_arguments = array();

	private int $post_id = 0;

	private bool $is_preview = false;

	private bool $requires_value_placeholders = false;

	private function __construct() {
	}

	public static function new_instance(): self {
		return new self();
	}

	public function set_page_number( int $page_number ): self {
		$this->page_number = $page_number;

		return $this;
	}

	public function get_page_number(): int {
		return $this->page_number;
	}

	public function set_post_id( int $post_id ): self {
		$this->post_id = $post_id;

		return $this;
	}

	public function get_post_id(): int {
		return $this->post_id;
	}

	public function is_contextless(): bool {
		return 0 === $this->post_id;
	}

	/**
	 * In a preview, the values unknown outside a real request are replaced with placeholders.
	 */
	public function set_preview( bool $is_preview ): self {
		$this->is_preview = $is_preview;

		return $this;
	}

	public function is_preview(): bool {
		return $this->is_preview;
	}

	/**
	 * Placeholders also for the values which are known, but change over time, e.g. the current date.
	 */
	public function set_requires_value_placeholders( bool $requires_value_placeholders ): self {
		$this->requires_value_placeholders = $requires_value_placeholders;

		return $this;
	}

	public function requires_value_placeholders(): bool {
		return $this->requires_value_placeholders;
	}

	/**
	 * @param array<string, mixed> $custom_arguments
	 */
	public function set_custom_arguments( array $custom_arguments ): self {
		$this->custom_arguments = $custom_arguments;

		return $this;
	}

	/**
	 * @return array<string, mixed> $custom_arguments
	 */
	public function get_custom_arguments(): array {
		return $this->custom_arguments;
	}
}
