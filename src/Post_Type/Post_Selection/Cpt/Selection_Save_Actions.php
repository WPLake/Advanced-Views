<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Cpt;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Post_Selection_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Cpt_Save_Actions;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Library\Library_Cpt_Integrator;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Post_Selection_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Template\Template_Code_Updater;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Query\Query_Preview_Composer;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Storage\Selection_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Selection_Factory;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;

final class Selection_Save_Actions extends Cpt_Save_Actions {

	private Template_Code_Updater $template_updater;
	private Selection_Factory $post_selection_factory;
	/**
	 * @var Post_Selection_Settings
	 */
	private Post_Selection_Settings $post_selection_settings;
	private Selection_Settings_Storage $selection_settings_storage;
	private Query_Preview_Composer $query_preview_composer;

	public function __construct(
		Logger $logger,
		Selection_Settings_Storage $post_selections_settings_storage,
		Plugin $plugin,
		Post_Selection_Settings $post_selection_settings,
		Library_Cpt_Integrator $cpt_integrator,
		Template_Code_Updater $template_updater,
		Selection_Factory $post_selection_factory,
		Template_Integration_Storage $template_integration_storage,
		Query_Preview_Composer $query_preview_composer
	) {
		// make a clone before passing to the parent, to make sure that external changes won't appear in this object.
		$post_selection_settings = $post_selection_settings->getDeepClone();

		parent::__construct(
			$logger,
			$post_selections_settings_storage,
			$plugin,
			$post_selection_settings,
			$cpt_integrator,
			$template_integration_storage,
			$post_selection_factory
		);

		$this->selection_settings_storage = $post_selections_settings_storage;
		$this->post_selection_settings    = $post_selection_settings;
		$this->template_updater           = $template_updater;
		$this->post_selection_factory     = $post_selection_factory;
		$this->query_preview_composer     = $query_preview_composer;
	}

	/**
	 * @param int|string $post_id
	 *
	 * @throws Exception
	 */
	public function perform_save_actions( $post_id, bool $is_skip_save = false ): ?Post_Selection_Settings {
		if ( $this->is_my_post( $post_id ) ) {
			return $this->perform_selection_save_actions( $post_id, $is_skip_save );
		}

		return null;
	}

	/**
	 * The query preview isn't stored, so it's composed when the edit screen loads the field.
	 *
	 * @return array<string,mixed>
	 */
	protected function get_instance_field_values( string $unique_id ): array {
		$field_values       = parent::get_instance_field_values( $unique_id );
		$selection_settings = $this->selection_settings_storage->get( $unique_id );

		if ( $selection_settings->isLoaded() ) {
			$preview_key = Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_QUERY_PREVIEW );

			$field_values[ $preview_key ] = $this->query_preview_composer->compose_editor_preview( $selection_settings );
		}

		return $field_values;
	}

	protected function get_cpt_name(): string {
		return Hard_Post_Selection_Cpt::cpt_name();
	}

	protected function get_custom_markup_acf_field_name(): string {
		return Post_Selection_Settings::getAcfFieldName( Post_Selection_Settings::FIELD_CUSTOM_MARKUP );
	}

	protected function make_validation_instance(): Instance {
		return $this->post_selection_factory->create_selection( $this->post_selection_settings );
	}

	protected function integrate_template_code( Cpt_Settings $cpt_data ): void {
		if ( $this->post_selection_settings->has_template() ) {
			parent::integrate_template_code( $cpt_data );
		}
	}

	protected function validate_custom_markup(): void {
		if ( $this->post_selection_settings->has_template() ) {
			parent::validate_custom_markup();
		}
	}

	protected function update_markup( Cpt_Settings $cpt_settings ): void {
		if ( $cpt_settings instanceof Post_Selection_Settings ) {
			$this->template_updater->update_markup( $cpt_settings );
		}
	}

	/**
	 * @param int|string $post_id
	 *
	 * @throws Exception
	 */
	protected function perform_selection_save_actions( $post_id, bool $is_skip_save ): ?Post_Selection_Settings {
		// skip save, it'll be below.
		$selection_settings = parent::perform_save_actions( $post_id, true );

		// not just on null, but also on the type, for IDE.
		if ( $selection_settings instanceof Post_Selection_Settings ) {
			return $this->save_updated_selection( $selection_settings, $is_skip_save );
		}

		return null;
	}

	protected function save_updated_selection( Post_Selection_Settings $selection_settings, bool $is_skip_save ): Post_Selection_Settings {
		if ( $selection_settings->has_template() ) {
			$this->update_selection( $selection_settings );
		}

		if ( ! $is_skip_save ) {
			$this->selection_settings_storage->save( $selection_settings );
		}

		return $selection_settings;
	}

	protected function update_selection( Post_Selection_Settings $selection_settings ): void {
		$this->template_updater->update_markup( $selection_settings );
		$this->template_updater->update_layout_rules( $selection_settings );
	}
}
