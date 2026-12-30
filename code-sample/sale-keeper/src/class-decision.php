<?php
/**
 * What happens to an automatic update.
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

namespace Sale_Keeper;

/**
 * The possible answers to an automatic update. The regular price and the stock are saved in every case.
 */
enum Decision {

	/** The update leaves the sale alone. */
	case Accept;

	/** The update wants to change the sale. The sale stays as the shop has set it. */
	case Keep_Sale;

	/** The new regular price is not higher than the sale price. The sale ends. */
	case End_Sale;

	/** The sale is over, so there is nothing left to protect. */
	case Release;
}
