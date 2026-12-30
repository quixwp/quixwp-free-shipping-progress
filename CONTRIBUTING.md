# Contributing

Clone the repository into wp-content/plugins/quixwp-free-shipping-progress on a local WordPress site. Activate WooCommerce and the plugin. Configure a shipping zone with a native free shipping method.

Edit JavaScript in assets/js/src and commit the regenerated files in assets/js/dist. Use Node.js 22+ and PHP 8.2+ for the development checks. No package installation is needed.

```sh
node tools/build.mjs
php tests/rules.php
php tests/progress.php
php tests/design.php
node tests/frontend.test.mjs
```

For storefront changes, try a classic cart and the Cart Block. Check below, at and above the threshold, then change the address and apply a coupon. Verify that a paid rate can remain selected when free shipping becomes available.

Include reproduction steps, expected behavior and WordPress, WooCommerce and PHP versions in bug reports. Remove customer data, credentials and store-specific identifiers. Follow [Security](SECURITY.md) for private reports. Contributions use the project's GPL-2.0-or-later license.
