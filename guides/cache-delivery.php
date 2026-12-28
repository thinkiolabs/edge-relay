<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'page-delivery' => [
        __('Public page caching', 'thinkio-labs-edge-relay-cdn'),
        __('A cached page is a ready-to-send copy of what a guest sees. WordPress can do less work on the next visit if everyone should see the same content.', 'thinkio-labs-edge-relay-cdn'),
        __('A public About page is a good first test. A customer\'s account page needs to be built for that customer.', 'thinkio-labs-edge-relay-cdn'),
        __('Open Test Page Cache and try the About page twice. Check a personal or booking page separately so you know it takes the appropriate path.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-page' => [
        __('Enable public page caching', 'thinkio-labs-edge-relay-cdn'),
        __('Turn this on when different signed-out visitors can share the same page. The first eligible visit builds a copy and later visits can reuse it.', 'thinkio-labs-edge-relay-cdn'),
        __('Publish a simple article and test its public address twice. Use a private browser window if you check it yourself.', 'thinkio-labs-edge-relay-cdn'),
        __('Look for a HIT on a repeat request. A signed-in editor, a form or a session cookie can cause WordPress to build a fresh page.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-page', false, '',
    ],
    'field-ttl' => [
        __('Page Cache lifetime', 'thinkio-labs-edge-relay-cdn'),
        __('The lifetime is the longest a saved copy can normally be reused before a visit needs a fresh one. The value here is in seconds.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter 3600 for an hour. A copy made at 9 a.m. can serve visitors until around 10 a.m., unless a change clears it sooner.', 'thinkio-labs-edge-relay-cdn'),
        __('Shorter lifetimes help frequently changing information appear sooner. Longer lifetimes reduce rebuilds on pages that rarely change.', 'thinkio-labs-edge-relay-cdn'),
        [__('Page Cache lifetime in seconds', 'thinkio-labs-edge-relay-cdn')], __('Default: 3600. Allowed range: 60 to 604800.', 'thinkio-labs-edge-relay-cdn'), 'er-ttl', false, '',
    ],
    'mobile-delivery' => [
        __('Mobile delivery', 'thinkio-labs-edge-relay-cdn'),
        __('Many websites send everyone the same page and let the browser rearrange it for a smaller screen. Other sites send different page content to phones. The cache needs to know which yours does.', 'thinkio-labs-edge-relay-cdn'),
        __('If your menu simply folds into a hamburger button on a phone, a shared copy is usually appropriate. A separate phone theme may need its own copy.', 'thinkio-labs-edge-relay-cdn'),
        __('Check one real address on both devices while signed out. Each visitor should get the intended menu and content.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-mobile' => [
        __('Mobile visitors', 'thinkio-labs-edge-relay-cdn'),
        __('Choose whether phones share the desktop copy, use a separate saved copy, or always ask WordPress to build the page.', 'thinkio-labs-edge-relay-cdn'),
        __('If the server includes a mobile-only booking panel in the HTML, try Separate mobile cache. If only the layout changes with screen width, use the shared copy.', 'thinkio-labs-edge-relay-cdn'),
        __('Clear existing page copies and check the same address on a phone and a computer. A separate mobile copy also takes space and needs to be built.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Use desktop cache. Choices: Use desktop cache / Separate mobile cache / Bypass mobile visitors.', 'thinkio-labs-edge-relay-cdn'), 'er-mobile', false, '',
    ],
    'field-mobile_theme' => [
        __('Mobile theme', 'thinkio-labs-edge-relay-cdn'),
        __('This chooses an installed theme for mobile visits when Separate mobile cache is selected. Pick a theme here only if you maintain a distinct phone version.', 'thinkio-labs-edge-relay-cdn'),
        __('A site with a dedicated mobile theme can select that theme. On a responsive site, leave Use active theme selected.', 'thinkio-labs-edge-relay-cdn'),
        __('Visit on a phone and complete a normal task. Also check that the desktop site still uses its regular design.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Use active theme. Select Separate mobile cache first.', 'thinkio-labs-edge-relay-cdn'), 'er-mobile_theme', false, '',
    ],
    'other-responses' => [
        __('Other responses', 'thinkio-labs-edge-relay-cdn'),
        __('Feed readers and some apps request data from WordPress without asking for a visible web page. These switches let certain public data responses use the cache too.', 'thinkio-labs-edge-relay-cdn'),
        __('A news reader might request /feed/ while an app requests a single published article through the WordPress REST API.', 'thinkio-labs-edge-relay-cdn'),
        __('Test the exact address the reader or app uses. An HTML cache timestamp is visible only in a saved HTML page.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-xml' => [
        __('Cache public feeds and XML', 'thinkio-labs-edge-relay-cdn'),
        __('A feed is a list of published updates that a reader can subscribe to. This switch lets eligible public feeds and XML documents reuse a saved response.', 'thinkio-labs-edge-relay-cdn'),
        __('On a news site, open /feed/ twice as a guest and look for the newest headline.', 'thinkio-labs-edge-relay-cdn'),
        __('The reader should still receive a valid feed. Its headlines may reflect the saved copy until it is refreshed.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-xml', false, '',
    ],
    'field-rest_public' => [
        __('Cache public REST post and page responses', 'thinkio-labs-edge-relay-cdn'),
        __('Some apps ask WordPress for one article as structured data, usually JSON. This option lets a plain public request for a single post or page reuse a response.', 'thinkio-labs-edge-relay-cdn'),
        __('If published post 42 exists on your site, test /wp-json/wp/v2/posts/42 without signing in or adding query parameters.', 'thinkio-labs-edge-relay-cdn'),
        __('Check its title and body on a second visit. Lists of posts, personal requests and requests with credentials do not qualify for this feature.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-rest_public', false, '',
    ],
    'field-mark' => [
        __('Add Page Cache timestamp', 'thinkio-labs-edge-relay-cdn'),
        __('Add a hidden creation time to saved HTML when you want to check whether the same copy was reused. Visitors won\'t see it in the article.', 'thinkio-labs-edge-relay-cdn'),
        __('Open a public article signed out. Choose View Page Source, search for Edge Relay near the end, then reload and compare the time.', 'thinkio-labs-edge-relay-cdn'),
        __('An unchanged time is a clue. Use Cache test for the cache decision, especially if a CDN also stores copies.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-mark', false, '',
    ],
    'local-cache-tools' => [
        __('Page Cache tools', 'thinkio-labs-edge-relay-cdn'),
        __('Clearing a cached page discards a saved copy so a later visit can rebuild it. Your published page stays in WordPress.', 'thinkio-labs-edge-relay-cdn'),
        __('After correcting a phone number on /contact/, clear that page. Use Clear entire Page Cache when a change affects the whole site.', 'thinkio-labs-edge-relay-cdn'),
        __('Reopen the page signed out. If the old number remains, check whether another cache, such as your CDN, is serving it.', 'thinkio-labs-edge-relay-cdn'),
        [__('Clear Page Cache for this path', 'thinkio-labs-edge-relay-cdn'), __('Clear entire Page Cache', 'thinkio-labs-edge-relay-cdn'), __('Page path (for example /news/)', 'thinkio-labs-edge-relay-cdn'), __('Show on Dashboard', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'read-hit-miss-and-bypass' => [
        __('Read HIT, MISS and bypass', 'thinkio-labs-edge-relay-cdn'),
        __('HIT means Edge Relay served a saved page. MISS can be the visit that builds one. A bypass means there was a reason to give this request a fresh response.', 'thinkio-labs-edge-relay-cdn'),
        __('Test a plain published article twice using Cache test. Then compare it with a booking page containing a form.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the reason beside each visit. A provider\'s own HIT header describes its cache. Use the Edge Relay result to confirm what this plugin did.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'dashboard-widgets-and-the-toolbar' => [
        __('Dashboard widgets and the toolbar', 'thinkio-labs-edge-relay-cdn'),
        __('These shortcuts let an authorized person check caching or clear a copy without returning to the Cache settings.', 'thinkio-labs-edge-relay-cdn'),
        __('Turn on Show on Dashboard under Page Cache tools. After editing an article, use the shortcut to clear just that address.', 'thinkio-labs-edge-relay-cdn'),
        __('The next eligible visit can rebuild the page. If the widget is enabled but hidden, check Screen Options on the WordPress Dashboard.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'cache-summary' => [
        __('Page Cache summary', 'thinkio-labs-edge-relay-cdn'),
        __('This summary covers saved public pages only. See Object Cache for Redis status. To find out whether a particular visitor received a copy, test the page address.', 'thinkio-labs-edge-relay-cdn'),
        __('After setting the lifetime to an hour, test a public article and a page with a form. The same lifetime can apply differently to those requests.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the result for each page before increasing the lifetime or changing an exclusion.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
