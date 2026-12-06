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

== Credits ==

By Stacy M. Clements, Milepost 42. Built with Claude, an AI assistant from Anthropic.

== Changelog ==

= 1.1 =
* First public release.
