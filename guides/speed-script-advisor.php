<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'review-render-blocking-javascript' => [
        __('Review render-blocking JavaScript', 'thinkio-labs-edge-relay-cdn'),
        __('A script near the top of a page can make the browser wait before it shows the article. This Pro review helps you try deferring one such file on one public page.', 'thinkio-labs-edge-relay-cdn'),
        __('Scan a gallery article, choose one suggested file and preview the change. Try opening the mobile menu and the first photo before applying it.', 'thinkio-labs-edge-relay-cdn'),
        __('If an important control stops responding, undo the page-specific change. A file that can wait on an article may be needed immediately on checkout.', 'thinkio-labs-edge-relay-cdn'),
        [__('Render-blocking scripts', 'thinkio-labs-edge-relay-cdn'), __('Review scripts', 'thinkio-labs-edge-relay-cdn'), __('Apply selected', 'thinkio-labs-edge-relay-cdn'), __('Undo', 'thinkio-labs-edge-relay-cdn'), __('Public page path', 'thinkio-labs-edge-relay-cdn'), __('Defer example.js on this page', 'thinkio-labs-edge-relay-cdn'), __('Apply selected to this page', 'thinkio-labs-edge-relay-cdn'), __('Undo last change on this page', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'speed-summary' => [
        __('Speed summary', 'thinkio-labs-edge-relay-cdn'),
        __('This panel shows the speed settings you saved. To see a particular change, visit a page that actually uses the file or feature you selected.', 'thinkio-labs-edge-relay-cdn'),
        __('If you changed the gallery script, test a gallery page. A homepage without that script will look the same.', 'thinkio-labs-edge-relay-cdn'),
        __('Clear the saved copy of the affected page and test signed out before making a second change.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
