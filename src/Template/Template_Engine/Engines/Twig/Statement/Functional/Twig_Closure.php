<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Engines\Twig\Statement\Functional;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Functional\Closure_Token;

/**
 * Twig can't call a closure kept in an array, so the 'invoke' filter is used (native since Twig 3.19,
 * registered by the Twig_Renderer for the older versions).
 */
final class Twig_Closure extends Closure_Token {
	public function get_token(): string {
		$callee    = $this->get_callee();
		$arguments = $this->get_joined_arguments();

		return sprintf( '%s|invoke(%s)', $callee, $arguments );
	}
}
