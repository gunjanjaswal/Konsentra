<div align="center">

# 🛡️ Konsentra

### A privacy-first GDPR cookie consent banner for WordPress

Give visitors a real choice about cookies, and keep tracking scripts on hold until they say yes.

![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759B?style=for-the-badge&logo=wordpress&logoColor=white)
![Tested up to](https://img.shields.io/badge/Tested%20up%20to-7.2-21759B?style=for-the-badge&logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-7.2%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![License](https://img.shields.io/badge/License-GPL%20v2-3DA639?style=for-the-badge&logo=gnu&logoColor=white)
![Version](https://img.shields.io/badge/Version-1.2.2-2F80ED?style=for-the-badge)
![No Dependencies](https://img.shields.io/badge/Dependencies-none-FF6B6B?style=for-the-badge)

</div>

---

## ✨ Why Konsentra

Most consent plugins are bloated, hook into a paid service, or quietly load a tracker before anyone clicks a thing. Konsentra does none of that. It's small, it runs entirely on your own site, and it actually blocks scripts until the visitor opts in, which is the part that matters for GDPR.

No external calls. No account. No upsell wall in front of the basics.

## 🚀 Features

| | |
|---|---|
| 🍪 **Granular categories** | Strictly necessary, functional, analytics, and marketing, each toggled on its own |
| 🚫 **Real script blocking** | Tagged scripts stay dormant until the matching category is granted |
| 🎨 **Fully themeable** | Colours, text, and button labels, all with a live WordPress colour picker |
| 📍 **Flexible placement** | Bottom bar, top bar, or a tidy corner box |
| ↩️ **Reopen anytime** | A shortcode lets visitors change their mind whenever they want |
| 🔒 **Privacy by default** | Optional consent logging stores a hashed IP only, never the raw address |
| 📋 **Consent records** | See totals for Accept all, Reject all and custom choices, browse the latest 50 decisions, download the full log as CSV, or clear it |
| 📡 **Google Consent Mode v2** | Sets Google's consent default to denied before your tags load, then updates it to match the visitor's choice |
| 🌍 **Translation ready** | Every string is localised, with a bundled `.pot` file |
| 🧹 **Clean uninstall** | Removes everything it created, single site or multisite |

## 📦 Installation

Requires WordPress 5.8 or later (tested up to 7.2) and PHP 7.2 or later.

**From your dashboard**

1. Go to **Plugins → Add New** and search for Konsentra, or download the zip from [WordPress.org](https://wordpress.org/plugins/konsentra/) and upload it.
2. Activate it.
3. Head to **Settings → Konsentra** to make it yours.

**Manually**

```bash
cd wp-content/plugins
git clone https://github.com/gunjanjaswal/Konsentra.git konsentra
```

Then activate **Konsentra** from the Plugins screen.

## ⚙️ How script blocking works

Any script you want gated behind consent gets a `text/plain` type and a category tag. That stops the browser from running it. Once the visitor grants that category, Konsentra swaps in a real script tag and lets it fire.

```html
<!-- Held back until "analytics" is granted -->
<script type="text/plain" data-cp-category="analytics" src="https://example.com/analytics.js"></script>

<!-- Works for inline scripts too -->
<script type="text/plain" data-cp-category="marketing">
    // your marketing pixel here
</script>
```

Categories you can use: `functional`, `analytics`, `marketing`. Strictly necessary cookies always run.

## 📡 Google Consent Mode v2

Turn on **Google Consent Mode v2** under Script blocking. Konsentra then sets the consent default to denied in the page head, before your Google tags load, and sends an update once the visitor makes a choice.

- Analytics maps to `analytics_storage`
- Marketing maps to `ad_storage`, `ad_user_data` and `ad_personalization`

## 📋 Consent records

Switch on consent logging in the **Consent records** card and Konsentra keeps a record of each choice: the time, a hashed IP and the categories agreed to. The same card shows how many visitors picked Accept all, Reject all or a custom mix, and lists the latest 50 decisions.

**Download CSV** exports the full log. Any cell a spreadsheet could read as a formula is escaped. **Clear log** deletes every stored record after you confirm.

## 🧩 Shortcode

Drop this anywhere (a footer widget or your privacy page is a good spot) to give people a way back to their preferences:

```
[konsentra_settings]
```

Add a custom label if you like:

```
[konsentra_settings label="Cookie settings"]
```

## 🧑‍💻 Developer hook

Konsentra fires a DOM event every time consent changes, so your own scripts can react to it:

```js
document.addEventListener( 'konsentra:updated', function ( event ) {
    // event.detail is a map of category -> true/false
    if ( event.detail.analytics ) {
        // start your analytics
    }
} );
```

## 📂 Project structure

```
konsentra/
├── konsentra.php              # Main plugin file
├── uninstall.php                  # Clean removal
├── readme.txt                     # WordPress.org readme
├── includes/
│   ├── class-konsentra.php            # Bootstrap
│   ├── class-konsentra-settings.php   # Defaults & sanitization
│   └── class-konsentra-frontend.php   # Banner, assets, logging
├── admin/
│   ├── class-konsentra-admin.php
│   ├── views/settings-page.php
│   ├── css/admin.css
│   └── js/admin.js
├── public/
│   ├── css/konsentra.css
│   └── js/konsentra.js
└── languages/
    └── konsentra.pot
```

## 🔐 A note on compliance

Konsentra handles the consent side of things: the banner, the categories, and holding scripts back until someone agrees. Real compliance also depends on your privacy policy, how you handle data, and which services you use. Think of this as one solid piece of the puzzle, not the whole thing.

## 🗺️ Roadmap

- [ ] Auto-scan for common third-party scripts
- [ ] Per-region behaviour (show the banner only where it's required)
- [ ] Import/export of settings

## 📝 Changelog

### 1.2.2
- Moved the "Tested up to" value out of the main plugin file. It now lives only in readme.txt, as WordPress.org requires. No feature changes.

### 1.2.1
- Security: the consent log now limits how many records a single visitor can add in a short time.

### 1.2.0
- New: you can now see your consent records. The Consent records card on the settings page shows how many visitors chose Accept all, Reject all or a custom mix, and lists the latest 50 decisions.
- New: Download CSV exports the full log with exactly what is stored: the time, the hashed IP and the categories agreed to. Cells that a spreadsheet could mistake for a formula are escaped.
- New: a Clear log button deletes every stored record, after a confirmation prompt.

### 1.1.1
- Tested and confirmed compatible with WordPress 7.1.4.

### 1.1.0
- New: Google Consent Mode v2 support. Turn it on under Script blocking and Konsentra sets the consent default to denied before your Google tags load, then updates it to match what the visitor chooses. The Analytics category maps to analytics_storage and the Marketing category to the ad_storage, ad_user_data and ad_personalization signals, so Google Analytics and Ads respect consent out of the box.

### 1.0.4
- Fixed the "Translation loading was triggered too early" notice in the debug log. The banner was being built on plugins_loaded, and reading its default wording asked WordPress for translations before it was ready to serve them. It now waits for init, which is where WordPress expects this to happen.
- No change to the banner, your settings or anything on the front end. If you run with WP_DEBUG on, your log just gets a lot quieter.

### 1.0.3
- Housekeeping: refreshed the icon, banner, and screenshots. No functional changes.

### 1.0.2
- Housekeeping: refreshed the plugin directory assets. No functional changes.

### 1.0.1
- Brightened the banner message text for better readability on the dark background.

### 1.0.0
- First public release
- Consent banner with bottom, top, and corner placements
- Accept all, reject all, and a per-category preferences panel
- Four cookie categories: necessary, functional, analytics, marketing
- Automatic blocking of tagged scripts until consent is granted
- Colour picker, custom text, and button labels in the admin
- `[konsentra_settings]` shortcode to reopen preferences
- Optional anonymised consent logging (hashed IP only)
- `konsentra:updated` JavaScript event for developers
- Translation ready with a bundled `.pot` file
- Clean uninstall on single site and multisite

## 🤝 Contributing

Issues and pull requests are welcome. If you find a bug or have an idea, open an issue and let's talk it through.

## 📄 License

Released under the **GPLv2 or later** license. Do what you like with it, just keep it free.

## 👋 Author

**Gunjan Jaswal**

[![Website](https://img.shields.io/badge/Website-gunjanjaswal.me-2F80ED?style=flat-square&logo=google-chrome&logoColor=white)](https://gunjanjaswal.me)
[![Email](https://img.shields.io/badge/Email-hello@gunjanjaswal.me-EA4335?style=flat-square&logo=gmail&logoColor=white)](mailto:hello@gunjanjaswal.me)
[![Ko-fi](https://img.shields.io/badge/Ko--fi-Support-FF5E5B?style=flat-square&logo=ko-fi&logoColor=white)](https://ko-fi.com/gunjanjaswal)
[![GitHub](https://img.shields.io/badge/GitHub-gunjanjaswal-181717?style=flat-square&logo=github&logoColor=white)](https://github.com/gunjanjaswal)
[![WordPress.org](https://img.shields.io/badge/WordPress.org-Konsentra-21759B?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/plugins/konsentra/)

---

<div align="center">

If Konsentra saved you some time, a ⭐ on the repo means a lot.

</div>
