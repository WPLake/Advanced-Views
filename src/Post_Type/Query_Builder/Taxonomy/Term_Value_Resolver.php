<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Taxonomy;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Term_Settings;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Context_Container_Base;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context_Container;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\any;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\int;

final class Term_Value_Resolver implements Query_Context_Container {
	use Context_Container_Base;

	private Field_Provider_Cluster $provider_cluster;

	public function __construct( Field_Provider_Cluster $provider_cluster ) {
		$this->provider_cluster = $provider_cluster;
	}

	/**
	 * @return mixed[]
	 */
	public function resolve_term_value( Term_Settings $term ): array {
		if ( $term->is_dynamic_term() ) {
			return $this->resolve_dynamic_term( $term );
		}

		$term_id = $term->get_term_id();

		return array( $term_id );
	}

	/**
	 * @return mixed[]
	 */
	protected function resolve_dynamic_term( Term_Settings $term ): array {
		$resolvers    = $this->get_resolvers( $term );
		$dynamic_term = $term->get_dynamic_term();
		$resolver     = $resolvers[ $dynamic_term ] ?? null;

		return is_callable( $resolver ) ?
			$resolver() :
			array();
	}

	/**
	 * @return array<string, callable(): mixed[]>
	 */
	protected function get_resolvers( Term_Settings $term ): array {
		$value_resolvers = $this->get_value_resolvers( $term );

		$context = $this->get_context();

		if ( $context->is_preview() ) {
			$placeholder_resolvers = self::get_placeholder_resolvers( $term );

			return array_merge( $value_resolvers, $placeholder_resolvers );
		}

		return $value_resolvers;
	}

	/**
	 * @return array<string, callable(): mixed[]>
	 */
	protected function get_value_resolvers( Term_Settings $term ): array {
		return array(
			'$current$'         => fn() => array( get_queried_object_id() ),
			'$meta$'            => fn() => $this->resolve_meta_value( $term ),
			'$custom-argument$' => fn() => $this->resolve_custom_value( $term ),
		);
	}

	/**
	 * @return mixed[]
	 */
	protected function resolve_meta_value( Term_Settings $term ): array {
		$vendor_key  = $term->get_vendor_key();
		$vendor_name = $this->provider_cluster->get_vendor_name_by_key( $vendor_key );
		$field_id    = $term->get_field_id();
		$field_data  = $this->provider_cluster->get_field_meta( $vendor_name, $field_id );

		if ( $field_data->is_field_exist() ) {
			$field_name = $field_data->get_name();

			return $this->resolve_field_term_ids( $field_name );
		}

		return array();
	}

	/**
	 * @return mixed[]
	 */
	protected function resolve_field_term_ids( string $field_name ): array {
		$context                = $this->get_context();
		$is_contextless_preview = $context->is_preview() &&
			$context->is_contextless();

		if ( $is_contextless_preview ) {
			return array( sprintf( '<meta_field:%s>', $field_name ) );
		}

		$post_id = $context->get_post_id();

		return self::get_meta_ids( $field_name, $post_id );
	}

	/**
	 * @return mixed[]
	 */
	protected function resolve_custom_value( Term_Settings $term ): array {
		$context          = $this->get_context();
		$custom_arguments = $context->get_custom_arguments();
		$argument_name    = $term->get_custom_argument_name();
		$value            = any( $custom_arguments, $argument_name );

		if ( is_numeric( $value ) ) {
			$term_id = int( $value );

			return array( $term_id );
		}

		if ( is_array( $value ) ) {
			return $value;
		}

		return array();
	}

	/**
	 * @return int[]
	 */
	protected static function get_meta_ids( string $field_name, int $object_id ): array {
		$meta_value = get_post_meta(
			$object_id,
			$field_name,
			true
		);

		if ( is_numeric( $meta_value ) ) {
			$meta_id = int( $meta_value );

			return array( $meta_id );
		}

		$is_id_list = is_array( $meta_value ) &&
			key_exists( 0, $meta_value ) &&
			is_numeric( $meta_value[0] );

		if ( $is_id_list ) {
			return array_map(
				fn( $item ) => int( $item ),
				$meta_value
			);
		}

		return array();
	}

	/**
	 * @return array<string, callable(): mixed[]>
	 */
	protected static function get_placeholder_resolvers( Term_Settings $term ): array {
		$argument_name = $term->get_custom_argument_name();

		return array(
			'$current$'         => fn() => array( '<current_term>' ),
			'$custom-argument$' => fn() => array(
				sprintf( '<custom_argument:%s>', $argument_name ),
			),
		);
	}
}
