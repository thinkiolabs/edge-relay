<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'background-preload' => [
        __('Background preload', 'thinkio-labs-edge-relay-cdn'),
        __('Preloading means Edge Relay visits public pages for you so the next guest has a chance to receive a ready-made copy. The visits use the site\'s own server resources.', 'thinkio-labs-edge-relay-cdn'),
        __('Start with the homepage and a few articles after a cache clear.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the progress panel. A successful visit to a page containing a form can still produce a fresh, uncached response.', 'thinkio-labs-edge-relay-cdn'),
        [__('How to preload Page Cache', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-warm' => [
        __('Enable background preload', 'thinkio-labs-edge-relay-cdn'),
        __('Turn on background preload if you want Edge Relay to prepare selected public pages. Public page caching must also be enabled.', 'thinkio-labs-edge-relay-cdn'),
        __('Save the homepage as a source, save these settings and choose Start preload.', 'thinkio-labs-edge-relay-cdn'),
        __('You can leave the screen while WordPress processes the queue. Check progress when you return.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-warm', false, '',
    ],
    'field-warm_attachments' => [
        __('Preload attachment pages', 'thinkio-labs-edge-relay-cdn'),
        __('In WordPress, an attachment can have its own public page with a caption and description. Enable this if people actually visit those pages.', 'thinkio-labs-edge-relay-cdn'),
        __('A link to a page about a photo can be preloaded. A link straight to spring.jpg opens the image file itself.', 'thinkio-labs-edge-relay-cdn'),
        __('If your site redirects attachment pages to files, expect skipped entries. Leave this off if your gallery only opens files.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-warm_attachments', false, '',
    ],
    'field-rate' => [
        __('Pages per minute', 'thinkio-labs-edge-relay-cdn'),
        __('This is the maximum number of queued page addresses one worker batch attempts. A larger number puts more work on the server at once.', 'thinkio-labs-edge-relay-cdn'),
        __('At a rate of 3, a queue of 12 addresses needs at least four batches. WordPress may run them later on a quiet site.', 'thinkio-labs-edge-relay-cdn'),
        __('If normal visits slow down while preloading, lower the rate. Check completed visits as well as elapsed time.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: 3. Allowed range: 1 to 20.', 'thinkio-labs-edge-relay-cdn'), 'er-rate', false, '',
    ],
    'field-sources' => [
        __('Content sources', 'thinkio-labs-edge-relay-cdn'),
        __('Sources tell Edge Relay where to find page addresses. Start with the kinds of public content your visitors use most.', 'thinkio-labs-edge-relay-cdn'),
        __('Put home on the first line, post on the second and page on the third to include the homepage, published posts and published pages.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the next pass for addresses you recognize. Fewer sources make a smaller, faster first test.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: home
post
page.', 'thinkio-labs-edge-relay-cdn'), 'er-sources', false, '',
    ],
    'field-maps' => [
        __('Sitemap URLs', 'thinkio-labs-edge-relay-cdn'),
        __('A sitemap is a file listing page addresses or other sitemaps. Use one if it already lists the public pages you want Edge Relay to visit.', 'thinkio-labs-edge-relay-cdn'),
        __('Open your site\'s /wp-sitemap.xml in the browser. If that is your real sitemap, enter its full address on one line.', 'thinkio-labs-edge-relay-cdn'),
        __('Review the discovered addresses. An empty field is fine when your selected content sources already cover the site.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-maps', false, '',
    ],
    'refresh-behavior' => [
        __('Refresh behavior', 'thinkio-labs-edge-relay-cdn'),
        __('Choose whether preloading repeats after a pass and whether an individual content edit queues its own visit. These solve different problems.', 'thinkio-labs-edge-relay-cdn'),
        __('A news site might queue an article whenever it is corrected but avoid repeating the entire library of articles.', 'thinkio-labs-edge-relay-cdn'),
        __('Check which addresses are visited after one edit. A repeating pass needs more server time than warming a single article.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-repeat' => [
        __('Repeat completed preloads', 'thinkio-labs-edge-relay-cdn'),
        __('After a complete pass and the cache lifetime have elapsed, Edge Relay can begin another pass when WordPress runs the worker.', 'thinkio-labs-edge-relay-cdn'),
        __('If a pass ends at 10 a.m. with a one-hour lifetime, another pass can start after 11 a.m.', 'thinkio-labs-edge-relay-cdn'),
        __('Leave this off for a one-time warmup. A quiet site may start later because WordPress schedules background work around available opportunities.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-repeat', false, '',
    ],
    'field-one' => [
        __('Preload on content updates', 'thinkio-labs-edge-relay-cdn'),
        __('Queue the public page for a fresh visit when its published content changes. Use this if guests should find updated articles already prepared.', 'thinkio-labs-edge-relay-cdn'),
        __('Correct the opening hours and save the published page. Edge Relay can add that address to its queue.', 'thinkio-labs-edge-relay-cdn'),
        __('Look for the address in the worker results. A visit to a page with personal content can still bypass storage.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-one', false, '',
    ],
    'preload-progress' => [
        __('Preload progress', 'thinkio-labs-edge-relay-cdn'),
        __('This panel tells you whether the worker is finding addresses, visiting them or has finished. Recent addresses help explain what the numbers refer to.', 'thinkio-labs-edge-relay-cdn'),
        __('Start a small pass, note the number visited and return after another worker run. To cancel the remaining visits, choose Stop preloading.', 'thinkio-labs-edge-relay-cdn'),
        __('A visit already in progress can finish. Pages that already have a saved copy keep their normal expiry.', 'thinkio-labs-edge-relay-cdn'),
        [__('Start preload', 'thinkio-labs-edge-relay-cdn'), __('Warm page', 'thinkio-labs-edge-relay-cdn'), __('Stop preloading', 'thinkio-labs-edge-relay-cdn'), __('Visits finished', 'thinkio-labs-edge-relay-cdn'), __('Recent visits', 'thinkio-labs-edge-relay-cdn'), __('Pages reached', 'thinkio-labs-edge-relay-cdn'), __('Errors', 'thinkio-labs-edge-relay-cdn'), __('Skipped attachment redirects or files', 'thinkio-labs-edge-relay-cdn'), __('Last failed request', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'start-preload' => [
        __('Start preload', 'thinkio-labs-edge-relay-cdn'),
        __('Start preload begins a pass using your saved sources. Save the caching and preload switches and at least one source or sitemap first.', 'thinkio-labs-edge-relay-cdn'),
        __('For a small first run, choose the homepage and published posts, save and press Start preload once.', 'thinkio-labs-edge-relay-cdn'),
        __('While it runs you can check recent visits or stop the pass. Starting again after stopping begins a new pass from the saved sources.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'warm-page' => [
        __('Warm page', 'thinkio-labs-edge-relay-cdn'),
        __('Warm one page when you need just one address prepared. Enter its local path starting with a slash.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter /news/opening-hours/ and choose Warm page. On a Multisite subsite at example.com/north/, this prepares example.com/north/news/opening-hours/.', 'thinkio-labs-edge-relay-cdn'),
        __('Once the worker visits it, test the same address. A HIT confirms the saved copy was served.', 'thinkio-labs-edge-relay-cdn'),
        [__('Public path, e.g. /news/', 'thinkio-labs-edge-relay-cdn')], '', '', false, '',
    ],
    'status' => [
        __('Status', 'thinkio-labs-edge-relay-cdn'),
        __('Read the status to see whether Edge Relay is waiting for WordPress, discovering pages or processing visits. A pause between batches is normal.', 'thinkio-labs-edge-relay-cdn'),
        __('Leave a running pass open for a few minutes and compare its recent visits when you return.', 'thinkio-labs-edge-relay-cdn'),
        __('If the numbers stay still over several runs, check that WordPress scheduled tasks run and that the server can reach its own public pages.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'successful-requests' => [
        __('Successful requests', 'thinkio-labs-edge-relay-cdn'),
        __('This counts pages the worker reached successfully. It tells you the site answered the request.', 'thinkio-labs-edge-relay-cdn'),
        __('A booking page can return a successful response and still contain a form that prevents storing a shared copy.', 'thinkio-labs-edge-relay-cdn'),
        __('Use Cache test to find out whether that particular page can produce a HIT on a second visit.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'errors' => [
        __('Errors', 'thinkio-labs-edge-relay-cdn'),
        __('An error is a visit the worker couldn\'t complete successfully. Look at the address and the site\'s response before restarting the queue.', 'thinkio-labs-edge-relay-cdn'),
        __('An old sitemap may still point at a deleted article which returns 404, meaning the file or page was not found.', 'thinkio-labs-edge-relay-cdn'),
        __('Correct the sitemap or restore the missing page, then try that address again.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'skipped-attachment-redirects-or-files' => [
        __('Skipped attachment redirects or files', 'thinkio-labs-edge-relay-cdn'),
        __('A skipped attachment entry is an address that led to a redirect or a media file when the worker expected a public page about the media.', 'thinkio-labs-edge-relay-cdn'),
        __('A photo\'s attachment URL redirects straight to its JPEG. There is no HTML attachment page there to prepare.', 'thinkio-labs-edge-relay-cdn'),
        __('The skip can be expected. Check one example before changing your attachment or preload settings.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'last-failed-request' => [
        __('Last failed request', 'thinkio-labs-edge-relay-cdn'),
        __('This is the last address where the worker ran into a problem. The response code, when available, helps narrow down the cause.', 'thinkio-labs-edge-relay-cdn'),
        __('For /old-news/ with a 404, open that path as a guest and see whether the article has moved.', 'thinkio-labs-edge-relay-cdn'),
        __('Fix the address that supplied the broken link, then warm the corrected page to check the result.', 'thinkio-labs-edge-relay-cdn'),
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
