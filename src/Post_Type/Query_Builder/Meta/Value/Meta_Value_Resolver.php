<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\Value;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Meta_Field_Rule;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Context_Container_Base;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context_Container;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Meta_Value_Resolver implements Query_Context_Container {
	use Context_Container_Base;

	private Meta_Date_Resolver $date_resolver;

	public function __construct( Meta_Date_Resolver $date_resolver ) {
		$this->date_resolver = $date_resolver;
	}

	/**
	 * IN:
	 * $value = '$.data'
	 * $items = ['#' => 'sharp', '$.' => 'dollar', ]
	 *
	 * Out:
	 * ['$.', 'dollar'] | null
	 *
	 * @template ValueType
	 *
	 * @param array<string, ValueType> $items
	 *
	 * @return array{ 0:string, 1:ValueType } | null
	 */
	public static function find_prefix_item( string $subject, array $items ): ?array {
		$matched_items = array_filter(
			$items,
			fn( string $prefix ) => 0 === strpos( $subject, $prefix ),
			ARRAY_FILTER_USE_KEY
		);

		// sort longest first: e.g. "some$" should be preferred over just "some".
		uksort(
			$matched_items,
			fn( string $prefix_a, string $prefix_b ): int => strlen( $prefix_b ) <=> strlen( $prefix_a )
		);

		$key = array_key_first( $matched_items );

		if ( is_string( $key ) ) {
			return array( $key, $matched_items[ $key ] );
		}

		return null;
	}

	/**
	 * @return mixed
	 */
	public function resolve_meta_value( string $raw_value, Field_Meta $field_meta ) {
		$meta_value = trim( $raw_value );

		$resolvers = $this->get_resolvers( $field_meta );
		$resolver  = self::find_prefix_item( $meta_value, $resolvers );

		if ( is_array( $resolver ) ) {
			[$value_prefix, $resolve_value] = $resolver;

			$prepared_value = self::prepare_value( $meta_value, $value_prefix );

			return $resolve_value( $prepared_value );
		}

		return $meta_value;
	}

	/**
	 * @return array<string, callable(string $field_name):mixed> prefix => resolve_value()
	 */
	protected function get_resolvers( Field_Meta $field_meta ): array {
		$context                = $this->get_context();
		$is_preview             = $context->is_preview();
		$is_contextless_preview = $is_preview &&
			$context->is_contextless();

		$value_resolvers   = $this->get_value_resolvers( $field_meta );
		$request_resolvers = $is_preview ?
			self::get_request_placeholder_resolvers() :
			array();
		$post_resolvers    = $is_contextless_preview ?
			self::get_post_placeholder_resolvers() :
			array();
		$date_resolvers    = $context->requires_value_placeholders() ?
			$this->get_date_placeholder_resolvers( $field_meta ) :
			array();

		return array_merge(
			$value_resolvers,
			$request_resolvers,
			$post_resolvers,
			$date_resolvers
		);
	}

	/**
	 * @return array<string, callable(string $field_name):mixed>
	 */
	protected function get_value_resolvers( Field_Meta $field_meta ): array {
		return array(
			Meta_Field_Rule::DYNAMIC_VALUE_POST            => fn() => $this->get_context()
				->get_post_id(),
			Meta_Field_Rule::DYNAMIC_VALUE_POST_FIELD      => fn( string $field_name ) =>
				$this->get_post_field_value( $field_name ),
			Meta_Field_Rule::DYNAMIC_VALUE_NOW             => fn( string $modifier ) =>
				$this->date_resolver->get_date( $field_meta, $modifier ),
			Meta_Field_Rule::DYNAMIC_VALUE_QUERY           => fn( string $field_name ) =>
				Query_Arguments::get_string_for_non_action( $field_name, Query_Arguments::SOURCE_GET ),
			Meta_Field_Rule::DYNAMIC_VALUE_CUSTOM_ARGUMENT => fn( string $field_name ) =>
				$this->get_custom_argument_value( $field_name ),
		);
	}

	/**
	 * @return array<string, callable(string $modifier):string>
	 */
	protected function get_date_placeholder_resolvers( Field_Meta $field_meta ): array {
		return array(
			Meta_Field_Rule::DYNAMIC_VALUE_NOW => fn( string $modifier ) =>
				$this->date_resolver->get_date_placeholder( $field_meta, $modifier ),
		);
	}

	/**
	 * @return mixed
	 */
	protected function get_post_field_value( string $field_name ) {
		$context = $this->get_context();
		$post_id = $context->get_post_id();

		return get_post_meta(
			$post_id,
			$field_name,
			true
		);
	}

	protected function get_custom_argument_value( string $field_name ): string {
		$context          = $this->get_context();
		$custom_arguments = $context->get_custom_arguments();

		return string( $custom_arguments, $field_name );
	}

	/**
	 * @return array<string, callable(string $field_name):string>
	 */
	protected static function get_request_placeholder_resolvers(): array {
		return array(
			Meta_Field_Rule::DYNAMIC_VALUE_QUERY           => fn( string $field_name ) =>
				sprintf( '<query_arg:%s>', $field_name ),
			Meta_Field_Rule::DYNAMIC_VALUE_CUSTOM_ARGUMENT => fn( string $field_name ) =>
				sprintf( '<custom_argument:%s>', $field_name ),
		);
	}

	/**
	 * @return array<string, callable(string $field_name):string>
	 */
	protected static function get_post_placeholder_resolvers(): array {
		return array(
			Meta_Field_Rule::DYNAMIC_VALUE_POST       => fn() => '<post_id>',
			Meta_Field_Rule::DYNAMIC_VALUE_POST_FIELD => fn( string $field_name ) =>
				sprintf( '<meta_field:%s>', $field_name ),
		);
	}

	/**
	 * IN:
	 * value: "$now$ + 1 day"
	 * prefix: "$now$"
	 *
	 * OUT:
	 * "+ 1 day"
	 * */
	protected static function prepare_value( string $meta_value, string $prefix ): string {
		$unprefixed_value = str_replace( $prefix, '', $meta_value );

		return trim( $unprefixed_value );
	}
}
