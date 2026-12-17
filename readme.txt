=== EliteStuff Notification & Countdown Bar ===
Contributors: elitestuff
Tags: notification bar, announcement bar, countdown timer, top bar, promo bar
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Responsive top or bottom announcement & notification bar with scheduled Sale Day countdown timer, coupon copy, CTA buttons, and unique analytics.

== Description ==

**EliteStuff Notification & Countdown Bar** is a lightweight, conversion-focused, mobile-responsive announcement bar for WordPress and WooCommerce websites — built by [Kartik Monga at EliteStuff](https://elitestuff.pro/wp-plugins/).

Unlike bloated popup builders, it loads zero external icon fonts or third-party scripts, stays crisp with both short taglines and long sentences, works seamlessly with aggressive page caching, and includes privacy-safe unique-visitor analytics right inside WordPress.

= Key Features =

* **Normal Day & Sale Day Profiles:** Keep your everyday announcement and CTA links ready, then switch to your Sale Day banner with a live ticking countdown clock (`DD : HH : MM : SS`) in one click — or schedule Start & End dates in your WordPress timezone.
* **Cache-Proof Countdown & Auto-Revert:** Even when pages are statically cached (WP-Optimize, LiteSpeed Cache, WP Rocket, Cloudflare), the countdown clock syncs accurately and automatically reverts to your Normal bar, displays a custom "Sale Ended" message, or hides when the timer reaches zero.
* **Click-to-Copy Coupon Pill:** Add an optional promotional coupon code right inside the bar with instant 1-click clipboard copy, "Copied!" confirmation, and copy tracking.
* **Up to 4 Custom CTA & Social Buttons:** Choose Highlight CTA or Subtle Pill styling with 14 crisp inline SVG icons (Deals Tag, Flash, Shopping Bag, Gift, Megaphone, Sparkles, Arrow, YouTube, Instagram, X, WhatsApp, Email, Calculator) — zero FontAwesome bloat.
* **Long Sentence Ready:** Choose between **Smart Balanced Wrap** (clean, readable wrapping on desktop & mobile) or **Smooth Horizontal Ticker** (pauses on hover and respects `prefers-reduced-motion`).
* **Top, Sticky Top, or Bottom Floating Placement:** Automatically offsets the WordPress Admin Bar and popular sticky theme headers (Astra, Kadence, GeneratePress, Storefront, WoodMart).
* **Display Targeting:** Show sitewide or homepage-only, exclude specific page/post IDs, and control Desktop/Mobile visibility with cache-friendly responsive CSS.
* **Live Desktop & Mobile Preview:** Preview changes in real time at Desktop and Mobile (375px) widths before saving.
* **Privacy-Safe Unique-Visitor Analytics + CSV Export:** Tracks deduplicated unique impressions, per-button unique clicks, coupon copies, and CTR across Today, Last 7 Days, Last 30 Days, and All Time — with zero raw IP addresses stored, bot filtering, per-IP rate limiting, automatic retention cleanup, and 1-click CSV export.

= Privacy & Security =

* **Zero PII Stored:** Visitor deduplication uses an irreversible salted SHA-256 anonymous hash. Raw IP addresses and personal information are never stored in the database.
* **Hardened REST Telemetry:** The analytics endpoint enforces strict same-origin/referer checks, bot filtering, payload size caps, per-IP sliding-window rate limiting, and server-side allowlisting of configured CTA buttons.
* **Clean Uninstall:** Removes all plugin options, custom tables, and scheduled cron tasks upon deletion (configurable in settings).

== Installation ==

1. Upload the `elitestuff-notification-countdown-bar` folder to `/wp-content/plugins/`, or install the plugin ZIP via **Plugins > Add New > Upload Plugin**.
2. Activate **EliteStuff Notification & Countdown Bar** through the **Plugins** menu in WordPress.
3. Open **Notification Bar** in the WordPress admin sidebar to customize your Normal Day bar, Sale Day countdown, coupon code, buttons, and display rules.

== Frequently Asked Questions ==

= Does the countdown timer work with full-page caching plugins? =

Yes. The plugin embeds exact UTC Unix timestamps via typed inline JSON configuration (`wp_add_inline_script`), so the browser automatically transitions into Sale Mode at your scheduled start time, ticks accurately, and reverts cleanly when the sale ends — even on statically cached HTML pages.

= Does analytics tracking slow down my website? =

No. Tracking uses `navigator.sendBeacon()` (with `fetch` keepalive fallback), deduplicates in `localStorage` so repeat pageviews never send extra requests, and only runs when enabled.

= Are visitor IP addresses stored in my database? =

No. No raw IP addresses or personal data are ever stored. Deduplication relies on anonymous salted SHA-256 hashes, and you can also configure automatic 90/180/365-day pruning or disable analytics completely.

= Will this work with my WordPress theme? =

Yes. All styles are strictly scoped under `.esncb-bar`, use `wp_body_open` with an automatic `wp_footer` mount fallback for older themes, and adapt cleanly to block themes and classic themes alike.

== Screenshots ==

1. Live Desktop & Mobile preview alongside Normal Day and Sale Day mode selector.
2. Privacy-safe unique-visitor analytics dashboard with per-button CTR and CSV export.
3. Responsive top announcement bar with Sale Day countdown clock, coupon code pill, and CTA buttons.

== Changelog ==

= 1.0.1 =
* Fixed a spacing bug where WordPress `wp_localize_script()` cast `sticky: 0` to string `"0"` (truthy in JS), adding top body padding in non-sticky mode. Switched to typed `wp_add_inline_script()` JSON config with defensive JS flag parsing.
* Added WP Fastest Cache auto-purge and sticky-header offset compatibility for Elementor and Floka themes.

= 1.0.0 =
* Initial public release on WordPress.org and elitestuff.pro/wp-plugins.
* Normal Day, Sale Day, and Scheduled Sale countdown bar modes.
* Click-to-copy coupon code pill with analytics tracking.
* Up to 4 customizable buttons with 14 inline SVG icons and 6 color presets.
* Top, Sticky Top, and Bottom Floating placement options.
* Page, excluded-ID, and device visibility targeting.
* Hardened privacy-safe unique-visitor analytics with CSV export and automatic data retention.

== Upgrade Notice ==

= 1.0.0 =
Initial release of EliteStuff Notification & Countdown Bar.
