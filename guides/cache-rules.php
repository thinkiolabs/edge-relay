<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'page-paths' => [
        __('Page paths', 'thinkio-labs-edge-relay-cdn'),
        __('A path is the part of a page address after the site name. Use paths to choose which pages may share a saved copy.', 'thinkio-labs-edge-relay-cdn')
            /* translators: %s is the full booking path including this site's folder. */
            . (is_multisite() ? ' ' . sprintf(__('Both /booking/* and %s match the booking section on this site. Exclusions take priority over allowed paths.', 'thinkio-labs-edge-relay-cdn'), wp_parse_url(home_url('/booking/*'), PHP_URL_PATH)) : ''),
        __('On a mixed site, you might cache /articles/* while excluding /booking/* because a visitor chooses an appointment there.', 'thinkio-labs-edge-relay-cdn'),
        __('Use Cache test on an address that should match and one that should stay outside the rule.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-only' => [
        __('Only cache these paths', 'thinkio-labs-edge-relay-cdn'),
        __('Fill this in to restrict caching to a small part of your site. Leaving it empty allows all otherwise eligible public pages to be considered.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter /articles/* on one line to begin with your public articles. Add / on a separate line if you also want to include the homepage.', 'thinkio-labs-edge-relay-cdn'),
        __('Test both an article and the homepage. An allowed path still has to pass the other cache checks.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-only', false, '',
    ],
    'field-omit' => [
        __('Excluded page paths', 'thinkio-labs-edge-relay-cdn'),
        __('List pages that should be built fresh for every visit. Use these rules for pages with information or choices that belong to one visitor.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter the actual path to your booking form on one line. For a booking section with pages under /booking/, add /booking/* as well.', 'thinkio-labs-edge-relay-cdn'),
        __('Test the actual form URL, including any version with or without a trailing slash that your site serves.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-omit', false, '',
    ],
    'field-path_patterns' => [
        __('Advanced page exclusions', 'thinkio-labs-edge-relay-cdn'),
        __('Use these rules when a simple list of page paths is too awkward. A prefix rule checks the beginning of a path, contains looks anywhere in it, and exact matches one path.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter prefix /members/ to cover a members area, or exact /account/ for a single page. Each rule goes on its own line.', 'thinkio-labs-edge-relay-cdn'),
        __('Test a nearby public page too. A broad contains rule can also catch a page you wanted to cache.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-path_patterns', false, '',
    ],
    'content-and-visitors' => [
        __('Content and visitors', 'thinkio-labs-edge-relay-cdn'),
        __('Some exclusions depend on what WordPress is showing or who is asking. Use these for an entire kind of content, a particular automated visitor or a browser carrying a session cookie.', 'thinkio-labs-edge-relay-cdn'),
        __('If every category archive changes too often to reuse, exclude the category content type instead of listing each category address.', 'thinkio-labs-edge-relay-cdn'),
        __('Check a category page and an ordinary article. Only pages or visits that meet the exclusion should bypass caching.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-types' => [
        __('Excluded content types', 'thinkio-labs-edge-relay-cdn'),
        __('A content type tells WordPress what kind of page it is building. Excluding a type applies across the site.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter category on one line to exclude all category archives. Use attachment to cover attachment pages rather than the image files themselves.', 'thinkio-labs-edge-relay-cdn'),
        __('Test a page of that type and a regular published post. Keep the list narrow if other pages can safely share a copy.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-types', false, '',
    ],
    'field-agents' => [
        __('Excluded user-agent fragments', 'thinkio-labs-edge-relay-cdn'),
        __('Browsers and automated tools send a name called a user agent. Use a distinctive part of that name to give a particular tool fresh responses.', 'thinkio-labs-edge-relay-cdn'),
        __('If your preview service identifies itself as PreviewBot, enter PreviewBot on one line.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the preview service itself. Your own browser normally sends a different name and may still receive a cached page.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-agents', false, '',
    ],
    'field-cookies' => [
        __('Excluded cookie names', 'thinkio-labs-edge-relay-cdn'),
        __('A cookie is a small value the browser sends back to the site. Some cookies tell WordPress which cart or session belongs to this visitor. Enter cookie names that should trigger a fresh response.', 'thinkio-labs-edge-relay-cdn'),
        __('If your membership plugin uses member_session, enter that name on one line. Keep the visitor\'s actual cookie value private.', 'thinkio-labs-edge-relay-cdn'),
        __('Try the page in a session with that cookie and again as a new guest. Keep personal content outside shared copies.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-cookies', false, '',
    ],
    'query-parameters' => [
        __('Query parameters', 'thinkio-labs-edge-relay-cdn'),
        __('The part after a question mark can change what a URL shows. Different public choices may need separate copies. Private choices should stay outside the cache.', 'thinkio-labs-edge-relay-cdn'),
        __('A public color selector might use ?color=blue. A private account link may carry a one-time token.', 'thinkio-labs-edge-relay-cdn'),
        __('Only allow parameters you understand. Verify two public values show their own correct content on repeated visits.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-campaigns' => [
        __('Cache campaign URLs separately', 'thinkio-labs-edge-relay-cdn'),
        __('Campaign links often carry tracking information after the question mark. This option allows selected families of tracking URLs to have their own saved copies.', 'thinkio-labs-edge-relay-cdn'),
        __('If your public newsletter uses UTM links, enter analytics on one line. Use only the tracking families your site needs.', 'thinkio-labs-edge-relay-cdn'),
        __('Test the same campaign URL twice. Different tracking values can create additional copies and use more disk space.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-campaigns', false, '',
    ],
    'field-vary_query' => [
        __('Public query parameters to cache separately', 'thinkio-labs-edge-relay-cdn'),
        __('Enter the names of public URL parameters that genuinely change what all visitors see. Each distinct allowed value can have its own copy.', 'thinkio-labs-edge-relay-cdn'),
        __('For a public catalogue showing different colors, enter color. Compare the same product with ?color=red and ?color=blue.', 'thinkio-labs-edge-relay-cdn'),
        __('Revisit both URLs and confirm each shows its own color. Leave out tokens, account identifiers and browsing sessions.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-vary_query', false, '',
    ],
    'exclude-one-page-in-the-editor' => [
        __('Exclude one page in the editor', 'thinkio-labs-edge-relay-cdn'),
        __('Use a page\'s own cache exclusion when just one post or page needs a fresh response and you want the rule to travel with that item.', 'thinkio-labs-edge-relay-cdn'),
        __('In the editor for a booking page, enable its cache exclusion and update the page.', 'thinkio-labs-edge-relay-cdn'),
        __('Test the public address. Other articles can continue using the cache.', 'thinkio-labs-edge-relay-cdn'),
        [__('Exclude this page from Page Cache', 'thinkio-labs-edge-relay-cdn'), __('Open page preload', 'thinkio-labs-edge-relay-cdn')], '', '', false, '',
    ],
    'cache-summary' => [
        __('Page Cache summary', 'thinkio-labs-edge-relay-cdn'),
        __('This summary covers saved public pages only. See Object Cache for Redis status. To find out whether a particular visitor received a copy, test the page address.', 'thinkio-labs-edge-relay-cdn'),
        __('After setting the lifetime to an hour, test a public article and a page with a form. The same lifetime can apply differently to those requests.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the result for each page before increasing the lifetime or changing an exclusion.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
