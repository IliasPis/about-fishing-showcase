<?php
/**
 * The rules of the plugin.
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

namespace Sale_Keeper;

use DateTimeInterface;

/**
 * Decides about automatic updates of products with a protected sale.
 *
 * This class knows nothing about WordPress, so every rule can be read here and tested without a shop.
 */
final class Policy {

	/**
	 * Compares the offer of the shop with the offer that an automatic update wants to save.
	 *
	 * @param Offer             $shop   The present offer, set by a person.
	 * @param Offer             $update The offer after the update.
	 * @param DateTimeInterface $now    The present time.
	 */
	public static function decide( Offer $shop, Offer $update, DateTimeInterface $now ): Decision {
		if ( ! $shop->has_sale( $now ) ) {
			return Decision::Release;
		}

		// A new regular price is always welcome. If it is as low as the sale price, however,
		// customers would see a "sale" that saves them nothing or even costs more.
		if ( ! $shop->is_reduction_from( $update->regular ) ) {
			return Decision::End_Sale;
		}

		return $shop->has_same_sale_as( $update, $now ) ? Decision::Accept : Decision::Keep_Sale;
	}
}
