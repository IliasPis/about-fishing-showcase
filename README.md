# About Fishing

**The online shop of a fishing equipment store in Lamia, for retail and trade customers, built on WooCommerce.** I rebuilt it alongside the existing shop, which remained open until the switch. Every product and every variation was checked in advance, 26,182 in total.

<p align="center">
  <img src="docs/images/home.webp" width="100%" alt="Homepage of About Fishing in Greek: a large headline beside a slanted blue banner with two new models of lures in several colours">
</p>

**[Visit aboutfishing.gr](https://aboutfishing.gr)** or **[open the case study on iliaspisanos.com](https://iliaspisanos.com/projects/about-fishing/)**, with a recording and an interactive preview

[Functions](#functions) · [My contribution](#my-contribution) · [The switch](#the-switch) · [Architecture](#architecture) · [Code sample for WooCommerce](#code-sample)

<table>
  <tr><th align="left" scope="row">Role</th><td>Full Stack Developer &amp; Technical Lead</td></tr>
  <tr><th align="left" scope="row">Year</th><td>2026</td></tr>
  <tr><th align="left" scope="row">Client</th><td>About Fishing, fishing equipment shop in Lamia</td></tr>
  <tr><th align="left" scope="row">Built with</th><td>WordPress, WooCommerce, PHP, JavaScript, CSS, SQL, XML, Elementor, WP All Import, Redis, Cloudflare</td></tr>
  <tr><th align="left" scope="row">Status</th><td><b>Live</b>, with ongoing maintenance</td></tr>
</table>

> [!NOTE]
> This repository is a case study with a separate [code sample for WooCommerce](code-sample). The source code of the shop is not included, because the shop was developed for a client. The code in `code-sample` was written for this repository, is not part of the shop and contains no code from it.

## The project

The shop was already running on WooCommerce and had to remain open throughout the project. I therefore developed the new one alongside it, at a separate address, until the day of the switch.

The design would change, but customers and search engines had to find **the same products, the same page addresses and the same trade prices**.

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/techniques.webp" width="100%" alt="Tiles for spinning, slow jigging, eging, surf casting, LRF, shore jigging and spearfishing">
      <p><b>Shopping by technique.</b> Customers who know the fishing technique, but not the name of the product, can start from there.</p>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/search.webp" width="100%" alt="The search field with eight products below it, each with a picture, code, availability and price">
      <p><b>Live search.</b> Photograph, code, availability and price appear while the customer types.</p>
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="docs/images/filters.webp" width="100%" alt="Fishing reels of one brand, with filters for brand, price, size and availability at the side">
      <p><b>Detailed filters.</b> They cover the criteria that matter to an angler, and the active ones stay visible above the list.</p>
    </td>
    <td width="50%" valign="top">
      <img src="docs/images/product.webp" width="100%" alt="Product page of a fishing reel with its picture, a product code with a copy button, models and delivery information">
      <p><b>A code for each variation.</b> It appears under the title with a copy button and changes with the selected variation.</p>
    </td>
  </tr>
</table>

## Functions

| Function | What it offers |
|---|---|
| Filters | Brand, length, weight, price, colour, size and availability. On a phone they open in their own panel, and the button at the bottom shows how many products remain |
| Retail and trade in one shop | Trade customers sign in to the same shop and see their own prices |
| Campaign price protection | During automatic updates, the products of a campaign keep the price and the dates set by the shop |
| Cookie consent | The shop has its own banner and keeps a record of each choice, which is applied in the browser and on the server |
| Cards and instalments | Card payments and Klarna. The payment scripts load only on the pages where they are needed |

<p align="center">
  <img src="docs/images/phone-home.webp" width="24%" alt="Homepage on a phone, with a product banner above the headline">
  <img src="docs/images/phone-menu.webp" width="24%" alt="The second level of the menu on a phone, with the product categories and a button that leads back">
  <img src="docs/images/phone-category.webp" width="24%" alt="The category for fishing reels on a phone, with one brand selected">
  <img src="docs/images/phone-filters.webp" width="24%" alt="Filter panel on a phone, with one brand selected and the number of products beside each brand">
</p>

## My contribution

| Part of the project | What I did | Technical implementation |
|---|---|---|
| Rebuild | Rebuilt the shop on WooCommerce while the existing one remained open | WordPress, WooCommerce, Elementor and the commercial Rey theme, with my own additions to the product page |
| Catalogue check | Compared the new catalogue with the existing one, record by record | Every product and variation was matched by its code and compared field by field. Pictures were compared by content rather than by file name |
| Switch | Organised and led the migration and the relaunch | One script with a check before every step and an automatic return to the previous shop |
| Custom functions | Developed the protection of campaign prices, a code for each variation and the consent banner | Small plugins, separate from the theme. Each function can be checked and updated independently |
| Product data | Set up the XML integrations that update the products automatically | Automatic updates can change only the price and the stock |
| Performance | Optimised the loading without a compromise in design or functions | Pages that are the same for everyone come from a cache, and the fonts load first so that the layout stays stable |
| Maintenance | Maintain the live shop | Small changes, each with a backup, a check and a rollback plan |

The plugins for trade customers and for shipping rules already existed and were kept.

## The switch

```mermaid
flowchart TD
    backup["Final backup"] --> checks{"Checks"}
    checks -->|passed| change["Switch to<br>the new shop"]
    checks -->|failed| stay["The script stops.<br>The previous shop stays open"]
    change --> final{"Final checks"}
    final -->|passed| ready["The new shop is open"]
    final -->|failed| restore["The previous shop is<br>restored automatically"]
```

A single script carried out the whole procedure: a final backup, checks, the switch and a second round of checks. If a check does not pass, the script stops and **restores the previous shop automatically**. After the switch, the previous shop was kept unchanged, with a second script ready to restore it.

Before that day, every change to the new catalogue was prepared with a backup, a dry run, a log and a separate check, and every difference was explained before it was accepted.

## Architecture

```mermaid
flowchart TD
    data["Product data<br>automatic updates"] --> import["Import<br>price and stock only"]
    import --> guard["Campaign protection<br>keeps the shop's prices"]
    guard --> shop["WooCommerce<br>retail and trade,<br>one catalogue"]
    shop --> cache["Page cache<br>for guests only"]
    plugins["Custom plugins<br>product page, consent"] --> cache
    cache --> cdn["CDN<br>in front of the shop"]
```

- **A campaign belongs to the shop.** Automatic updates can change only the price and the stock, and the products of a campaign keep the values that the shop has set.
- **The cache is for guests.** The basket, the checkout and the pages of trade customers are always built on request.
- **A personal choice is never cached.** The answer to the cookie banner is read from each visitor's own choice and applied in the browser and on the server, even when the page itself comes from the cache.

## Results

| Result | What was checked |
|---|---|
| 26,182 | products and variations, before the switch |
| 22 | checks of the trade functions, all successful |

## A decision and its cost

A second shop alongside the first one means twice the work for a while: every difference between the two catalogues has to be found and explained. I chose this way because the alternative was to change an open shop step by step, in front of its customers. The existing shop remained open until the switch, and the way back was always ready.

## Code sample

[![Code sample](https://github.com/IliasPis/about-fishing-showcase/actions/workflows/code-sample.yml/badge.svg)](https://github.com/IliasPis/about-fishing-showcase/actions/workflows/code-sample.yml)

The folder [`code-sample`](code-sample) contains **Sale Keeper, a small and complete plugin for WooCommerce**. It answers a general question: how can a sale that a person has prepared survive an automatic update? The regular price and the stock are still updated, while the sale price and its dates stay as they are.

<p align="center">
  <img src="code-sample/docs/product-form.webp" width="80%" alt="The price fields of an invented product in WooCommerce, with a selected checkbox with the label Protect the sale">
</p>

| Topic | Code | Tests |
|---|---|---|
| Rules that can be tested without WordPress | [`Policy`](code-sample/sale-keeper/src/class-policy.php), [`Offer`](code-sample/sale-keeper/src/class-offer.php) | [`PolicyTest`](code-sample/tests/unit/PolicyTest.php), 15 tests |
| One check for imports, the REST API and scheduled jobs | [`Product_Guard`](code-sample/sale-keeper/src/class-product-guard.php) | [`run.php`](code-sample/tests/integration/run.php), 15 checks in a real WordPress with WooCommerce |

**[Try the plugin in your browser](https://playground.wordpress.net/?blueprint-url=https%3A%2F%2Fraw.githubusercontent.com%2FIliasPis%2Fabout-fishing-showcase%2Fmain%2Fcode-sample%2Fplayground%2Fblueprint.json)**, in a temporary WordPress that needs no installation.

```bash
cd code-sample
composer install
composer test
composer integration
```

The [documentation of the sample](code-sample/README.md) explains the rules, the decisions and the limits.

## Credits

- **Shop, name and logo:** About Fishing
- **Product texts and photographs:** the shop and its suppliers
- **Platform:** WordPress and WooCommerce, with the commercial Rey theme and Elementor
- **Plugins for trade customers and for shipping rules:** already part of the previous shop, kept in the new one

Text © 2026 Ilias Pisanos. The shop, its name, its logo and its pictures belong to their respective owners. The code sample has [its own licence](code-sample/LICENSE).
