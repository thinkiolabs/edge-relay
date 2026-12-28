<p align="center">
  <img src="images/edge-relay.png" width="92" height="92" alt="Edge Relay falcon">
</p>

<h1 align="center">Edge Relay for WordPress</h1>

<p align="center">
  Page caching, Redis object caching and CDN delivery by <a href="https://thinkiolabs.com/">Thinkio Labs</a>
</p>

<p align="center">
  <a href="https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/"><img src="https://img.shields.io/badge/WordPress-6.6%2B-21759B?logo=wordpress&amp;logoColor=white" alt="WordPress 6.6 or later"></a>
  <img src="https://img.shields.io/badge/PHP-7.4%2B-6269A5?logo=php&amp;logoColor=white" alt="PHP 7.4 or later">
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-GPL--2.0--or--later-167461" alt="GPL version 2 or later"></a>
</p>

<p align="center">
  <strong><a href="https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/">Download on WordPress.org</a></strong> ·
  <a href="https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/?preview=1">Try the live demo</a> ·
  <a href="#free-and-pro">Compare Free and Pro</a> ·
  <a href="https://wordpress.org/support/plugin/thinkio-labs-edge-relay-cdn/">Get support</a>
</p>

Edge Relay lets you choose what WordPress reuses on each visit. Serve saved HTML on public pages, reuse data through Redis on dynamic pages, and deliver images, stylesheets and scripts through your CDN.

**Start with local page caching for free.** It works on single sites and WordPress Multisite without a Thinkio Labs account, a Redis server or a CDN.

[![Edge Relay dashboard showing page cache, Redis, CDN delivery and security status](https://ps.w.org/thinkio-labs-edge-relay-cdn/assets/screenshot-1.png?rev=3872436)](https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/#screenshots)

[View all screenshots](https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/#screenshots) · [Downloads and active installations](https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/advanced/)

## Test your first cached page

1. In WordPress, open **Plugins → Add New Plugin**. Search for **Edge Relay** by **Thinkio Labs**, then install and activate it.
2. Open **Edge Relay → Dashboard → Getting Started → Open Quick Setup** and choose **Speed up repeat visits**.
3. Check whether your host or another plugin already caches these pages. Use one page cache for each page. Under **Page Cache → Exclusions**, review your cart, checkout, account, booking and other personalized URLs before applying the setup.
4. Open **Page Cache → Test Page Cache** and enter a public URL. Edge Relay requests it twice as a signed-out visitor.

A first `MISS` followed by a `HIT` means the repeat request used the saved page. Two `HIT` results mean the page was already cached. A `BYPASS` means WordPress served the page dynamically, which is often what you want for personalized content.

<details>
<summary>See the two-request cache test</summary>

![Test Page Cache showing the results of two requests to the same public URL](https://ps.w.org/thinkio-labs-edge-relay-cdn/assets/screenshot-9.png?rev=3872436)

</details>

## Choose what to optimize

| Goal | Where to start |
| --- | --- |
| Speed up repeat visits to public pages | Set a cache lifetime, preload pages and clear a single URL after an edit. |
| Reduce repeated work on dynamic pages | Run **Object Cache → Connection → Test Redis compatibility**. Your host must provide Redis. |
| Deliver static files through a CDN | Choose a provider or enter a custom hostname. Test the hostname and preview rewritten URLs before enabling delivery. |
| Reduce file sizes | Minify HTML, CSS or JavaScript individually. Compare a JPEG or PNG with its optimized preview before processing more images. |
| Clean up the database | Review revisions, spam and expired transients by category. Back up first because Free permanently removes the selected records. |
| Protect sign-ins | Limit repeated failures and review recorded events under **Security → Activity**. |

**Managing a Multisite network?** Use **Network Admin → Plugins → Network Activate** and review each site's exclusions. Clearing the page cache affects the current site. Clearing the entire shared Redis object cache affects every site on the network.

## Free and Pro

This repository contains **Edge Relay Free**. **Edge Relay Pro** is an optional paid add-on that runs alongside Free.

| Feature | Included in Free | Pro adds |
| --- | --- | --- |
| Page cache | Local caching, exclusions, preloading and URL tests | Background cache refresh |
| Redis | Compatibility check, object caching and last-hour statistics | Historical charts, cache group clearing and CSV activity export |
| CDN | Provider profiles, hostname tests and URL previews | Scheduled delivery checks and monitoring |
| Database | Manual cleanup by category | Recovery for supported cleanup operations |
| Traffic controls | Sign-in limits and public request limits | Separate limits for selected paths and crawlers |

[Try the Pro demo](https://thinkiolabs.com/#pro-demo) · [View plans and pricing](https://thinkiolabs.com/#pricing)

## Guides and support

- **Setup guides** · [Page cache vs. object cache](https://thinkiolabs.com/edge-relay/page-cache-vs-object-cache/) · [Redis](https://thinkiolabs.com/edge-relay/redis-object-cache/) · [Custom CDN](https://thinkiolabs.com/edge-relay/custom-cdn/) · [WooCommerce exclusions](https://thinkiolabs.com/edge-relay/woocommerce-cache/)
- **Free support** · [Ask on WordPress.org](https://wordpress.org/support/plugin/thinkio-labs-edge-relay-cdn/). Include your WordPress, PHP and Edge Relay versions, the steps to reproduce the issue and what you expected to happen. Remove credentials, IP addresses and private URLs before posting.
- **Pro support** · Open **Edge Relay → Help & Support → Contact Pro Support** in WordPress.
- **Release notes** · [Read the changelog](https://wordpress.org/plugins/thinkio-labs-edge-relay-cdn/#developers) or see the [WordPress plugin readme](readme.txt) for setup details, external services and credits.

## License

Thinkio Labs distributes Edge Relay under the [GNU General Public License, version 2 or later](LICENSE). The bundled Predis library uses the [MIT license](vendor/predis/LICENSE).
