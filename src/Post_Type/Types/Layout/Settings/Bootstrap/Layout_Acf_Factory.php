<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Bootstrap;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Bootstrap\Acf_Groups_Loader;
use Org\Wplake\Advanced_Views\Acf\Integration\Groups\Mount_Point_Settings_Integration;
use Org\Wplake\Advanced_Views\Plugin\Core\Container\Factory_Base;
use Org\Wplake\Advanced_Views\Plugin\Plugin_Meta;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Cpt;

class Layout_Acf_Factory extends Factory_Base {
	public function groups_loader(): Acf_Groups_Loader {
		$plugin_meta = $this->resolve( Plugin_Meta::class );

		$groups_path   = $plugin_meta->get_root_path( 'src/Post_Type/Types/Layout/Settings/Groups' );
		$namespace_map = array( 'Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups' => $groups_path );

		$cpt_name = $this->resolve( Layout_Cpt::class )->cpt_name();

		return new Acf_Groups_Loader( $namespace_map, array( $cpt_name ) );
	}

	public function mount_point_integration(): Mount_Point_Settings_Integration {
		$layouts_cpt = $this->resolve( Layout_Cpt::class );
		$cpt_name    = $layouts_cpt->cpt_name();

		return new Mount_Point_Settings_Integration( $cpt_name );
	}
}
