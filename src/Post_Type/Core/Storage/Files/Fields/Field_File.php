<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Files\Fields;


defined( 'ABSPATH' ) || exit;

/**
 * A file of an item, and the settings property it holds.
 */
final class Field_File {
	private string $file_name;
	private string $property_name;
	private bool $is_optional;

	// an optional file is written only when its value is filled.
	public function __construct( string $file_name, string $property_name, bool $is_optional = false ) {
		$this->file_name     = $file_name;
		$this->property_name = $property_name;
		$this->is_optional   = $is_optional;
	}

	public function get_file_name(): string {
		return $this->file_name;
	}

	public function get_property_name(): string {
		return $this->property_name;
	}

	public function is_optional(): bool {
		return $this->is_optional;
	}
}
