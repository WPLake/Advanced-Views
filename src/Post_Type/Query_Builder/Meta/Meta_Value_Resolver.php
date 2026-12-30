<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta;

defined( 'ABSPATH' ) || exit;

use DateTime;
use Exception;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Meta_Field_Rule;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use Org\Wplake\Advanced_Views\Plugin\Utils\Query_Arguments;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Context_Container_Base;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Context\Query_Context_Container;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Meta_Value_Resolver implements Query_Context_Container {
	use Context_Container_Base;

	private Field_Provider_Cluster $provider_cluster;

	public function __construct( Field_Provider_Cluster $provider_cluster ) {
		$this->provider_cluster = $provider_cluster;
	}

	public function is_supported_field( Field_Meta $field_meta ): bool {
		// query only existing and non-virtual, e.g. Woo_Fields::FIELD_FEATURED is a taxonomy.
		return $field_meta->is_field_exist() &&
			strlen( $field_meta->get_name() ) > 0;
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

			$prepared_value = $this->prepare_value( $meta_value, $value_prefix );

			return $resolve_value( $prepared_value );
		}

		return $meta_value;
	}

	/**
	 * @return array<string, callable(string $field_name):mixed> prefix => resolve_value()
	 */
	protected function get_resolvers( Field_Meta $field_meta ): array {
		return array(
			Meta_Field_Rule::DYNAMIC_VALUE_POST            => fn() => $this->get_current_post_id(),
			Meta_Field_Rule::DYNAMIC_VALUE_POST_FIELD      => fn( string $field_name ) =>
				get_post_meta( $this->get_current_post_id(), $field_name, true ),
			Meta_Field_Rule::DYNAMIC_VALUE_NOW             => fn( string $modifier ) => $this->get_date( $field_meta, $modifier ),
			Meta_Field_Rule::DYNAMIC_VALUE_QUERY           => fn( string $field_name ) =>
				Query_Arguments::get_string_for_non_action( $field_name, Query_Arguments::SOURCE_GET ),
			Meta_Field_Rule::DYNAMIC_VALUE_CUSTOM_ARGUMENT => fn( string $field_name ) =>
				string( $this->get_context()->get_custom_arguments(), $field_name ),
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
	protected function prepare_value( string $meta_value, string $prefix ): string {
		$unprefixed_value = str_replace( $prefix, '', $meta_value );

		return trim( $unprefixed_value );
	}

	protected function get_current_post_id(): int {
		return $this->get_context()->get_post_id();
	}

	/**
	 * @param string $modifier e.g. "+1 day"
	 */
	protected function get_date( Field_Meta $field_meta, string $modifier ): string {
		$target_period = strlen( $modifier ) > 0 ?
			sprintf( 'now %s', $modifier ) :
			'now';

		try {
			// throws an exception if the date is invalid.
			$date = new DateTime( $target_period );
		} catch ( Exception $ex ) {
			return '';
		}

		return $this->provider_cluster->convert_date_to_string_for_db_comparison(
			$field_meta->get_vendor_name(),
			$date,
			$field_meta
		);
	}
}
