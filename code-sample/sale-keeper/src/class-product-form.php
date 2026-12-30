<?php
/**
 * The checkbox in the product form.
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

namespace Sale_Keeper;

use WC_Product;
use WP_Post;

/**
 * Lets a person protect a sale, next to the fields for its price and its dates.
 */
final class Product_Form {

	private const FIELD = 'sale_keeper_protect';

	/**
	 * Creates the form for a guard.
	 *
	 * @param Product_Guard $guard The guard that receives the decisions.
	 */
	public function __construct( private readonly Product_Guard $guard ) {}

	/** Registers the checkbox and its processing, for products and for variations. */
	public function register(): void {
		add_action( 'woocommerce_product_options_pricing', array( $this, 'show_for_product' ) );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'show_for_variation' ), 10, 3 );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save_product' ) );
		add_action( 'woocommerce_admin_process_variation_object', array( $this, 'save_variation' ), 10, 2 );
	}

	/** Shows the checkbox for a product without variations. */
	public function show_for_product(): void {
		global $product_object;

		if ( $product_object instanceof WC_Product ) {
			$this->show( $product_object, self::FIELD, self::FIELD );
		}
	}

	/**
	 * Shows the checkbox for a variation.
	 *
	 * @param int                  $position  Position of the variation in the form.
	 * @param array<string, mixed> $data      Not needed here.
	 * @param WP_Post              $variation The variation.
	 */
	public function show_for_variation( int $position, array $data, WP_Post $variation ): void {
		$product = wc_get_product( $variation->ID );

		if ( $product instanceof WC_Product ) {
			$this->show( $product, self::FIELD . "_{$position}", self::FIELD . "_variation[{$position}]" );
		}
	}

	/**
	 * Reads the checkbox of a product.
	 *
	 * @param WC_Product $product The product that a person is saving.
	 */
	public function save_product( WC_Product $product ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce has already checked the nonce.
		$this->guard->set_by_hand( $product, isset( $_POST[ self::FIELD ] ) );
	}

	/**
	 * Reads the checkbox of a variation.
	 *
	 * @param WC_Product $variation The variation that a person is saving.
	 * @param int        $position  Its position in the form.
	 */
	public function save_variation( WC_Product $variation, int $position ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce has already checked the nonce.
		$this->guard->set_by_hand( $variation, isset( $_POST[ self::FIELD . '_variation' ][ $position ] ) );
	}

	/**
	 * Prints the checkbox.
	 *
	 * @param WC_Product $product The product or the variation.
	 * @param string     $id      Identifier of the element.
	 * @param string     $name    Name of the field.
	 */
	private function show( WC_Product $product, string $id, string $name ): void {
		woocommerce_wp_checkbox(
			array(
				'id'          => $id,
				'name'        => $name,
				'value'       => Product_Guard::protects( $product ) ? 'yes' : 'no',
				'label'       => __( 'Protect the sale', 'sale-keeper' ),
				'description' => __( 'Automatic updates cannot change the sale price and its dates. The protection ends with the sale.', 'sale-keeper' ),
			)
		);
	}
}
