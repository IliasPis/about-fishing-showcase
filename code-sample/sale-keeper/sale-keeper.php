<?php
/**
 * Plugin Name:          Sale Keeper
 * Description:          Protects the sales of a shop from automatic updates. Imports can still change the regular price and the stock.
 * Version:              1.0.0
 * Requires at least:    7.1
 * Requires PHP:         8.2
 * Requires Plugins:     woocommerce
 * Author:               Ilias Pisanos
 * Author URI:           https://iliaspisanos.com
 * Text Domain:          sale-keeper
 * WC requires at least: 11.0
 * WC tested up to:      11.4
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

namespace Sale_Keeper;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/class-offer.php';
require_once __DIR__ . '/src/class-decision.php';
require_once __DIR__ . '/src/class-policy.php';
require_once __DIR__ . '/src/class-product-guard.php';
require_once __DIR__ . '/src/class-product-form.php';

add_action(
	'before_woocommerce_init',
	static function (): void {
		FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__ );
	}
);

add_action(
	'woocommerce_loaded',
	static function (): void {
		$guard = new Product_Guard();
		$guard->register();
		( new Product_Form( $guard ) )->register();
	}
);
