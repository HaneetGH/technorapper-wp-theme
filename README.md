# TechnoRapper

Open-source WordPress magazine theme: a photo board homepage, desk rail, hamburger side menu, paged archives, story pages, and built-in ad slots.

![Homepage](screenshot.png)

GPL v2 or later. Use it on your own news or review site, fork it, and ship ads from your own account.

## Features

- Photo-board front page with image-led stories
- Desk rail built from your categories
- Hamburger side menu for desks, nested sections, and site pages
- Paged archives, search, single posts, and static pages
- Built-in contact form on Contact Us when a form plugin shortcode is missing
- RSS at `/feed/` and normal WordPress permalinks
- Ad slots on home, archives, the sidebar, and under posts
- No bundled ad account — each site pastes its own client and slot IDs

## Requirements

- WordPress 6.0+
- PHP 7.4+

## Install

1. Download the repo as a zip, or clone it into `wp-content/themes/technorapper`.
2. In **Appearance → Themes**, activate **TechnoRapper**.
3. **Appearance → Menus**: create a menu and assign it to **Primary**.
4. **Settings → Permalinks → Save** (keep your existing structure).
5. **Appearance → Customize → Ads** to connect units, or leave them empty to omit manual units.

Folder name should stay `technorapper`.

## Agent publication

This theme opts into unattended publication with compatible versions of AI Wire. Enable **Auto-publish** for new, eligible rewrites. Disable it to keep new stories in the editorial workflow. The theme keeps strict quality checks active. The byline identifies agent-published stories.

The theme omits its AdSense script and units and blocks the Site Kit AdSense tag on individual agent-published articles. The exclusion stays with the article when automation is turned off. Other pages keep their existing settings. Before enabling automation, check any separate ad injectors, widgets and tag managers, purge caches and inspect a test article as a signed-out reader. Verify the same protection before changing themes.

## Ads

The theme reserves these slots:

| Placement | Where | Customizer field |
| --- | --- | --- |
| Banner | Home, under the photo board; also on archives and pages | In-article slot |
| Sidebar | Home rail and story sidebar | Sidebar slot |
| In-article | Once at the end of a post | In-article slot |

1. Open **Appearance → Customize → Ads**.
2. Paste your ad client (`ca-pub-…`) and the two slot IDs from your ad account. If **Google Site Kit** is connected, you can leave the client empty — the theme uses Site Kit’s AdSense client.
3. Publish. Units fill on your live domain (they will not fill on `localhost`).
4. Placeholders appear only in the Customizer. Check **Hide ad placeholders** if you want empty slots hidden until IDs are set. Placeholders are also hidden automatically when Site Kit AdSense is connected, so archives and search do not show the setup boxes.

Use AdSense **Excluded areas** for the homepage hero and article summary. Auto ads stay in their original positions. Google Site Kit can stay active and the theme will not load a second ads script when Site Kit is already printing the AdSense snippet.

Developers can also supply values in a small must-use plugin:

```php
add_filter('technorapper_adsense_client', function () {
    return 'ca-pub-xxxxxxxxxxxxxxxx';
});
add_filter('technorapper_adsense_slot_box', function () {
    return '1234567890';
});
add_filter('technorapper_adsense_slot_article', function () {
    return '1234567890';
});
```

Do not commit real account IDs to a public fork.

## TR Pulse

The homepage TR Pulse banner has separate desktop and mobile controls under **Appearance → Customize → TR Pulse**.

- **Desktop size** / **Mobile size**: Full, Compact, or Minimal (padding and type only).
- Per-device checkboxes for description, metrics, pipeline steps, and the How AI Wire Works button.

Defaults keep desktop as a compact strip with every part visible, and mobile as Minimal with the description and pipeline hidden so the lead story sits higher on phones.

## Desks

Desks are category rails (Apple, AI, Android, Reviews, Comics, and so on on technorapper.com). Comics is a supported default desk, placed after Reviews.

**Appearance → Customize → Desks** accepts a comma-separated list of category slugs, in order. For example:

```
apple, ai, android, reviews, comics
```

If you leave that empty, the theme uses the default slugs (including `comics`) when those categories exist, otherwise your eight busiest categories.

The header and drawer use that same list. A desk shows up there as soon as its category exists, including one that has no posts yet. Links already in the Primary menu that are not desks, such as Contact Us and About, stay after the desks.

## YouTube

The homepage shows the latest videos and Shorts from the channel public feed, in the same split the channel uses. Choosing a thumbnail plays it on the page. The title still opens YouTube.

**Appearance → Customize → YouTube** chooses which channel to show. Paste a channel URL, an @handle, or a channel ID. The default is [@techno.rapper](https://www.youtube.com/@techno.rapper). Clear the field to hide the shelf. The feed is cached for a few hours and does not need an API key.

## Menus and widgets

- **Primary** — top section nav and the side menu (nested items expand with +)
- **Footer** — optional; otherwise the theme prints desks and matching pages
- **Main Sidebar** — extra widgets under the sidebar ad
- **In-story advertisement** — optional widget under a post

## File map

```
header.php / footer.php
assets/js/drawer.js     hamburger side menu
assets/js/youtube.js    click a thumbnail to play on the page
inc/youtube.php         channel feed, videos, and Shorts
front-page.php          photo board + banner + desks + latest
page.php                static pages
inc/contact-form.php    contact form and page-content cleanup
single.php              story + sidebar ad
archive.php / category.php / search.php
template-parts/         board, rail, feed, card
```

## License

[GPL-2.0-or-later](LICENSE). You may copy, change, and redistribute this theme. Keep the license notice in `style.css`.
