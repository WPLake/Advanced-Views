<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Layout\Generation\LLM\Variable;

defined( 'ABSPATH' ) || exit;

final class Variable_Description {
	const EXAMPLE_URL    = 'https://wordpress.org/';
	const EXAMPLE_TARGET = '_self';
	const EXAMPLE_EMAIL  = 'user@example.com';

	public string $type;
	public string $description = '';
	/**
	 * Field vendor name, set for the field variables only.
	 */
	public string $provider = '';
	/**
	 * Sample value for the validation render, only for values with a specific format.
	 *
	 * @var mixed
	 */
	public $example = null;

	/**
	 * Keys of an object, of each list element, or of a function result.
	 *
	 * @var array<string,Variable_Description>|null
	 */
	public ?array $nested = null;

	/**
	 * Kept for the existing templates, so it's validated, but not offered for new ones.
	 */
	public bool $is_deprecated = false;

	protected function __construct( string $type ) {
		$this->type = $type;
	}

	public static function string(): self {
		return new self( 'string' );
	}

	public static function int(): self {
		return new self( 'int' );
	}

	public static function bool(): self {
		return new self( 'bool' );
	}

	public static function list(): self {
		return new self( 'list' );
	}

	public static function object(): self {
		return new self( 'object' );
	}

	public static function function(): self {
		return new self( 'function' );
	}

	public function description( string $description ): self {
		$this->description = $description;

		return $this;
	}

	public function provider( string $provider ): self {
		$this->provider = $provider;

		return $this;
	}

	public function deprecated(): self {
		$this->is_deprecated = true;

		return $this;
	}

	/**
	 * @param mixed $example
	 */
	public function example( $example ): self {
		$this->example = $example;

		return $this;
	}

	/**
	 * @param array<string,Variable_Description> $nested
	 */
	public function nested( array $nested ): self {
		$this->nested = $nested;

		return $this;
	}
}
