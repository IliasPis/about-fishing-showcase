# Code sample: Sale Keeper, a small plugin for WooCommerce

A shop prepares a sale by hand. During the night, an automatic update from a supplier replaces the sale price. **Sale Keeper protects the sales that a person has chosen, while the regular price and the stock are still updated.** The rules have 15 tests, and 15 more checks run in a real WordPress with a real WooCommerce.

![The price fields of a product in WooCommerce: regular price, sale price, sale dates and a selected checkbox with the label Protect the sale](docs/product-form.webp)

**[Try it in your browser](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2FIliasPis%2Fabout-fishing-showcase%2Fmain%2Fcode-sample%2Fplayground%2Fblueprint.json)**. The link starts a temporary WordPress inside your browser, with WooCommerce, the plugin and one invented product. It takes about a minute, and nothing is installed.

> [!NOTE]
> This code was written for this repository in December 2026. It is not part of the About Fishing shop and contains no code from it. It uses only the public functions of WordPress and WooCommerce, and the products are invented.

## What it shows

| Topic | Code | Tests |
|---|---|---|
| Rules that can be read and tested without WordPress | [`Policy`](sale-keeper/src/class-policy.php), [`Offer`](sale-keeper/src/class-offer.php), [`Decision`](sale-keeper/src/class-decision.php) | [`PolicyTest`](tests/unit/PolicyTest.php) |
| One check for every way of saving a product | [`Product_Guard`](sale-keeper/src/class-product-guard.php) | [`run.php`](tests/integration/run.php) |
| A checkbox in the product form, also for each variation | [`Product_Form`](sale-keeper/src/class-product-form.php) | [`run.php`](tests/integration/run.php) |
| Tests in a real shop, without a server and without a database | [`blueprint.json`](tests/integration/blueprint.json) | |

## How it works

```mermaid
flowchart TD
    program["Import, REST API<br>or scheduled job"] --> flag{"Is the sale<br>protected?"}
    flag -->|no| saved["Saved as it is"]
    flag -->|yes| policy["Policy compares<br>both offers"]
    policy -->|same sale| saved
    policy -->|another sale| keep["The sale stays,<br>the rest is saved"]
    policy -->|no reduction| finish["The sale ends"]
    policy -->|sale is over| release["The protection<br>ends"]
    person["A person<br>in the product form"] --> saved
```

1. **One place for all programs.** Imports, the REST API and scheduled jobs all save products through WooCommerce. The plugin checks a product just before it is saved, so it needs no list of programs that could be incomplete.
2. **A person is recognised by the form.** Only the product form shows whether a sale is protected, so only the form can change it.
3. **The rules are separate from WordPress.** `Policy` receives two offers and the present time, and returns one of four decisions. This makes every special case a line in a table of tests.
4. **Every intervention leaves a line in the log**, with the price that the update wanted to set.

## Decisions

- **A sale never costs more.** If the new regular price is as low as the protected sale price, the sale ends and the log says why. Protection must not lead to a "sale" without a reduction.
- **The protection ends with the sale.** Otherwise it would silently apply to the next sale, which nobody has protected.
- **The same price can be written in several ways.** `9.9` and `9.90` are equal, and a beginning that has passed is the same as no beginning. Without these two rules, the plugin would intervene in updates that change nothing.
- **Real tests for the parts that depend on WooCommerce.** The [integration test](tests/integration/run.php) imports CSV files with the importer of WooCommerce, calls the REST API, saves the product form and starts the daily job. This is how I noticed that current versions of WooCommerce keep the dates of a sale after its beginning and its end, unlike older ones.
- **Limits.** Programs that write directly into the database go around WooCommerce, and around this plugin. Quick edit and bulk edit count as automatic, because they do not show the protection.

## Run it

```bash
cd code-sample
composer install
composer test
composer integration
```

You need PHP 8.2 or newer, and Node.js for the integration test, which downloads WordPress and WooCommerce by itself. `composer style` checks the coding standards of WordPress, and `composer analyse` checks the types. To use the plugin in a test shop, copy the folder `sale-keeper` into `wp-content/plugins`.

<details>
<summary>Output of the integration test</summary>

```text
WordPress 7.2, WooCommerce 11.4.2, PHP 8.4.29

An import
  ✓ changes the regular price and the stock, but not a protected sale
  ✓ leaves a line in the log
  ✓ changes everything if the sale is not protected
  ✓ ends a sale that would no longer be a reduction
  ✓ says why the sale has ended

A program that uses the REST API
  ✓ cannot remove a protected sale

A person in the product form
  ✓ can change a protected sale
  ✓ can end the protection
  ✓ cannot protect a sale that does not exist
  ✓ sees the checkbox

The daily job of WooCommerce
  ✓ starts a protected sale without a complaint
  ✓ ends the sale on its last day, and the protection with it
  ✓ leaves the next sale to the import

A product with variations
  ✓ has its own protection for each variation

The removal of the plugin
  ✓ leaves nothing behind

All checks passed.
```

</details>

## Licence

Copyright © 2026 Ilias Pisanos. The code is published so that it can be read and tried. See [LICENSE](LICENSE) for what that includes.
