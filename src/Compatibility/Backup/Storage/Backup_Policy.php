<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Compatibility\Backup\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps the union (each version once) of: the 2 latest versions, and the latest version of each of the 3 newest
 * 'major.minor' lines (counted across the majors, so 1.9 precedes 2.0).
 */
final class Backup_Policy {
	const KEPT_LATEST_COUNT = 2;
	const KEPT_LINES_COUNT  = 3;

	/**
	 * @param string[] $versions all the stored backup versions; the invalid ones are ignored
	 *
	 * @return string[] the versions to remove, newest first
	 */
	public static function get_versions_to_remove( array $versions ): array {
		$sorted_versions = self::sort_valid_versions( $versions );

		$latest_versions      = array_slice( $sorted_versions, 0, self::KEPT_LATEST_COUNT );
		$line_latest_versions = self::get_line_latest_versions( $sorted_versions );
		$kept_versions        = array_merge( $latest_versions, $line_latest_versions );

		return array_values( array_diff( $sorted_versions, $kept_versions ) );
	}

	/**
	 * @param string[] $sorted_versions newest first
	 *
	 * @return string[]
	 */
	protected static function get_line_latest_versions( array $sorted_versions ): array {
		$latest_by_line = array();

		foreach ( $sorted_versions as $version ) {
			$line = self::get_line( $version );

			$latest_by_line[ $line ] = $latest_by_line[ $line ] ?? $version;
		}

		$latest_versions = array_values( $latest_by_line );

		return array_slice( $latest_versions, 0, self::KEPT_LINES_COUNT );
	}

	protected static function get_line( string $version ): string {
		$version_parts = explode( '.', $version );
		$line_parts    = array_slice( $version_parts, 0, 2 );

		return join( '.', $line_parts );
	}

	/**
	 * @param string[] $versions
	 *
	 * @return string[] newest first
	 */
	protected static function sort_valid_versions( array $versions ): array {
		$unique_versions = array_unique( $versions );

		$valid_versions = array_filter(
			$unique_versions,
			fn( string $version ) => 1 === preg_match( '/^\d+\.\d+\.\d+$/', $version )
		);

		usort(
			$valid_versions,
			fn( string $first, string $second ) => version_compare( $second, $first )
		);

		return $valid_versions;
	}
}
