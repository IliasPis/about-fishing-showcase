<?php

/**
 * Checks the plugin inside a real WordPress with a real WooCommerce. Nothing is simulated here:
 * the prices come from the CSV importer, from the REST API, from the daily job and from the product form.
 *
 * Run it with: composer integration
 */

declare(strict_types=1);

require '/wordpress/wp-load.php';

wp_set_current_user(1);
set_exception_handler(static function (Throwable $error): never {
    echo '  ✗ ', $error->getMessage(), "\n    ", $error->getFile(), ':', $error->getLine(), "\n";
    exit(1);
});
$failures = 0;

/** @param array<string, mixed> $expected */
function check(string $what, array $expected, array $actual): void
{
    global $failures;
    $passed = $expected === $actual;
    $failures += $passed ? 0 : 1;
    echo $passed ? '  ✓ ' : '  ✗ ', $what, "\n";
    if (! $passed) {
        echo '    expected: ', json_encode($expected), "\n    actual:   ", json_encode($actual), "\n";
    }
}

/** What the database says about a product, read again from the beginning */
function saved(int $id): array
{
    $product = wc_get_product($id);

    return [
        'regular' => $product->get_regular_price('edit'),
        'sale' => $product->get_sale_price('edit'),
        'to' => $product->get_date_on_sale_to('edit')?->date('Y-m-d') ?? '',
        'stock' => $product->get_stock_quantity('edit'),
        'customers pay' => $product->get_price('edit'),
        'protected' => Sale_Keeper\Product_Guard::protects($product),
    ];
}

/** Saves the product form in the same way as a person who presses "Update". */
function save_form(int $id, array $fields): void
{
    $_POST = $fields + ['product-type' => 'simple', '_stock_status' => 'instock', '_manage_stock' => 'yes'];
    WC_Meta_Box_Product_Data::save($id, get_post($id));
    $_POST = [];
}

/** A product with 10 pieces for 20 euros, on sale for 14.90 euros until the end of next month */
function product_on_sale(bool $protect): int
{
    $product = new WC_Product_Simple();
    $product->set_name('Spinning rod');
    $product->save();
    save_form($product->get_id(), [
        '_regular_price' => '20',
        '_sale_price' => '14.90',
        '_sale_price_dates_to' => next_month(),
        '_stock' => '10',
    ] + ($protect ? ['sale_keeper_protect' => 'yes'] : []));

    return $product->get_id();
}

function next_month(): string
{
    return date('Y-m-t', strtotime('first day of next month'));
}

/** Imports one line with the importer of WooCommerce. */
function import_csv(array $line): void
{
    require_once WC_ABSPATH.'includes/import/class-wc-product-csv-importer.php';
    $file = tempnam(sys_get_temp_dir(), 'import').'.csv';
    file_put_contents($file, implode(',', array_keys($line))."\n".implode(',', $line)."\n");
    $columns = array_keys($line);
    $result = (new WC_Product_CSV_Importer($file, [
        'parse' => true,
        'update_existing' => true,
        'mapping' => ['from' => $columns, 'to' => $columns],
    ]))->import();
    if (count($result['updated']) !== 1) {
        throw new RuntimeException('The import has not updated the product: '.json_encode($result));
    }
}

/** Collects the messages of the plugin instead of writing them into a file. */
$logger = new class extends WC_Logger
{
    /** @var list<string> */
    private array $messages = [];

    public function log($level, $message, $context = []): void
    {
        if (($context['source'] ?? '') === 'sale-keeper') {
            $this->messages[] = $message;
        }
    }

    /** @return list<string> the messages since the last call */
    public function take(): array
    {
        [$messages, $this->messages] = [$this->messages, []];

        return $messages;
    }
};
add_filter('woocommerce_logging_class', static fn (): WC_Logger => $logger);

echo 'WordPress ', get_bloginfo('version'), ', WooCommerce ', WC()->version, ', PHP ', PHP_VERSION, "\n\n";

echo "An import\n";
$update = ['regular_price' => '22.50', 'sale_price' => '18', 'stock_quantity' => '7'];
$id = product_on_sale(protect: true);
import_csv(['id' => $id] + $update);
check('changes the regular price and the stock, but not a protected sale', [
    'regular' => '22.50', 'sale' => '14.90', 'to' => next_month(), 'stock' => 7,
    'customers pay' => '14.90', 'protected' => true,
], saved($id));
check('leaves a line in the log', [
    "Product {$id} (Spinning rod): kept the sale price 14.90, although an update wanted “18”.",
], $logger->take());

$id = product_on_sale(protect: false);
import_csv(['id' => $id] + $update);
check('changes everything if the sale is not protected', [
    'regular' => '22.50', 'sale' => '18', 'to' => next_month(), 'stock' => 7,
    'customers pay' => '18', 'protected' => false,
], saved($id));

$id = product_on_sale(protect: true);
import_csv(['id' => $id, 'regular_price' => '12', 'stock_quantity' => '10']);
check('ends a sale that would no longer be a reduction', [
    'regular' => '12', 'sale' => '', 'to' => '', 'stock' => 10,
    'customers pay' => '12', 'protected' => false,
], saved($id));
check('says why the sale has ended', [
    "Product {$id} (Spinning rod): ended the sale at 14.90, because the regular price is now 12.",
], $logger->take());

echo "\nA program that uses the REST API\n";
$id = product_on_sale(protect: true);
$request = new WP_REST_Request('PUT', "/wc/v3/products/{$id}");
$request->set_body_params(['regular_price' => '25', 'sale_price' => '', 'date_on_sale_to' => null]);
$status = rest_do_request($request)->get_status();
check('cannot remove a protected sale', [
    'status' => 200, 'regular' => '25', 'sale' => '14.90', 'to' => next_month(), 'protected' => true,
], ['status' => $status] + array_intersect_key(saved($id), array_flip(['regular', 'sale', 'to', 'protected'])));

echo "\nA person in the product form\n";
$id = product_on_sale(protect: true);
save_form($id, ['_regular_price' => '20', '_sale_price' => '13', '_stock' => '10', 'sale_keeper_protect' => 'yes']);
check('can change a protected sale', [
    'regular' => '20', 'sale' => '13', 'to' => '', 'stock' => 10, 'customers pay' => '13', 'protected' => true,
], saved($id));
save_form($id, ['_regular_price' => '20', '_sale_price' => '13', '_stock' => '10']);
check('can end the protection', ['protected' => false], ['protected' => saved($id)['protected']]);
save_form($id, ['_regular_price' => '20', '_sale_price' => '', '_stock' => '10', 'sale_keeper_protect' => 'yes']);
check('cannot protect a sale that does not exist', ['protected' => false], ['protected' => saved($id)['protected']]);

require_once WC_ABSPATH.'includes/admin/wc-meta-box-functions.php';
$product_object = wc_get_product(product_on_sale(protect: true));
ob_start();
do_action('woocommerce_product_options_pricing');
$form = (string) ob_get_clean();
check('sees the checkbox', ['name' => 1, 'checked' => 1], [
    'name' => substr_count($form, 'name="sale_keeper_protect"'),
    'checked' => preg_match('/name="sale_keeper_protect"[^>]*checked/', $form),
]);

echo "\nThe daily job of WooCommerce\n";
$logger->take();
$id = product_on_sale(protect: true);
update_post_meta($id, '_sale_price_dates_from', time() - DAY_IN_SECONDS);
update_post_meta($id, '_price', '20');
wc_delete_product_transients($id);
clean_post_cache($id);
wc_scheduled_sales();
check('starts a protected sale without a complaint', [
    'customers pay' => '14.90', 'protected' => true, 'messages' => 0,
], [
    'customers pay' => saved($id)['customers pay'],
    'protected' => saved($id)['protected'],
    'messages' => count($logger->take()),
]);
update_post_meta($id, '_sale_price_dates_to', time() - HOUR_IN_SECONDS);
clean_post_cache($id);
wc_scheduled_sales();
check('ends the sale on its last day, and the protection with it', [
    'customers pay' => '20', 'protected' => false,
], array_intersect_key(saved($id), ['customers pay' => true, 'protected' => true]));
import_csv(['id' => $id, 'date_on_sale_to' => next_month()] + $update);
check('leaves the next sale to the import', [
    'regular' => '22.50', 'sale' => '18', 'to' => next_month(), 'stock' => 7,
    'customers pay' => '18', 'protected' => false,
], saved($id));

echo "\nA product with variations\n";
$parent = new WC_Product_Variable();
$parent->set_name('Lure');
$parent->save();
$ids = [];
foreach ([0, 1] as $position) {
    $variation = new WC_Product_Variation();
    $variation->set_parent_id($parent->get_id());
    $variation->set_regular_price('8');
    $variation->set_sale_price('5');
    $_POST = $position === 0 ? ['sale_keeper_protect_variation' => ['0' => 'yes']] : [];
    do_action('woocommerce_admin_process_variation_object', $variation, $position);
    $_POST = [];
    $ids[] = $variation->save();
}
foreach ($ids as $id) {
    import_csv(['id' => $id, 'regular_price' => '9', 'sale_price' => '7']);
}
check('has its own protection for each variation', [['9', '5', true], ['9', '7', false]], array_map(
    static fn (int $id): array => array_values(array_intersect_key(
        saved($id),
        ['regular' => true, 'sale' => true, 'protected' => true],
    )),
    $ids,
));

echo "\nThe removal of the plugin\n";
define('WP_UNINSTALL_PLUGIN', 'sale-keeper/sale-keeper.php');
require WP_PLUGIN_DIR.'/sale-keeper/uninstall.php';
global $wpdb;
check('leaves nothing behind', ['rows' => 0], [
    'rows' => (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE '%sale_keeper%'"),
]);

echo "\n", $failures === 0 ? 'All checks passed.' : "{$failures} checks failed.", "\n";
exit($failures === 0 ? 0 : 1);
