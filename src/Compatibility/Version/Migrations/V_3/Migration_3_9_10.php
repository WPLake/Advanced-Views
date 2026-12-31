<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\V_3;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Migration_Base;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Version_Migration_Base;
use Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case\Migration_Derived_File_Removal;
use Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case\Migration_Field_Values;
use Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\Use_Case\Migration_Item_Values;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Choice\Item_Type;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Fields;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Settings\Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Theme_Store;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Item_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;

final class Migration_3_9_10 extends Version_Migration_Base {
	const INTRODUCED_VERSION = '3.9.10';

	private Settings_Storage $settings_storage;
	private Theme_Store $theme_store;

	public function __construct(
		Logger $logger,
		Selection_Settings_Storage $post_selections_settings_storage,
		Layout_Settings_Storage $layouts_settings_storage,
		Settings_Storage $settings_storage
	) {
		parent::__construct( $logger );

		$this->settings_storage = $settings_storage;
		$this->theme_store      = $layouts_settings_storage->get_theme_store();

		$this->migrations = $this->create_migrations(
			$logger,
			$post_selections_settings_storage,
			$layouts_settings_storage
		);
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
			Item_Type::CUSTOM !== $cpt_settings->item_type;

		if ( $is_item_type_changeable ) {
			$cpt_settings->item_type = Item_Type::CUSTOM;

			return true;
		}

		return false;
	}

	/**
	 * @return array<string, string> the old field key => the new field id in the Post group
	 */
	public static function get_post_group_moves(): array {
		return array(
			Field_Settings::create_field_key( '$menu_item$', '_menu_item_link' )      => Post_Fields::FIELD_MENU_LINK,
			Field_Settings::create_field_key( '$comment_items$', '_comment_items_list' ) => Post_Fields::FIELD_COMMENTS,
		);
	}

	public static function move_item_to_post_group( Item_Settings $item ): bool {
		$moves        = self::get_post_group_moves();
		$new_field_id = $moves[ $item->field->key ] ?? null;

		$taxonomy = self::get_old_taxonomy_name( $item->field->key );

		if ( is_string( $taxonomy ) ) {
			$item->field->taxonomy = $taxonomy;
			$new_field_id = Post_Fields::FIELD_TAXONOMY_TERMS;
		}

		if ( is_string( $new_field_id ) ) {
			$item->field->key = Field_Settings::create_field_key( Post_Fields::GROUP_NAME, $new_field_id );
			$item->group = Post_Fields::GROUP_NAME;

			return true;
		}

		return false;
	}

	public function migrate_previous_version(): void {
		$this->save_installation_settings();
	}

	public function is_theme_storage_writable(): bool {
		$is_available = $this->theme_store->is_available();
		$is_active    = $this->theme_store->is_active();
		$is_writable  = $is_available && $is_active;

		return $is_writable;
	}

	/**
	 * @return Migration_Base[]
	 */
	protected function create_migrations(
		Logger $logger,
		Selection_Settings_Storage $post_selections_settings_storage,
		Layout_Settings_Storage $layouts_settings_storage
	): array {
		$old_derived_file_names = array(
			'links.md',
			'multilingual.php',
			'context.json',
			'query-preview.php',
		);

		/**
		 * New items are stricter, so the existing ones keep their templates and legacy Item args explicitly.
		 * The theme storage items are re-saved, as script.js is its file again
		 * and the derived files move into their sub folder.
		 */
		return array(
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
			new Migration_Item_Values(
				$logger,
				$layouts_settings_storage,
				fn ( Item_Settings $item ) => self::move_item_to_post_group( $item )
			),
			new Migration_Field_Values(
				$logger,
				$post_selections_settings_storage,
				fn () => $this->is_theme_storage_writable()
			),
			new Migration_Field_Values(
				$logger,
				$layouts_settings_storage,
				fn () => $this->is_theme_storage_writable()
			),
			new Migration_Derived_File_Removal(
				$logger,
				$post_selections_settings_storage,
				$old_derived_file_names
			),
			new Migration_Derived_File_Removal(
				$logger,
				$layouts_settings_storage,
				$old_derived_file_names
			),
		);
	}

	protected function save_installation_settings(): void {
		$this->settings_storage->set_is_collaborative_installation( true );

		$this->settings_storage->save();
	}

	protected static function get_old_taxonomy_name( string $field_key ): ?string {
		$old_prefix          = '$taxonomy$|_taxonomy_';
		$old_prefix_position = strpos( $field_key, $old_prefix );

		if ( 0 === $old_prefix_position ) {
			$prefix_length = strlen( $old_prefix );

			return substr( $field_key, $prefix_length );
		}

		return null;
	}
}
