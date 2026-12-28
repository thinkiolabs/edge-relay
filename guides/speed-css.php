<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'stylesheets' => [
        __('Stylesheets', 'thinkio-labs-edge-relay-cdn'),
        __('A stylesheet is a file that tells the browser how your site looks, including its spacing, colors and layout. Reducing or combining these files can change how quickly the page looks ready.', 'thinkio-labs-edge-relay-cdn'),
        __('Pick a page with a navigation menu and a two-column layout. Compare it on a phone and a computer before and after a change.', 'thinkio-labs-edge-relay-cdn'),
        __('If a column moves or a font changes, undo the last change or exclude that stylesheet while you test the others.', 'thinkio-labs-edge-relay-cdn'),
        [__('Check your site design after saving', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-css_min' => [
        __('CSS minification', 'thinkio-labs-edge-relay-cdn'),
        __('Minification removes text the browser can do without when reading a stylesheet. Basic and Enhanced offer different amounts of cleanup.', 'thinkio-labs-edge-relay-cdn'),
        __('Select a theme stylesheet in individual mode and try Basic. Compare a page with buttons, headings and a form before trying Enhanced.', 'thinkio-labs-edge-relay-cdn'),
        __('The design should look the same. If the layout changes, return to the earlier level and reload a fresh copy of the page.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off. Choices: Off / Basic / Enhanced.', 'thinkio-labs-edge-relay-cdn'), 'er-css_min', false, '',
    ],
    'field-css_bundle' => [
        __('Combine adjacent stylesheets', 'thinkio-labs-edge-relay-cdn'),
        __('Combining lets the browser fetch neighboring stylesheets together. Only compatible files used under the same display conditions can share a download.', 'thinkio-labs-edge-relay-cdn'),
        __('A theme loads base.css immediately followed by layout.css for all screen sizes. They may combine. A separate print stylesheet needs its own conditions.', 'thinkio-labs-edge-relay-cdn'),
        __('Compare mobile, desktop and print views if you use them. If a rule starts winning over the wrong style, switch combining off.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-css_bundle', false, '',
    ],
    'field-inline_css' => [
        __('Minify embedded CSS', 'thinkio-labs-edge-relay-cdn'),
        __('Embedded CSS is styling written directly inside the page between <style> and </style>. This setting shortens compatible blocks, such as colors a theme generates for a particular page.', 'thinkio-labs-edge-relay-cdn'),
        __('Test a page with a custom font or a background image. Check that both still load after you save. Blocks that import another stylesheet are skipped.', 'thinkio-labs-edge-relay-cdn'),
        __('The heading should keep its color. If an embedded style stops applying, switch this off and clear that page copy.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-inline_css', false, '',
    ],
    'field-css_all' => [
        __('Optimize all stylesheets', 'thinkio-labs-edge-relay-cdn'),
        __('This decides whether your chosen file optimizations can apply to all compatible local stylesheets or just the ones you pick.', 'thinkio-labs-edge-relay-cdn'),
        __('To try a change on a single gallery, choose Optimize individual stylesheets only and select its stylesheet in Find files.', 'thinkio-labs-edge-relay-cdn'),
        __('In all-files mode the saved selection is set aside. Exclusions apply whichever mode you use.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Optimize all stylesheets.', 'thinkio-labs-edge-relay-cdn'), 'er-css_all', false, '',
    ],
    'field-css_allow' => [
        __('Selected stylesheets', 'thinkio-labs-edge-relay-cdn'),
        __('Select individual stylesheet paths when you want a small test. A path starts after the site name and usually ends in .css.', 'thinkio-labs-edge-relay-cdn'),
        __('Scan a gallery page in Find files and select its stylesheet, or put its actual path on one line. A sample is /wp-content/themes/sample/gallery.css.', 'thinkio-labs-edge-relay-cdn'),
        __('Enable the minification or combining option you want and compare the gallery. The list by itself does not turn on an optimization.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-css_allow', false, '',
    ],
    'field-css_skip' => [
        __('Stylesheet exclusions', 'thinkio-labs-edge-relay-cdn'),
        __('An exclusion keeps a matching stylesheet out of the file changes. Use one when a particular part of the site looks wrong after optimization.', 'thinkio-labs-edge-relay-cdn'),
        __('If the booking form loses its spacing, add the booking stylesheet\'s path on its own line and save.', 'thinkio-labs-edge-relay-cdn'),
        __('Reload the form on a phone. If its original spacing returns, you can keep that exclusion while optimizing other styles.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-css_skip', false, '',
    ],
    'google-fonts' => [
        __('Google Fonts', 'thinkio-labs-edge-relay-cdn'),
        __('When your theme uses Google Fonts, the browser first fetches a stylesheet that tells it which font files to load. These settings change how it fetches that stylesheet.', 'thinkio-labs-edge-relay-cdn'),
        __('If the headings use two Google font families, try combining their requests first. Test loading them asynchronously as a separate change.', 'thinkio-labs-edge-relay-cdn'),
        __('Watch the headings on a fresh visit. A font that arrives later can change line breaks even when the final design looks right.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-font_merge' => [
        __('Combine Google Fonts requests', 'thinkio-labs-edge-relay-cdn'),
        __('Some themes request several font families from Google in neighboring links. Edge Relay can put compatible Google Fonts CSS2 requests together.', 'thinkio-labs-edge-relay-cdn'),
        __('If the page requests a heading font and a body font in adjacent links with the same display policy, try combining them.', 'thinkio-labs-edge-relay-cdn'),
        __('Check bold and regular text in both fonts. Incompatible links or links separated by other elements can stay separate.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-font_merge', false, '',
    ],
    'field-fonts' => [
        __('Load Google Fonts asynchronously', 'thinkio-labs-edge-relay-cdn'),
        __('Asynchronous font loading lets the browser show text while the Google Fonts stylesheet is arriving. Visitors may briefly see their device\'s fallback font.', 'thinkio-labs-edge-relay-cdn'),
        __('Try this on a long article if the first words appear late. Watch the title and first paragraph on a fresh visit.', 'thinkio-labs-edge-relay-cdn'),
        __('If lines jump enough to move a link as someone taps, turn this off or revisit the font choice.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-fonts', false, '',
    ],
    'speed-summary' => [
        __('Speed summary', 'thinkio-labs-edge-relay-cdn'),
        __('This panel shows the speed settings you saved. To see a particular change, visit a page that actually uses the file or feature you selected.', 'thinkio-labs-edge-relay-cdn'),
        __('If you changed the gallery script, test a gallery page. A homepage without that script will look the same.', 'thinkio-labs-edge-relay-cdn'),
        __('Clear the saved copy of the affected page and test signed out before making a second change.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
