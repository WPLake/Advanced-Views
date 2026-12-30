<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Cpt\Tabs;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local\Bulk_Validation_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Cpt_Table;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Local\Fs_Only_Tab;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Table\Tabs\Row_Title_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Layout_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Rendering\Source\Post\Post_Source;

defined( 'ABSPATH' ) || exit;

final class Layout_Bulk_Validation_Tab extends Bulk_Validation_Tab {
	private Layout_Factory $layout_factory;

	public function __construct(
		Cpt_Table $cpt_table,
		Cpt_Settings_Storage $cpt_settings_storage,
		Fs_Only_Tab $fs_only_tab,
		Layout_Factory $layout_factory,
		Row_Title_Composer $row_title_composer
	) {
		parent::__construct(
			$cpt_table,
			$cpt_settings_storage,
			$fs_only_tab,
			$row_title_composer
		);

		$this->layout_factory = $layout_factory;
	}

	protected function make_validation_instance( string $unique_id ): Instance {
		$source = new Post_Source();

		return $this->layout_factory->create_layout( $source, $unique_id );
	}
}
