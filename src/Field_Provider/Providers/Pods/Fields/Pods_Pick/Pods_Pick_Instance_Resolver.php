<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Field_Provider\Providers\Pods\Fields\Pods_Pick;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\File\File_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Media\File\File_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Base\Markup_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Base\List_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object\Post_Object_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Post_Object\Post_Object_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select\Select_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Select\Select_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\Taxonomy\Taxonomy_Variable;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Field;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Fields\Lists\User\User_Variable;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

/**
 * Picks the field instance matching the Pods return format, and adapts the value for it.
 */
class Pods_Pick_Instance_Resolver {
	private Select_Field $select_field;

	private User_Field $user_field;

	private Post_Object_Field $post_object_field;

	private Taxonomy_Field $taxonomy_field;

	private File_Field $file_field;

	public function __construct(
		Select_Field $select_field,
		User_Field $user_field,
		Post_Object_Field $post_object_field,
		Taxonomy_Field $taxonomy_field,
		File_Field $file_field
	) {
		$this->select_field      = $select_field;
		$this->user_field        = $user_field;
		$this->post_object_field = $post_object_field;
		$this->taxonomy_field    = $taxonomy_field;
		$this->file_field        = $file_field;
	}

	public function get_field_instance( Field_Meta $field_meta ): Markup_Field {
		$return_format = $field_meta->get_return_format();

		// comment & nav_menu aren't supported (atm there is no single instance for them).
		$instances = array(
			'post_type' => $this->post_object_field,
			'taxonomy'  => $this->taxonomy_field,
			'user'      => $this->user_field,
			'media'     => $this->file_field,
		);

		if ( key_exists( $return_format, $instances ) ) {
			return $instances[ $return_format ];
		}

		return $this->select_field;
	}

	/**
	 * Static counterpart of get_field_instance(), keep them in sync.
	 *
	 * @return class-string<List_Variable>
	 */
	public static function get_variable_class( Field_Meta $field_meta ): string {
		$classes = array(
			'post_type' => Post_Object_Variable::class,
			'taxonomy'  => Taxonomy_Variable::class,
			'user'      => User_Variable::class,
			'media'     => File_Variable::class,
		);

		return $classes[ $field_meta->get_return_format() ] ?? Select_Variable::class;
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	public static function get_normalized_value( Markup_Field $markup_field, $value, bool $is_multiple ) {
		if ( $is_multiple ) {
			return self::get_instance_values( $markup_field, $value );
		}

		return self::get_instance_value( $markup_field, $value );
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed[]
	 */
	protected static function get_instance_values( Markup_Field $markup_field, $value ): array {
		if ( is_array( $value ) ) {
			return array_map(
				fn( $item ) => self::get_instance_value( $markup_field, $item ),
				$value
			);
		}

		return array();
	}

	/**
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	protected static function get_instance_value( Markup_Field $markup_field, $value ) {
		$is_object_field = $markup_field instanceof Post_Object_Field ||
							$markup_field instanceof User_Field ||
							$markup_field instanceof File_Field;

		if ( $is_object_field ) {
			return self::get_object_id( $value );
		}

		if ( $markup_field instanceof Taxonomy_Field ) {
			return is_array( $value ) ?
				int( $value, 'term_id' ) :
				0;
		}

		return $value;
	}

	/**
	 * @param mixed $value
	 */
	protected static function get_object_id( $value ): int {
		if ( is_array( $value ) ) {
			$id = int( $value, 'ID' );

			// in Pod Blocks 'id' is in lower case.
			return 0 !== $id ?
				$id :
				int( $value, 'id' );
		}

		return 0;
	}
}
