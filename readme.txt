=== QuixWP Free Shipping Progress for WooCommerce ===
Contributors: quixwp
Tags: woocommerce, free shipping, progress bar
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show accessible progress toward WooCommerce’s configured free shipping rules, with coupon-aware messages and native cart updates.

== Description ==

QuixWP Free Shipping Progress displays progress toward native WooCommerce Free Shipping methods. It does not create shipping methods, change shipping rates, or change eligibility.

* Reads enabled free shipping methods in the shopper’s matching shipping zone.
* Handles minimum spending, coupons, minimum OR coupon, minimum AND coupon, and no requirement.
* Respects WooCommerce’s before-discount setting, displayed tax treatment and currency rounding.
* Confirms actual shipping rates before announcing availability; distinguishes availability from selection.
* Shows separate information for multiple shipping packages.
* Provides classic Cart, Checkout and mini-cart placements, a shortcode, and Gutenberg blocks.
* Uses WooCommerce’s Store API cart extension and cart data store for block updates.
* Choose Classic, Minimal, Gradient, Segments, Stripes or Midnight in WooCommerce > Settings > Free Shipping Progress. Adjust the colors, bar size, icon and messages.
* Preview desktop and mobile layouts with a sample cart and coupon requirement. The preview uses a sample minimum of 100 in your store currency.
* Check each zone’s native free shipping methods, thresholds, discounts and coupon requirements in Shipping diagnostics.
* Includes RTL styles, progressbar semantics and reduced-motion support.

All features are free. No licensing, tracking, advertising, external service, or storefront credits.

Requires WooCommerce 7.0 or later. Newer Blocks APIs are detected before use. On versions without a supported extension area, place the standalone block beside the cart instead.

JavaScript source is included in assets/js/src. The distributed scripts remove the module export and add a generated-file comment. No framework is bundled.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin ZIP using Plugins > Add New > Upload Plugin, then activate.
3. Configure an enabled native Free shipping method in WooCommerce > Settings > Shipping.
4. Open WooCommerce > Settings > Free Shipping Progress to select locations and appearance.
5. Test with your shipping address, coupons and tax settings before enabling on a live store.

== Frequently Asked Questions ==

= Does this plugin provide free shipping? =
No. Configure Free shipping in WooCommerce’s shipping zones. The plugin displays those rules without changing them.

= How do coupon rules work? =
A coupon-only method has no monetary progress bar. When both spending and a coupon are required, reaching the minimum alone does not announce availability. Discount handling follows the method’s native setting.

= Which shipping zone is used? =
WooCommerce matches each shipping package to its destination. Before a shipping address has been calculated, a neutral address message is shown rather than a guaranteed threshold.

= Does it support Cart and Checkout Blocks? =
Automatic placement uses WooCommerce’s documented Order Meta slot when that API is available. The slot is currently experimental in some WooCommerce versions. For manual placement, use Free Shipping Progress (Cart area) in a supported totals area. Use the standalone Free Shipping Progress block beside the cart if the inner area is unavailable. Availability varies by WooCommerce version.

= What about the Mini-Cart Block? =
Edit the Mini-Cart template in the Site Editor and manually insert Free Shipping Progress (Cart area) in an allowed filled-cart/footer area. The plugin registers a native WooCommerce frontend component and reads its cart store; it does not insert HTML into WooCommerce-managed elements. Automatic drawer insertion is not provided. Older versions without this extension area require placement outside the drawer.

= What is the shortcode? =
[quixwp_free_shipping_progress]

In PHP templates, use echo do_shortcode( '[quixwp_free_shipping_progress]' ). Multiple manual instances are intentional. A manual block or shortcode in the main cart/checkout content suppresses its automatic main-content placement. For manual placements inside third-party widgets, reusable blocks or templates, disable the corresponding automatic placement to avoid duplicates.

= When is the indicator hidden? =
When disabled, for virtual-only carts, when no enabled native free shipping method matches the package, or for empty carts when the empty-cart option is enabled. A failed live refresh hides outdated information.

= What if a shipping extension removes free shipping? =
Meeting a minimum does not announce availability unless the current calculated package contains a matching zero-cost native free shipping rate. Other shipping restrictions still apply.

= Does available mean applied? =
No. The message asks shoppers to choose the free shipping option unless that option is already selected. Multiple packages are presented individually.

= Does it support multiple currencies? =
WooCommerce formats amounts using its active currency and decimal settings. Changed currencies and detected currency conversion extensions use a neutral fallback unless a developer explicitly supplies and verifies an integration. No exchange rates are guessed. Developers can use the quixwp_free_shipping_progress_currency_supported and quixwp_free_shipping_progress_threshold filters.

= Can I override the template? =
Copy templates/progress.php to your-theme/quixwp/free-shipping-progress/progress.php. Keep the data-qwp-fsp marker, hidden state, escaping and accessibility attributes. Styling uses --qwp-fsp-* CSS properties.

= Does it store customer data? =
No custom customer records, tracking, tables, scheduled tasks or external requests are added. The plugin uses WooCommerce’s existing cart session and Store API. One WordPress option stores merchant settings. Uninstall removes that option.

== Screenshots ==

1. Design presets and live preview.
2. Shipping diagnostics for three shipping zones.
3. Cart progress below the free shipping minimum.
4. Free shipping available while standard shipping is selected in the Cart Block.

== Changelog ==

= 1.0.0 =
* Initial release with native shipping-rule projection, classic placements, Store API updates, Gutenberg blocks and settings.
