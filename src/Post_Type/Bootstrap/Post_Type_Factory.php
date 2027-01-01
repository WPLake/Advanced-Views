<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Plugin\Settings\Options_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Post_Type\Core\Git_Api\Git_Lab_Api;
use Org\Wplake\Advanced_Views\Post_Type\Core\Mount_Point\Point_Mounter;
use Org\Wplake\Advanced_Views\Post_Type\Core\Mount_Point\Point_Provider;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Layout_Cpt;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Cpt;
use Org\Wplake\Advanced_Views\Template\Html\Rendering\Html_Renderer;

final class Post_Type_Factory extends Factory_Base {
	public function theme_store(): Theme_Store {
		$html_renderer = $this->resolve( Html_Renderer::class );
		$plugin        = $this->resolve( Plugin::class );
		$plugin_meta   = $this->resolve( Plugin_Meta::class );

		return new Theme_Store( $html_renderer, $plugin, $plugin_meta );
	}

	public function git_lab_api(): Git_Lab_Api {
		$logger          = $this->resolve( Logger::class );
		$options_storage = $this->resolve( Options_Storage::class );
		$layouts_cpt     = $this->resolve( Layout_Cpt::class );
		$selections_cpt  = $this->resolve( Selection_Cpt::class );
		$cpts            = array(
			$layouts_cpt,
			$selections_cpt,
		);

		return new Git_Lab_Api(
			$logger,
			$options_storage,
			$cpts
		);
	}

	public function point_mounter(): Point_Mounter {
		$layouts_storage    = $this->resolve( Layout_Settings_Storage::class );
		$layouts_cpt        = $this->resolve( Layout_Cpt::class );
		$layout_provider    = new Point_Provider( $layouts_storage, $layouts_cpt );
		$selections_storage = $this->resolve( Selection_Settings_Storage::class );
		$selections_cpt     = $this->resolve( Selection_Cpt::class );
		$selection_provider = new Point_Provider( $selections_storage, $selections_cpt );
		$providers          = array(
			$layout_provider,
			$selection_provider,
		);

		return new Point_Mounter( $providers );
	}
}
