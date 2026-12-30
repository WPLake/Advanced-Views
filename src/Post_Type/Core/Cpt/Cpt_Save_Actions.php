<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Actor\Route_Detector;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Post_Type\Identity\Hard\Hard_Layout_Cpt;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance;
use Org\Wplake\Advanced_Views\Post_Type\Core\Instance_Factory;
use Org\Wplake\Advanced_Views\Post_Type\Integration\Library\Library_Cpt_Integrator;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Core\Integration\Template_Integration_Storage;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

abstract class Cpt_Save_Actions extends Loggable_Actor implements Actor {
	private Cpt_Settings_Storage $cpt_settings_storage;
	private Cpt_Settings $cpt_settings;
	/**
	 * @var string[]
	 */
	private array $available_acf_fields;
	private Library_Cpt_Integrator $cpt_integrator;
	private Acf_Value_Converter $value_converter;
	private Submission_Validator $submission_validator;

	public function __construct(
		Logger $logger,
		Cpt_Settings_Storage $cpt_settings_storage,
		Plugin $plugin,
		Cpt_Settings $cpt_settings,
		Library_Cpt_Integrator $cpt_integrator,
		Template_Integration_Storage $template_integration_storage,
		Instance_Factory $instance_factory
	) {
		parent::__construct( $logger );

		$this->cpt_settings_storage = $cpt_settings_storage;
		// don't make a clone, as otherwise $viewValidationData in inheritors won't be actual anymore
		// (there is a clone at the child class level).
		$this->cpt_settings         = $cpt_settings;
		$this->cpt_integrator       = $cpt_integrator;
		$field_values               = $this->cpt_settings->getFieldValues();
		$this->available_acf_fields = array_keys( $field_values );
		$this->value_converter      = new Acf_Value_Converter( $instance_factory, $template_integration_storage );
		$this->submission_validator = new Submission_Validator(
			$logger,
			$cpt_settings_storage,
			$plugin,
			$cpt_settings,
			$this->value_converter,
			fn() => $this->validate_submission(),
			fn( int $post_id ) => $this->perform_save_actions( $post_id )
		);
	}

	public static function has_route_hooks( Route_Detector $route_detector ): bool {
		return $route_detector->is_admin_route();
	}

	// according to the tests, json in post_meta in 13 times quicker than ordinary postMeta way -
	// (30ms per 10 objects vs 400ms).
	public function set_route_hooks( Route_Detector $route_detector ): void {
		// for some reason, ACF ajax form validation doesn't work on the wordpress.com hosting.
		if ( ! Plugin::is_wordpress_com_hosting() ) {
			// priority is 20, to make sure it's run after the ACF's code.
			self::add_manage_filter(
				'acf/validate_value',
				array( $this, 'catch_field_value' ),
				20,
				4
			);
			self::add_manage_action(
				'acf/validate_save_post',
				array( $this, 'custom_validation' ),
				20
			);
		}

		$this->mock_acf_saving();

		self::add_action( 'acf/input/admin_head', array( $this, 'load_fields_from_json' ) );
		self::add_action( 'trashed_post', array( $this, 'trash' ) );
		self::add_action( 'untrashed_post', array( $this, 'unTrash' ) );
	}

	abstract protected function get_cpt_name(): string;

	abstract protected function get_custom_markup_acf_field_name(): string;

	abstract protected function make_validation_instance(): Instance;

	abstract protected function update_markup( Cpt_Settings $cpt_settings ): void;

	protected function mock_acf_saving(): void {
		/**
		 * @param int|string $post_id
		 */
		$mock_saving = function ( $post_id ) {
			if ( $this->is_my_post( $post_id ) ) {
				$this->mock_saving_to_postmeta();
			}
		};
		/**
		 * @param bool|mixed $skip_save
		 *
		 * return bool|mixed
		 */
		$skip_form_save = function ( $skip_save, int $post_id ) {
			if ( $this->is_my_post( $post_id ) ) {
				return true;
			}

			return $skip_save;
		};

		self::add_manage_action( 'acf/save_post', $mock_saving );
		// this hook is introduced since ACF 6.8.1 as part of their custom post-revision.
		self::add_manage_filter(
			'acf/form-post/skip_save',
			$skip_form_save,
			10,
			2
		);
	}

	/**
	 * @param int|string $post_id
	 *
	 * @throws Exception
	 */
	public function perform_save_actions( $post_id, bool $is_skip_save = false ): ?Cpt_Settings {
		if ( $this->is_my_post( $post_id ) ) {
			$post_id = int( $post_id );

			return $this->save_post_actions( $post_id, $is_skip_save );
		}

		return null;
	}

	/**
	 * @throws Exception
	 */
	public function perform_save_actions_on_all_posts(): void {
		$posts = $this->cpt_settings_storage->get_item_index()
			->get_all_posts();

		foreach ( $posts as $post ) {
			$this->perform_save_actions( $post->ID );
		}
	}

	/**
	 * @param mixed $value
	 * @param array<string,mixed> $field
	 */
	public function save_meta_field( $value, array $field ): void {
		$this->submission_validator->catch_value( $value, $field );
	}

	/**
	 * @param mixed $value
	 * @param array<string,mixed> $field
	 * @param array<string,mixed> $values
	 *
	 * @return mixed
	 */
	public function get_acf_field_from_instance( $value, string $unique_id, array $field, array $values ) {
		$field_name = string( $field, 'name' );

		// skip fields with default values, sub-fields or fields from other groups.
		if ( key_exists( $field_name, $values ) ) {
			$instance_data = $this->cpt_settings_storage->get( $unique_id );

			return $this->value_converter->convert_stored_value( $instance_data, $field_name, $values[ $field_name ] );
		}

		return $value;
	}

	/**
	 * @param int|string $post_id Can be string, e.g. 'options'
	 *
	 * @return bool
	 */
	public function is_my_post( $post_id ): bool {
		// for 'site-settings' and similar.
		$is_post_id = is_numeric( $post_id ) &&
			0 !== $post_id;

		if ( $is_post_id ) {
			return $this->is_own_post( (int) $post_id );
		}

		return false;
	}

	/**
	 * @param array<string,mixed> $field
	 * @param mixed $value
	 */
	public function catch_field_value( bool $is_valid, $value, array $field, string $input_name ): bool {
		$post_id    = $this->get_acf_ajax_post_id();
		$is_known   = in_array( $field['key'], $this->available_acf_fields, true );
		$is_my_post = $this->is_my_post( $post_id );

		$is_caught = $is_valid && $is_known && $is_my_post;

		if ( $is_caught ) {
			$this->submission_validator->catch_input_name( $field['key'], $input_name );

			$this->save_meta_field( $value, $field );

			return true;
		}

		return $is_valid;
	}

	/**
	 * @throws Exception
	 */
	public function custom_validation(): void {
		$post_id       = $this->get_acf_ajax_post_id();
		$is_my_post    = $this->is_my_post( $post_id );
		$is_acf_loaded = function_exists( 'acf_get_validation_errors' );

		$is_validated = $is_acf_loaded && $is_my_post;

		if ( $is_validated ) {
			$this->submission_validator->validate_post( $post_id );
		}
	}

	protected function mock_saving_to_postmeta(): void {
		$catch_value = function ( $is_updated, $value, int $post_id, array $field ): bool {
			// extra check, as probably it's about another post.
			if ( $this->is_my_post( $post_id ) ) {
				return $this->skip_postmeta_saving( $value, $field );
			}

			return $is_updated;
		};

		self::add_manage_filter(
			'acf/pre_update_value',
			$catch_value,
			10,
			4
		);

		if ( Plugin::is_wordpress_com_hosting() ) {
			$save_fields = function ( $post_id ): void {
				// check again, as probably it's about another post.
				if ( $this->is_my_post( $post_id ) ) {
					$this->submission_validator->save_without_validation( $post_id );
				}
			};

			// priority is 20, as current is with 10.
			self::add_manage_action(
				'acf/save_post',
				$save_fields,
				20
			);
		}
	}

	public function load_fields_from_json(): void {
		global $post;
		$post_id = $post->ID ?? 0;

		if ( $this->is_my_post( $post_id ) ) {
			$this->mock_loading_from_postmeta();
		}
	}

	public function trash( int $post_id ): void {
		if ( $this->is_my_post( $post_id ) ) {
			$this->cpt_settings_storage->trash( $post_id );
		}
	}

	public function unTrash( int $post_id ): void {
		if ( $this->is_my_post( $post_id ) ) {
			$this->cpt_settings_storage->un_trash( $post_id );
		}
	}

	protected function get_acf_ajax_post_id(): int {
		return Query_Arguments::get_int_for_non_action( 'post_id', 'post' );
	}

	protected function integrate_template_code( Cpt_Settings $cpt_data ): void {
		// it must be before the libraries' code integration, otherwise CSS may already be not empty even for the first save.
		$is_css_empty     = 0 === strlen( $cpt_data->css_code );
		$is_web_component = Cpt_Settings::WEB_COMPONENT_NONE !== $cpt_data->web_component;

		if ( $is_css_empty && $is_web_component ) {
			$cpt_data->css_code = $this->get_default_css();
		}

		$this->cpt_integrator->integrate_js_code( $cpt_data );
		$this->cpt_integrator->integrate_css_code( $cpt_data );
	}

	protected function rename_and_save( Cpt_Settings $cpt_data, string $post_title, bool $is_skip_save ): Cpt_Settings {
		// new title is already in the place, we compare with "post_title" just to detect the change.
		if ( $post_title !== $cpt_data->title ) {
			$this->cpt_settings_storage->rename( $cpt_data, $cpt_data->title );
		}

		if ( ! $is_skip_save ) {
			$this->cpt_settings_storage->save( $cpt_data );
		}

		return $cpt_data;
	}

	protected function validate_custom_markup(): void {
		$custom_markup = trim( $this->cpt_settings->custom_markup );

		$is_filled = strlen( $custom_markup ) > 0;

		if ( $is_filled ) {
			$this->validate_filled_markup();

			return;
		}

		$this->logger->debug( 'Validation: no custom markup to check' );
	}

	protected function validate_submission(): void {
		$this->validate_custom_markup();
		// it can be also WordPress interactivity or a custom implementation.
		// $this->validate_web_component_setting();.
	}

	/**
	 * @throws Exception
	 */
	protected function save_post_actions( int $post_id, bool $is_skip_save ): Cpt_Settings {
		$post       = get_post( $post_id );
		$unique_id  = string( $post, 'post_name' );
		$post_title = string( $post, 'post_title' );

		$cpt_data = $this->cpt_settings_storage->get( $unique_id );

		$this->integrate_template_code( $cpt_data );

		return $this->rename_and_save( $cpt_data, $post_title, $is_skip_save );
	}

	protected function is_own_post( int $post_id ): bool {
		$post = get_post( $post_id );

		if ( $post instanceof WP_Post ) {
			$cpt_name = $this->get_cpt_name();
			$revision = wp_is_post_revision( $post_id );

			return $cpt_name === $post->post_type &&
				false === $revision;
		}

		return false;
	}

	/**
	 * @param mixed $value
	 * @param array<string,mixed> $field
	 */
	protected function skip_postmeta_saving( $value, array $field ): bool {
		if ( Plugin::is_wordpress_com_hosting() ) {
			$this->save_meta_field( $value, $field );
		}

		// avoid saving to the postmeta.
		return true;
	}

	protected function mock_loading_from_postmeta(): void {
		// values are cache here, to avoid call instanceData->getFieldValues() every time
		// as it takes resources (to go through all inner objects).
		$values     = array();
		$load_value = function ( $value, $post_id, $field ) use ( &$values ) {
			// extra check, as probably it's about another post.
			if ( $this->is_my_post( $post_id ) ) {
				$unique_id = get_post( $post_id )->post_name ?? '';

				if ( ! key_exists( $post_id, $values ) ) {
					$values[ $post_id ] = $this->get_instance_field_values( $unique_id );
				}

				return $this->get_acf_field_from_instance( $value, $unique_id, $field, $values[ $post_id ] );
			}

			return $value;
		};

		self::add_filter(
			'acf/pre_load_value',
			$load_value,
			10,
			3
		);
	}

	/**
	 * @return array<string,mixed>
	 */
	protected function get_instance_field_values( string $unique_id ): array {
		$instance_data = $this->cpt_settings_storage->get( $unique_id );

		// not loaded if it's a new post.
		return $instance_data->isLoaded() ?
			$instance_data->getFieldValues() :
			array();
	}

	protected function get_default_css(): string {
		$layout_cpt_name = Hard_Layout_Cpt::cpt_name();
		$is_layout       = $layout_cpt_name === $this->get_cpt_name();
		$id              = $is_layout ?
			'layout' :
			'selection';

		// by default, Web component is inline, which is wrong, we expect it to be block.
		return sprintf( "#%s {\n\tdisplay: block;\n}\n", $id );
	}

	protected function validate_filled_markup(): void {
		// it's necessary to update the markupPreview before the validation
		// as the validation uses the markupPreview as 'canonical' for the 'array' type validation.
		$this->update_markup( $this->cpt_settings );

		$instance                = $this->make_validation_instance();
		$markup_validation_error = $instance->get_markup_validation_error();

		if ( 0 === strlen( $markup_validation_error ) ) {
			$this->logger->debug( 'Validation: custom markup is valid' );

			return;
		}

		$log_context = array( 'error' => $markup_validation_error );
		$field_name  = $this->get_custom_markup_acf_field_name();

		$this->logger->debug( 'Validation: custom markup is invalid', $log_context );

		$this->submission_validator->add_validation_error( $field_name, $markup_validation_error );
	}
}
