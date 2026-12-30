<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Post_Selection\Acf\Groups\Meta;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents\Group;
use Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Core\Settings\Meta_Field_Rule;
use Org\Wplake\Advanced_Views\Post_Type\Layout\Settings\Groups\Field\Field_Settings;

class Meta_Field_Settings extends Group implements Meta_Field_Rule {
	// to fix the group name in case class name changes.
	const CUSTOM_GROUP_NAME        = self::GROUP_NAME_PREFIX . 'meta-field';
	const FIELD_GROUP              = 'group';
	const FIELD_FIELD_KEY          = 'field_key';
	const FIELD_VALUE_TYPE         = 'value_type';
	const FIELD_DYNAMIC_SOURCE     = 'dynamic_source';
	const FIELD_DYNAMIC_POST_GROUP = 'dynamic_post_group';
	const FIELD_DYNAMIC_POST_FIELD = 'dynamic_post_field';

	const VALUE_TYPE_LITERAL = 'literal';
	const VALUE_TYPE_DYNAMIC = 'dynamic';

	/**
	 * @a-type tab
	 * @label Field
	 */
	public bool $condition_tab;
	/**
	 * @a-type select
	 * @return_format value
	 * @required 1
	 * @ui 1
	 * @label Field Group
	 */
	public string $group;
	/**
	 * @a-type select
	 * @return_format value
	 * @required 1
	 * @label Field
	 * @instructions The field whose value is compared.
	 */
	public string $field_key;
	/**
	 * @a-type select
	 * @ui 1
	 * @required 1
	 * @label Condition
	 * @choices {"=":"Equal to (=)","!=":"Not equal to (!=)",">":"Greater than (>)",">=":"At least (>=)","<":"Less than (<)","<=":"At most (<=)","LIKE":"Contains","NOT LIKE":"Does not contain","EXISTS":"Exists","NOT EXISTS":"Does not exist"}
	 * @default_value =
	 */
	public string $comparison;
	/**
	 * @a-type tab
	 * @label Value
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__comparison","operator": "!=","value": "EXISTS"},{"field": "local_acf_views_meta-field__comparison","operator": "!=","value": "NOT EXISTS"}]]
	 */
	public bool $value_tab;
	// not required, as it's user should be able to select != ''.
	/**
	 * @a-type select
	 * @label Value Source
	 * @instructions Static: a fixed value. <br> Dynamic: resolved when the page is shown.
	 * @default_value literal
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__comparison","operator": "!=","value": "EXISTS"},{"field": "local_acf_views_meta-field__comparison","operator": "!=","value": "NOT EXISTS"}]]
	 */
	public string $value_type;
	/**
	 * @label Value
	 * @instructions Can be empty, to compare with an empty string.
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__value-type","operator": "==","value": "literal"}]]
	 */
	public string $value;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Dynamic Source
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__value-type","operator": "==","value": "dynamic"}]]
	 */
	public string $dynamic_source;
	/**
	 * @a-type select
	 * @return_format value
	 * @ui 1
	 * @label Source Field Group
	 * @instructions The group of the context post's field to use.
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__dynamic-source","operator": "==","value": "$post$."}]]
	 */
	public string $dynamic_post_group;
	/**
	 * @a-type select
	 * @return_format value
	 * @label Source Field
	 * @instructions The field of the context post whose value is used.
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__dynamic-source","operator": "==","value": "$post$."}]]
	 */
	public string $dynamic_post_field;
	/**
	 * @label Date Modifier
	 * @instructions Optionally enter a <a target='_blank' href='https://www.php.net/manual/en/function.strtotime.php'>relative date modifier</a> (e.g. <strong>+1 day</strong>, <strong>-1 week</strong>) to offset the current date/time. Leave empty to use the current date/time as-is.
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__dynamic-source","operator": "==","value": "$now$"}]]
	 */
	public string $dynamic_date_modifier;
	/**
	 * @label URL Parameter Name
	 * @instructions Name of the URL parameter (from &#36;_GET) whose value is used.
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__dynamic-source","operator": "==","value": "$query$."}]]
	 */
	public string $dynamic_query_field;
	/**
	 * @label Shortcode Argument Name
	 * @instructions Name of the <a target='_blank' href='https://wplake.gitbook.io/advanced-views/post-selections/embedding-shortcode'>shortcode argument</a> whose value is used.
	 * @conditional_logic [[{"field": "local_acf_views_meta-field__dynamic-source","operator": "==","value": "$custom-arguments$."}]]
	 */
	public string $dynamic_argument_name;

	public function get_vendor_key(): string {
		return $this->field_key;
	}

	public function get_field_id(): string {
		return Field_Settings::get_field_id_by_key( $this->field_key );
	}

	public function resolve_value(): string {
		if ( $this->is_dynamic_value() ) {
			$resolvers = $this->get_dynamic_value_resolvers();

			$value_resolvers = $resolvers[ $this->dynamic_source ] ?? null;

			return is_callable( $value_resolvers ) ?
				$value_resolvers() :
				'';
		}

		return $this->value;
	}

	public function is_dynamic_value(): bool {
		return self::VALUE_TYPE_DYNAMIC === $this->value_type;
	}

	public function get_comparison(): string {
		return $this->comparison;
	}

	public function set_comparison( string $comparison ): void {
		$this->comparison = $comparison;
	}

	/**
	 * @return array<string, callable(): string> dynamic value token => resolve_value()
	 */
	protected function get_dynamic_value_resolvers(): array {
		return array(
			self::DYNAMIC_VALUE_POST            => fn(): string => self::DYNAMIC_VALUE_POST,
			self::DYNAMIC_VALUE_POST_FIELD      => fn(): string => self::DYNAMIC_VALUE_POST_FIELD . Field_Settings::get_field_meta_by_key( $this->dynamic_post_field )->get_name(),
			self::DYNAMIC_VALUE_NOW             => fn(): string => strlen( trim( $this->dynamic_date_modifier ) ) > 0 ?
				self::DYNAMIC_VALUE_NOW . ' ' . trim( $this->dynamic_date_modifier ) :
				self::DYNAMIC_VALUE_NOW,
			self::DYNAMIC_VALUE_QUERY           => fn(): string=>self::DYNAMIC_VALUE_QUERY . trim( $this->dynamic_query_field ),
			self::DYNAMIC_VALUE_CUSTOM_ARGUMENT => fn(): string => self::DYNAMIC_VALUE_CUSTOM_ARGUMENT . trim( $this->dynamic_argument_name ),
		);
	}
}
