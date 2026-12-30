<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Plugin\Acf\Groups\Parents;

use Closure;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\AcfGroup;
use Org\Wplake\Advanced_Views\Vendors\LightSource\AcfGroups\Interfaces\FieldInfoInterface;
use function Org\Wplake\Advanced_Views\Vendors\WPLake\Typed\string;

defined( 'ABSPATH' ) || exit;

abstract class Group extends AcfGroup {
	const GROUP_NAME_PREFIX = 'local_acf_views_';

	// to keep back compatibility.
	const FIELD_NAME_PREFIX            = '';
	const TEXT_DOMAIN                  = 'acf-views';
	protected const FIELD_ID_PREFIX    = 'acf';
	protected const FIELD_ID_SEPARATOR = '-';

	public static function get_acf_field_id( string $field_name ): string {
		return implode(
			self::FIELD_ID_SEPARATOR,
			array( self::FIELD_ID_PREFIX, static::getAcfFieldName( $field_name ) )
		);
	}

	public static function resolve_field_name_from_id( string $field_id ): string {
		$parts  = explode( self::FIELD_ID_SEPARATOR, $field_id );
		$prefix = string( $parts, 0 );

		if ( self::FIELD_ID_PREFIX === $prefix ) {
			array_shift( $parts );
		}

		return implode( self::FIELD_ID_SEPARATOR, $parts );
	}

	/**
	 * The library compares the '@default_value' annotation (always a string) strictly with the typed value,
	 * so the int, float and bool defaults (e.g. the limit -1) were never skipped. The annotation is cast
	 * to the field type the same way as the loader does for a missing value.
	 *
	 * @param mixed $fieldValue
	 */
	protected function isDefaultValue( FieldInfoInterface $fieldInfo, $fieldValue ): bool {
		$default      = $fieldInfo->getArguments()['default_value'] ?? null;
		$type         = $fieldInfo->getType();
		$typed_values = array(
			'bool'  => fn( $value ) => (bool) $value,
			'int'   => fn( $value ) => is_numeric( $value ) ? (int) $value : 0,
			'float' => fn( $value ) => is_numeric( $value ) ? (float) $value : 0.0,
		);
		$cast         = $typed_values[ $type ] ?? null;

		$is_castable = null !== $default &&
			$cast instanceof Closure;

		if ( $is_castable ) {
			return $cast( $default ) === $fieldValue;
		}

		return parent::isDefaultValue( $fieldInfo, $fieldValue );
	}

	protected static function convertCamelCaseToDashes( string $subject ): string {
		$subject = parent::convertCamelCaseToDashes( $subject );

		// for back compatibility.
		return str_replace( '_', '-', $subject );
	}
}
