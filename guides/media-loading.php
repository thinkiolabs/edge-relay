<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'images-and-embeds' => [
        __('Images and embeds', 'thinkio-labs-edge-relay-cdn'),
        __('A browser can wait to fetch pictures and embedded frames that are well below the first screen. This leaves more of the early download for what the reader can already see.', 'thinkio-labs-edge-relay-cdn'),
        __('On a long article, keep the opening photo loading immediately and try lazy loading for photos farther down.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the page on a phone and scroll at a normal pace. The hero should appear promptly and lower pictures should be ready as you reach them.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-lazy' => [
        __('Lazy-load images and iframes', 'thinkio-labs-edge-relay-cdn'),
        __('Lazy loading tells the browser it can wait until an image or embedded frame is near the screen before fetching it. Use this on pages with lots of images below the opening text.', 'thinkio-labs-edge-relay-cdn'),
        __('Try a gallery article and leave high-priority images such as the main header photo out of the test.', 'thinkio-labs-edge-relay-cdn'),
        __('Scroll through the article on a phone. Browsers can fetch a little ahead of the reader, so a photo may arrive before it is fully visible.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-lazy', false, '',
    ],
    'field-videos' => [
        __('Defer video preload', 'thinkio-labs-edge-relay-cdn'),
        __('Some videos start downloading before anyone presses Play. This setting asks the browser to wait on eligible videos that do not play automatically.', 'thinkio-labs-edge-relay-cdn'),
        __('Use it for a long demonstration video halfway down a product page that most visitors never play.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the page and press Play. The video should still start, although the first frame may take longer to appear.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-videos', false, '',
    ],
    'field-backgrounds' => [
        __('Lazy-load inline background images', 'thinkio-labs-edge-relay-cdn'),
        __('A theme can paint a picture behind a block instead of inserting a normal image. Edge Relay can wait to load a simple background picture written directly on the element until it approaches the screen.', 'thinkio-labs-edge-relay-cdn'),
        __('Try it on a promotional banner near the bottom of an article. Keep your main opening banner out of the first test.', 'thinkio-labs-edge-relay-cdn'),
        __('Scroll down and check that the picture appears. This applies to a simple inline background image on a div, span or link. A section element or a background set in a stylesheet keeps its usual behavior.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-backgrounds', false, '',
    ],
    'field-lazy_skip' => [
        __('Lazy-load exclusions', 'thinkio-labs-edge-relay-cdn'),
        __('List a distinctive part of an image address or its page markup, one per line, to keep those images loading as usual.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter the filename of your main photo, such as summer-hero.jpg. Avoid a broad word such as photo if many filenames contain it.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the homepage on a phone and check the main photo first. Scroll down to confirm that the other eligible images still load.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-lazy_skip', false, '',
    ],
    'field-fullsize' => [
        __('Exclude full-size post images', 'thinkio-labs-edge-relay-cdn'),
        __('WordPress marks some images inserted at their original size with the class size-full. This switch keeps those marked images out of Edge Relay\'s lazy-loading changes.', 'thinkio-labs-edge-relay-cdn'),
        __('Use it if editors insert opening photographs at Full Size and want those photographs to start loading immediately.', 'thinkio-labs-edge-relay-cdn'),
        __('Check how the image was inserted. A large-looking photo inserted at another size may still be eligible for lazy loading.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-fullsize', false, '',
    ],
    'placeholders' => [
        __('Placeholders', 'thinkio-labs-edge-relay-cdn'),
        __('A placeholder fills the image area while a lazy-loaded photo is on its way. It gives a reader something to see on a slower connection.', 'thinkio-labs-edge-relay-cdn'),
        __('Preview a neutral gradient and a small logo on the same article. Choose the option that makes the wait least distracting.', 'thinkio-labs-edge-relay-cdn'),
        __('Scroll down to a photo. The real image should replace the temporary background. Choose Off if you prefer the normal appearance.', 'thinkio-labs-edge-relay-cdn'),
        [__('Preview image placeholders', 'thinkio-labs-edge-relay-cdn'), __('Play loading preview', 'thinkio-labs-edge-relay-cdn'), __('Choose from Media Library', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-placeholder' => [
        __('Image placeholder', 'thinkio-labs-edge-relay-cdn'),
        __('Choose what appears briefly behind eligible lazy-loaded photos. Neutral gradient draws a soft background, Bundled image uses the supplied artwork, and Custom image uses a picture you choose.', 'thinkio-labs-edge-relay-cdn'),
        __('Try Neutral gradient on a photo article and preview it before saving. Choose Off to add no temporary background.', 'thinkio-labs-edge-relay-cdn'),
        __('Look at an image as it comes into view. The effect can be too brief to notice on a fast connection.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off. Choices: Off / Neutral gradient / Bundled image / Custom image.', 'thinkio-labs-edge-relay-cdn'), 'er-placeholder', false, '',
    ],
    'field-placeholder_url' => [
        __('Custom placeholder URL', 'thinkio-labs-edge-relay-cdn'),
        __('Choose the picture Edge Relay should use when the placeholder style is set to Custom image. A small, simple image keeps the temporary effect lightweight.', 'thinkio-labs-edge-relay-cdn'),
        __('Select a small logo from the Media Library and preview how it looks behind a loading photo.', 'thinkio-labs-edge-relay-cdn'),
        __('Check that the real photo appears over the logo. Changing this selection affects the placeholder, so the article keeps its original photo.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty. Select Custom image first.', 'thinkio-labs-edge-relay-cdn'), 'er-placeholder_url', false, '',
    ],
    'media-summary' => [
        __('Media summary', 'thinkio-labs-edge-relay-cdn'),
        __('Use the summary to check which loading options are on before testing a picture that appears late.', 'thinkio-labs-edge-relay-cdn'),
        __('If a logo loads later than the rest of the header, look at the lazy-loading switch and its exclusions.', 'thinkio-labs-edge-relay-cdn'),
        __('Reload the first screen of the public page on a phone and check the same logo.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
