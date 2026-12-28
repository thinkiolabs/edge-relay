<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'html-output' => [
        __('HTML output', 'thinkio-labs-edge-relay-cdn'),
        __('HTML describes the text, links and structure of a page. These controls shorten the page the browser receives. They can save download space even when the page looks identical.', 'thinkio-labs-edge-relay-cdn'),
        __('Use Test this page on a short public article before choosing a stronger setting.', 'thinkio-labs-edge-relay-cdn'),
        __('Read a paragraph with bold words, check that the spaces between words remain, and try the menu.', 'thinkio-labs-edge-relay-cdn'),
        [__('Try one speed setting at a time', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-minify_html' => [
        __('Minify HTML', 'thinkio-labs-edge-relay-cdn'),
        __('Maximum removes optional quotes around simple values such as image widths. It also removes common Yoast SEO and Redis diagnostic comments. JavaScript minification has its own settings.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare a public article with Basic and then Maximum in Test this page. A code sample inside a preformatted block should keep its line breaks.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the visible article as well as the byte saving. If words run together, restore the previous level and refresh the cached page.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off. Choices: Off / Basic / Enhanced / Maximum.', 'thinkio-labs-edge-relay-cdn'), 'er-minify_html', false, '',
    ],
    'field-compact' => [
        __('HTML compaction', 'thinkio-labs-edge-relay-cdn'),
        __('Compaction tidies the markup inside HTML tags. At stronger levels it can also remove ordinary hidden comments. Maximum HTML minification already handles overlapping work.', 'thinkio-labs-edge-relay-cdn'),
        __('Basic can shorten <p >Hello</p> to <p>Hello</p>. Both display the word Hello.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare the text and spacing in a fresh window. Leave this setting alone if Maximum already gives you the intended result.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off. Choices: Off / Basic / Enhanced.', 'thinkio-labs-edge-relay-cdn'), 'er-compact', false, '',
    ],
    'field-emoji' => [
        __('Disable WordPress emoji assets', 'thinkio-labs-edge-relay-cdn'),
        __('WordPress can load extra code to help older browsers draw emoji. Turning off that helper lets the visitor\'s device draw them using its own fonts.', 'thinkio-labs-edge-relay-cdn'),
        __('Try it on a post that actually uses an emoji, such as a smile beside a booking link.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the symbol on a phone and a computer. If a device shows a missing character, restore the helper.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-emoji', false, '',
    ],
    'widget-cache' => [
        __('Widget cache', 'thinkio-labs-edge-relay-cdn'),
        __('A widget is a small piece of a page, such as the list of categories in a sidebar. WordPress can reuse the output of a public widget instead of rebuilding it for each visitor.', 'thinkio-labs-edge-relay-cdn'),
        __('A footer showing the same categories to everyone is a good first test. A cart showing each shopper\'s items needs a fresh result.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare the widget while signed out and after it changes. Remove a selection if it shows the wrong content.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-widgets' => [
        __('Cache selected public widgets', 'thinkio-labs-edge-relay-cdn'),
        __('Turn on widget caching when you have public widgets that display identical content to different visitors. Also select the widget instances you want to reuse.', 'thinkio-labs-edge-relay-cdn'),
        __('Enable it and choose the footer\'s category list. Leave the account menu and cart out of the selection.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the page in two separate visitor sessions and check that the footer is correct in both.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-widgets', false, '',
    ],
    'field-widget_ids' => [
        __('Choose widgets to cache', 'thinkio-labs-edge-relay-cdn'),
        __('A theme may use the same type of widget in more than one place. Choose the particular copy on the page that is safe to share.', 'thinkio-labs-edge-relay-cdn'),
        __('Select Categories in the footer. If another sidebar contains a member greeting, leave that instance unselected.', 'thinkio-labs-edge-relay-cdn'),
        __('Only your selected public widgets are candidates. Revisit the page where that widget actually appears.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-widget_ids', false, '',
    ],
    'test-this-page' => [
        __('Test this page', 'thinkio-labs-edge-relay-cdn'),
        __('Use this comparison to see what a proposed HTML setting does to a real public page before applying it more widely.', 'thinkio-labs-edge-relay-cdn'),
        __('Choose an article with a heading, a form and formatted text. Compare the original and processed sizes for that page.', 'thinkio-labs-edge-relay-cdn'),
        __('A smaller result is useful if the article still reads correctly and the form works. A skipped page can be a reason to choose a different example.', 'thinkio-labs-edge-relay-cdn'),
        [__('Public page path', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'compare-source-lines-with-rendered-appearance' => [
        __('Compare source lines with rendered appearance', 'thinkio-labs-edge-relay-cdn'),
        __('Source lines are the instructions the browser reads. Visitors see the layout produced from them. Removing source line breaks can leave all visible paragraphs in place.', 'thinkio-labs-edge-relay-cdn'),
        __('An article might go from hundreds of source lines to a handful while the three paragraphs on screen stay separate.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the actual page and compare its download size. A lower line count on its own tells you little about the visitor\'s experience.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'speed-summary' => [
        __('Speed summary', 'thinkio-labs-edge-relay-cdn'),
        __('This panel shows the speed settings you saved. To see a particular change, visit a page that actually uses the file or feature you selected.', 'thinkio-labs-edge-relay-cdn'),
        __('If you changed the gallery script, test a gallery page. A homepage without that script will look the same.', 'thinkio-labs-edge-relay-cdn'),
        __('Clear the saved copy of the affected page and test signed out before making a second change.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
