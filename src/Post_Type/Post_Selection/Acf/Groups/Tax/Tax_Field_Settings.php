<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Tax;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Term_Settings;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Field\Field_Settings;

defined( 'ABSPATH' ) || exit;

class Tax_Field_Settings extends Group implements Term_Settings {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME  = self::GROUP_NAME_PREFIX . 'tax-field';
	const FIELD_TAXONOMY     = 'taxonomy';
	const FIELD_VALUE_TYPE   = 'value_type';
	const FIELD_TERM         = 'term';
	const FIELD_DYNAMIC_TERM = 'dynamic_term';
	const FIELD_META_GROUP   = 'meta_group';
	const FIELD_META_FIELD   = 'meta_field';
	const VALUE_TYPE_DYNAMIC = 'dynamic';
	const VALUE_TYPE_STATIC  = 'static';

	/**
	 * @a-type tab
	 * @label Taxonomy
	 */
	public bool $taxonomy_tab;
	/**
	 * @a-type select
	 * @return_format value
	 * @required 1
	 * @ui 1
	 * @label Taxonomy
	 */
	public string $taxonomy;
	/**
	 * @a-type select
	 * @ui 1
	 * @required 1
	 * @label Condition
	 * @instructions The posts must have, or must not have, the term.
	 * @choices {"EXISTS":"Has any term","NOT EXISTS":"Has no terms","IN":"Has a specific term","NOT IN":"Doesn't have a specific term"}
	 * @default_value IN
	 */
	public string $comparison;
	/**
	 * @a-type tab
	 * @label Term
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__comparison","operator": "!=","value": "EXISTS"},{"field": "local_acf_views_tax-field__comparison","operator": "!=","value": "NOT EXISTS"}]]
	 */
	public bool $term_value_tab;
	/**
	 * @a-type select
	 * @label Term Source
	 * @instructions Static: a fixed term. <br> Dynamic: resolved when the page is shown.
	 * @default_value static
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__comparison","operator": "!=","value": "EXISTS"},{"field": "local_acf_views_tax-field__comparison","operator": "!=","value": "NOT EXISTS"}]]
	 */
	public string $value_type;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Term
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__value-type","operator": "==","value": "static"}]]
	 */
	public string $term;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Dynamic Source
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__value-type","operator": "==","value": "dynamic"}]]
	 */
	public string $dynamic_term;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Source Field Group
	 * @instructions The group of the field that holds the term ID.
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__dynamic-term","operator": "==","value": "$meta$"}]]
	 */
	public string $meta_group;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Source Field
	 * @instructions A field of the context post that stores term IDs (e.g. an ACF Taxonomy field).
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__dynamic-term","operator": "==","value": "$meta$"}]]
	 */
	public string $meta_field;
	/**
	 * @label Shortcode Argument Name
	 * @instructions Name of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/embedding-shortcode'>shortcode argument</a> that passes the term ID.
	 * @conditional_logic [[{"field": "local_acf_views_tax-field__dynamic-term","operator": "==","value": "$custom-argument$"}]]
	 */
	public string $custom_argument_name;

	public static function create_key( string $taxonomy_name, int $term_id ): string {
		return $taxonomy_name . '|' . $term_id;
	}

	public static function get_term_id_by_key( string $key ): int {
		$term_id = explode( '|', $key )[1] ?? 0;

		return intval( $term_id );
	}

	public function is_dynamic_term(): bool {
		return self::VALUE_TYPE_DYNAMIC === $this->value_type;
	}

	public function get_term_id(): int {
		return self::get_term_id_by_key( $this->term );
	}

	public function get_vendor_key(): string {
		return $this->meta_group;
	}

	public function get_field_id(): string {
		return Field_Settings::get_field_id_by_key( $this->meta_field );
	}

	public function get_taxonomy(): string {
		return $this->taxonomy;
	}

	public function get_comparison(): string {
		return $this->comparison;
	}

	public function get_dynamic_term(): string {
		return $this->dynamic_term;
	}

	public function get_custom_argument_name(): string {
		return $this->custom_argument_name;
	}
}
