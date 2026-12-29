<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Frontend_Library\Core;

defined( 'ABSPATH' ) || exit;

final class Frontend_Library_Meta {
	public string $version           = '';
	public string $short_description = '';
	/**
	 * Empty when the library has no dedicated repo or docs.
	 */
	public string $url = '';

	public function set_version( string $version ): self {
		$this->version = $version;

		return $this;
	}

	public function set_short_description( string $short_description ): self {
		$this->short_description = $short_description;

		return $this;
	}

	public function set_url( string $url ): self {
		$this->url = $url;

		return $this;
	}
}
