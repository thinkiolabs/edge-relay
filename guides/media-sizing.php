<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'image-sizing' => [
        __('Image sizing', 'thinkio-labs-edge-relay-cdn'),
        __('Pro compares the image downloaded by a browser with the space where the theme displays it. It can generate a suitable extra size for an eligible Media Library image.', 'thinkio-labs-edge-relay-cdn'),
        __('A photo shown 360 pixels wide on a screen with twice the pixel density may need about 720 source pixels. A 3,000-pixel download for that slot is worth investigating.', 'thinkio-labs-edge-relay-cdn'),
        __('After generating a size, revisit the page at the same screen width. The browser can choose the new file when the page offers it as a responsive size. The original stays available.', 'thinkio-labs-edge-relay-cdn'),
        [__('Page previews', 'thinkio-labs-edge-relay-cdn'), __('Image measurements', 'thinkio-labs-edge-relay-cdn'), __('Open previews', 'thinkio-labs-edge-relay-cdn'), __('Viewport', 'thinkio-labs-edge-relay-cdn'), __('Downloaded', 'thinkio-labs-edge-relay-cdn'), __('Displayed', 'thinkio-labs-edge-relay-cdn'), __('Pixel density', 'thinkio-labs-edge-relay-cdn'), __('Target width', 'thinkio-labs-edge-relay-cdn'), __('Page to check', 'thinkio-labs-edge-relay-cdn'), __('Create 720px size', 'thinkio-labs-edge-relay-cdn'), __('Create suggested size', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'media-summary' => [
        __('Media summary', 'thinkio-labs-edge-relay-cdn'),
        __('Check image-sizing results for the screen width you tested. Desktop and mobile may use different files for the same photo.', 'thinkio-labs-edge-relay-cdn'),
        __('If a picture is oversized only on mobile, check the mobile result before creating another size.', 'thinkio-labs-edge-relay-cdn'),
        __('Return to that page at the same width and see which file the browser selects.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
