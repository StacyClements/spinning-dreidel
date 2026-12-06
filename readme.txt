=== Spinning Dreidel ===
Tags: hanukkah, chanukah, dreidel, holiday, animation
Requires at least: 6.3
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A festive spinning dreidel for Hanukkah. Pure CSS 3D animation, about 7 KB in total, no jQuery and no external requests.

== Description ==

Adds an animated, spinning dreidel to the corner of your site, in the spirit of the old Happy Snowman plugin.

* Works as soon as you activate it: by default it spins in the bottom-right corner of every page.
* Settings > Spinning Dreidel lets you pick the corner, size (small, medium, large) and colors (blue and white, gold, silver), a transparent or soft-circle background, show it on every page or only the home page, and hide it on phones.
* Optional click-to-spin game: visitors click the dreidel, it spins fast and lands on Nun, Gimel, Hei or Shin, with the traditional meaning shown.
* Optional × button so visitors can hide it for the rest of their visit.
* Optional date range, so it only shows during Hanukkah.
* Shortcode [spinning_dreidel] places a dreidel inside any post or page.
* Respects the visitor's "reduce motion" setting: the dreidel stays still at a slight angle.

== Security and performance ==

* One option row in the database, removed on uninstall. No custom tables, no post meta, no transients.
* Every setting is whitelisted and validated; all output is escaped.
* Settings page requires the manage_options capability and is saved through the WordPress Settings API (nonce checked).
* No direct file access, no external requests, no tracking, no cookies (the × button uses sessionStorage only).
* Assets load only on pages that show the dreidel. The script (1.6 KB) loads with defer, and only if click-to-spin or the × button is on.
* The animation uses only CSS transforms, which the browser runs on the GPU.

== Changelog ==

= 1.1 =
* First release from GitHub. Same features as 1.0.5; release zips are now built automatically.

= 1.0.5 =
* New "Only the pages I pick" option under Where, with a checklist of your pages (and the home page).

= 1.0.4 =
* New Background setting: Transparent (default) or Soft circle.

= 1.0.3 =
* Fix: themes that color every button no longer put a colored box behind the dreidel.

= 1.0.2 =
* Hardening: script translations are encoded with JSON_HEX_TAG and JSON_HEX_AMP.

= 1.0.1 =
* Default corner is now bottom right.

= 1.0.0 =
* First release.
