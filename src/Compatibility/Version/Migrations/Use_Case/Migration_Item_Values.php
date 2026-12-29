<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;

/**
 * Migrates the Layout items one by one, saving the Layouts with changed ones.
 */
final class Migration_Item_Values extends Migration_Base {
	private Migration_Field_Values $field_values;

	/**
	 * @param callable(Item_Settings $item): bool $migrate_item
	 */
	public function __construct(
		Logger $logger,
		Layout_Settings_Storage $layouts_settings_storage,
		callable $migrate_item
	) {
		parent::__construct( $logger );

		$this->field_values = new Migration_Field_Values(
			$logger,
			$layouts_settings_storage,
			fn ( Cpt_Settings $cpt_settings ) => self::migrate_items( $cpt_settings, $migrate_item )
		);
	}

	public function migrate(): void {
		$this->field_values->migrate();
	}

	public function migrate_cpt_settings( Cpt_Settings $cpt_settings ): void {
		$this->field_values->migrate_cpt_settings( $cpt_settings );
	}

	/**
	 * @param callable(Item_Settings $item): bool $migrate_item
	 */
	protected static function migrate_items( Cpt_Settings $cpt_settings, callable $migrate_item ): bool {
		$items      = $cpt_settings instanceof Layout_Settings ?
			$cpt_settings->items :
			array();
		$is_changed = false;

		foreach ( $items as $item ) {
			$is_item_changed = $migrate_item( $item );
			$is_changed      = $is_changed || $is_item_changed;
		}

		return $is_changed;
	}
}
