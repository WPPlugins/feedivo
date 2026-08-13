=== Feedivo ===
Contributors: feedivo
Tags: instagram, facebook, social feed, youtube, pinterest
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.17.4
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your Instagram, Facebook, Threads, Pinterest and YouTube posts on your website. Fast, privacy-friendly and reliable.

== Description ==

Social media feeds should look good, load quickly and keep working without adding unnecessary tracking to your website.

Feedivo collects your posts in the background and stores them on your own site, including images and videos. This gives your visitors a fast, dependable feed while keeping you in control of the content shown on your website.

= Works with the block editor and Elementor =

In the block editor, add the **Feedivo Feed** block, pick your feed from the list and see it right on the canvas. Using Elementor? Drop the *Feedivo Feed* widget in instead. For classic themes and other page builders there is the shortcode `[feedivo feed="your-feed-id"]` — the settings page lists a ready-made one for every feed. All three render the same feed, and the appearance comes from Feedivo either way.

= Five networks, one feed =

Instagram, Facebook, Threads, Pinterest and YouTube — mixed into a single feed or kept apart. Filter by network, hashtag, media type or date. Reels, Shorts and Stories are recognised as what they are, so you can include or exclude them on purpose.

= Looks the way you want =

Grid, masonry, list or carousel, plus columns, spacing, aspect ratio, corners and your own accent colour. Set it once per feed in Feedivo and every place you embedded that feed follows.

= Fast and privacy-friendly by design =

* Feed posts, images and videos are served from your own website.
* Media is stored in your WordPress media library for reliable display.
* Visitors do not have to wait for a social network API when they open the page.
* YouTube videos load from YouTube's privacy-enhanced domain only after a visitor chooses to play them.

= What you need =

A Feedivo account. The service does the connecting, filtering and media handling; this plugin displays the result. Setup takes one connection ID and no API keys.

== Installation ==

1. Install and activate the plugin.
2. In your Feedivo account, create a WordPress connection and copy its **connection ID** from the connection's page.
3. In WordPress, go to **Feed Posts → Settings**, paste the ID and press **Connect**.
4. The first sync starts within a minute. Afterwards, add a feed to any page with the **Feedivo Feed** block, with the Elementor widget of the same name, or with the ready-made shortcode listed on the settings page.

== Screenshots ==

1. A feed on the front end: posts from Instagram, Facebook, Pinterest and Threads side by side, served from your own site.
2. Clicking a post opens it in the built-in lightbox, with the caption, date and a link to the original.
3. The Feedivo Feed block in the block editor: pick a feed and see it right on the canvas, exactly as visitors will.
4. The Elementor widget: search for Feedivo, drag it in, pick a feed.
5. The settings page after connecting: your connections, your feeds and the ready-made shortcode for each one.
6. Synced posts in the WordPress admin, with their feed, network and a link to the original.

== Frequently Asked Questions ==

= Do I need a Feedivo account? =

Yes. The plugin shows feeds that are built and hosted in Feedivo; it does not connect to Instagram, Facebook, Threads, Pinterest or YouTube on its own.

= Where do I find my connection ID? =

In your Feedivo account, create a WordPress connection. Its ID is shown on that connection's page. Every connection has its own ID, and you can connect several to the same site.

= Is this good for privacy? =

Your visitors' browsers never contact a social network. Posts and media are served from your own site, and the plugin adds no tracking of any kind. The one exception is a YouTube video: its player loads only when a visitor actually clicks play, and it uses YouTube's no-cookie domain.

= How quickly do new posts appear? =

Within minutes. The plugin checks for new content every five minutes in the background.

= Can I edit the posts in WordPress? =

No, and that is on purpose — they are managed in Feedivo and stay read-only here, so a sync never overwrites your edits. Change captions and filters in Feedivo instead.

= What happens when I remove a post or feed in Feedivo? =

Posts deleted or hidden in Feedivo disappear from your website automatically. When you remove a feed, the plugin also cleans up the content and media that are no longer needed.

= What happens if I uninstall? =

Everything the plugin created is removed: synced posts, feed categories and the media files it downloaded. Your own content is untouched.

= Why is my feed not displayed correctly? =

If a feed looks different from the preview, appears incomplete or does not respond as expected, first clear all website caches and reload the page. Since Feedivo 1.17.0 a feed keeps its styling even when a performance plugin removes unused CSS, and Feedivo also opts out of CSS optimization in the common ones. If the problem remains, exclude Feedivo from CSS and JavaScript optimization in your performance plugin. More help is available in the Feedivo documentation.

== External services ==

This plugin connects your site to **Feedivo** (https://feedivo.de), a social media feed service. The plugin requires a Feedivo account and does not work without one. All communication happens from your server — never from your visitors' browsers — and no data about your visitors is ever sent.

Your site contacts the Feedivo API at `https://feedivo.de` in these situations:

* **When you connect your site** (pressing "Connect" on the settings page): your site sends the connection ID you entered, your site address and the plugin version. This binds the connection to your site and returns an access token. Feedivo stores the site address and plugin version so you can tell in your account which site a connection belongs to.
* **When feeds are synced** (every five minutes in the background, and when you press "Sync now"): your site sends the access token and the plugin version, and receives your feed settings and posts — captions, dates, links and media addresses — which are then stored locally on your site. Feedivo stores the plugin version so your account shows the version your site is actually running.
* **When media is downloaded** (during a sync): your site downloads the images and videos belonging to those posts into your own media library. From then on, visitors load them from your site only.
* **When the settings page is opened** (at most once per minute): your site sends the access token and the plugin version to check whether each connection is still valid, so a connection removed or paused in Feedivo shows up here immediately.
* **When you disconnect** (pressing "Disconnect"): your site sends the access token of that connection and the plugin version so the binding is released in your Feedivo account.

Use of the service is subject to its terms and privacy policy:
Terms of Service: https://feedivo.de/agb
Privacy Policy: https://feedivo.de/datenschutz

== Changelog ==

= 1.17.4 =
* Fixed feed categories staying behind after a feed was paused or a connection was removed. Their posts are now cleaned up as intended.

= 1.17.3 =
* The lightbox now follows the display settings of the feed it was opened from: accent colour, corner style and the switches for platform badge, username, caption, date and the link to the original.
* The username is shown in the lightbox when its switch is on. It had no place there before.
* Fixed colour surfaces going missing on sites that strip unused CSS: colour values are now written in hex notation, which those tools keep. The lightbox background, hover surfaces and shadows were affected.

= 1.17.2 =
* Hardening: video player addresses are checked more strictly before they are embedded — only https addresses of the expected video hosts are accepted.
* Housekeeping: removed a stylesheet fallback that could not do its job when a performance plugin renames the plugin's script file. Feeds keep their styling through the page markup itself, as they have since 1.17.0.

= 1.17.1 =
* "Sync now" fetches your content immediately instead of only scheduling a background run, so the result is visible when the page reloads.

= 1.17.0 =
* Feeds keep their styling when a performance plugin removes unused CSS: the lightbox and the carousel controls are now part of the page instead of being built after it loads.
* The plugin ships one stylesheet and one script instead of two of each — fewer requests, less to go wrong.
* Feeds can be set to a single column, showing exactly one post at a time at every screen size.
* "Peek at next post" now works for the Stage style at every width.
* On phones the lightbox is no longer cut off at the top and bottom, and its close button no longer sits on top of the video controls.

= 1.16.1 =
* The first sync now runs immediately after connecting, so your feed content appears right away instead of waiting for the next background sync.
* Videos start playing as soon as the lightbox opens.
* A video that only becomes available after a post was first imported now arrives with the next full sync instead of being skipped.
* Feeds no longer collapse to zero height when a theme or page builder places them in a column-wrapping flex layout.

= 1.16.0 =
* New Feedivo Feed block for the block editor: pick a feed from the list and see it right on the canvas, no shortcode needed.
* Block, Elementor widget and shortcode render the same feed, with the appearance you set in Feedivo.
* Masonry feeds stay intact when more posts are loaded: newly added tiles now take their proper height instead of stacking onto the first row.
* WordPress 6.3 or newer is now required.

= 1.15.4 =
* Video posts now embed a player only from YouTube; any other address offered for a player is ignored.
* Disconnecting a connection takes effect immediately, even while a sync is running, and its access key is no longer kept in the sync state.
* The confirmation prompts before removing synced content also work on websites that use a strict content security policy.

= 1.15.3 =
* Carousel feeds scroll more smoothly: each step now stops exactly on a post instead of landing between two.
* Carousel autoplay pauses while the pointer rests on the feed, while a post is open, and while the feed is off screen.
* Carousel arrows dim at the start and end of the feed.
* The plugin now reports its version to Feedivo on every sync, so the connection overview in your Feedivo account stays current after an update.

= 1.15.2 =
* Feed styling now recovers from a wider range of caching and performance plugins.

= 1.15.1 =
* Feed display now also recovers when an optimization plugin alters the rules that control how many columns a feed shows, not only the ones behind the lightbox.

= 1.15.0 =
* Carousel feeds can now show a slice of the next tile, so visitors can see there is more to scroll. Switch it on per feed in your Feedivo account.

= 1.14.1 =
* Fixed emoji and special characters appearing as raw character codes instead of the actual character in captions on feed tiles and in the lightbox.

= 1.14.0 =
* Improved compatibility with caching and performance plugins.
* Feed styling now recovers automatically when an optimization affects its display.
* Feed post links now use the clearer `/feed-posts/` address.
* Added clearer guidance for creating and connecting a Feedivo account after activation.

= 1.13.1 =
* Improved the shortcode example in the plugin description.

= 1.13.0 =
* Added convenient links to settings, documentation and support on the Plugins screen.
* Improved WordPress.org integration and user information.

= 1.12.0 =
* Feeds now follow the post order configured in Feedivo more reliably.
* New posts appear sooner after they are published.
* Stories are displayed appropriately and disappear after they expire.
* Improved connection information and background updates.
* Improved the appearance of the "Load more" button.

= 1.11.0 =
* New display styles: mosaic grid, seamless masonry, seamless carousel and a film-strip carousel.
* New aspect ratios: tall (9:16, for Reels, Shorts and Stories) and landscape (16:9, for YouTube).
* New per-feed options: carousel autoplay, square corners, hover effect and a custom accent colour.

= 1.10.0 =
* Pinned posts now appear first in embedded feeds.
* Feed sorting now matches the order selected in Feedivo.

= 1.9.0 =
* Feeds on the Feedivo Free plan show a small "Provided by Feedivo" link below the feed. Paid plans can switch it off per feed.

= 1.8.0 =
* Paused feeds keep their existing content and show a clear notice.

= 1.7.1 =
* Added clearer messages when something needs attention.

= 1.7.0 =
* YouTube support: videos play in the embedded player on the privacy-friendly no-cookie domain, loaded only on click.

= 1.6.0 =
* Pinterest support.

= 1.5.1 =
* Improved the appearance of feeds across different WordPress themes.

= 1.5.0 =
* Added individual connection IDs for easier setup.

= 1.4.0 =
* Improved reliable video playback in the lightbox.

= 1.3.0 =
* Added support for multiple Feedivo connections on one website.
* Improved handling when connections are removed.

= 1.2.0 =
* Introduced a redesigned lightbox with media, post details and a link to the original.

= 1.1.0 =
* Threads support.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.17.4 =
Cleans up feed categories that were left behind after a feed was paused or a connection removed.

= 1.17.3 =
The lightbox now follows your feed's accent colour, corners and content switches. Also fixes colour surfaces going missing on sites that strip unused CSS.

= 1.17.2 =
Stricter checking of video player addresses. Nothing changes in how your feeds look or behave.

= 1.17.1 =
"Sync now" imports your content right away instead of scheduling it for later.

= 1.17.0 =
Feeds survive "remove unused CSS" passes, single-column feeds are possible, and the lightbox fits on phones.

= 1.16.1 =
The first sync runs immediately after connecting, and videos start playing when the lightbox opens.

= 1.16.0 =
Adds a Feedivo Feed block for the block editor. Requires WordPress 6.3 or newer.

= 1.15.4 =
Security hardening: player embeds are limited to YouTube, disconnecting takes effect at once, and the delete prompts work under a strict content security policy.

= 1.15.3 =
Smoother carousel scrolling, autoplay pauses on hover, and accurate plugin version reporting.

= 1.15.2 =
Recovers feed styling with more caching and performance plugins.

= 1.15.1 =
Improves automatic recovery when an optimization plugin alters feed layout rules.

= 1.15.0 =
Adds the optional carousel peek: a slice of the next tile stays visible.

= 1.14.1 =
Fixes emoji showing as code in captions on feed tiles and in the lightbox.

= 1.14.0 =
Improves feed display on websites using caching or performance plugins.

= 1.13.1 =
Improves the shortcode example in the plugin description.

= 1.13.0 =
Adds convenient settings, documentation and support links.
