<?php
/**
 * Removes everything that the plugin has saved.
 *
 * @package Sale_Keeper
 */

declare( strict_types=1 );

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_post_meta_by_key( '_sale_keeper_protected' );
