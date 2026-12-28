=== Edge Relay – CDN, Page Cache, Redis Object Cache & Speed Optimization ===
Contributors: substar7
Tags: cdn, cache, object cache, performance, speed optimization
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.26.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Speed up WordPress sites and Multisite networks with page caching, Redis object caching, CDN delivery, image optimization and minification.

== Description ==

Edge Relay helps WordPress serve public pages, reuse frequently requested data and deliver images, stylesheets and scripts through a CDN. You can use each feature independently. Local page caching works without a CDN or Redis server. You can use Edge Relay Free on a single WordPress site or a Multisite network without a Thinkio Labs account.

Already using Thinkio Labs Edge Relay CDN? This is the same plugin with a new name. Update in place to keep your saved providers, active selection, exclusions and delivery switch. Page caching, file optimization and security monitoring stay off until you enable them.

**Getting started**

On a new installation, open Dashboard > Getting Started > Open Quick Setup. Choose Speed up repeat visits to try Page Cache. Confirm your host and other plugins are not already caching the same pages. Check the exclusions for private pages such as booking, account and checkout pages. Review your changes, apply the setup and use Test Page Cache on a public page. You can undo the last guided setup in Quick Setup.

Simple and Advanced change which controls you see. Your settings stay the same when switching views. On the CDN screen, Simple lets you choose a provider from a list. Opening a provider leaves the active CDN unchanged. Advanced shows the provider tabs. The view switch appears only where it changes the screen.

Pro presets are separate from the view switch. New preset selections start with Speed only. Choose Basic, Enhanced or Maximum and preview the changes. Security changes require a scope that includes security.

**How page caching, Redis and a CDN work together**

* **Page cache** saves a finished public page on disk. A repeat visitor can get the saved HTML while it is fresh.
* **Redis object cache** lets WordPress and compatible plugins reuse data such as site options, posts and terms across requests. It can help when WordPress needs to build a page, including signed-in visits and admin screens. It does not turn private pages into public cache entries or cache every database query.
* **CDN delivery** rewrites eligible file URLs to use a provider such as Amazon CloudFront or a custom CDN hostname.

For example, a signed-in customer can open an account page that bypasses the public page cache. WordPress still builds the page for that customer and can reuse shared data from Redis. Images can load from your CDN.

**What you can do in Free**

* **Use Redis object caching.** Check Free and Pro compatibility, enable or disable Redis and clear objects separately from saved pages. Edge Relay leaves another provider’s object cache in place.
* **Cache public pages.** Set a lifetime, exclude paths, preload pages and clear one URL or the whole local page cache. Test a page twice to see what signed-out visitors receive.
* **Manage CDN delivery.** Choose a built-in provider or add a custom hostname. Preview rewritten URLs, limit delivery by file type or directory and pause rewriting without losing settings.
* **Optimize front-end files.** Minify HTML, CSS and JavaScript. Find files on a page, combine eligible local files, exclude individual scripts or delay selected scripts until interaction.
* **Manage images.** Lazy-load images and embeds. Try one JPEG or PNG, compare sizes and previews, then choose whether to process more. Restore backed-up originals from the Media screen.
* **Clean up the database.** Review counts for revisions, trash, spam, expired transients and other categories. Remove up to 500 primary records from one category per batch. Related records may also be removed. Back up first. Free cleanup is permanent.
* **Protect sign-ins.** Record security activity, limit repeated sign-in failures, restrict rapid public page requests and manage exact IP rules and timed blocks.
* **Check your setup.** Inspect Page Cache usage and server headers in Tools. Search the built-in guides for examples and troubleshooting steps.

**Support and optional add-on**

Use the [WordPress.org support forum](https://wordpress.org/support/plugin/thinkio-labs-edge-relay-cdn/) for Free. Keep IP addresses, private URLs and credentials out of public posts.

Edge Relay Pro is an optional paid add-on for features such as Redis reports, background cache refresh, delivery monitoring and database cleanup recovery. If you use Pro, open Edge Relay > Help & Support > Contact Pro Support for assistance.

== Installation ==

1. Check that your site runs WordPress 6.6 or later and PHP 7.4 or later. Back up the site before upgrading.
2. Install and activate Edge Relay – CDN, Page Cache, Redis Object Cache & Speed Optimization, or update the existing Thinkio Labs Edge Relay CDN installation. For a Multisite network, choose Network Activate in Network Admin > Plugins.
3. The first individual activation opens Edge Relay > Dashboard. You can also choose Open dashboard under Installed Plugins. Review caching, file optimization, CDN, media, database and security settings.
4. If you use a CDN, configure it to serve your site's asset paths over HTTPS. Open Edge Relay > CDN, choose the provider and test its hostname before activating delivery.
5. For page caching, add exclusions for private or personalized routes under Page Cache > Exclusions. Enable public page caching under Page Cache and use Test Page Cache on a public URL.
6. Optional. Open Edge Relay > Object Cache > Connection. Run Test Redis compatibility. Apply the tested settings within ten minutes and confirm Connected. Your host must provide Redis.
7. Enable other settings one at a time. Check pages, menus, forms and checkout while signed out after each change.

== Frequently Asked Questions ==

= How does Security > Traffic work? =

Existing IP, login and page limits keep their settings. Visitor IP detection uses the server connection address unless you explicitly configure a trusted proxy. Only trust a proxy that controls the chosen visitor header and restricts access to your origin. Leave this off if your host already restores visitor addresses. Verify the result before using IP restrictions. A CDN used only for assets does not require this setting.

Optional Googlebot and Bingbot checks use WordPress scheduled tasks. Your server's DNS resolver receives crawler IPs and hostnames for reverse and forward confirmation. Pending checks stay in the local queue for up to three hours. Verification results are cached for up to six hours. Only verified crawlers may skip public request limits. This does not override manual blocks. Disable verification to clear its cache. Pages served entirely by an external CDN or server cache never run WordPress checks.

For recovery, define EDGE_RELAY_DISABLE_TRAFFIC as true in wp-config.php before WordPress loads. This pauses the new features and restores the original source address. Existing IP and sign-in restrictions remain active.

= How do I set up Edge Relay Free on WordPress Multisite? =

In Network Admin > Plugins, choose Network Activate for Edge Relay Free. Open each site's dashboard to review its settings. Check public pages, exclusions and sign-in on each site before enabling more features.

* **Page Cache.** Clearing or preloading a page applies to the current site. On a subsite at /north/, enter /news/ or /north/news/ for the same page. Page Cache exclusions and allowed paths accept both forms. Network plugin changes and shared updates refresh cached output on sites that enable clearing after changes.
* **CDN.** Directory rules for /wp-content/ and /wp-includes/ also match those folders under the site's WordPress and home paths. Enter the full path for other directories. For a separate WordPress content host, review the exact directory under CDN > Rewrite options and enable Rewrite shared WordPress content only if the CDN serves it. Approval is off by default.
* **Redis Object Cache.** A network super administrator sets up the shared connection on the main site. Clearing the full Object Cache affects all sites in the installation.
* **Apache.** On Multisite, ask your host to apply the generated rules for original theme and WordPress files. The controls for writing rules directly to these shared folders are disabled.
* **Sign-in.** If you hide the login address, test the password reset form and emailed link on each site. Network deactivation revokes temporary login URLs across the network. Deactivation on one site revokes only that site's temporary URLs. With Free active only on the main site, native password recovery stays available for other sites while the main sign-in stays hidden.

= What if I activate Free on individual sites only? =

Network activation is the simplest way to handle permanent site deletion and shared software updates. With individual activation, WordPress can run those operations without loading Free. Before deleting a site or updating shared software, ask your network administrator to copy inc/edge-relay-network-maintenance.php from Free into wp-content/mu-plugins/ (or the configured must-use directory). Leave Free installed under thinkio-labs-edge-relay-cdn. Check the Must-Use plugins list. Remove the helper copy when network-activating Free or uninstalling it.

Back up first. The helper handles future events only. WordPress removes the deleted site's Edge Relay tables and generated caches. Original media backups and unrelated files are preserved.

= If I use the optional Pro add-on, which sites need a license slot? =

Free needs no license slot. Each independent production installation of Pro uses a separate slot for its exact site address, including any installation path.

On Multisite, the main site and its subsites in folders on the same hostname share one slot. For example, example.com and a separate network site at example.com/shop/ share a slot. Each additional hostname, such as shop.example.com or a mapped domain, needs another slot on the same Thinkio Labs account.

In My Account, connect the main site and any additional hostnames. Download the main site's Pro ZIP. In Network Admin > Plugins, choose Network Activate for Free. Install that Pro ZIP and choose Network Activate for Pro. Check Pro updates from the main site. After connecting another hostname, reinstall a fresh copy of the main site's ZIP or wait for the main site's next automatic update check.

For testing, use the production ZIP for example.com on staging.example.com or dev.example.com without a transfer or an extra slot. Only the prefixes `staging.` and `dev.` qualify. Keep the same installation path. For example, use staging.example.com/blog/ to test example.com/blog/.

= Which reset should I choose? =

Open Edge Relay > Tools > Reset to defaults. Review the comparison before confirming. Updating the plugin does not run a reset.

* Reset preferences stops monitoring, reports, Page Cache and scheduled optimizations. It keeps saved connections, the current Redis Object Cache status, your sign-in address, manual IP rules and individual page exclusions.
* Reset all Edge Relay settings also removes this site's saved connections and IP rules and restores its standard WordPress login. On a single site this also disconnects Edge Relay Redis. On Multisite a subsite reset leaves the shared Object Cache unchanged. Save connection details first. Add private page exclusions again before turning Page Cache back on.

Both options preserve WordPress content, original media, the Pro license and database rollback points. Activity history remains subject to retention limits. Daily housekeeping continues. Host settings and other plugins' object caches stay in place. Resetting does not flush the Redis server. On Multisite, only an authorized network administrator on the main site can remove shared Edge Relay Redis settings. This requires a separate confirmation and affects all sites. A cache managed by your host or another plugin stays in place.

= What can I change from the dashboard? =

The dashboard shows Hide Admin Login and object cache status. The CDN card keeps the provider and configured hostname visible when applicable. Open Object cache settings for connection details and clearing. Edit page caching, minification, lazy loading, upload optimization and sign-in protection. Security monitoring records activity. Sign-in protection can temporarily block repeated failed attempts. The database card shows up to three categories with the most items to review. Choose See all to inspect the remaining counts. Review each category and back up the database before cleaning.

The Free performance report is a dismissible sample with fictional measurements. Free does not run Pro performance monitoring. Choose Restore preview under More tools to bring the sample back.

= How can I restore the original login address? =

Under Security > Hide Admin Login, clear the Login URL field and save. If you cannot sign in, set the EDGE_RELAY_DISABLE_LOGIN constant to true in wp-config.php before WordPress loads, then use the normal login. Remove that override after correcting the settings. Exclude all login addresses from external caches. A custom address does not replace passwords or two-factor authentication.

= Do I need a CDN or a paid account? =

Edge Relay Free works without a paid account. Choose a CDN provider only if you want CDN delivery.

= Will updating from 0.5.2 change my CDN? =

Your saved profiles and delivery setting carry over. Review them under Edge Relay > CDN. WordPress 6.6 or later is now required.

= How do I know page caching is working? =

Run Page Cache > Test Page Cache. A first visit may show MISS while the page is stored. A repeat visit can show HIT. A warm page can show HIT twice. BYPASS means the page was served dynamically. Check cookies, exclusions and upstream caches if results differ.

= What should I exclude from the cache? =

Exclude checkout, account, booking and other personalized pages. Signed-in requests and recognized private responses already bypass the shared page cache. Test custom forms and sessions before relying on automatic exclusions.

= How do I set up Redis object caching? =

Redis is optional and starts off. Go to Edge Relay > Object Cache > Connection. Ask your host whether Redis is part of your plan. Basic caching is included in Free. Do not purchase Pro for Redis until both checks pass and the overview shows Connected. Pro does not supply a Redis service. Existing third-party object-cache.php files stay in place.

Edge Relay prefers PhpRedis on a single server and falls back to its bundled Predis client when the extension is unavailable. To use Predis explicitly, set EDGE_RELAY_REDIS_CLIENT to 'predis' in wp-config.php. A Redis outage switches the request to WordPress memory. The plugin retries on a later request with a new cache namespace. Page Cache continues to work independently.

= Can I use Cluster, Sentinel or Multisite? =

Yes, with host configuration. Validate these modes on staging first. A network super administrator must network activate Free and configure Object Cache on the main site. One connection serves the installation. WordPress global groups are shared, and site groups are separated by blog ID. Clearing the full Object Cache affects all sites in the installation. Page Cache controls affect saved copies for the current site.

Cluster and Sentinel use Predis. Ask your host to add only the matching example to wp-config.php, before WordPress loads. Replace the example addresses with the exact endpoints returned by your provider. Include all potential primaries. Use a dedicated deployment and verified TLS certificates for remote hosts.

Cluster uses database zero. Allow CLUSTER SLOTS on the seed nodes.

    define( 'EDGE_RELAY_REDIS_MODE', 'cluster' );
    define( 'EDGE_RELAY_REDIS_NODES', array( 'a.example.com:6379', 'b.example.com:6379', 'c.example.com:6379' ) );

Sentinel discovers the primary and verifies its ROLE. The node list contains the data servers. The Sentinel list contains the monitors. Use EDGE_RELAY_REDIS_SENTINEL_PASSWORD and optionally EDGE_RELAY_REDIS_SENTINEL_USERNAME for separate monitor credentials.

    define( 'EDGE_RELAY_REDIS_MODE', 'sentinel' );
    define( 'EDGE_RELAY_REDIS_NODES', array( 'a.example.com:6379', 'b.example.com:6379' ) );
    define( 'EDGE_RELAY_REDIS_SENTINELS', array( 's1.example.com:26379', 's2.example.com:26379' ) );
    define( 'EDGE_RELAY_REDIS_SERVICE', 'mymaster' );

Use the default PHP serialization unless every PHP worker supports igbinary. Optional zlib compression stores smaller representations of eligible payloads from 1 KiB to 8 MiB. Test CPU and memory on staging first.

= What do the compatibility checks do? =

The Free test writes random temporary values and checks reads, updates, transactions, expiry and deletion. The Pro check also tries group sampling and reporting commands, including SCAN, STRLEN, HINCRBY, HGETALL and EXPIRE. A host can permit caching and restrict these commands. A pass confirms the commands tested at that time. It cannot predict future uptime, failover, load or performance.

Local connections default to 127.0.0.1 on port 6379. Define EDGE_RELAY_REDIS_HOST in wp-config.php for a remote host. Remote connections use TLS. Set EDGE_RELAY_REDIS_PORT for a custom fixed port. For authentication use EDGE_RELAY_REDIS_PASSWORD and optionally EDGE_RELAY_REDIS_USERNAME in wp-config.php. Use a trusted server. Redis receives data passed to the WordPress object cache API, which may include private site data. No connection goes to Thinkio Labs for object caching.

When Edge Relay is connected, administrators can use **Clear Object Cache** at the top of the Edge Relay dashboard. One click clears this installation's cached objects and transients on a single site. Multisite requires confirmation because the action covers all sites and shared groups. Page Cache and CDN files stay unchanged.

To stop using Redis, choose **Disable Object Cache** in the dashboard's Object Cache card and confirm. This works even when Redis is offline. It removes the Edge Relay drop-in and saved connection. To reconnect, open Object Cache > Connection and test your settings again. Only Edge Relay's own drop-in can be removed.

Open **Object Cache > What does Pro add?** to compare Free and Pro. Free includes the connection check, Redis caching, last-hour statistics and full Object Cache clearing. Pro adds hit and miss charts, searchable group samples, individual group clearing and a filterable activity log with CSV export. Confirm that both compatibility checks pass and the status is Connected before buying Pro for Redis.

Clear Object Cache changes the active namespace for this WordPress installation. It does not flush the Redis database. Old keys expire automatically. Entries without an explicit lifetime have a seven-day expiry. Choose a one-hour, six-hour or 24-hour maximum if you want a shorter limit. Shorter expirations requested by WordPress still apply. Page and widget file invalidation is independent of Redis. Disabling the module removes only the matching Edge Relay drop-in. If Redis is unavailable during startup, WordPress uses its built-in cache. As an emergency measure, define EDGE_RELAY_REDIS_DISABLED as true in wp-config.php before WordPress loads.

= Is Redis required or included? =

No. Edge Relay Free includes the WordPress integration. Your host provides the Redis service. The bundled Predis client is available when PhpRedis is missing. The remaining features work independently. If another plugin already manages the object cache, Edge Relay shows its external status and leaves it alone.

= What does the Redis hit rate mean? =

A hit means Redis returned a value requested by WordPress. A miss means WordPress had to look elsewhere. Free shows the last hour of Redis hits, misses and hit rate on Dashboard Home and in Object Cache. The connection panel also identifies reads for the current request. Free keeps only aggregate minute counters in Redis for up to two hours after the last write to each hourly bucket. Pro shows trends over one hour, 24 hours or seven days, plus a bounded sample of object counts and payload sizes by cache group. These numbers exclude reads served from PHP memory. They do not measure page load time.

= Can I use another caching plugin? =

Avoid running two page caches, URL rewriters or file optimizers for the same content. Disable overlapping features and clear affected caches before comparing results.

= What if my layout breaks after enabling a CDN? =

Pause CDN delivery and clear cached HTML. Check a CSS file and a script at the CDN hostname. Verify the origin, HTTPS certificate and file paths. CloudFront checks up to four eligible CSS and JavaScript files before live changes. Uploads-only rules can skip every sample, so test a real image separately. Clearing Edge Relay's local cache does not purge your CDN.

= Can I undo image optimization? =

Yes, while the backup and attachment records are available. Free optimizes eligible JPEG and PNG files locally at quality 80. Keep the edge-relay-originals folder under your WordPress content directory and the database in your backups. Test one photo before selecting Optimize All Photos.

= How does sign-in protection work? =

When enabled, 12 failed sign-ins from one IP in 15 minutes trigger a 30-minute block. The optional page limit allows 20 signed-out page requests in 60 seconds before a one-minute pause. Only requests reaching WordPress count. Check that your server reports visitor IPs correctly behind a proxy. Visitors sharing one IP share the limits.

= What information is stored or sent? =

Security monitoring stores connection IPs, keyed identifiers, event types, times and counts locally. Bot claims are recorded as a flag. Optional missing page recording saves short paths without query strings. Daily cleanup uses seven days by default. If you set a different retention period in Pro, cleanup continues to use that period even while Pro is inactive. Free displays up to seven days of activity. Manual IP rules remain until removed. The review and community support links open WordPress.org only when you select them. Pro examples are ordinary external links to Thinkio Labs. No site settings or test results are attached.

= What happens if I uninstall? =

Uninstall removes plugin settings, scheduled events, the site's activity, limits and 404 history tables, generated cache files and the matching Edge Relay object cache drop-in. On Multisite, permanently deleting a site while Edge Relay is active in Network Admin also removes that site's Edge Relay tables and generated cache files. Old Redis entries expire on the server. Edge Relay does not flush the database. Original-image backups and restoration metadata are retained for reinstallation. Your CDN account is unchanged.

== Screenshots ==

1. Dashboard shows page caching, Redis object cache status, CDN delivery and security monitoring together.
2. CDN Overview shows the active provider, saved profiles and the delivery switch.
3. Cache Delivery controls the lifetime of public pages and how mobile visits are handled.
4. CSS & fonts lets you choose which local stylesheets to optimize.
5. Image optimization shows the JPEG and PNG settings and the option to queue new uploads.
6. Security settings control activity recording, page request limits and failed sign-in blocking.
7. Database Cleanup shows matching records and the batch limit for each category.
8. Tools shows Page Cache usage, delivery status and software versions.
9. Test Page Cache checks a public URL twice as a signed-out visitor.
10. Support groups built-in guides by feature and lets you search for a setting.

== External services ==

Optional IP details in Security > Activity

Only when an administrator chooses Look up IP, Edge Relay sends the selected public connection IP over HTTPS to [IPWhois](https://ipwhois.io/documentation) for an approximate country and network organization and queries the host's DNS resolver to check crawler hostnames. No event details, requested paths, account names or browser strings are included in the request. Successful results are cached locally for up to 24 hours. Erase activity also clears this cache. No account or API key is required. Review the [terms](https://ipwhois.io/terms) and [privacy policy](https://ipwhois.io/privacy) before using this feature.

**Optional Redis server**

Only when you test or enable the integration, Edge Relay connects to the Redis server you configure. A test writes, reads and removes temporary keys. Caching sends WordPress cache values and group identifiers to that server. These can include personal data. Use a trusted, isolated server and review your hosting provider’s retention and access policies. Pro also stores aggregate read counters on that server. Edge Relay does not provide a hosted Redis service.

CDN delivery is optional. Browsers request matching files from the configured host, which receives the visitor IP, file paths, query strings and browser headers such as the referrer. Cloudflare proxy mode keeps your original URLs. Test hostname requests a WordPress stylesheet from your server. CloudFront checks run when enabling, switching to or editing a live profile. The host receives the server IP, requested paths and headers that can include your site URL.

Provider privacy and service policies

* [Cloudflare](https://www.cloudflare.com/privacypolicy/), [Akamai](https://www.akamai.com/legal/privacy-statement), [Fastly](https://www.fastly.com/terms)
* [Amazon CloudFront privacy](https://aws.amazon.com/privacy/) and [terms](https://aws.amazon.com/service-terms/), [Microsoft Azure](https://privacy.microsoft.com/en-us/privacystatement), [Google Cloud CDN](https://cloud.google.com/terms/cloud-privacy-notice)
* [bunny.net](https://bunny.net/privacy/), [Alibaba Cloud](https://www.alibabacloud.com/help/en/legal/latest/alibaba-cloud-international-website-privacy-policy), [Gcore](https://gcore.com/legal), [CDN07 policy inquiries](https://www.cdn07.com/en/contact), [legacy KeyCDN](https://www.keycdn.com/privacy)

For custom hosts, review your operator's terms and privacy policy. A custom external image placeholder sends a browser request to its host with the image path, visitor IP and normal headers. The bundled placeholder needs no external service.

Optional Google Fonts settings change how existing stylesheets load. Google receives the requested font families and styles, IP and browser headers. See [Google Fonts privacy](https://developers.google.com/fonts/faq/privacy) and [terms](https://policies.google.com/terms).

== Credits ==

Edge Relay by Thinkio Labs is licensed under GPLv2 or later. See LICENSE. The bundled preview photo, [Flora of Akaka Falls State Park](https://www.rawpixel.com/image/8802845), is CC0 public domain via the Twenty Twenty-Five theme.


**Third-party library**

Predis 2.4.1 is bundled under the MIT license with an isolated PHP namespace. See vendor/predis/LICENSE and [Predis source](https://github.com/predis/predis/tree/v2.4.1).

== Changelog ==

= 0.26.1 =
* Preserve the saved cleanup period for security activity and missing pages when Pro is inactive.
* Keep verified crawler results when changing exemptions, allow slower cron schedules and recognize IPv4-mapped trusted proxies.
* Keep signed cache checks outside visitor quotas and distinguish sign-in and public request limits in Activity with Pro 1.19.1.
* Clarify which security settings remain active after resetting preferences and check administrator access with Pro before saving IP rule changes.

= 0.26.0 =
* Add Security > Traffic with explicit trusted proxy networks and optional background verification of Googlebot and Bingbot.
* Let verified search crawlers skip public page limits without exempting them from manual blocks.
* Preserve existing IP, login, cache and Multisite settings. Traffic controls start off.

= 0.25.5 =
* Show which Redis settings a reset will affect on the main site, a subsite and a single site. Preserve externally managed caches.
* Check Object Cache permissions before changing site settings during a full reset.
* Use fixed query placeholders for large networks and preserve exact WordPress password recovery actions.

= 0.25.4 =
* Keep native password recovery working for unprotected sites when only the main login is hidden.
* Refresh site, widget and REST cache keys after address changes and shared code changes. Accept short and full subfolder rules.
* Respect site-specific mobile theme availability. Add explicit shared content directory approval to CDN settings.
* Improve route lookup on large folder networks. Include an optional network maintenance helper for per-site installs.

= 0.25.3 =
* Fix password reset forms, email links and confirmation redirects when a Multisite login address is hidden.
* Accept page paths with or without the subsite prefix. Keep cache clearing, preload and diagnostics within the current site.
* Match standard WordPress CDN directory rules on subfolder installations.
* Revoke temporary login URLs on deactivation. Remove 404 history on uninstall and clean up plugin tables and generated cache files when a site is permanently deleted.

= 0.25.2 =
* Make Review Edge Relay easier to find on the dashboard in both editions.
* Add a Buy Pro button beside it in Free. The button opens the Thinkio Labs license options.

= 0.25.1 =
* Move the review link to the Edge Relay dashboard in both Free and Pro.
* Use the WordPress.org community forum for Free support. The email draft and optional report are now part of Edge Relay Pro 1.18.1.
* Move the plugin homepage link into the WordPress plugin header.

= 0.25.0 =
* Mark Pro links before you open them and show which fixed settings can be customized with Pro.
* Keep IP details, requested paths, basic monitoring, login protection and seven days of activity available in Free.
* Add previews for the separate Pro security reports and email alerts. Use Pro 1.18.0 or later for those tools and optional retention up to 90 days.

= 0.24.3 =
* Refresh cached feeds and XML on related changes, apply mobile and visitor rules consistently, and avoid clearing pages when unrelated settings change.
* Validate scheduled clearing and show upcoming runs. Restart preload when sources change and report mobile requests separately.
* Combine cache clearing for image batches. Improve full-size exclusions and recovery reporting.
* Improve manual cleanup selection and remove expired transient timeouts whose values no longer exist.
* Separate sign-ins, missing pages and active blocks. Make IP details an explicit administrator action.
* Clarify cache statistics, HTML savings, delivery checks and dashboard controls.


= 0.24.2 =
* Clear Redis Object Cache from the WordPress dashboard widget and the Edge Relay toolbar. Clear Page Cache separately in the toolbar, without leaving the current page.
* Restart Redis hit and miss counts after a successful full clear. Keep the Redis connection, individual group controls and network confirmation in place.

= 0.24.1 =
* Restore five dashboard files missing from the WordPress.org 0.24.0 package. This fixes a fatal error during activation and when opening the WordPress admin area.

= 0.24.0 =
* Combine active features in a customizable WordPress dashboard widget. Expand rows for details and existing CDN and Page Cache controls.
* Show Redis hit rate, hits and misses for the last hour in Free. Pro continues to provide longer history and charts.

= 0.23.3 =
* Fix Reset all Edge Relay settings so it stops monitoring, removes the Edge Relay Redis connection and drop-in, and clears saved profiles, custom login links, IP rules and individual page exclusions.
* Explain what each reset keeps and require separate confirmation for a shared Multisite Object Cache.

= 0.23.2 =
* Add a dismissible Getting Started panel for new installations and a first-enable Page Cache check for hosting, plugins and private pages.
* Fix the expired review warning when returning to a valid Quick Setup draft.
* Simplify CDN provider selection, hide unnecessary view switches and clarify preset and tool names.

= 0.23.1 =
* Add Clear Object Cache to the dashboard toolbar for connected installations. Keep confirmation for network-wide clearing.
* Allow administrators to disable a managed Object Cache from its dashboard card, including when Redis is offline.
* Explain Redis history, group tools and activity export on Object Cache and Pro features. Link to the Free compatibility check.

= 0.23.0 =

* Separate Page Cache and Object Cache in the WordPress menu, dashboard, toolbar and help.
* Add beginner setup, compatibility checks before a Pro purchase, and hover, keyboard and touch guidance.
* Add the Predis fallback, Cluster and Sentinel configuration, optional compression, igbinary and network-managed Multisite caching.


= 0.22.1 =

* Fix the Activate Plugin link after ZIP upload so WordPress selects the main Edge Relay file.

= 0.22.0 =

* Add optional single-site Redis object caching, connection testing, scoped invalidation, ownership checks and fallback.
* Keep disk cache generations separate from WordPress transients so Redis eviction cannot revive an old page.
* Explain the dashboard cards and display Hide Admin Login and object cache status.

= 0.21.5 =

* Update the plugin title, tags and short description to highlight CDN integration, page caching and speed optimization.

= 0.21.4 =

* Fix Test page on the dashboard. It uses the saved HTML settings, even when the editor is closed. HTML Output still previews unsaved selections.
* Show when a CDN needs configuration on the dashboard, WordPress widget and site overview. Distinguish Cloudflare proxy mode from WordPress URL rewriting.

= 0.21.3 =

* Open the dashboard after first individual activation. Keep standard WordPress navigation for updates, network activation and bulk actions.
* See the largest database cleanup categories, security monitoring and sign-in protection separately. Review counts without deleting anything.
* Edit common cache, minification, media and security settings on the dashboard. Restore the sample report after dismissal.

= 0.21.2 =

* The Edge Relay dashboard links to an optional sample report in Pro features. Sample numbers are fictional. Free adds no performance tracking.

* Maximum HTML minification removes optional quotes from simple attribute values, trims extra indentation and removes recognized Yoast SEO and Redis performance comments. It keeps necessary line breaks, compacts iframe and video markup and leaves Basic and Enhanced unchanged.
* Browser delivery now explains when gzip compresses cached HTML and how to apply compression rules to original text files. Existing settings stay in place.
* Minify embedded JavaScript now trims eligible inline scripts and removes matching WordPress sourceURL labels. Event handlers and protected scripts keep their original code.

= 0.21.1 =

* Minify embedded CSS now handles compatible font and background image URLs, including Elementor custom fonts. It preserves the URLs and removes ordinary comments such as sourceURL.

= 0.21.0 =

* New Dashboard and Quick Setup. Switch between Simple and Advanced views, review performance changes and find reset controls under Tools.

= 0.20.2 =
* Add question-mark help and examples for Login URL and Redirection URL under Security > Hide Admin Login.

= 0.20.1 =
* Explain temporary login URLs with a disabled example on the Hide Admin Login screen. Creating links requires the separate Pro add-on.

= 0.20.0 =
* Add Security > Hide Admin Login. Save a custom login address and a destination for signed-out visitors. The standard login remains active until you save a new address.
* Prepare PHP and JavaScript interface text for translation.

= 0.19.4 =

* Add optional, feature-specific links to interactive examples on Thinkio Labs. The examples use sample data.
* Update the Pro features screen and clarify the difference between Free and Pro. No settings or existing Free features change.

= 0.19.3 =

* Expand Thinkio Labs Edge Relay CDN with page caching, file and image optimization, database cleanup, sign-in protection and diagnostics.
* Keep existing CDN profiles and add CloudFront asset checks before live changes.
* Improve media history queries and update the built-in guides.

= 0.5.2 =

* Manage saved CDN profiles, preview asset URLs and pause delivery from the dashboard.

== Upgrade Notice ==

= 0.26.1 =
Update Free first, then update Pro to 1.19.1 for all traffic fixes. Keep existing settings and history by updating in place.

= 0.26.0 =
Update Free first and then Pro. Existing rules continue to work. New traffic controls are opt-in.

= 0.25.5 =
This update clarifies Multisite reset controls. It keeps existing settings and works with Edge Relay Pro 1.18.6.

= 0.25.4 =
Update Free first, then Pro to 1.18.5. See the Multisite FAQ for per-site activation and shared CDN directories.

= 0.25.3 =
Fixes Multisite password recovery, page paths and site cleanup. Update Free first, then Pro to 1.18.4 if installed.

= 0.25.2 =
Updated dashboard buttons. Existing settings and the Pro add-on stay unchanged.

= 0.25.1 =
Find Review Edge Relay on the dashboard and Create a topic in Help & Support. Update Pro to 1.18.1 for the support email draft.

= 0.25.0 =
Existing Free features stay available. Update Free first, then Pro to 1.18.0 for security reports, optional email alerts and the 90-day retention option.

= 0.24.3 =
Review scheduled clearing and preload sources after updating. For matching reporting and recovery changes use Edge Relay Pro 1.17.2.


= 0.24.2 =

Clear Object Cache and restart its live counters directly from the dashboard. Existing settings are retained.

= 0.24.1 =
Update to restore required files missing from the WordPress.org 0.24.0 download. Your settings are preserved.

= 0.24.0 =
Update Free first, then Pro to 1.17.0. The new dashboard uses your current settings. Free starts collecting Redis counts after the update.

= 0.23.3 =
Update Free first, then Pro to 1.16.3. This fixes full reset. Existing settings stay in place until you confirm a reset in Tools.

= 0.23.2 =
Update Free first, then Pro to 1.16.2. Existing settings and preset selections are preserved. Check page caching and private pages before enabling Page Cache.

= 0.23.1 =
Update Free first, then Pro to 1.16.1 for the Object Cache report filters. This update preserves your Redis connection settings.

= 0.23.0 =

Update Free first, then Pro. Test the optional Redis connection on staging before enabling it. Page Cache stays independent.

= 0.22.1 =

Fixes the invalid plugin header error after ZIP upload. Upload this ZIP over the previous version to keep your settings.

= 0.22.0 =

Update Free first. Redis is optional and stays off until you test and enable it. Existing CDN, login and page cache choices stay in place.

= 0.21.5 =

Edge Relay has a new display name. Update in place to keep your settings and saved CDN profiles.

= 0.21.4 =

Fixes the dashboard page test and clarifies CDN status. Existing settings stay in place.

= 0.21.3 =

The updated dashboard keeps your current settings. Review cleanup counts and manage sign-in protection, caching, media and minification in one place.

= 0.19.4 =

Optional demo links open on Thinkio Labs. Your existing settings are retained.

= 0.19.3 =

Requires WordPress 6.6 or later. Your CDN settings carry over. Open Edge Relay > Dashboard to review the new tools.
