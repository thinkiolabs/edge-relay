<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'local-image-optimization' => [
        __('Local image optimization', 'thinkio-labs-edge-relay-cdn'),
        __('An image can look the same to a visitor yet take fewer bytes to download. Edge Relay asks the image editor on your server to try a smaller copy of an eligible JPEG or PNG and reports what changed.', 'thinkio-labs-edge-relay-cdn'),
        __('Choose one familiar photo with fine detail, such as lettering on a sign. Save your settings and use Optimize this photo.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare the lettering at full size and read the before and after byte counts. A result of zero savings can mean the existing file was already smaller.', 'thinkio-labs-edge-relay-cdn'),
        [__('Optimize your Media Library', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-quality' => [
        __('Image quality', 'thinkio-labs-edge-relay-cdn'),
        __('Quality controls how much detail the image editor tries to keep. A lower setting can make a smaller file but may blur fine edges. Free uses 80. Pro lets you adjust it.', 'thinkio-labs-edge-relay-cdn'),
        __('Try one photo with small text at 80 before choosing a lower quality for a whole library.', 'thinkio-labs-edge-relay-cdn'),
        __('Look at the lettering and smooth areas such as skies. Use the before and after sizes to decide whether the saving is worth the visible difference.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Free uses 80. Pro allows 35 to 95 and defaults to 80.', 'thinkio-labs-edge-relay-cdn'), 'er-quality', false, '',
    ],
    'field-format' => [
        __('Output format', 'thinkio-labs-edge-relay-cdn'),
        __('WebP and AVIF are image formats that can deliver the same photo in fewer bytes. Pro can create a smaller alternative when the server supports that format. Edge Relay offers the generated format in standard WordPress Image blocks and compatible theme images. The original remains available for other browsers.', 'thinkio-labs-edge-relay-cdn'),
        __('Select WebP and optimize one JPEG already used in a post. Enter the published post address under the single-photo result and choose Check photo delivery to see which format its HTML offers. Keep the existing image in the editor.', 'thinkio-labs-edge-relay-cdn'),
        __('The browser can select the generated version, with the original available as a fallback. A direct link to the original JPEG still opens that JPEG. Check the result for each image size before assuming a converted file exists.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Free optimizes JPEG and PNG. Pro can also generate WebP or AVIF.', 'thinkio-labs-edge-relay-cdn'), 'er-format', false, '',
    ],
    'field-auto_media' => [
        __('Queue new uploads', 'thinkio-labs-edge-relay-cdn'),
        __('Turn this on if you want eligible new uploads placed in the background image queue. It saves you from starting a manual job for each new photo.', 'thinkio-labs-edge-relay-cdn'),
        __('Upload a new JPEG after saving the setting. Use Optimize this photo to try the same settings on an older photo.', 'thinkio-labs-edge-relay-cdn'),
        __('Wait for the background job and review the result. Large libraries of existing photos need their own library run.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-auto_media', false, '',
    ],
    'media-library' => [
        __('Media Library', 'thinkio-labs-edge-relay-cdn'),
        __('Try a change on one photo before applying it to the library. The comparison shows previews, bytes, percentage saved and what happened to each available size.', 'thinkio-labs-edge-relay-cdn'),
        __('A photo shrinking from 200 KiB to 150 KiB saves 50 KiB, or 25%. Check that it still looks good. Only then tick I have tested at least one photo and confirm Optimize All Photos.', 'thinkio-labs-edge-relay-cdn'),
        __('View the file details even if the previews look alike. Stop library optimization prevents further work. Photos already processed keep their changes until you restore them.', 'thinkio-labs-edge-relay-cdn'),
        [__('Choose a photo', 'thinkio-labs-edge-relay-cdn'), __('Optimize this photo', 'thinkio-labs-edge-relay-cdn'), __('Restore this photo', 'thinkio-labs-edge-relay-cdn'), __('Restore all optimized photos', 'thinkio-labs-edge-relay-cdn'), __('Optimize All Photos', 'thinkio-labs-edge-relay-cdn'), __('Stop library optimization', 'thinkio-labs-edge-relay-cdn'), __('Confirm this change', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'restore-optimized-photos' => [
        __('Restore optimized photos', 'thinkio-labs-edge-relay-cdn'),
        __('Use Restore this photo for a single image, or Restore all optimized photos for every photo with a recovery record, including photos from earlier runs.', 'thinkio-labs-edge-relay-cdn'),
        __('If a product label became hard to read, restore that one photo and compare it again. Use the all-photos action if you want to undo the wider library changes.', 'thinkio-labs-edge-relay-cdn'),
        __('Look for confirmation that the original was recovered or a generated copy removed. A missing backup or newer edit can leave a photo needing review. Stopping a restore keeps its completed work.', 'thinkio-labs-edge-relay-cdn'),
        [__('Restore all optimized photos', 'thinkio-labs-edge-relay-cdn'), __('Bulk restore', 'thinkio-labs-edge-relay-cdn'), __('Undo library optimization', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'scan-results' => [
        __('Scan results', 'thinkio-labs-edge-relay-cdn'),
        __('A processed photo is one the job inspected. It may have several files, such as a thumbnail and a large version, and some or all may already be small enough.', 'thinkio-labs-edge-relay-cdn'),
        __('If five photos were processed but only two files changed, open View photo history and read the result for a particular photo.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare bytes saved with the number of files changed. Check a skipped file\'s reason before running another job with the same settings.', 'thinkio-labs-edge-relay-cdn'),
        [__('Status', 'thinkio-labs-edge-relay-cdn'), __('Attachments processed', 'thinkio-labs-edge-relay-cdn'), __('Errors', 'thinkio-labs-edge-relay-cdn'), __('WebP editor', 'thinkio-labs-edge-relay-cdn'), __('AVIF editor', 'thinkio-labs-edge-relay-cdn'), __('Eligible attachments', 'thinkio-labs-edge-relay-cdn'), __('Previously processed', 'thinkio-labs-edge-relay-cdn'), __('Awaiting first pass', 'thinkio-labs-edge-relay-cdn'), __('Changed files', 'thinkio-labs-edge-relay-cdn'), __('Savings in last run', 'thinkio-labs-edge-relay-cdn'), __('Attachment', 'thinkio-labs-edge-relay-cdn'), __('Processed', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'media-summary' => [
        __('Media summary', 'thinkio-labs-edge-relay-cdn'),
        __('Use the media summary to see which image settings and server capabilities are available. An enabled setting tells you what Edge Relay may do on eligible images.', 'thinkio-labs-edge-relay-cdn'),
        __('Check whether WebP is available before you choose it, then try a photo from a published article.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the individual photo result and view it in the article at normal size. That checks what happened to a real file on this site.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
