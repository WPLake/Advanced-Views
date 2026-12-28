<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Template\LLM\Variable;

defined( 'ABSPATH' ) || exit;

final class Variable_Description {
	public string $type;
	public string $description = '';
	/**
	 * Keys of an object, of each list element, or of a function result.
	 *
	 * @var array<string,Variable_Description>|null
	 */
	public ?array $nested = null;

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

	/**
	 * @param array<string,Variable_Description> $nested
	 */
	public function nested( array $nested ): self {
		$this->nested = $nested;

		return $this;
	}
}
