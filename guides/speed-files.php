<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'find-css-and-javascript-on-a-page' => [
        __('Find CSS and JavaScript on a page', 'thinkio-labs-edge-relay-cdn'),
        __('Use Find files when you know which page to test but don\'t know the file names. It reads the public page and lists the stylesheet and script addresses it can see.', 'thinkio-labs-edge-relay-cdn'),
        __('Scan a page that has your photo gallery, look for a file name containing gallery, and select its path for a one-file test.', 'thinkio-labs-edge-relay-cdn'),
        __('A file that appears only after opening a popup may be absent from the initial page. Confirm the selection in the individual-files settings before saving.', 'thinkio-labs-edge-relay-cdn'),
        [__('Find files on this page', 'thinkio-labs-edge-relay-cdn'), __('Add selected paths', 'thinkio-labs-edge-relay-cdn'), __('Public page path', 'thinkio-labs-edge-relay-cdn'), __('File and owner', 'thinkio-labs-edge-relay-cdn'), __('Enhanced preview', 'thinkio-labs-edge-relay-cdn'), __('Add to settings', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'speed-summary' => [
        __('Speed summary', 'thinkio-labs-edge-relay-cdn'),
        __('This panel shows the speed settings you saved. To see a particular change, visit a page that actually uses the file or feature you selected.', 'thinkio-labs-edge-relay-cdn'),
        __('If you changed the gallery script, test a gallery page. A homepage without that script will look the same.', 'thinkio-labs-edge-relay-cdn'),
        __('Clear the saved copy of the affected page and test signed out before making a second change.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
