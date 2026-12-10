=== Konsentra - Cookie Consent Banner ===
Contributors: gunjanjaswal
Donate link: https://ko-fi.com/gunjanjaswal
Tags: gdpr, cookie consent, cookie banner, privacy, consent
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.2
Stable tag: 1.2.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight, privacy-first GDPR cookie consent banner with category controls and automatic script blocking until the visitor opts in.

== Description ==

Konsentra gives your visitors a clear choice about the cookies your site uses, and helps you stay on the right side of GDPR and the ePrivacy rules. It ships with a clean, customisable banner, granular cookie categories, and a script blocker that holds tracking code back until someone actually agrees to it.

No account, no external service, no phoning home. Everything runs on your own site.

**What you get**

* A responsive consent banner you can drop in at the top, bottom, or in a corner
* Accept all, reject all, and a preferences panel for per-category control
* Four cookie categories out of the box: strictly necessary, functional, analytics, and marketing
* Automatic blocking of tagged scripts until the matching category is granted
* Full control over colours, text, and button labels, with a live WordPress colour picker
* A shortcode so visitors can reopen their preferences whenever they like
* Optional, anonymised consent logging (hashed IP only, never a raw address)
* Translation ready, with a bundled .pot file
* Clean uninstall that removes everything it created

**Blocking your own scripts**

Tag any script you want held back until consent like this:

`<script type="text/plain" data-cp-category="analytics" src="https://example.com/tag.js"></script>`

When the visitor grants the "analytics" category, Konsentra swaps it for a real script tag and runs it. The same works for inline scripts and for the `functional` and `marketing` categories.

**Developer hooks**

A `konsentra:updated` event fires on `document` every time consent changes, so your own code can react:

`document.addEventListener( 'konsentra:updated', function ( e ) { console.log( e.detail ); } );`

== Installation ==

1. Upload the `konsentra` folder to `/wp-content/plugins/`, or install it from the Plugins screen in your dashboard.
2. Activate the plugin through the Plugins menu in WordPress.
3. Go to Settings, then Konsentra, to set your text, colours, and categories.
4. Tag any third-party scripts you want to gate behind consent (see the Description).

== Frequently Asked Questions ==

= Does this make my site GDPR compliant on its own? =

No plugin can do that by itself. Konsentra gives you the consent banner, category controls, and script blocking you need, but compliance also depends on your privacy policy, how you handle data, and the services you use. Treat it as one important piece, not the whole picture.

= Does it block Google Analytics or Facebook Pixel automatically? =

It blocks any script you tag with `type="text/plain"` and a `data-cp-category` attribute. Add that markup to the scripts you want gated and they will only load once the visitor consents.

= Does it store personal data? =

Only if you switch on consent logging, and even then it stores a hashed IP address, never the real one, along with a timestamp and the categories agreed to.

= Is it translation ready? =

Yes. A `.pot` file is included in the `languages` folder and every string uses the `konsentra` text domain.

= How do visitors change their choice later? =

Add the `[konsentra_settings]` shortcode anywhere, for example in your footer or privacy page, and it renders a link that reopens the preferences panel.

== Screenshots ==

1. The consent banner as visitors first see it.
2. The preferences panel with per-category toggles.
3. The settings screen in the WordPress admin.

== Changelog ==

= 1.2.2 =
* Moved the "Tested up to" value out of the main plugin file. It now lives only in readme.txt, as WordPress.org requires. No feature changes.

= 1.2.1 =
* Security: the consent log now limits how many records a single visitor can add in a short time.

= 1.2.0 =
* New: you can now see your consent records. The Consent records card on the settings page shows how many visitors chose Accept all, Reject all or a custom mix, and lists the latest 50 decisions.
* New: Download CSV exports the full log with exactly what is stored: the time, the hashed IP and the categories agreed to. Cells that a spreadsheet could mistake for a formula are escaped.
* New: a Clear log button deletes every stored record, after a confirmation prompt.

= 1.1.1 =
* Tested and confirmed compatible with WordPress 7.1.4.

= 1.1.0 =
* New: Google Consent Mode v2 support. Turn it on under Script blocking and Konsentra sets the consent default to denied before your Google tags load, then updates it to match what the visitor chooses. The Analytics category maps to analytics_storage and the Marketing category to the ad_storage, ad_user_data and ad_personalization signals, so Google Analytics and Ads respect consent out of the box.

= 1.0.4 =
* Fixed the "Translation loading was triggered too early" notice in the debug log. The banner was being built on plugins_loaded, and reading its default wording asked WordPress for translations before it was ready to serve them. It now waits for init, which is where WordPress expects this to happen.
* No change to the banner, your settings or anything on the front end. If you run with WP_DEBUG on, your log just gets a lot quieter.

= 1.0.3 =
* Housekeeping: refreshed the icon, banner, and screenshots. No functional changes.

= 1.0.2 =
* Housekeeping: refreshed the plugin directory assets. No functional changes.

= 1.0.1 =
* Brightened the banner message text for better readability on the dark background.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.2.2 =
Housekeeping release with no feature changes.

= 1.2.1 =
Security fix release. Please update.

= 1.2.0 =
Adds a consent log viewer with totals, a CSV download and a Clear log button on the settings page.

= 1.1.0 =
Adds Google Consent Mode v2 support so Google Analytics and Ads respect the visitor's cookie choices.

= 1.0.4 =
Clears the "translation loading triggered too early" notice from the debug log. Nothing else changes.

= 1.0.3 =
Asset refresh only; no functional changes.

= 1.0.2 =
Asset refresh only; no functional changes.

= 1.0.1 =
Improves banner text readability.

= 1.0.0 =
First release of Konsentra.
