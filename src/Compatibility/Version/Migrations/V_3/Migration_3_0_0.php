<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Version\Migrations\V_3;

defined( 'ABSPATH' ) || exit;

use WP_Post;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Compatibility\Version\Core\Base\Version_Migration_Base;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Cpt\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Utils\WP_Filesystem_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Types\Layout\Settings\Layout_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Types\Post_Selection\Storage\Selection_Settings_Storage;

final class Migration_3_0_0 extends Version_Migration_Base {
	private Layout_Settings_Storage $layouts_settings_storage;
	private Selection_Settings_Storage $post_selections_settings_storage;

	public function __construct(
		Logger $logger,
		Layout_Settings_Storage $layouts_settings_storage,
		Selection_Settings_Storage $post_selections_settings_storage
	) {
		parent::__construct( $logger );

		$this->layouts_settings_storage         = $layouts_settings_storage;
		$this->post_selections_settings_storage = $post_selections_settings_storage;
	}

	public static function introduced_version(): string {
		return '3.0.0';
	}

	public function migrate_previous_version(): void {
		self::add_action(
			'acf/init',
			fn() => $this->fill_unique_id_and_post_title_in_json(),
			1
		);

		// theme is loaded since this hook.
		self::add_action(
			'acf/init',
			fn() => $this->migrate_on_loaded_theme()
		);
	}

	protected function migrate_on_loaded_theme(): void {
		self::remove_old_theme_labels_folder();
		$this->put_new_default_into_existing_empty_php_variable_field();
		$this->put_new_default_into_existing_empty_query_args_field();
		$this->replace_gutenberg_checkbox_with_select();
	}

	protected function fill_unique_id_and_post_title_in_json(): void {
		$cpt_posts = $this->get_all_cpt_posts();

		foreach ( $cpt_posts as $cpt_post ) {
			$storage  = $this->resolve_storage( $cpt_post );
			$cpt_data = $storage->get( $cpt_post->post_name );

			$cpt_data->unique_id = $cpt_post->post_name;
			$cpt_data->title     = $cpt_post->post_title;

			$storage->save( $cpt_data );
		}
	}

	protected function put_new_default_into_existing_empty_php_variable_field(): void {
		$view_posts = $this->layouts_settings_storage->get_item_index()
			->get_all_posts();

		foreach ( $view_posts as $view_post ) {
			$view_data     = $this->layouts_settings_storage->get( $view_post->post_name );
			$php_variables = trim( $view_data->php_variables );

			if ( 0 === strlen( $php_variables ) ) {
				$view_data->php_variables = self::get_default_php_variables();

				$this->layouts_settings_storage->save( $view_data );
			}
		}
	}

	protected function put_new_default_into_existing_empty_query_args_field(): void {
		$card_posts = $this->post_selections_settings_storage->get_item_index()
			->get_all_posts();

		foreach ( $card_posts as $card_post ) {
			$card_data       = $this->post_selections_settings_storage->get( $card_post->post_name );
			$query_arguments = trim( $card_data->extra_query_arguments );

			if ( 0 === strlen( $query_arguments ) ) {
				$card_data->extra_query_arguments = self::get_default_query_arguments();

				$this->post_selections_settings_storage->save( $card_data );
			}
		}
	}

	protected function replace_gutenberg_checkbox_with_select(): void {
		$view_posts = $this->layouts_settings_storage->get_item_index()
			->get_all_posts();

		foreach ( $view_posts as $view_post ) {
			$view_data = $this->layouts_settings_storage->get( $view_post->post_name );

			if ( $view_data->is_has_gutenberg_block ) {
				$view_data->gutenberg_block_vendor = 'acf';

				$this->layouts_settings_storage->save( $view_data );
			}
		}
	}

	/**
	 * @return WP_Post[] the posts of both Layouts and Post Selections
	 */
	protected function get_all_cpt_posts(): array {
		$layout_posts    = $this->layouts_settings_storage->get_item_index()
			->get_all_posts();
		$selection_posts = $this->post_selections_settings_storage->get_item_index()
			->get_all_posts();

		return array_merge( $layout_posts, $selection_posts );
	}

	protected function resolve_storage( WP_Post $post ): Cpt_Settings_Storage {
		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();

		return $layout_cpt_name === $post->post_type ?
			$this->layouts_settings_storage :
			$this->post_selections_settings_storage;
	}

	protected static function remove_old_theme_labels_folder(): void {
		$stylesheet_directory = get_stylesheet_directory();
		$labels_dir           = sprintf( '%s/acf-views-labels', $stylesheet_directory );

		$wp_filesystem = WP_Filesystem_Factory::get_wp_filesystem();

		if ( $wp_filesystem->is_dir( $labels_dir ) ) {
			$wp_filesystem->rmdir( $labels_dir, true );
		}
	}

	protected static function get_default_php_variables(): string {
		return '<?php

declare(strict_types=1);

use org\wplake\advanced_views\pro\Views\CustomViewData;

return new class extends CustomViewData {
    /**
     * @return array<string,mixed>
     */
    public function getVariables(): array
    {
        return [
            // "custom_variable" => get_post_meta($this->objectId, "your_field", true),
            // "another_var" => $this->customArguments["another"] ?? "",
        ];
    }
    /**
     * @return array<string,mixed>
     */
    public function getVariablesForValidation(): array
    {
        // it\'s better to return dummy data here [ "another_var" => "dummy string", ]
        return $this->getVariables();
    }
};
';
	}

	protected static function get_default_query_arguments(): string {
		return '<?php

declare(strict_types=1);

use org\wplake\advanced_views\pro\Cards\CustomCardData;

return new class extends CustomCardData {
    /**
     * @return array<string,mixed>
     */
    public function getVariables(): array
    {
        return [
            // "another_var" => $this->customArguments["another"] ?? "",
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function getVariablesForValidation(): array
    {
        // it\'s better to return dummy data here [ "another_var" => "dummy string", ]
        return $this->getVariables();
    }

    public function getQueryArguments(): array
    {
        // https://developer.wordpress.org/reference/classes/wp_query/#parameters
        return [
            // "author" => get_current_user_id(),
            // "post_parent" => $this->customArguments["post_parent"] ?? 0,
        ];
    }
};
';
	}
}
