<?php
/**
 * The price of a product and its sale.
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

namespace Sale_Keeper;

use DateTimeInterface;

/**
 * A regular price, and a sale price that can have a beginning and an end.
 */
final class Offer {

	/**
	 * Creates an offer from the values that WooCommerce keeps.
	 *
	 * @param string                 $regular Regular price, or an empty text.
	 * @param string                 $sale    Sale price, or an empty text if there is no sale.
	 * @param DateTimeInterface|null $from    Beginning of the sale.
	 * @param DateTimeInterface|null $to      End of the sale.
	 */
	public function __construct(
		public readonly string $regular,
		public readonly string $sale,
		public readonly ?DateTimeInterface $from = null,
		public readonly ?DateTimeInterface $to = null,
	) {}

	/**
	 * Whether there is a sale that has not ended. It may begin later.
	 *
	 * @param DateTimeInterface $now The present time.
	 */
	public function has_sale( DateTimeInterface $now ): bool {
		return '' !== $this->sale && ( null === $this->to || $this->to > $now );
	}

	/**
	 * Whether customers save money with this sale.
	 *
	 * @param string $regular The regular price to compare with.
	 */
	public function is_reduction_from( string $regular ): bool {
		return self::amount( $this->sale ) < self::amount( $regular );
	}

	/**
	 * Whether customers get the same sale at the same time.
	 *
	 * "9.9" and "9.90" are the same price, and a beginning that has passed is the same as no beginning.
	 *
	 * @param self              $other The offer to compare with.
	 * @param DateTimeInterface $now   The present time.
	 */
	public function has_same_sale_as( self $other, DateTimeInterface $now ): bool {
		$beginning = static fn ( self $offer ): ?int => $offer->from > $now ? $offer->from->getTimestamp() : null;

		return ( '' === $this->sale ) === ( '' === $other->sale )
			&& self::amount( $this->sale ) === self::amount( $other->sale )
			&& $beginning( $this ) === $beginning( $other )
			&& $this->to?->getTimestamp() === $other->to?->getTimestamp();
	}

	/**
	 * Prices are compared as whole numbers with four decimal places. No price counts as zero.
	 *
	 * @param string $price A price with a decimal point.
	 */
	private static function amount( string $price ): int {
		return (int) round( (float) $price * 10_000 );
	}
}
