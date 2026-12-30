<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\V_2;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Groups\Field\Field_Settings;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Version_Migration_Base;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Menu\Menu_Fields;
use Org\Wplake\Advanced_Views\Field_Provider\Providers\Wp\Fields\Post\Post_Fields;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;

final class Migration_2_4_2 extends Version_Migration_Base {
	private Layout_Settings_Storage $layouts_settings_storage;

	public function __construct( Logger $logger, Layout_Settings_Storage $layouts_settings_storage ) {
		parent::__construct( $logger );

		$this->layouts_settings_storage = $layouts_settings_storage;
	}

	public static function introduced_version(): string {
		return '2.4.2';
	}

	public function migrate_previous_version(): void {
		self::add_action(
			'acf/init',
			fn() => $this->replace_post_comments_and_menu_link_fields_to_separate()
		);
	}

	protected function replace_post_comments_and_menu_link_fields_to_separate(): void {
		$views        = $this->layouts_settings_storage->get_item_index()
			->get_all_posts();
		$replacements = self::get_field_replacements();

		foreach ( $views as $view ) {
			$view_data      = $this->layouts_settings_storage->get( $view->post_name );
			$is_with_change = self::replace_field_keys( $view_data, $replacements );

			if ( $is_with_change ) {
				$this->layouts_settings_storage->save( $view_data );
			}
		}
	}

	/**
	 * @return array<string,array{string,string}> old field key => new field key and group
	 */
	protected static function get_field_replacements(): array {
		$old_comments_key = Field_Settings::create_field_key( Post_Fields::GROUP_NAME, '_post_comments' );
		$new_comments_key = Field_Settings::create_field_key( '$comment_items$', '_comment_items_list' );

		$old_menu_link_key = Field_Settings::create_field_key( Menu_Fields::GROUP_NAME, '_menu_link' );
		$new_menu_link_key = Field_Settings::create_field_key( '$menu_item$', '_menu_item_link' );

		return array(
			$old_comments_key  => array(
				$new_comments_key,
				'$comment_items$',
			),
			$old_menu_link_key => array(
				$new_menu_link_key,
				'$menu_item$',
			),
		);
	}

	/**
	 * @param array<string,array{string,string}> $replacements
	 */
	protected static function replace_field_keys( Layout_Settings $layout_settings, array $replacements ): bool {
		$is_with_change = false;

		foreach ( $layout_settings->items as $item ) {
			$field_key = $item->field->key;

			if ( key_exists( $field_key, $replacements ) ) {
				list( $item->field->key, $item->group ) = $replacements[ $field_key ];

				$is_with_change = true;
			}
		}

		return $is_with_change;
	}
}
