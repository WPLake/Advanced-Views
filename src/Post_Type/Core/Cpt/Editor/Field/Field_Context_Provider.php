<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Field;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Post_Type\Core\Cpt\Editor\Context\Page_Context_Provider;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;
use WP_Post;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

final class Field_Context_Provider implements Page_Context_Provider {
	protected Field_Provider_Cluster $provider_cluster;

	protected Field_Select_Config $config;

	public function __construct( Field_Provider_Cluster $provider_cluster, Field_Select_Config $config ) {
		$this->provider_cluster = $provider_cluster;
		$this->config           = $config;
	}

	public function get_page_js_context( WP_Post $post ): array {
		return array(
			'fieldSelect'              => $this->config->get_select_fields(),
			'allFieldChoicesInEnglish' => $this->compose_field_choices(),
		);
	}

	/**
	 * For field id generation: based on field names, not labels, and transliterated when Intl is available
	 * (useful only for ACF, as Meta Box and Pods don't allow non-English field names).
	 *
	 * @return array<string, string>
	 */
	protected function compose_field_choices(): array {
		$field_choices = $this->get_field_choices();

		// this function is part of the Intl extension, and can be missing in some environments.
		return function_exists( 'transliterator_transliterate' ) ?
			self::transliterate_values( $field_choices ) :
			$field_choices;
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_field_choices(): array {
		// with flag to use field names instead of labels, it's more logical,
		// especially for ML websites, which may have non-English labels, while English names.
		$fields     = $this->provider_cluster->get_field_choices(
			false,
			false,
			true
		);
		$sub_fields = $this->provider_cluster->get_sub_field_choices( false, true );

		/**
		 * @var array<string, string> $field_choices
		 */
		$field_choices = array_merge( $fields, $sub_fields );

		return $field_choices;
	}

	/**
	 * Converts non-english strings, like 'як справи' to 'jak spravi'.
	 *
	 * @param array<string, string> $values
	 *
	 * @return array<string, string>
	 */
	protected static function transliterate_values( array $values ): array {
		foreach ( $values as &$value ) {
			$transliterated = transliterator_transliterate( 'Any-Latin; Latin-ASCII;', $value );
			$value          = string( $transliterated );
		}

		return $values;
	}
}
