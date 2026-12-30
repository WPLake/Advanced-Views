<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Assets\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Assets\Admin_Assets;
use Org\Wplake\Advanced_Views\Template\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Template\Assets\Runtime\Style\Tailwind\Tailwind_Globals;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;

class Assets_Factory extends Factory_Base {
	public function admin_assets(): Admin_Assets {
		$asset_resolver = $this->resolve( Asset_Resolver::class );

		return new Admin_Assets( $asset_resolver );
	}

	public function tailwind_globals(): Tailwind_Globals {
		$theme_store = $this->resolve( Theme_Store::class );

		return new Tailwind_Globals( $theme_store );
	}
}
