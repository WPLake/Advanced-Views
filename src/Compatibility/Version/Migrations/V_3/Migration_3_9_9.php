<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\V_3;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Version_Migration_Base;
use Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case\Migration_Fallback_Fields;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

/**
 * In 3.9.9 script.js was JSON-only, and this migration moved the files into data.json.
 * Since 3.9.10 script.js is a file again, so the fallback list is empty and this does nothing.
 */
final class Migration_3_9_9 extends Version_Migration_Base {
	const INTRODUCED_VERSION = '3.9.9';

	public function __construct(
		Logger $logger,
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage
	) {
		parent::__construct( $logger );

		// script.js is JSON-only now, so move the existing files into the JSON.
		$this->migrations = array(
			new Migration_Fallback_Fields( $logger, $layouts_settings_storage ),
			new Migration_Fallback_Fields( $logger, $post_selections_settings_storage ),
		);
	}
}
