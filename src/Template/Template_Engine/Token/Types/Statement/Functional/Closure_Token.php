<?php

declare( strict_types=1 );

namespace Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Functional;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Template\Html\Escaping\Html_Escaper;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Rendering\Token_Printer;
use Org\Wplake\Advanced_Views\Template\Template_Engine\Token\Types\Statement\Variable\Variable_Token;

/**
 * Calls a closure kept in a variable (e.g. '_layout.load_fields'), unlike the Function_Token, which calls a named function.
 */
class Closure_Token extends Function_Token {
	protected Variable_Token $closure;

	/**
	 * @param class-string<Token_Printer> $printer_class
	 */
	public function __construct( string $printer_class, Html_Escaper $escaper, Variable_Token $closure ) {
		parent::__construct( $printer_class, $escaper, '' );

		$this->closure = $closure;
	}

	protected function get_callee(): string {
		return $this->closure->get_token();
	}
}
