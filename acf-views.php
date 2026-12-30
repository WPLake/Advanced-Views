<?php
/**
 * Plugin Name: Advanced Views
 * Plugin URI: https://wplake.org/advanced-views-lite/
 * Description: Template framework for crafting fully customizable layouts powered by dynamic data and built-in JavaScript libraries.
 * Version: 3.9.10
 * Author: WPLake
 * Author URI: https://wplake.org/advanced-views-lite/
 * Text Domain: acf-views
 * Domain Path: /lang
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

namespace Org\Wplake\Advanced_Views;

defined( 'ABSPATH' ) || exit;

use Org\Wplake\Advanced_Views\Plugin\Lifecycle\Plugin_Loader;
use Org\Wplake\Advanced_Views\Plugin\Plugin;

( function (): void {
	// omit loading if the Pro version is already loaded.
	if ( class_exists( Plugin::class ) ) {
		return;
	}

	require_once __DIR__ . '/src/autoloader.php';

	Plugin_Loader::load( __FILE__ );
} )();
