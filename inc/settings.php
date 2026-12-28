<?php

namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

function registered_sections()
{
    $sections = [
        'cache' => [__('Page Cache', 'thinkio-labs-edge-relay-cdn'), ['delivery' => __('Page Cache settings', 'thinkio-labs-edge-relay-cdn'), 'cache-test' => __('Test Page Cache', 'thinkio-labs-edge-relay-cdn'), 'rules' => __('Exclusions', 'thinkio-labs-edge-relay-cdn'), 'preload' => __('Preload', 'thinkio-labs-edge-relay-cdn'), 'expiry' => __('Expiration', 'thinkio-labs-edge-relay-cdn'), 'events' => __('Content changes', 'thinkio-labs-edge-relay-cdn')]],
        'speed' => [__('Performance', 'thinkio-labs-edge-relay-cdn'), ['html' => __('HTML Output', 'thinkio-labs-edge-relay-cdn'), 'css' => __('CSS & fonts', 'thinkio-labs-edge-relay-cdn'), 'js' => __('JavaScript', 'thinkio-labs-edge-relay-cdn'), 'network' => __('Browser delivery', 'thinkio-labs-edge-relay-cdn')]],
        'media' => [__('Images & Media', 'thinkio-labs-edge-relay-cdn'), ['loading' => __('Lazy loading', 'thinkio-labs-edge-relay-cdn'), 'images' => __('Image optimization', 'thinkio-labs-edge-relay-cdn')]],
        'database' => [__('Database', 'thinkio-labs-edge-relay-cdn'), ['cleanup' => __('Cleanup', 'thinkio-labs-edge-relay-cdn'), 'schedule' => __('Schedule', 'thinkio-labs-edge-relay-cdn')]],
        'security' => [__('Security', 'thinkio-labs-edge-relay-cdn'), ['protection' => __('Protection', 'thinkio-labs-edge-relay-cdn'), 'hide-admin-login' => __('Hide Admin Login', 'thinkio-labs-edge-relay-cdn'), 'access' => __('IP rules', 'thinkio-labs-edge-relay-cdn'), 'traffic' => __('Traffic', 'thinkio-labs-edge-relay-cdn'), 'activity' => __('Activity', 'thinkio-labs-edge-relay-cdn')]],
        'tools' => [__('Tools', 'thinkio-labs-edge-relay-cdn'), ['overview' => __('Overview', 'thinkio-labs-edge-relay-cdn'), 'history' => __('Page Cache history', 'thinkio-labs-edge-relay-cdn'), 'server' => __('Server & proxy', 'thinkio-labs-edge-relay-cdn')]],
    ];
    $sections['speed'][1]['files'] = __('Find files','thinkio-labs-edge-relay-cdn');
    $sections['tools'][1]['headers'] = __('Delivery check','thinkio-labs-edge-relay-cdn');
    return apply_filters('edge_relay_settings_sections', $sections);
}

function sections()
{
    $sections = registered_sections();
    foreach (pro_catalog() as $key => $feature) {
        $section = $feature['section'];
        if (!in_array($key, ['retention-days','temporary-login','statistics'], true) && isset($sections[$section]) && !isset($sections[$section][1][$key])) {
            $sections[$section][1][$key] = $feature['name'];
        }
    }
    // Keep the same navigation order when the add-on registers its screens in a different order.
    if (isset($sections['security'][1])) {
        $tabs = $sections['security'][1];
        $ordered = [];
        foreach (['protection','hide-admin-login','access','traffic','activity','security-reports','security-alerts','advanced','advisories'] as $key) {
            if (isset($tabs[$key])) { $ordered[$key] = $tabs[$key]; }
        }
        $sections['security'][1] = $ordered + $tabs;
    }
    return $sections;
}

// Each entry defines a type, initial value, label and explanation. Select choices are explicit.
function fields($localized = true)
{
    return [
        'delivery' => [
            'page' => ['bool',false,($localized ? __('Enable public page caching', 'thinkio-labs-edge-relay-cdn') : 'Enable public page caching'),($localized ? __('Store eligible public pages after WordPress resolves the request.', 'thinkio-labs-edge-relay-cdn') : 'Store eligible public pages after WordPress resolves the request.')],
            'ttl' => ['int',3600,($localized ? __('Page Cache lifetime in seconds', 'thinkio-labs-edge-relay-cdn') : 'Page Cache lifetime in seconds'),($localized ? __('From 60 to 604800 seconds.', 'thinkio-labs-edge-relay-cdn') : 'From 60 to 604800 seconds.'),60,604800],
            'mobile' => ['select','shared',($localized ? __('Mobile visitors', 'thinkio-labs-edge-relay-cdn') : 'Mobile visitors'),($localized ? __('Use shared markup for responsive sites or a separate cache for server-rendered mobile content.', 'thinkio-labs-edge-relay-cdn') : 'Use shared markup for responsive sites or a separate cache for server-rendered mobile content.'),['shared' => ($localized ? __('Share one cache', 'thinkio-labs-edge-relay-cdn') : 'Share one cache'),'separate' => ($localized ? __('Separate mobile cache', 'thinkio-labs-edge-relay-cdn') : 'Separate mobile cache'),'bypass' => ($localized ? __('Bypass mobile visitors', 'thinkio-labs-edge-relay-cdn') : 'Bypass mobile visitors')]],
            'mobile_theme' => ['theme','',($localized ? __('Mobile theme', 'thinkio-labs-edge-relay-cdn') : 'Mobile theme'),($localized ? __('Optional installed theme stylesheet for mobile requests when Separate mobile cache is selected.', 'thinkio-labs-edge-relay-cdn') : 'Optional installed theme stylesheet for mobile requests when Separate mobile cache is selected.')],
            'xml' => ['bool',false,($localized ? __('Cache public feeds and XML', 'thinkio-labs-edge-relay-cdn') : 'Cache public feeds and XML'),($localized ? __('Only eligible public XML responses can be stored.', 'thinkio-labs-edge-relay-cdn') : 'Only eligible public XML responses can be stored.')],
            'rest_public' => ['bool',false,($localized ? __('Cache public REST post and page responses', 'thinkio-labs-edge-relay-cdn') : 'Cache public REST post and page responses'),($localized ? __('Opt in for public single-item WordPress posts and pages served to guests without cookies, parameters or credentials.', 'thinkio-labs-edge-relay-cdn') : 'Opt in for public single-item WordPress posts and pages served to guests without cookies, parameters or credentials.')],
            'mark' => ['bool',false,($localized ? __('Add Page Cache timestamp', 'thinkio-labs-edge-relay-cdn') : 'Add Page Cache timestamp'),($localized ? __('Append a creation timestamp to stored HTML.', 'thinkio-labs-edge-relay-cdn') : 'Append a creation timestamp to stored HTML.')],
        ],
        'rules' => [
            'only' => ['lines','',($localized ? __('Only cache these paths', 'thinkio-labs-edge-relay-cdn') : 'Only cache these paths'),($localized ? __('Optional. One path per line, such as /articles/* or /. Blank allows eligible public pages.', 'thinkio-labs-edge-relay-cdn') : 'Optional. One path per line, such as /articles/* or /. Blank allows eligible public pages.')],
            'omit' => ['lines','',($localized ? __('Excluded page paths', 'thinkio-labs-edge-relay-cdn') : 'Excluded page paths'),($localized ? __('One path per line. Use * as a wildcard, for example /booking/* or /members. Also matches the path followed by a query string.', 'thinkio-labs-edge-relay-cdn') : 'One path per line. Use * as a wildcard, for example /booking/* or /members. Also matches the path followed by a query string.')],
            'path_patterns' => ['lines','',($localized ? __('Advanced page exclusions', 'thinkio-labs-edge-relay-cdn') : 'Advanced page exclusions'),($localized ? __('One rule per line. Examples: prefix /shop/, contains /checkout, exact /account/, or regex ^/private/[0-9]+/.', 'thinkio-labs-edge-relay-cdn') : 'One rule per line. Examples: prefix /shop/, contains /checkout, exact /account/, or regex ^/private/[0-9]+/.')],
            'campaigns' => ['lines','',($localized ? __('Cache campaign URLs separately', 'thinkio-labs-edge-relay-cdn') : 'Cache campaign URLs separately'),($localized ? __('One preset per line: analytics, ads, facebook, yandex. Each distinct campaign query gets its own copy.', 'thinkio-labs-edge-relay-cdn') : 'One preset per line: analytics, ads, facebook, yandex. Each distinct campaign query gets its own copy.')],
            'types' => ['lines','',($localized ? __('Excluded content types', 'thinkio-labs-edge-relay-cdn') : 'Excluded content types'),($localized ? __('One per line: home, archive, category, tag, attachment, post, page, or a registered post-type slug.', 'thinkio-labs-edge-relay-cdn') : 'One per line: home, archive, category, tag, attachment, post, page, or a registered post-type slug.')],
            'agents' => ['lines','',($localized ? __('Excluded user-agent fragments', 'thinkio-labs-edge-relay-cdn') : 'Excluded user-agent fragments'),($localized ? __('One literal per line, for example PreviewBot.', 'thinkio-labs-edge-relay-cdn') : 'One literal per line, for example PreviewBot.')],
            'cookies' => ['lines','',($localized ? __('Excluded cookie names', 'thinkio-labs-edge-relay-cdn') : 'Excluded cookie names'),($localized ? __('One cookie-name pattern per line. Signed-in visitors and unrecognized session cookies always bypass caching.', 'thinkio-labs-edge-relay-cdn') : 'One cookie-name pattern per line. Signed-in visitors and unrecognized session cookies always bypass caching.')],
            'vary_query' => ['lines','',($localized ? __('Public query parameters to cache separately', 'thinkio-labs-edge-relay-cdn') : 'Public query parameters to cache separately'),($localized ? __('One public parameter name per line. Never add account, session or token parameters. Tracking parameters bypass by default.', 'thinkio-labs-edge-relay-cdn') : 'One public parameter name per line. Never add account, session or token parameters. Tracking parameters bypass by default.')],
        ],
        'preload' => [
            'warm' => ['bool',false,($localized ? __('Enable background preload', 'thinkio-labs-edge-relay-cdn') : 'Enable background preload'),($localized ? __('Warm same-site public URLs in batches while page caching is enabled.', 'thinkio-labs-edge-relay-cdn') : 'Warm same-site public URLs in batches while page caching is enabled.')],
            'warm_attachments' => ['bool',false,($localized ? __('Preload attachment pages', 'thinkio-labs-edge-relay-cdn') : 'Preload attachment pages'),($localized ? __('Include public pages that show one upload and its caption. For example, a photo gallery may link to a separate page about each photo. If opening a photo goes straight to the image file or another page, leave this off.', 'thinkio-labs-edge-relay-cdn') : 'Include public pages that show one upload and its caption. For example, a photo gallery may link to a separate page about each photo. If opening a photo goes straight to the image file or another page, leave this off.')],
            'rate' => ['int',3,($localized ? __('Pages per minute', 'thinkio-labs-edge-relay-cdn') : 'Pages per minute'),($localized ? __('A lower number reduces server load.', 'thinkio-labs-edge-relay-cdn') : 'A lower number reduces server load.'),1,20],
            'sources' => ['lines',"home\npost\npage",($localized ? __('Content sources', 'thinkio-labs-edge-relay-cdn') : 'Content sources'),($localized ? __('One per line: home, a public post type, or taxonomy:category. Use sitemap URLs below for paginated archives.', 'thinkio-labs-edge-relay-cdn') : 'One per line: home, a public post type, or taxonomy:category. Use sitemap URLs below for paginated archives.')],
            'maps' => ['lines','',($localized ? __('Sitemap URLs', 'thinkio-labs-edge-relay-cdn') : 'Sitemap URLs'),($localized ? __('One same-site sitemap URL per line. Sitemap indexes and URL sets are supported.', 'thinkio-labs-edge-relay-cdn') : 'One same-site sitemap URL per line. Sitemap indexes and URL sets are supported.')],
            'repeat' => ['bool',false,($localized ? __('Repeat completed preloads', 'thinkio-labs-edge-relay-cdn') : 'Repeat completed preloads'),($localized ? __('Start a new pass after the page cache lifetime.', 'thinkio-labs-edge-relay-cdn') : 'Start a new pass after the page cache lifetime.')],
            'one' => ['bool',false,($localized ? __('Preload on content updates', 'thinkio-labs-edge-relay-cdn') : 'Preload on content updates'),($localized ? __('Queue a published item after it changes. The editor also provides a Warm page action.', 'thinkio-labs-edge-relay-cdn') : 'Queue a published item after it changes. The editor also provides a Warm page action.')],
        ],
        'expiry' => [
            'expires' => ['lines','',($localized ? __('Scheduled clearing rules', 'thinkio-labs-edge-relay-cdn') : 'Scheduled clearing rules'),($localized ? __('One rule per line: interval in minutes, a space, and a path. Examples: 15 / and 60 /news/*. To anchor an interval in site time, enter 1440 /news/* @03:00. Minimum one minute.', 'thinkio-labs-edge-relay-cdn') : 'One rule per line: interval in minutes, a space, and a path. Examples: 15 / and 60 /news/*. To anchor an interval in site time, enter 1440 /news/* @03:00. Minimum one minute.')],
        ],
        'events' => [
            'publish' => ['select','related',($localized ? __('When publishing', 'thinkio-labs-edge-relay-cdn') : 'When publishing'),($localized ? __('Clear related pages or clear the entire Page Cache.', 'thinkio-labs-edge-relay-cdn') : 'Clear related pages or clear the entire Page Cache.'),['related' => ($localized ? __('Clear related pages', 'thinkio-labs-edge-relay-cdn') : 'Clear related pages'),'all' => ($localized ? __('Clear entire Page Cache', 'thinkio-labs-edge-relay-cdn') : 'Clear entire Page Cache'),'none' => ($localized ? __('Keep existing pages', 'thinkio-labs-edge-relay-cdn') : 'Keep existing pages')]],
            'update' => ['select','related',($localized ? __('When updating', 'thinkio-labs-edge-relay-cdn') : 'When updating'),($localized ? __('Includes post status transitions.', 'thinkio-labs-edge-relay-cdn') : 'Includes post status transitions.'),['related' => ($localized ? __('Clear related pages', 'thinkio-labs-edge-relay-cdn') : 'Clear related pages'),'all' => ($localized ? __('Clear entire Page Cache', 'thinkio-labs-edge-relay-cdn') : 'Clear entire Page Cache'),'none' => ($localized ? __('Keep existing pages', 'thinkio-labs-edge-relay-cdn') : 'Keep existing pages')]],
            'extra' => ['lines','',($localized ? __('Additional paths to expire', 'thinkio-labs-edge-relay-cdn') : 'Additional paths to expire'),($localized ? __('One site path or wildcard per line, for example /latest/* .', 'thinkio-labs-edge-relay-cdn') : 'One site path or wildcard per line, for example /latest/* .')],
            'comments' => ['bool',true,($localized ? __('Refresh after comment changes', 'thinkio-labs-edge-relay-cdn') : 'Refresh after comment changes'),($localized ? __('Expire the affected post and related archives.', 'thinkio-labs-edge-relay-cdn') : 'Expire the affected post and related archives.')],
            'commerce' => ['bool',true,($localized ? __('Refresh after product changes', 'thinkio-labs-edge-relay-cdn') : 'Refresh after product changes'),($localized ? __('Expire public product pages, including product stock updates.', 'thinkio-labs-edge-relay-cdn') : 'Expire public product pages, including product stock updates.')],
            'toolbar_roles' => ['lines','',($localized ? __('Roles allowed to clear the Page Cache', 'thinkio-labs-edge-relay-cdn') : 'Roles allowed to clear the Page Cache'),($localized ? __('One WordPress role slug per line, e.g. editor. Administrators always have access. Extra roles receive only the toolbar clear action.', 'thinkio-labs-edge-relay-cdn') : 'One WordPress role slug per line, e.g. editor. Administrators always have access. Extra roles receive only the toolbar clear action.')],
            'changes' => ['bool',false,($localized ? __('Clear after plugin or theme changes', 'thinkio-labs-edge-relay-cdn') : 'Clear after plugin or theme changes'),($localized ? __('Rotate the Page Cache after supported upgrade, activation and theme-switch events.', 'thinkio-labs-edge-relay-cdn') : 'Rotate the Page Cache after supported upgrade, activation and theme-switch events.')],
        ],
        'html' => [
            'minify_html' => ['select','off',($localized ? __('Minify HTML', 'thinkio-labs-edge-relay-cdn') : 'Minify HTML'),($localized ? __('Basic removes indentation in the page head and tables. Enhanced also tightens spacing inside tags. Maximum trims extra indentation, optional quotes and ordinary comments. It keeps line breaks where spacing matters. Use Test this page to compare sizes in bytes.', 'thinkio-labs-edge-relay-cdn') : 'Basic removes indentation in the page head and tables. Enhanced also tightens spacing inside tags. Maximum trims extra indentation, optional quotes and ordinary comments. It keeps line breaks where spacing matters. Use Test this page to compare sizes in bytes.'),['off'=>($localized ? __('Off', 'thinkio-labs-edge-relay-cdn') : 'Off'),'basic'=>($localized ? __('Basic', 'thinkio-labs-edge-relay-cdn') : 'Basic'),'enhanced'=>($localized ? __('Enhanced', 'thinkio-labs-edge-relay-cdn') : 'Enhanced'),'maximum'=>($localized ? __('Maximum', 'thinkio-labs-edge-relay-cdn') : 'Maximum')]],
            'compact' => ['select','off',($localized ? __('HTML compaction', 'thinkio-labs-edge-relay-cdn') : 'HTML compaction'),($localized ? __('Off leaves the page markup as generated. Basic removes spare spaces at the end of opening tags. Enhanced also removes ordinary notes hidden in the page source. Start with Basic if you want to try it.', 'thinkio-labs-edge-relay-cdn') : 'Off leaves the page markup as generated. Basic removes spare spaces at the end of opening tags. Enhanced also removes ordinary notes hidden in the page source. Start with Basic if you want to try it.'),['off' => ($localized ? __('Off', 'thinkio-labs-edge-relay-cdn') : 'Off'),'basic' => ($localized ? __('Basic', 'thinkio-labs-edge-relay-cdn') : 'Basic'),'plus' => ($localized ? __('Enhanced', 'thinkio-labs-edge-relay-cdn') : 'Enhanced')]],
            'widgets' => ['bool',false,($localized ? __('Cache selected public widgets', 'thinkio-labs-edge-relay-cdn') : 'Cache selected public widgets'),($localized ? __('Only explicitly listed widget instances on cache-eligible pages are stored.', 'thinkio-labs-edge-relay-cdn') : 'Only explicitly listed widget instances on cache-eligible pages are stored.')],
            'widget_ids' => ['lines','',($localized ? __('Choose widgets to cache', 'thinkio-labs-edge-relay-cdn') : 'Choose widgets to cache'),($localized ? __('Turn on widget caching above, then tick a widget by name. Choose one that shows everyone the same thing, such as a list of categories in your footer. Leave a shopping cart or account menu unchecked.', 'thinkio-labs-edge-relay-cdn') : 'Turn on widget caching above, then tick a widget by name. Choose one that shows everyone the same thing, such as a list of categories in your footer. Leave a shopping cart or account menu unchecked.')],
            'emoji' => ['bool',false,($localized ? __('Disable WordPress emoji assets', 'thinkio-labs-edge-relay-cdn') : 'Disable WordPress emoji assets'),($localized ? __('WordPress includes a small helper for displaying emoji. Turn this on to skip that helper on public pages if your visitors use devices with built-in emoji support.', 'thinkio-labs-edge-relay-cdn') : 'WordPress includes a small helper for displaying emoji. Turn this on to skip that helper on public pages if your visitors use devices with built-in emoji support.')],
        ],
        'css' => [
            'css_min' => ['select','off',($localized ? __('CSS minification', 'thinkio-labs-edge-relay-cdn') : 'CSS minification'),($localized ? __('Process eligible local stylesheets in your chosen scope. Enhanced also trims safe spacing around rule punctuation.', 'thinkio-labs-edge-relay-cdn') : 'Process eligible local stylesheets in your chosen scope. Enhanced also trims safe spacing around rule punctuation.'),['off' => ($localized ? __('Off', 'thinkio-labs-edge-relay-cdn') : 'Off'),'basic' => ($localized ? __('Basic', 'thinkio-labs-edge-relay-cdn') : 'Basic'),'plus' => ($localized ? __('Enhanced', 'thinkio-labs-edge-relay-cdn') : 'Enhanced')]],
            'css_bundle' => ['bool',false,($localized ? __('Combine adjacent stylesheets', 'thinkio-labs-edge-relay-cdn') : 'Combine adjacent stylesheets'),($localized ? __('Combine only eligible adjacent local styles with identical media attributes.', 'thinkio-labs-edge-relay-cdn') : 'Combine only eligible adjacent local styles with identical media attributes.')],
            'inline_css' => ['bool',false,($localized ? __('Minify embedded CSS', 'thinkio-labs-edge-relay-cdn') : 'Minify embedded CSS'),($localized ? __('Shorten CSS inside style tags while preserving font and image URLs. Blocks with imports or special attributes are skipped.', 'thinkio-labs-edge-relay-cdn') : 'Shorten CSS inside style tags while preserving font and image URLs. Blocks with imports or special attributes are skipped.')],
            'font_merge' => ['bool',false,($localized ? __('Combine Google Fonts requests', 'thinkio-labs-edge-relay-cdn') : 'Combine Google Fonts requests'),($localized ? __('Merge adjacent compatible CSS2 links that have matching display policies.', 'thinkio-labs-edge-relay-cdn') : 'Merge adjacent compatible CSS2 links that have matching display policies.')],
            'css_all' => ['bool',true,($localized ? __('Optimize all stylesheets', 'thinkio-labs-edge-relay-cdn') : 'Optimize all stylesheets'),($localized ? __('Apply enabled minification and combination to all eligible local stylesheets. Choose the individual option to use your own file list. Exclusions always apply.', 'thinkio-labs-edge-relay-cdn') : 'Apply enabled minification and combination to all eligible local stylesheets. Choose the individual option to use your own file list. Exclusions always apply.')],
            'css_allow' => ['lines','',($localized ? __('Selected stylesheets', 'thinkio-labs-edge-relay-cdn') : 'Selected stylesheets'),($localized ? __('One site-local URL path pattern per line, e.g. /wp-content/themes/my-theme/*.css.', 'thinkio-labs-edge-relay-cdn') : 'One site-local URL path pattern per line, e.g. /wp-content/themes/my-theme/*.css.')],
            'css_skip' => ['lines','',($localized ? __('Stylesheet exclusions', 'thinkio-labs-edge-relay-cdn') : 'Stylesheet exclusions'),($localized ? __('One path pattern per line. Exclusions take priority.', 'thinkio-labs-edge-relay-cdn') : 'One path pattern per line. Exclusions take priority.')],
            'fonts' => ['bool',false,($localized ? __('Load Google Fonts asynchronously', 'thinkio-labs-edge-relay-cdn') : 'Load Google Fonts asynchronously'),($localized ? __('Opt in to asynchronous delivery for existing Google Fonts stylesheets.', 'thinkio-labs-edge-relay-cdn') : 'Opt in to asynchronous delivery for existing Google Fonts stylesheets.')],
        ],
        'js' => [
            'js_min' => ['bool',false,($localized ? __('Minify JavaScript files', 'thinkio-labs-edge-relay-cdn') : 'Minify JavaScript files'),($localized ? __('Remove comments from compatible classic scripts while preserving line breaks.', 'thinkio-labs-edge-relay-cdn') : 'Remove comments from compatible classic scripts while preserving line breaks.')],
            'js_tighter' => ['bool',false,($localized ? __('Enhanced JavaScript minification', 'thinkio-labs-edge-relay-cdn') : 'Enhanced JavaScript minification'),($localized ? __('First turn on Minify JavaScript files. Choose all scripts or individual scripts only. Enhanced also removes extra spaces from compatible scripts. Save and check the affected features on a signed-out page.', 'thinkio-labs-edge-relay-cdn') : 'First turn on Minify JavaScript files. Choose all scripts or individual scripts only. Enhanced also removes extra spaces from compatible scripts. Save and check the affected features on a signed-out page.')],
            'inline_js' => ['bool',false,($localized ? __('Minify embedded JavaScript', 'thinkio-labs-edge-relay-cdn') : 'Minify embedded JavaScript'),($localized ? __('Shorten compatible scripts inside the page by trimming spacing and comments, including matching WordPress sourceURL labels. Test menus, forms and slideshows after saving.', 'thinkio-labs-edge-relay-cdn') : 'Shorten compatible scripts inside the page by trimming spacing and comments, including matching WordPress sourceURL labels. Test menus, forms and slideshows after saving.')],
            'delay_mouse' => ['bool',false,($localized ? __('Start delayed scripts on mouse movement', 'thinkio-labs-edge-relay-cdn') : 'Start delayed scripts on mouse movement'),($localized ? __('Moving the mouse can start all scripts you chose to delay. Turn this on if a desktop reader should see a delayed chat button before clicking or scrolling. On a phone, try a tap or scroll.', 'thinkio-labs-edge-relay-cdn') : 'Moving the mouse can start all scripts you chose to delay. Turn this on if a desktop reader should see a delayed chat button before clicking or scrolling. On a phone, try a tap or scroll.')],
            'inline_delay' => ['lines','',($localized ? __('Delay inline scripts by ID', 'thinkio-labs-edge-relay-cdn') : 'Delay inline scripts by ID'),($localized ? __('Some code is written directly in the page. To make one of those blocks wait for a tap, scroll or key press, enter its script ID, one per line. For <script id="site-gallery-init"> enter site-gallery-init. Try the gallery on its first tap.', 'thinkio-labs-edge-relay-cdn') : 'Some code is written directly in the page. To make one of those blocks wait for a tap, scroll or key press, enter its script ID, one per line. For <script id="site-gallery-init"> enter site-gallery-init. Try the gallery on its first tap.')],
            'js_head' => ['bool',false,($localized ? __('Combine eligible head scripts', 'thinkio-labs-edge-relay-cdn') : 'Combine eligible head scripts'),($localized ? __('Combine adjacent classic scripts with matching execution attributes.', 'thinkio-labs-edge-relay-cdn') : 'Combine adjacent classic scripts with matching execution attributes.')],
            'js_foot' => ['bool',false,($localized ? __('Combine eligible body scripts', 'thinkio-labs-edge-relay-cdn') : 'Combine eligible body scripts'),($localized ? __('Apply the same combination rules to eligible scripts after the head.', 'thinkio-labs-edge-relay-cdn') : 'Apply the same combination rules to eligible scripts after the head.')],
            'js_all' => ['bool',true,($localized ? __('Optimize all scripts', 'thinkio-labs-edge-relay-cdn') : 'Optimize all scripts'),($localized ? __('Apply enabled minification and combination to all eligible local classic scripts. Choose the individual option to use your own file list. Exclusions always apply.', 'thinkio-labs-edge-relay-cdn') : 'Apply enabled minification and combination to all eligible local classic scripts. Choose the individual option to use your own file list. Exclusions always apply.')],
            'js_allow' => ['lines','',($localized ? __('Selected scripts', 'thinkio-labs-edge-relay-cdn') : 'Selected scripts'),($localized ? __('One local script path pattern per line. Only list scripts verified safe to transform.', 'thinkio-labs-edge-relay-cdn') : 'One local script path pattern per line. Only list scripts verified safe to transform.')],
            'js_skip' => ['lines','',($localized ? __('Script exclusions', 'thinkio-labs-edge-relay-cdn') : 'Script exclusions'),($localized ? __('One path pattern per line. Matches take priority over all script optimizations.', 'thinkio-labs-edge-relay-cdn') : 'One path pattern per line. Matches take priority over all script optimizations.')],
            'defer' => ['lines','',($localized ? __('Defer matching external scripts', 'thinkio-labs-edge-relay-cdn') : 'Defer matching external scripts'),($localized ? __('Defer lets a separate script file download while the browser reads the page, then run automatically afterward. Enter one file path per line. Try a gallery that can wait for the page to be ready.', 'thinkio-labs-edge-relay-cdn') : 'Defer lets a separate script file download while the browser reads the page, then run automatically afterward. Enter one file path per line. Try a gallery that can wait for the page to be ready.')],
            'delay' => ['lines','',($localized ? __('Delay matching scripts until interaction', 'thinkio-labs-edge-relay-cdn') : 'Delay matching scripts until interaction'),($localized ? __('Wait to load the listed script files until the visitor taps, clicks, scrolls or presses a key. Enter one path per line. Try optional chat first. Keep a menu or booking form ready for the first tap.', 'thinkio-labs-edge-relay-cdn') : 'Wait to load the listed script files until the visitor taps, clicks, scrolls or presses a key. Enter one path per line. Try optional chat first. Keep a menu or booking form ready for the first tap.')],
        ],
        'network' => [
            'gzip' => ['bool',false,($localized ? __('Gzip for cached HTML', 'thinkio-labs-edge-relay-cdn') : 'Gzip for cached HTML'),($localized ? __('Compress pages served from the Edge Relay page cache for browsers that accept gzip. This skips cache misses and pages with forms. For CSS and JavaScript, open Original website files in Advanced view.', 'thinkio-labs-edge-relay-cdn') : 'Compress pages served from the Edge Relay page cache for browsers that accept gzip. This skips cache misses and pages with forms. For CSS and JavaScript, open Original website files in Advanced view.')],
            'original_gzip' => ['bool',false,($localized ? __('Gzip for original text files', 'thinkio-labs-edge-relay-cdn') : 'Gzip for original text files'),($localized ? __('Prepare server rules to compress CSS, JavaScript, SVG and JSON. After saving, apply the rules to the folder on Apache or ask your host to enable compression on Nginx.', 'thinkio-labs-edge-relay-cdn') : 'Prepare server rules to compress CSS, JavaScript, SVG and JSON. After saving, apply the rules to the folder on Apache or ask your host to enable compression on Nginx.')],
            'original_ttl' => ['int',0,($localized ? __('Browser lifetime for ordinary files (seconds)', 'thinkio-labs-edge-relay-cdn') : 'Browser lifetime for ordinary files (seconds)'),($localized ? __('How long a browser may reuse a file that keeps its name after an edit. For example, enter 3600 for one hour for style.css or style.css?ver=2. At 0, Edge Relay adds no ordinary-file lifetime rule.', 'thinkio-labs-edge-relay-cdn') : 'How long a browser may reuse a file that keeps its name after an edit. For example, enter 3600 for one hour for style.css or style.css?ver=2. At 0, Edge Relay adds no ordinary-file lifetime rule.'),0,31536000],
            'fingerprint_ttl' => ['int',0,($localized ? __('Browser lifetime for files renamed on every edit (seconds)', 'thinkio-labs-edge-relay-cdn') : 'Browser lifetime for files renamed on every edit (seconds)'),($localized ? __('For files such as app.4d0a6189784a.js whose name changes whenever the content changes. If you are unsure, leave this at 0 to use the ordinary-file policy.', 'thinkio-labs-edge-relay-cdn') : 'For files such as app.4d0a6189784a.js whose name changes whenever the content changes. If you are unsure, leave this at 0 to use the ordinary-file policy.'),0,31536000],
            'browser' => ['int',0,($localized ? __('Browser lifetime for generated assets', 'thinkio-labs-edge-relay-cdn') : 'Browser lifetime for generated assets'),($localized ? __('Applies to public CSS and JavaScript files created by Edge Relay. For example, 86400 lets browsers reuse a generated file for one day. At 0, browsers must check whether it is still current.', 'thinkio-labs-edge-relay-cdn') : 'Applies to public CSS and JavaScript files created by Edge Relay. For example, 86400 lets browsers reuse a generated file for one day. At 0, browsers must check whether it is still current.'),0,31536000],
        ],
        'loading' => [
            'lazy' => ['bool',false,($localized ? __('Lazy-load images and iframes', 'thinkio-labs-edge-relay-cdn') : 'Lazy-load images and iframes'),($localized ? __('Use native lazy loading. Skip high-priority assets, existing loading instructions and listed exclusions.', 'thinkio-labs-edge-relay-cdn') : 'Use native lazy loading. Skip high-priority assets, existing loading instructions and listed exclusions.')],
            'videos' => ['bool',false,($localized ? __('Defer video preload', 'thinkio-labs-edge-relay-cdn') : 'Defer video preload'),($localized ? __('Set preload to none on eligible non-autoplay videos.', 'thinkio-labs-edge-relay-cdn') : 'Set preload to none on eligible non-autoplay videos.')],
            'backgrounds' => ['bool',false,($localized ? __('Lazy-load inline background images', 'thinkio-labs-edge-relay-cdn') : 'Lazy-load inline background images'),($localized ? __('Delay simple inline background images on div, span and link elements until they approach the screen. Backgrounds set in a stylesheet or on a section element keep their usual behavior.', 'thinkio-labs-edge-relay-cdn') : 'Delay simple inline background images on div, span and link elements until they approach the screen. Backgrounds set in a stylesheet or on a section element keep their usual behavior.')],
            'lazy_skip' => ['lines','',($localized ? __('Lazy-load exclusions', 'thinkio-labs-edge-relay-cdn') : 'Lazy-load exclusions'),($localized ? __('One literal URL or markup fragment per line, e.g. /hero/.', 'thinkio-labs-edge-relay-cdn') : 'One literal URL or markup fragment per line, e.g. /hero/.')],
            'placeholder' => ['select','off',($localized ? __('Image placeholder', 'thinkio-labs-edge-relay-cdn') : 'Image placeholder'),($localized ? __('Choose what visitors see in the image space while a photo farther down the page loads. Enable lazy image loading first. The finished photo replaces the temporary background.', 'thinkio-labs-edge-relay-cdn') : 'Choose what visitors see in the image space while a photo farther down the page loads. Enable lazy image loading first. The finished photo replaces the temporary background.'),['off' => ($localized ? __('Off', 'thinkio-labs-edge-relay-cdn') : 'Off'),'skeleton' => ($localized ? __('Neutral gradient', 'thinkio-labs-edge-relay-cdn') : 'Neutral gradient'),'bundled' => ($localized ? __('Bundled image', 'thinkio-labs-edge-relay-cdn') : 'Bundled image'),'custom' => ($localized ? __('Custom image', 'thinkio-labs-edge-relay-cdn') : 'Custom image')]],
            'placeholder_url' => ['lines','',($localized ? __('Custom placeholder URL', 'thinkio-labs-edge-relay-cdn') : 'Custom placeholder URL'),($localized ? __('One HTTP(S) image URL or base64 PNG, GIF, JPEG or WebP data URI. External URLs are requested by visitors.', 'thinkio-labs-edge-relay-cdn') : 'One HTTP(S) image URL or base64 PNG, GIF, JPEG or WebP data URI. External URLs are requested by visitors.')],
            'fullsize' => ['bool',false,($localized ? __('Exclude full-size post images', 'thinkio-labs-edge-relay-cdn') : 'Exclude full-size post images'),($localized ? __('Skip WordPress images carrying the size-full class.', 'thinkio-labs-edge-relay-cdn') : 'Skip WordPress images carrying the size-full class.')],
        ],
        'images' => apply_filters('edge_relay_media_fields', [
            'quality' => ['int',80,($localized ? __('Image quality', 'thinkio-labs-edge-relay-cdn') : 'Image quality'),($localized ? __('Used by the local WordPress image editor.', 'thinkio-labs-edge-relay-cdn') : 'Used by the local WordPress image editor.'),80,80,'pro_only' => true],
            'format' => ['select','original',($localized ? __('Output format', 'thinkio-labs-edge-relay-cdn') : 'Output format'),($localized ? __('Optimize JPEG and PNG', 'thinkio-labs-edge-relay-cdn') : 'Optimize JPEG and PNG'),[
                'original' => ($localized ? __('Optimize JPEG and PNG', 'thinkio-labs-edge-relay-cdn') : 'Optimize JPEG and PNG'),
            ], 'pro_only' => true],
        ], $localized) + [
            'auto_media' => ['bool',false,($localized ? __('Queue new uploads', 'thinkio-labs-edge-relay-cdn') : 'Queue new uploads'),($localized ? __('Optimize eligible uploads in small background batches.', 'thinkio-labs-edge-relay-cdn') : 'Optimize eligible uploads in small background batches.')],
        ],
        'schedule' => apply_filters('edge_relay_cleanup_schedule_fields', [], $localized),
        'protection' => apply_filters('edge_relay_security_fields', [
            'monitor' => ['bool',false,($localized ? __('Record security activity', 'thinkio-labs-edge-relay-cdn') : 'Record security activity'),($localized ? __('Keep a log of security events, including failed sign-ins and the connection IP. Turning this on switches manual IP rules to Follow security monitoring. Turning it off also turns off automatic sign-in blocking.', 'thinkio-labs-edge-relay-cdn') : 'Keep a log of security events, including failed sign-ins and the connection IP. Turning this on switches manual IP rules to Follow security monitoring. Turning it off also turns off automatic sign-in blocking.')],
            'record_missing' => ['bool',true,($localized ? __('Record missing pages (404)', 'thinkio-labs-edge-relay-cdn') : 'Record missing pages (404)'),($localized ? __('Save a short path and hit count when WordPress reports a missing page. Query strings are omitted. Turning this off keeps existing history and leaves rate limits unchanged.', 'thinkio-labs-edge-relay-cdn') : 'Save a short path and hit count when WordPress reports a missing page. Query strings are omitted. Turning this off keeps existing history and leaves rate limits unchanged.')],
            'page_limit' => ['bool',false,($localized ? __('Limit rapid public page requests', 'thinkio-labs-edge-relay-cdn') : 'Limit rapid public page requests'),($localized ? __('With recording on, allow 20 signed-out page requests per connection in 60 seconds. The next request pauses page visits for one minute. Visitors sharing an IP share the allowance. Pages that reach WordPress count, including missing pages even when 404 recording is off.', 'thinkio-labs-edge-relay-cdn') : 'With recording on, allow 20 signed-out page requests per connection in 60 seconds. The next request pauses page visits for one minute. Visitors sharing an IP share the allowance. Pages that reach WordPress count, including missing pages even when 404 recording is off.')],
            'autoblock' => ['bool',false,($localized ? __('Temporarily block repeated failed sign-ins', 'thinkio-labs-edge-relay-cdn') : 'Temporarily block repeated failed sign-ins'),($localized ? __('Repeated failed sign-ins can temporarily block WordPress requests from that IP, including page visits. Turning this on also turns on monitoring and selects Follow security monitoring for your IP rules.', 'thinkio-labs-edge-relay-cdn') : 'Repeated failed sign-ins can temporarily block WordPress requests from that IP, including page visits. Turning this on also turns on monitoring and selects Follow security monitoring for your IP rules.')],
            'threshold' => ['int',12,($localized ? __('Failed sign-in limit', 'thinkio-labs-edge-relay-cdn') : 'Failed sign-in limit'),($localized ? __('How many failed attempts from one internet address trigger a temporary block within the counting period below. For example, a limit of 12 starts the block on the twelfth failure.', 'thinkio-labs-edge-relay-cdn') : 'How many failed attempts from one internet address trigger a temporary block within the counting period below. For example, a limit of 12 starts the block on the twelfth failure.'),12,12,'pro_only' => true],
            'block_minutes' => ['int',30,($localized ? __('Temporary block in minutes', 'thinkio-labs-edge-relay-cdn') : 'Temporary block in minutes'),($localized ? __('How long an automatic sign-in block lasts. For example, enter 30 for half an hour. The 1-hour and 24-hour blocks you choose in Activity have their own end times.', 'thinkio-labs-edge-relay-cdn') : 'How long an automatic sign-in block lasts. For example, enter 30 for half an hour. The 1-hour and 24-hour blocks you choose in Activity have their own end times.'),30,30,'pro_only' => true],
            'retention' => ['int',7,($localized ? __('Security history retention in days', 'thinkio-labs-edge-relay-cdn') : 'Security history retention in days'),($localized ? __('Keep grouped events, including their IP addresses, for this many days. Manual IP rules remain until removed.', 'thinkio-labs-edge-relay-cdn') : 'Keep grouped events, including their IP addresses, for this many days. Manual IP rules remain until removed.'),7,7,'pro_only' => true],
        ], $localized),
        'access' => ['ip_rules' => ['select','on',($localized ? __('Manual IP rules', 'thinkio-labs-edge-relay-cdn') : 'Manual IP rules'),($localized ? __('Choose when WordPress applies your allowed addresses, blocked addresses and administrator-set timed blocks. You can edit the lists in any mode.', 'thinkio-labs-edge-relay-cdn') : 'Choose when WordPress applies your allowed addresses, blocked addresses and administrator-set timed blocks. You can edit the lists in any mode.'),['monitor'=>($localized ? __('Follow security monitoring', 'thinkio-labs-edge-relay-cdn') : 'Follow security monitoring'),'on'=>($localized ? __('Always apply my IP rules', 'thinkio-labs-edge-relay-cdn') : 'Always apply my IP rules'),'off'=>($localized ? __('Pause my IP rules', 'thinkio-labs-edge-relay-cdn') : 'Pause my IP rules')]], 'deny' => ['lines','',($localized ? __('Blocked IP addresses', 'thinkio-labs-edge-relay-cdn') : 'Blocked IP addresses'),($localized ? __('Enter one address per line. Press Enter before adding the next address. While these rules are active, WordPress refuses requests from listed addresses until you remove them.', 'thinkio-labs-edge-relay-cdn') : 'Enter one address per line. Press Enter before adding the next address. While these rules are active, WordPress refuses requests from listed addresses until you remove them.')], 'allow' => ['lines','',($localized ? __('Allowed IP addresses', 'thinkio-labs-edge-relay-cdn') : 'Allowed IP addresses'),($localized ? __('Enter a trusted connection address, such as your office IP, one per line. An active allow rule takes priority over blocks. Other visitors can still use the site.', 'thinkio-labs-edge-relay-cdn') : 'Enter a trusted connection address, such as your office IP, one per line. An active allow rule takes priority over blocks. Other visitors can still use the site.')]],
    ];
}

function cleanup_schedule_preview($localized = true)
{
    return ['cleanup_cycle' => ['select','off',($localized ? __('Automatic cleanup', 'thinkio-labs-edge-relay-cdn') : 'Automatic cleanup'),($localized ? __('Automatic cleanup runs only the categories selected below.', 'thinkio-labs-edge-relay-cdn') : 'Automatic cleanup runs only the categories selected below.'),['off' => ($localized ? __('Off', 'thinkio-labs-edge-relay-cdn') : 'Off'),'daily' => ($localized ? __('Daily', 'thinkio-labs-edge-relay-cdn') : 'Daily'),'weekly' => ($localized ? __('Weekly', 'thinkio-labs-edge-relay-cdn') : 'Weekly')]], 'cleanup_ids' => ['lines','',($localized ? __('Scheduled categories', 'thinkio-labs-edge-relay-cdn') : 'Scheduled categories'),($localized ? __('Select each category you want Pro to clean on the chosen schedule. Leave unchecked anything you want to keep.', 'thinkio-labs-edge-relay-cdn') : 'Select each category you want Pro to clean on the chosen schedule. Leave unchecked anything you want to keep.')]];
}

// Reuse the same field definitions for defaults and the Page Cache key.
function field_schema()
{
    static $schema;
    if (!isset($schema)) { $schema = fields(false); }
    return $schema;
}
function conf()
{
    static $defaults = [];
    if (!$defaults) {
        foreach (field_schema() as $group) {
            foreach ($group as $key => $spec) {
                $defaults[$key] = $spec[1];
            }
        }
    }
    $saved = (array)get_option('edge_relay_suite', []);
    if (!isset($saved['ip_rules']) && (!empty($saved['allow']) || !empty($saved['deny']))) {
        $saved['ip_rules'] = 'monitor'; // Preserve the effective state of lists created before 0.6.2.
    }
    $cfg = wp_parse_args($saved, $defaults);
    // A wildcard is the existing optimizer's all-files rule. Quick Setup can still replace and restore the same path setting.
    foreach (['css', 'js'] as $type) {
        $key = $type . '_allow';
        $configured = $type === 'css' ? ($cfg['css_min'] !== 'off' || $cfg['css_bundle']) : ($cfg['js_min'] || $cfg['js_head'] || $cfg['js_foot']);
        if ($cfg[$key] === '' && !isset($saved[$type . '_saved_paths']) && !$configured) {
            $cfg[$key] = '*';
        }
        $cfg[$type . '_all'] = $cfg[$key] === '*';
    }
    // Keep the stored choices for existing image delivery and for reactivating the add-on.
    $media = apply_filters('edge_relay_media_preferences', ['format' => 'original', 'quality' => 80], $saved);
    $cfg['format'] = $media['format'];
    $cfg['quality'] = $media['quality'];
    $view_days = min(7, max(1, (int) ($saved['retention'] ?? 7)));
    $policy = apply_filters('edge_relay_security_policy', ['threshold'=>12, 'block_minutes'=>30, 'retention'=>$view_days], $saved);
    $schedule = apply_filters('edge_relay_cleanup_preferences', ['cleanup_cycle'=>'off', 'cleanup_ids'=>''], $saved);
    // Older releases could store an inactive sign-in switch while monitoring was off.
    $cfg['autoblock'] = $cfg['monitor'] && $cfg['autoblock'];
    return array_replace($cfg, $policy, $schedule);
}
// The path list is kept while the effective optimization rule is "all".
function selected_asset_paths($settings, $type)
{
    $paths = $settings[$type . '_allow'] ?? '';
    return $paths === '*' ? ($settings[$type . '_saved_paths'] ?? '') : $paths;
}

function lines($value)
{
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string)$value) ?: []), 'strlen'));
}
function matches($value, $rules, &$matched_rule = null)
{
    foreach (lines($rules) as $rule) {
        $parts = array_map(function ($part) {
            return preg_quote($part, '~');
        }, explode('*', $rule));
        if (preg_match('~^' . implode('.*', $parts) . '$~D', $value)) {
            $matched_rule = $rule;
            return true;
        }
    }
    return false;
}
function contains_rule($value, $rules)
{
    foreach (lines($rules) as $rule) {
        if (stripos($value, $rule) !== false) {
            return true;
        }
    }
    return false;
}
function page_url($section, $tab = '')
{
    if ($section==='cache' && $tab==='objects') { $section='object-cache'; $tab=''; }
    return add_query_arg(array_filter(['page' => 'thinkiolabs-edge-relay-' . $section,'tab' => $tab]), admin_url('admin.php'));
}
