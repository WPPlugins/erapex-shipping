=== Erapex Shipping ===

Contributors: erapex
Tags: WooCommerce shipping, shipping rules, weight shipping, value shipping, Table rate shipping
Requires Plugins: WooCommerce
Requires at least: 5.0
Tested up to: 7.2
WC requires at least: 5.0
WC tested up to: 11.3
Requires PHP: 7.4
Stable tag: 2.2.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Weight, value, and table rate shipping with smart rule conflict detection — calculate accurate rates and avoid costly shipping errors.

== Description ==

= Smart Shipping Rules for WooCommerce =

**Table rate shipping**, **weight-based shipping**, and **value-based shipping** made easy. Erapex Shipping gives you precise control over your shipping costs with a visual spreadsheet-like interface.

Create shipping rules that automatically calculate the right cost based on:
* 📦 **Package weight** - Charge progressively as cart weight increases
* 💰 **Order value** - Free shipping above $X, premium for high-value items
* 🌍 **Destination** - Different rates for local vs international
* 🚚 **Shipping classes** - Different rates for fragile, heavy, or bulky items

= 🎯 100% Accurate Calculations =

* Auto-detect rule conflicts before they cause problems. Our built-in conflict detection warns you when rules overlap, so you never lose customers to wrong shipping charges.

= ⚡ Key Features =

* Weight-based shipping - Charge by kilogram/pound with per-unit or tiered pricing
* Value-based shipping - Set rules based on cart total, perfect for free shipping thresholds
* Destination control - Specific countries or "any destination" - full flexibility
* Full shipping class support - Heavy, fragile, oversized — all supported
* 3 flexible pricing models - Flat rate, per-weight unit, or base cost + additional per weight
* Rule conflict detection - Never lost customers for wrong shipping charges
* Bulk actions - Enable/disable/delete multiple rules at once
* JSON import/export - Backup and restore your rules in seconds
* Visual rule table - Edit like a spreadsheet, see all rules at once
* HPOS compatible - Full support for WooCommerce High-Performance Order Storage
* Block checkout ready - Works seamlessly with Cart & Checkout blocks
* Fully responsive - Works perfectly on desktop, tablet, and mobile
* No coding required - Intuitive point-and-click interface

= 💡 Common Use Cases =

| Use Case | How Erapex Shipping Helps |
|----------|--------------------------|
| 📦 Heavy equipment | Scale shipping costs with weight |
| 📚 Online bookstore | Free shipping above $50 to encourage larger orders |
| 🔮 Fragile items | Add handling fee for international fragile shipments |
| 🌍 International store | Different rates for domestic vs international customers |

= 🔒 Upgrade to Pro =

* Advanced conflict detection - Detects conflicts in extended conditions
* Shipping simulator - Test rules before launch, avoid $20+ mistakes
* Bulk edit - Edit 50+ rules in 2 minutes (was 4 hours)
* Rule duplication - Copy existing rules in one click
* CSV import/export - Edit rules in Excel, deploy in seconds
* Dimensional weight - Charge by volumetric weight for large packages
* Extended conditions - Item count, user role, day of week, and more

[Learn more about Pro features](https://erapex.com/pricing/)

= Free vs Pro =

| Feature | Free | Pro |
|---------|------|-----|
| Weight/Value/Destination rules | ✅ | ✅ |
| Shipping class rules | ✅ | ✅ |
| Basic conflict detection | ✅ | ✅ |
| JSON import/export | ✅ | ✅ |
| Bulk enable/disable/delete | ✅ | ✅ |
| **Advanced conflict detection** | ❌ | ✅ |
| **Shipping simulator** | ❌ | ✅ |
| **Bulk edit rules** | ❌ | ✅ |
| **Bulk duplicate rules** | ❌ | ✅ |
| **CSV import/export** | ❌ | ✅ |
| **Dimensional weight** | ❌ | ✅ |
| **Extended conditions** | ❌ | ✅ |
| **Bulk edit extended conditions** | ❌ | ✅ |
| **Official automatic updates** | ❌ | ✅ |
| **Priority support** | ❌ | ✅ |

== Installation ==

1. Go to WordPress Admin → Plugins → Add New → Upload Plugin
2. Choose the downloaded ZIP file and click "Install Now"
3. Activate the plugin through the 'Plugins' menu
4. Go to **WooCommerce → Settings → Shipping → Shipping Zones**
5. Add a shipping zone or edit an existing one
6. Click "Add shipping method" and select **Erapex Shipping**
7. Start adding your shipping rules!

== Frequently Asked Questions ==

= Do I need coding skills? =

No. Everything is point-and-click.

= What features are included in the Free version? =

The Free version includes weight, value, shipping class, destination rules, basic conflict detection, JSON import/export, and bulk enable/disable/delete. Advanced features like bulk editing, shipping simulator, conflict detection for extended conditions, and dimensional weight are available in Pro.

= Does the plugin work with WooCommerce HPOS? =

Yes! Erapex Shipping is fully compatible with WooCommerce High-Performance Order Storage (HPOS).

= Does the plugin work with WooCommerce Blocks / Cart & Checkout blocks? =

Yes! The shipping calculation works seamlessly with the block-based checkout.

= Will the plugin slow down my site? =

No. The plugin is optimized with caching and minimal database queries.

= Does the plugin support multilingual sites? =

Yes! The plugin is fully translatable with a .pot file included.

= What happens if two rules conflict? =

The plugin includes built-in conflict detection that warns you when rules overlap.

= Can I upgrade to Pro? =

Yes. Visit [erapex.com/pricing](https://erapex.com/pricing) for more information.

== Changelog ==
= 2.2.1 – 2026-12-08 =
* Added: Review and support links below the rules table
* Tested with WordPress 7.2

= 2.2.0 – 2026-11-17 =
* Added: Pagination support for rules table (10/25/50/100 rules per page)
* Added: "Unsaved changes" warning when switching pages with pending edits
* Added: Per-page selector with tooltip
* Fixed: Duplicate _id in imported rules now auto-regenerated
* Fixed: Rule names could duplicate across pages when adding new rules
* Improved: Export now exports all rules from full data, not just current page
* Improved: getNextRuleNumber() and autoFillEmptyTitles() read from full data
* Tested with WooCommerce 11.3

= 2.1.0 – 2026-10-14 =
* Tested with WordPress 7.1 and WooCommerce 11.2

= 2.0.1 – 2026-07-07 =
* Fix: PHP error during plugin upgrade (in_array() type error)

= 2.0.0 – 2026-07-01 =
* Major architectural overhaul: Rule ID system, smart rule merging, and auto-disable for conflicts when add-ons are deactivated
* Improved conflict detection with disabled rule bypass and `_auto_disabled` flag
* Unified `enabled` field to string format for better data consistency
* Added extension hooks for third-party integrations
* Removed Import/Export from bulk action dropdown
* Tested with WooCommerce 10.9

= 1.1.2 – 2026-05-29 =
* Tested with WordPress 7.0 and WooCommerce 10.8
* Bug fixes

= 1.1.0 – 2026-05-15 =
* Full shipping class support
* Bug fixes

= 1.0.0 – 2026-04-03 =
* First public release
* Weight and value conditions
* Country targeting
* Shipping classes
* Three pricing models
* Conflict detection
* JSON import/export
* Tested with WordPress 6.9 and WooCommerce 10.6

== Screenshots ==

1. Main rules interface - Clean spreadsheet-like interface showing the shipping rules table
2. Add rule dialog - Easy rule creation with all configuration options
3. Conflict detection - Automatic warning when rules overlap

== Privacy ==

This plugin does not collect any personal data by default. With your consent, anonymous usage data (plugin version, PHP version, WordPress version, WooCommerce version) may be transmitted securely to erapex.com to help improve the plugin. You can change your preference anytime in the plugin settings.

Privacy Policy: https://erapex.com/privacy-policy/

== Links ==

* [Official Website](https://erapex.com)
* [Support](https://erapex.com/support)
* [WordPress.org support forum](https://wordpress.org/support/plugin/erapex-shipping)