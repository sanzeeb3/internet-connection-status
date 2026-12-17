=== Internet Connection Status ===
Contributors: sanzeeb3
Tags: offline, internet connection, network status, notification, forms
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Tell visitors the moment their internet drops, slows down or comes back, and stop forms from being lost while they are offline.

== Description ==

When a visitor's connection drops, most websites just stop working: links spin, buttons do nothing, and a carefully written comment or order disappears on submit. Visitors usually blame your site.

**Internet Connection Status** tells them what is really going on, right away, with a clean notice that fits any theme. When the connection comes back, they are told that too.

= What it does =

* **Offline alert.** Shown as soon as the connection drops, with a live "offline for 0:42" timer and automatic reconnection attempts.
* **Back-online alert.** A short confirmation that hides itself after a few seconds.
* **Slow-connection warning.** Shown once per page when the browser reports a 2G-class connection or your site responds very slowly.
* **Real connection checks.** Browsers sometimes report "online" when nothing gets through, for example when the router has lost its connection. The plugin can confirm by requesting a tiny file from your own site.
* **Form protection.** While a visitor is offline, form submissions are held back and the visitor is told why. What they typed stays on the page, so nothing is lost.
* **"Try now" button.** Visitors can retry straight away instead of waiting.
* **Dashboard and editor alerts.** Optionally warns you and your editors before unsaved work is at risk.

= Make it yours =

* Three styles: floating toast, full-width bar or full-screen overlay.
* Six positions.
* Light, dark, or automatic to match each visitor's device.
* Your own colors and messages for every state.
* An optional short sound, generated in the browser (no audio files).
* A live preview on the settings screen that updates as you edit.

= Built to be light =

* Plain JavaScript, no jQuery, loaded with `defer`, about 7 KB gzipped together with the CSS.
* No external services, no tracking, no cookies. The only network request it ever makes is to a 3-byte file on your own site, and only while the tab is visible.
* Accessible: notices are announced to screen readers, buttons are keyboard friendly, and animations respect "reduce motion".
* Translation ready.

= For developers =

* Filters: `icstatus_load_frontend` (load on the current request) and `icstatus_script_config` (change any option passed to the script).
* JavaScript events on `document`: `icstatus:offline`, `icstatus:online` and `icstatus:slow`.
* JavaScript API: `icstatus.check()`, `icstatus.isOffline()`, `icstatus.preview( 'offline' )` and `icstatus.hide()`.
* The `icstatus-is-offline` class is added to the `<html>` element while offline, so your theme can react too.

Development happens on [GitHub](https://github.com/sanzeeb3/internet-connection-status).

== Installation ==

1. Install the plugin from **Plugins → Add New** and activate it.
2. That's it: alerts are on, with sensible defaults.
3. To change the style, colors or messages, go to **Settings → Connection Status**.

To see it in action, open your site, then open your browser's developer tools and switch the network to "Offline".

== Frequently Asked Questions ==

= Does it slow down my site? =

No. The script is small, loads with `defer` and does nothing until the connection changes. The optional connection check is a request for a 3-byte static file, by default every 30 seconds and only while the tab is visible.

= Does it send data anywhere? =

No. The plugin does not contact any third-party service, does not set cookies and does not collect any data.

= Will it work with my theme and page builder? =

Yes. The notice is added at the end of the page with its own styles, and it is positioned so it does not collide with the admin toolbar.

= Which forms are protected? =

All regular HTML forms: comments, checkout, contact forms, search and so on. Forms that send data in the background without a regular submit are not intercepted, but the visitor still sees the offline alert.

= Can I hide the alert on some pages? =

Yes, with the `icstatus_load_frontend` filter:

`add_filter( 'icstatus_load_frontend', function ( $load ) { return $load && ! is_page( 'landing' ); } );`

= I used version 1.x. What changed? =

Everything. Version 2.0 is a complete rewrite with new features, a new look and new settings. Settings from 1.x are not carried over: the new defaults work out of the box, and the old settings are removed from your database.

== Screenshots ==

1. The offline toast, with a live timer and a "Try now" button.
2. The back-online confirmation.
3. The full-screen overlay style in dark mode.
4. The settings screen with its live preview.

== Changelog ==

= 2.0.0 =
* Complete rewrite. Nothing from 1.x was kept.
* New: offline, back-online and slow-connection alerts.
* New: toast, bar and overlay styles with light, dark and automatic themes.
* New: real connection checks against your own site.
* New: form protection while offline.
* New: offline timer, automatic reconnection and a "Try now" button.
* New: alerts in the dashboard and block editor.
* New: settings screen with live preview.
* New: developer filters, events and JavaScript API.

== Upgrade Notice ==

= 2.0.0 =
A complete rewrite with a new look and new features. Settings from 1.x are not carried over, so review Settings → Connection Status after updating.
