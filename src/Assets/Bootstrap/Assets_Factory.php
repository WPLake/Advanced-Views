<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Assets\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Assets\Admin_Assets;
use Org\Wplake\Advanced_Views\Assets\Asset_Resolver;
use Org\Wplake\Advanced_Views\Assets\Runtime\Style\Tailwind\Tailwind_Globals;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt_Data_Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Interactive_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Layout_Interactive_Fields;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Cpt\Selection_Interactive_Fields;

class Assets_Factory extends Factory_Base {
	public function admin_assets(): Admin_Assets {
		$asset_resolver     = $this->resolve( Asset_Resolver::class );
		$interactive_fields = $this->interactive_fields();

		return new Admin_Assets( $asset_resolver, $interactive_fields );
	}

	public function tailwind_globals(): Tailwind_Globals {
		$theme_store = $this->resolve( Theme_Store::class );

		return new Tailwind_Globals( $theme_store );
	}

	/**
	 * @return Cpt_Interactive_Fields[]
	 */
	protected function interactive_fields(): array {
		return array(
			$this->resolve( Layout_Interactive_Fields::class ),
			$this->resolve( Selection_Interactive_Fields::class ),
		);
	}
}
