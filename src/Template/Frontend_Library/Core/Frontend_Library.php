<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Frontend_Library\Core;

use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Style\Provider\Style_Provider;
use Org\Wplake\Advanced_Views\Template\Frontend_Library\Core\Script\Provider\Script_Provider;

defined( 'ABSPATH' ) || exit;

interface Frontend_Library {
	public function get_name(): string;

	public function get_auto_discover_name(): string;

	public static function get_meta(): Frontend_Library_Meta;

	public function get_js_library(): ?Script_Provider;

	public function get_css_library(): ?Style_Provider;

	/**
	 * Drops the state collected during rendering (active assets, instances), so the next render starts from scratch.
	 */
	public function reset_library(): void;
}
