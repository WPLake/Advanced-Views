<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version_Migrations\V_3;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Migration\Core\Version\Version_Migration_Base;
use Org\Wplake\Advanced_Views\Compatibility\Migration\Use_Case\Migration_Fallback_Fields;
use Org\Wplake\Advanced_Views\Compatibility\Migration\Use_Case\Migration_Field_Values;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Fields;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Acf\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Data_Storage\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Data_Storage\Selection_Settings_Storage;

final class Migration_3_9_10 extends Version_Migration_Base {
	const INTRODUCED_VERSION = '3.9.10';

	private Settings_Storage $settings_storage;

	public function __construct(
		Logger $logger,
		Selection_Settings_Storage $post_selections_settings_storage,
		Layout_Settings_Storage $layouts_settings_storage,
		Settings_Storage $settings_storage
	) {
		parent::__construct( $logger );

		$this->settings_storage = $settings_storage;

		/**
		 * New Post Selections are query-only, so the existing ones keep their templates explicitly.
		 * New Layouts are strict about the Item type, so the existing ones get 'custom' to keep the legacy args.
		 * The Post Selection controller.php is JSON-only now, so move the existing files into the JSON.
		 * The Menu Item Link field moved into the Post group as the Menu Link.
		 */
		$this->migrations = array(
			new Migration_Field_Values(
				$logger,
				$post_selections_settings_storage,
				fn ( Cpt_Settings $cpt_settings ) => self::enable_template( $cpt_settings )
			),
			new Migration_Field_Values(
				$logger,
				$layouts_settings_storage,
				fn ( Cpt_Settings $cpt_settings ) => self::set_custom_item_type( $cpt_settings )
			),
			new Migration_Fallback_Fields( $logger, $post_selections_settings_storage ),
			new Migration_Field_Values(
				$logger,
				$layouts_settings_storage,
				fn ( Cpt_Settings $cpt_settings ) => self::move_menu_item_link_to_post( $cpt_settings )
			),
		);
	}

	public function migrate_previous_version(): void {
		$this->settings_storage->set_is_collaborative_installation( true );
		$this->settings_storage->save();
	}

	public static function enable_template( Cpt_Settings $cpt_settings ): bool {
		$is_template_missing = $cpt_settings instanceof Post_Selection_Settings &&
			! $cpt_settings->has_template;

		if ( $is_template_missing ) {
			$cpt_settings->has_template = true;

			return true;
		}

		return false;
	}

	public static function set_custom_item_type( Cpt_Settings $cpt_settings ): bool {
		$is_item_type_changeable = $cpt_settings instanceof Layout_Settings &&
			Layout_Settings::ITEM_TYPE_CUSTOM !== $cpt_settings->item_type;

		if ( $is_item_type_changeable ) {
			$cpt_settings->item_type = Layout_Settings::ITEM_TYPE_CUSTOM;

			return true;
		}

		return false;
	}

	public static function move_menu_item_link_to_post( Cpt_Settings $cpt_settings ): bool {
		if ( ! $cpt_settings instanceof Layout_Settings ) {
			return false;
		}

		$old_key = Field_Settings::create_field_key( '$menu_item$', '_menu_item_link' );
		$new_key = Field_Settings::create_field_key( Post_Fields::GROUP_NAME, Post_Fields::FIELD_MENU_LINK );

		$is_changed = false;

		foreach ( $cpt_settings->items as $item ) {
			if ( $old_key === $item->field->key ) {
				$item->field->key = $new_key;
				$item->group      = Post_Fields::GROUP_NAME;
				$is_changed       = true;
			}
		}

		return $is_changed;
	}
}
