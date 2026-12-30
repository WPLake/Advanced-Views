<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt;

defined( 'ABSPATH' ) || exit;

use Exception;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Cpt_Settings;
use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Plugin\Acf\Integration\Field_Value_Guard;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Loggable_Actor;
use Org\Wplake\Advanced_Views\Plugin\Core\Logger\Logger;
use Org\Wplake\Advanced_Views\Plugin\Plugin;
use Org\Wplake\Advanced_Views\Post_Type\Core\Storage\Cpt_Settings_Storage;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

/**
 * Collects the submitted field values, validates them and saves them.
 */
final class Submission_Validator extends Loggable_Actor {
	private Cpt_Settings_Storage $cpt_settings_storage;
	private Plugin $plugin;
	private Cpt_Settings $cpt_settings;
	private Acf_Value_Converter $value_converter;
	/**
	 * @var array<string|int, mixed>
	 */
	private array $field_values;
	/**
	 * @var array<string,string>
	 */
	private array $validated_input_names;
	/**
	 * @var callable(): void
	 */
	private $validate_submission;
	/**
	 * @var callable(int): mixed
	 */
	private $save_post;

	/**
	 * @param callable(): void     $validate_submission
	 * @param callable(int): mixed $save_post
	 */
	public function __construct(
		Logger $logger,
		Cpt_Settings_Storage $cpt_settings_storage,
		Plugin $plugin,
		Cpt_Settings $cpt_settings,
		Acf_Value_Converter $value_converter,
		callable $validate_submission,
		callable $save_post
	) {
		parent::__construct( $logger );

		$this->cpt_settings_storage  = $cpt_settings_storage;
		$this->plugin                = $plugin;
		$this->cpt_settings          = $cpt_settings;
		$this->value_converter       = $value_converter;
		$this->field_values          = array();
		$this->validated_input_names = array();
		$this->validate_submission   = $validate_submission;
		$this->save_post             = $save_post;
	}

	/**
	 * @param mixed $value
	 * @param array<string,mixed> $field
	 */
	public function catch_value( $value, array $field ): void {
		$this->field_values = $this->value_converter->add_submitted_value(
			$this->cpt_settings,
			$this->field_values,
			$field,
			$value
		);
	}

	public function catch_input_name( string $field_key, string $input_name ): void {
		$this->validated_input_names[ $field_key ] = $input_name;
	}

	/**
	 * @throws Exception
	 */
	public function validate_post( int $post_id ): void {
		$errors       = self::get_validation_errors();
		$errors_count = count( $errors );

		if ( 0 === $errors_count ) {
			$this->validate_and_save( $post_id );

			return;
		}

		$log_context = array(
			'post_id' => $post_id,
			'errors'  => $errors,
		);

		$this->get_logger()
			->debug( 'skipping custom save validation, as there are already errors', $log_context );
	}

	/**
	 * @throws Exception
	 */
	public function save_without_validation( int $post_id ): void {
		$this->get_logger()
			->debug( 'skipping custom save validation on the wordpress.com hosting', array( 'post_id' => $post_id ) );

		$this->load_validation_instance( $post_id );
		$this->save_caught_fields( $post_id );
	}

	public function add_validation_error( string $field_key, string $message ): void {
		if ( function_exists( 'acf_add_validation_error' ) ) {
			$input_name = $this->validated_input_names[ $field_key ] ?? '';

			acf_add_validation_error( $input_name, $message );
		}
	}

	/**
	 * @throws Exception
	 */
	protected function validate_and_save( int $post_id ): void {
		$this->load_validation_instance( $post_id );

		( $this->validate_submission )();

		$errors       = self::get_validation_errors();
		$errors_count = count( $errors );

		if ( 0 === $errors_count ) {
			$this->get_logger()
				->debug( 'custom save validation went successfully', array( 'post_id' => $post_id ) );

			// save right within this hook, to avoid extra saving request.
			$this->save_caught_fields( $post_id );

			return;
		}

		$log_context = array(
			'post_id' => $post_id,
			'errors'  => $errors,
		);

		$this->get_logger()
			->debug( 'custom save validation found errors', $log_context );
	}

	protected function load_validation_instance( int $post_id ): void {
		// remove slashes added by WP, as it's wrong to have slashes so early
		// (corrupts next data processing, like markup generation (will be \&quote; instead of &quote; due to this escaping)
		// in the 'saveToPostContent()' method using $wpdb that also has 'addslashes()',
		// it means otherwise \" will be replaced with \\\" and it'll create double slashing issue (every saving amount of slashes before " will be increasing).

		/**
		 * @var array<string,mixed> $field_values
		 */
		$field_values = array_map( 'stripslashes_deep', $this->field_values );

		$this->load_validation_fields( $post_id, $field_values );

		// restore overwritten fields.
		$this->cpt_settings->unique_id = get_post( $post_id )->post_name ?? '';
	}

	/**
	 * @param array<string,mixed> $field_values
	 */
	protected function load_validation_fields( int $post_id, array $field_values ): void {
		// 1. load all the values, including mocked template fields.
		$this->cpt_settings->load(
			$post_id,
			'',
			$field_values
		);

		// 2. unmock template fields using the loaded instance settings (e.g. chosen template engine)
		$field_values = $this->value_converter->unmock_template_values( $this->cpt_settings, $field_values );

		// 3. load the final values.
		$this->cpt_settings->load(
			$post_id,
			'',
			$field_values
		);
	}

	protected function save_validation_instance_to_storage( string $unique_id, ?Group $group ): void {
		// to avoid changing fields for Unlicensed users.
		if ( ! $this->plugin->is_activated_pro() ) {
			Field_Value_Guard::reset_pro_fields( $this->cpt_settings, $group );
		}

		$this->cpt_settings_storage->replace( $unique_id, $this->cpt_settings );
	}

	/**
	 * @throws Exception
	 */
	protected function save_caught_fields( int $post_id ): void {
		$post           = get_post( $post_id );
		$post_unique_id = string( $post, 'post_name' );

		// here is the right place to assign the uniqueId for new items.
		$this->cpt_settings_storage->get_item_post_editor()
			->maybe_assign_unique_id( $post_id, $this->cpt_settings );

		$unique_id   = $this->cpt_settings->get_unique_id();
		$is_existing = $unique_id === $post_unique_id;

		// do not provide origin instance, if the post is just created.
		$origin_instance = $is_existing ?
			$this->cpt_settings_storage->get( $unique_id ) :
			null;

		$this->save_validation_instance_to_storage( $unique_id, $origin_instance );
		( $this->save_post )( $post_id );
	}

	/**
	 * @return array<mixed>
	 */
	protected static function get_validation_errors(): array {
		$errors = acf_get_validation_errors();

		return is_array( $errors ) ?
			$errors :
			array();
	}
}
