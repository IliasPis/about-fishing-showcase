<?php
/**
 * The connection between the rules and WooCommerce.
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

namespace Sale_Keeper;

use DateTimeImmutable;
use WC_Product;
use WeakMap;

/**
 * Looks at every product just before it is saved.
 *
 * Imports, the REST API, scheduled jobs and commands all save products in the same way, so there is
 * no list of programs here that could be incomplete. Only the product form is trusted, because it is
 * the one place where a person sees that a sale is protected.
 */
final class Product_Guard {

	private const FLAG = '_sale_keeper_protected';

	/**
	 * Products that a person is saving in the product form.
	 *
	 * @var WeakMap<WC_Product, true>
	 */
	private WeakMap $trusted;

	/** Starts without any trusted product. */
	public function __construct() {
		$this->trusted = new WeakMap();
	}

	/** Registers the check. Variations are products as well, so one action is enough. */
	public function register(): void {
		add_action( 'woocommerce_before_product_object_save', array( $this, 'check' ) );
	}

	/**
	 * Whether the sale of a product is protected.
	 *
	 * @param WC_Product $product A product or a variation.
	 */
	public static function protects( WC_Product $product ): bool {
		return 'yes' === $product->get_meta( self::FLAG );
	}

	/**
	 * Notes what a person has decided in the product form. Without a sale there is nothing to protect.
	 *
	 * @param WC_Product $product The product, with its new values.
	 * @param bool       $protect Whether automatic updates have to leave the sale alone.
	 */
	public function set_by_hand( WC_Product $product, bool $protect ): void {
		$this->trusted[ $product ] = true;

		if ( $protect && '' !== $product->get_sale_price( 'edit' ) ) {
			$product->update_meta_data( self::FLAG, 'yes' );
		} else {
			$product->delete_meta_data( self::FLAG );
		}
	}

	/**
	 * Checks a product that is about to be saved, and restores its sale if necessary.
	 *
	 * @param WC_Product $product The product, with its old and its new values.
	 */
	public function check( WC_Product $product ): void {
		if ( isset( $this->trusted[ $product ] ) || ! self::protects( $product ) ) {
			return;
		}

		// WooCommerce keeps the saved values apart from the new ones until the product has been saved.
		$saved = $product->get_data();
		$shop  = new Offer(
			(string) $saved['regular_price'],
			(string) $saved['sale_price'],
			$saved['date_on_sale_from'],
			$saved['date_on_sale_to'],
		);

		$update = new Offer(
			(string) $product->get_regular_price( 'edit' ),
			(string) $product->get_sale_price( 'edit' ),
			$product->get_date_on_sale_from( 'edit' ),
			$product->get_date_on_sale_to( 'edit' ),
		);

		switch ( Policy::decide( $shop, $update, new DateTimeImmutable() ) ) {
			case Decision::Accept:
				break;

			case Decision::Release:
				$product->delete_meta_data( self::FLAG );
				break;

			case Decision::Keep_Sale:
				$this->set_sale( $product, $shop );
				$this->log( $product, "kept the sale price {$shop->sale}, although an update wanted “{$update->sale}”" );
				break;

			case Decision::End_Sale:
				$this->set_sale( $product, new Offer( $update->regular, '' ) );
				$product->delete_meta_data( self::FLAG );
				$this->log( $product, "ended the sale at {$shop->sale}, because the regular price is now {$update->regular}" );
				break;
		}
	}

	/**
	 * Replaces the sale of a product. The regular price stays as it is.
	 *
	 * @param WC_Product $product The product that is about to be saved.
	 * @param Offer      $offer   The offer with the right sale.
	 */
	private function set_sale( WC_Product $product, Offer $offer ): void {
		$product->set_sale_price( $offer->sale );
		$product->set_date_on_sale_from( $offer->from?->getTimestamp() );
		$product->set_date_on_sale_to( $offer->to?->getTimestamp() );
	}

	/**
	 * Writes a line that the shop can read under WooCommerce > Status > Logs.
	 *
	 * @param WC_Product $product The product.
	 * @param string     $what    What has happened.
	 */
	private function log( WC_Product $product, string $what ): void {
		wc_get_logger()->notice(
			"Product {$product->get_id()} ({$product->get_name()}): {$what}.",
			array( 'source' => 'sale-keeper' )
		);
	}
}
