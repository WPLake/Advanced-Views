<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Utils;

use Closure;
use Throwable;

defined( 'ABSPATH' ) || exit;

/**
 * @template ItemType
 * @template ResultType
 *
 * @param array<int|string, ItemType> $items
 * @param callable(ItemType $item, int|string $key):array<int|string, ResultType> $mapper
 *
 * @return ResultType[]
 */
function flat_map( array $items, callable $mapper ): array {
	$chunks = array();

	foreach ( $items as $key => $item ) {
		$chunk = $mapper( $item, $key );

		$chunks = array_merge( $chunks, $chunk );
	}

	return $chunks;
}

/**
 * @param mixed $value
 */
function is_blank_value( $value ): bool {
	$blank_values = array(
		'',
		array(),
		null,
	);

	return in_array(
		$value,
		$blank_values,
		true
	);
}

// int-safe str_repeat - as native throws an error if $count is negative.
function repeat_str( string $char, int $count ): string {
	return $count > 0 ?
		str_repeat( $char, $count ) :
		'';
}

/**
 * Runs the user code (or anything that calls it), so its failure doesn't break the request.
 *
 * @return mixed the callback's result, or the Throwable on failure.
 */
function invoke_with_catch( Closure $callback ) {
	$buffer_level = ob_get_level();

	try {
		return $callback();
	} catch ( Throwable $error ) {
		close_buffers( $buffer_level );

		return $error;
	}
}

function close_buffers( int $down_to_level ): void {
	while ( ob_get_level() > $down_to_level ) {
		ob_end_clean();
	}
}

// eval() needs the code without the opening tag, to work with 'declare(strict_types=1)'.
function remove_php_opening_tag( string $code ): string {
	$code            = trim( $code );
	$has_opening_tag = 0 === strpos( $code, '<?php' );

	return $has_opening_tag ?
		substr( $code, 5 ) :
		$code;
}

/**
 * Executes snippets with the supports of top-file declarations - 'declare(strict_types=1)'.
 * Intercepts and ignores all the top-level echo statements. Never throws.
 *
 * @param array<string,mixed> $__context
 *
 * @return mixed the snippet's result, or the Throwable on failure.
 */
function eval_snippet( string $__code, array $__context ) {
	$__code         = remove_php_opening_tag( $__code );
	$__buffer_level = ob_get_level();

	ob_start();

	$__evaluate = function () use ( $__code, $__context ) {
		// @phpcs:ignore
		extract( $__context );

		// @phpcs:ignore
		return @eval( $__code );
	};
	$__result   = invoke_with_catch( $__evaluate );

	// the snippet may leave its own buffers open.
	close_buffers( $__buffer_level );

	return $__result;
}

/**
 * Executes templates containing PHP tags, with the output being printed.
 *
 * @param array<string,mixed> $__context
 * @param mixed $__error
 */
function eval_template( string $__code, array $__context, &$__error ): void {
	// @phpcs:ignore
	extract( $__context );

	try {
		$__markup = sprintf( '?>%s', $__code );

		// @phpcs:ignore
		@eval( $__markup );
	} catch ( Throwable $error ) {
		$__error = $error;
	}
}

/**
 * @template T
 *
 * @param array<int|string,T> $full_array
 *
 * @return array<int|string,T>
 */
function paginate_array( array $full_array, int $per_page, int $page_number ): array {
	$count_of_items = count( $full_array );

	$from_index = ( $page_number - 1 ) * $per_page;

	if ( $from_index < $count_of_items ) {
		$to_index = min( $from_index + $per_page, $count_of_items );

		return array_slice(
			$full_array,
			$from_index,
			$to_index - $from_index
		);
	}

	return array();
}
