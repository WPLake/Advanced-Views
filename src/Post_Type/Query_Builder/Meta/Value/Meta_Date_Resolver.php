<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Post_Type\Query_Builder\Meta\Value;

defined( 'ABSPATH' ) || exit;

use DateTime;
use Exception;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Meta;
use Org\Wplake\Advanced_Views\Field_Provider\Core\Field_Provider_Cluster;

final class Meta_Date_Resolver {
	private Field_Provider_Cluster $provider_cluster;

	public function __construct( Field_Provider_Cluster $provider_cluster ) {
		$this->provider_cluster = $provider_cluster;
	}

	/**
	 * @param string $modifier e.g. "+1 day"
	 */
	public function get_date( Field_Meta $field_meta, string $modifier ): string {
		$date = self::create_date( $modifier );

		if ( $date instanceof DateTime ) {
			$date_format = $this->get_db_date_format( $field_meta );

			return $date->format( $date_format );
		}

		return '';
	}

	/**
	 * @return string e.g. "<now +1 day:Ymd>", or an empty string for an invalid modifier.
	 */
	public function get_date_placeholder( Field_Meta $field_meta, string $modifier ): string {
		$date = self::create_date( $modifier );

		if ( $date instanceof DateTime ) {
			return $this->compose_date_placeholder( $field_meta, $modifier );
		}

		return '';
	}

	protected function compose_date_placeholder( Field_Meta $field_meta, string $modifier ): string {
		$period      = self::get_target_period( $modifier );
		$date_format = $this->get_db_date_format( $field_meta );
		$parts       = array(
			$period,
			$date_format,
		);

		$filled_parts = array_filter( $parts, 'strlen' );
		$placeholder  = implode( ':', $filled_parts );

		return sprintf( '<%s>', $placeholder );
	}

	protected function get_db_date_format( Field_Meta $field_meta ): string {
		$vendor_name = $field_meta->get_vendor_name();

		return $this->provider_cluster->get_db_date_format( $vendor_name, $field_meta );
	}

	protected static function create_date( string $modifier ): ?DateTime {
		$target_period = self::get_target_period( $modifier );

		try {
			// throws an exception if the date is invalid.
			return new DateTime( $target_period );
		} catch ( Exception $ex ) {
			return null;
		}
	}

	protected static function get_target_period( string $modifier ): string {
		$target_period = sprintf( 'now %s', $modifier );

		return trim( $target_period );
	}
}
