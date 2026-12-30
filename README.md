![QuixWP Free Shipping Progress Bar for WooCommerce](screenshots/banner.png)

# QuixWP Free Shipping Progress for WooCommerce

Show shoppers how much more to spend for free shipping. The bar follows the shipping zone, cart and coupon rules you already use in WooCommerce. All six designs are free. No account, license key or tracking.

[**Download the installable ZIP**](https://github.com/quixwp/quixwp-free-shipping-progress/releases/latest/download/quixwp-free-shipping-progress.zip) · [Try the cart demo](https://quixwp.com/free-shipping-progress/) · [Documentation](https://quixwp.com/free-shipping-progress/documentation/) · [FAQ](https://quixwp.com/free-shipping-progress/faq/)

## What shoppers see

With a $100 minimum and $75 in qualifying products, the bar shows $25 left to spend. If a $10 coupon reduces the qualifying amount, the gap grows to $35. When WooCommerce calculates the minimum before discounts, the gap stays at $25.

The plugin checks the rates WooCommerce actually returns before announcing free shipping. If a shopper still has a paid option selected, the message prompts them to switch.

| Below the minimum | Free shipping available |
| --- | --- |
| ![Cart showing the amount remaining](screenshots/screenshot-3.png) | ![Cart Block with standard shipping still selected](screenshots/screenshot-4.png) |

## Set up your store

Requires WordPress 6.0+, WooCommerce 7.0+ and PHP 7.4+.

1. Download **quixwp-free-shipping-progress.zip** from [Releases](https://github.com/quixwp/quixwp-free-shipping-progress/releases). Use the named plugin asset for installation.
2. In WordPress, go to **Plugins → Add New Plugin → Upload Plugin**. Install and activate the ZIP.
3. Under **WooCommerce → Settings → Shipping**, enable the native Free shipping method in a shipping zone and configure its requirements.
4. Open **WooCommerce → Settings → Free Shipping Progress**. Pick a placement, customize the message and preview the design.
5. Test a physical product with an address in that zone. Change the quantity and apply a coupon to check the amount shown.

| Design and live preview | Shipping diagnostics |
| --- | --- |
| ![Choose from six progress bar presets](screenshots/screenshot-1.png) | ![Review the free shipping rules in each zone](screenshots/screenshot-2.png) |

## Place the bar

- **Classic templates** — choose cart, checkout or mini-cart placement.
- **Cart and Checkout Blocks** — use automatic placement where supported, or add the standalone block beside the cart.
- **Mini-Cart Block** — add the Cart area block manually in a supported Mini-Cart template.
- **Shortcode** — place `[quixwp_free_shipping_progress]` in a page or widget.

The plugin displays existing rules and leaves shipping rates unchanged. It handles multiple packages separately and supports right-to-left layouts and reduced motion. See [compatibility and privacy details](readme.txt).

## Help and development

[Get store setup help](https://quixwp.com/free-shipping-progress/support/) · [Report a bug](https://github.com/quixwp/quixwp-free-shipping-progress/issues) · [Contribute](CONTRIBUTING.md) · [Report a security issue privately](SECURITY.md)

Released under [GPL-2.0-or-later](LICENSE) by [QuixWP](https://quixwp.com/).
