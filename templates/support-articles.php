<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'public-page-cache' => [
        'topic' => 'cache',
        'title' => __('How does public page caching work?', 'thinkio-labs-edge-relay-cdn'),
        'field' => __('Enable public page caching', 'thinkio-labs-edge-relay-cdn'),
        'lead' => __('Understand who receives a saved page, when WordPress rebuilds it, and why a public page can keep showing MISS.', 'thinkio-labs-edge-relay-cdn'),
        'keywords' => __('page cache public cache enable off signed out guest homepage stays slow never cached why my homepage is not caching cache miss hit footer form newsletter booking page cache lifetime one hour', 'thinkio-labs-edge-relay-cdn'),
        'path' => [
            [__('Edge Relay', 'thinkio-labs-edge-relay-cdn'), admin_url('admin.php?page=thinkiolabs-edge-relay')],
            [__('Page Cache', 'thinkio-labs-edge-relay-cdn'), page_url('cache')],
            [__('Page Cache settings', 'thinkio-labs-edge-relay-cdn'), page_url('cache', 'delivery')],
            [__('Public page caching', 'thinkio-labs-edge-relay-cdn'), page_url('cache', 'delivery') . '#er-page'],
        ],
        'facts' => [
            [__('Available in', 'thinkio-labs-edge-relay-cdn'), __('Free and Pro', 'thinkio-labs-edge-relay-cdn')],
            [__('Default', 'thinkio-labs-edge-relay-cdn'), __('Off', 'thinkio-labs-edge-relay-cdn')],
            [__('Related setting', 'thinkio-labs-edge-relay-cdn'), __('Page Cache lifetime · 3,600 seconds', 'thinkio-labs-edge-relay-cdn')],
        ],
        'sections' => [
            ['purpose', __('What this switch controls', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . __('When a visitor opens a page, WordPress gathers its content and runs your theme and plugins to build the HTML. On a page such as About Us, it may build the same result for many people. Turn on public page caching to let Edge Relay keep a finished copy and reuse it for eligible signed-out visitors.', 'thinkio-labs-edge-relay-cdn')
                . '</p><p>'
                . __('The page should look the same. The benefit comes on repeat visits, when WordPress can skip building that HTML again. This switch controls the page copy stored on your server. Images and stylesheets have their own delivery settings.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['setup', __('Turn it on', 'thinkio-labs-edge-relay-cdn'),
                '<ol><li>'
                . __('Open <strong>Page Cache</strong> using the WordPress links above.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Turn on <strong>Enable public page caching</strong>. For this example, leave <strong>Page Cache lifetime</strong> at <strong>3600</strong> seconds, which is one hour.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Choose <strong>Save changes</strong>. Open a simple public page while signed out.', 'thinkio-labs-edge-relay-cdn')
                . '</li></ol>',
            ],
            ['example', __('Follow one page through the morning', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . __('Suppose the cache is empty, background refresh is off, and the About Us page contains text and photos.', 'thinkio-labs-edge-relay-cdn')
                . '</p><dl><dt>'
                . __('9:00 · First guest visit', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('WordPress builds the page. Edge Relay can save that HTML and send it to the visitor.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('9:05 · Second guest visit', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Edge Relay can serve the saved copy. Both visitors see the same design.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('9:20 · You visit while signed in', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Your request bypasses the public page cache. You can still see your admin toolbar.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('10:07 · First guest visit after expiry', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('WordPress builds a new copy. A one-hour lifetime allows the copy to expire at 10:00. It does not schedule a rebuild for exactly 10:00.', 'thinkio-labs-edge-relay-cdn')
                . '</dd></dl><p>'
                . /* translators: Placeholders are links to settings in WordPress. */
                sprintf(__('If you update the page earlier, the choices in <a href="%1$s">Page Cache → Content changes</a> determine whether Edge Relay clears the old copy when you save the edit.', 'thinkio-labs-edge-relay-cdn'), esc_url(page_url('cache', 'events')))
                . '</p>',
            ],
            ['verify', __('Check whether the copy was served', 'thinkio-labs-edge-relay-cdn'),
                '<ol><li>'
                . __('Open a private window and visit a public page such as <code>/about/</code>.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Open your browser’s developer tools, choose <strong>Network</strong>, reload, and select the page itself. Its type is usually <strong>document</strong>.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Look under <strong>Response Headers</strong> for <code>X-Edge-Relay-Cache</code>. Reload once more and compare.', 'thinkio-labs-edge-relay-cdn')
                . '</li></ol><dl><dt>'
                . __('MISS followed by HIT', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('The first request had no usable saved copy. Edge Relay served a saved copy on the next request.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('HIT on your first check', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Another visitor or the preload job may already have prepared the page.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('Repeated MISS', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Check the finished page for an HTML form. For example, a newsletter form in the footer can make every page using that footer ineligible. A MISS alone does not prove a copy was stored.', 'thinkio-labs-edge-relay-cdn')
                . '</dd></dl>',
            ],
            ['undo', __('Turn it off', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . __('Switch off <strong>Enable public page caching</strong> and choose <strong>Save changes</strong>. Edge Relay stops serving its saved public pages. Your normal WordPress pages continue to open.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
        ],
    ],
    'browser-cache-lifetime' => [
        'topic' => 'speed',
        'title' => __('How long should a browser keep my theme files?', 'thinkio-labs-edge-relay-cdn'),
        'field' => __('Browser lifetime for ordinary files (seconds)', 'thinkio-labs-edge-relay-cdn'),
        'lead' => __('Set a one-hour lifetime for a stylesheet and see which Apache folder to choose and which response proves it worked.', 'thinkio-labs-edge-relay-cdn'),
        'keywords' => __('browser delivery original assets enable and save an original asset option first apply apache site folder profile htaccess dropdown css stylesheet expiration style.css max-age ordinary original file lifetime save delivery settings theme stale colors', 'thinkio-labs-edge-relay-cdn'),
        'path' => [
            [__('Edge Relay', 'thinkio-labs-edge-relay-cdn'), admin_url('admin.php?page=thinkiolabs-edge-relay')],
            [__('Speed', 'thinkio-labs-edge-relay-cdn'), page_url('speed')],
            [__('Browser delivery', 'thinkio-labs-edge-relay-cdn'), page_url('speed', 'network')],
            [__('Original website files', 'thinkio-labs-edge-relay-cdn'), page_url('speed', 'network') . '#er-original_ttl'],
        ],
        'facts' => [
            [__('Available in', 'thinkio-labs-edge-relay-cdn'), __('Free and Pro', 'thinkio-labs-edge-relay-cdn')],
            [__('Default', 'thinkio-labs-edge-relay-cdn'), __('0 · Use the host’s ordinary-file policy', 'thinkio-labs-edge-relay-cdn')],
            [__('Example value', 'thinkio-labs-edge-relay-cdn'), __('3,600 seconds · One hour', 'thinkio-labs-edge-relay-cdn')],
        ],
        'sections' => [
            ['purpose', __('Which copy does this control?', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . __('A page and its stylesheet are separate downloads. Your About Us page contains content. A file such as <code>style.css</code> tells the browser how to display it. A browser lifetime lets someone who already downloaded that file reuse it when they visit another page.', 'thinkio-labs-edge-relay-cdn')
                . '</p><p>'
                . __('An ordinary file keeps its name when you edit it. This setting covers names such as <code>style.css</code> and <code>logo.png</code>. A name such as <code>style.css?ver=2</code> also uses the ordinary-file rule. Edge Relay has a separate setting for filenames containing a content fingerprint.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['setup', __('Apply a one-hour lifetime on Apache', 'thinkio-labs-edge-relay-cdn'),
                '<ol><li>'
                . __('Under <strong>Original website files</strong>, enter <strong>3600</strong> in <strong>Browser lifetime for ordinary files (seconds)</strong>.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Choose <strong>Save delivery settings</strong>. This prepares the folder rules.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Under <strong>Use your saved settings on the server</strong>, choose <strong>Theme files</strong> for a file under <code>/wp-content/themes/</code>.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Choose <strong>Apply saved rules to this folder</strong>. Edge Relay writes its instructions to a file called <code>.htaccess</code> in that folder. Apache reads those instructions if the host permits them.', 'thinkio-labs-edge-relay-cdn')
                . '</li></ol><p>'
                . __('If your host manages the rules, save your choices and open <strong>Instructions for your hosting provider</strong>. Give your host the section for its server and the folder you want to update.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['example', __('Why two visitors might see different button colors', 'thinkio-labs-edge-relay-cdn'),
                '<dl><dt>'
                . __('9:00 · A visitor opens your homepage', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Their browser downloads your theme’s stylesheet with a one-hour lifetime.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('9:10 · They open the pricing page', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('The page uses the same stylesheet URL. The browser may reuse its copy and save a download.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('9:20 · You change a button from green to blue', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('If the stylesheet URL stays the same, the returning visitor may still see green until the earlier copy expires. A new visitor who downloads the updated file can see blue sooner.', 'thinkio-labs-edge-relay-cdn')
                . '</dd></dl>',
            ],
            ['verify', __('Recognize a successful result', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . /* translators: Placeholders are links to settings in WordPress. */
                sprintf(__('Choose <a href="%1$s">Open Delivery check</a> and enter a public page using the stylesheet. Read the CSS sample’s URL first. For this example it should contain <code>/wp-content/themes/</code>. A cache policy containing <code>max-age=3600</code> shows that the sample was delivered with a one-hour lifetime.', 'thinkio-labs-edge-relay-cdn'), esc_url(page_url('tools', 'headers')))
                . '</p><p>'
                . __('If the sample comes from <code>/wp-includes/css/</code>, you have checked a different folder. If the file is in the correct folder but has a different lifetime, your host or CDN may already supply its own policy. The Apache rule preserves an existing Cache-Control header.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['prerequisite', __('Why does Apply ask me to save an original asset option?', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . __('The Apache form needs at least one saved instruction for original files. Turning on gzip for cached HTML or entering a lifetime for files generated by Edge Relay does not create an original-file instruction.', 'thinkio-labs-edge-relay-cdn')
                . '</p><p>'
                . __('For the one-hour example, enter <strong>3600</strong> in the ordinary-file field and choose <strong>Save delivery settings</strong>. Apply then becomes available on a supported Apache site. If current delivery already meets your needs, you can leave the original-file settings at their defaults.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['undo', __('Remove the folder rules', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . __('Choose the same folder and select <strong>Remove rules from this folder</strong>. Other rules your host set continue to apply. Browsers may still use copies they previously saved until their original lifetime expires.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
        ],
    ],
    'failed-sign-in-window' => [
        'topic' => 'security',
        'title' => __('When do failed sign-ins trigger a block?', 'thinkio-labs-edge-relay-cdn'),
        'field' => __('Time to count failed sign-ins (minutes)', 'thinkio-labs-edge-relay-cdn'),
        'lead' => __('See how the attempt limit, the counting period and the length of a block work together, with two clock-time examples.', 'thinkio-labs-edge-relay-cdn'),
        'keywords' => __('failed login failed sign in login window protection repeated attempts block blocked myself counting period timer password brute force IP shared wifi unlock activity network rules temporarily block', 'thinkio-labs-edge-relay-cdn'),
        'path' => [
            [__('Edge Relay', 'thinkio-labs-edge-relay-cdn'), admin_url('admin.php?page=thinkiolabs-edge-relay')],
            [__('Security', 'thinkio-labs-edge-relay-cdn'), page_url('security')],
            [__('Protection', 'thinkio-labs-edge-relay-cdn'), page_url('security', 'protection')],
            [__('Sign-in protection', 'thinkio-labs-edge-relay-cdn'), page_url('security', 'protection') . '#er-pro_window'],
        ],
        'facts' => [
            [__('Free', 'thinkio-labs-edge-relay-cdn'), __('12 attempts in 15 minutes · 30-minute block', 'thinkio-labs-edge-relay-cdn')],
            [__('Pro', 'thinkio-labs-edge-relay-cdn'), __('Counting period can be 1–1,440 minutes', 'thinkio-labs-edge-relay-cdn')],
            [__('Applies when', 'thinkio-labs-edge-relay-cdn'), __('Automatic sign-in blocking is on', 'thinkio-labs-edge-relay-cdn')],
        ],
        'sections' => [
            ['purpose', __('Understand the three numbers', 'thinkio-labs-edge-relay-cdn'),
                '<dl><dt>'
                . __('Failed sign-in limit', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('How many failed sign-ins from the same internet address will trigger a block?', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('Time to count failed sign-ins', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('How close together must those failures occur? The first failure starts the clock. Further failures add to the count and keep the same deadline.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('Temporary block in minutes', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Once the limit is reached, how long will WordPress restrict requests from that address? During this period, ordinary page visits from the address can also be restricted.', 'thinkio-labs-edge-relay-cdn')
                . '</dd></dl>',
            ],
            ['setup', __('Choose your settings', 'thinkio-labs-edge-relay-cdn'),
                '<ol><li>'
                . /* translators: Placeholders are links to settings in WordPress. */
                sprintf(__('Open <a href="%1$s">Security → Protection → Sign-in protection</a>.', 'thinkio-labs-edge-relay-cdn'), esc_url(page_url('security', 'protection') . '#er-pro_window'))
                . '</li><li>'
                . __('Turn on <strong>Temporarily block repeated failed sign-ins</strong>. Enabling it also turns on security monitoring and makes manual IP rules follow monitoring.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Free uses the values shown above. In Pro, you can change the limit, counting period and block duration individually.', 'thinkio-labs-edge-relay-cdn')
                . '</li><li>'
                . __('Choose <strong>Save changes</strong>. Read the sentence showing the saved numbers. If blocking is off, the page says so.', 'thinkio-labs-edge-relay-cdn')
                . '</li></ol>',
            ],
            ['example', __('Two outcomes using the Free defaults', 'thinkio-labs-edge-relay-cdn'),
                '<dl><dt>'
                . __('12 failures before the timer expires', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('The first failure is at 10:00. The twelfth is at 10:08. The block starts at 10:08 and expires at approximately 10:38.', 'thinkio-labs-edge-relay-cdn')
                . '</dd><dt>'
                . __('11 failures before the timer expires', 'thinkio-labs-edge-relay-cdn')
                . '</dt><dd>'
                . __('Eleven failures happen between 10:00 and 10:14. The next failure is at 10:16. The original 15-minute period has ended, so this failure starts a fresh count at one.', 'thinkio-labs-edge-relay-cdn')
                . '</dd></dl><p>'
                . __('Counts belong to the IP address. If two people share an office internet connection, seven failures from one person and five from the other can reach twelve within the same period.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['verify', __('See the result without blocking yourself', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . /* translators: Placeholders are links to settings in WordPress. */
                sprintf(__('After saving, read the summary under the controls. To review a real event, open <a href="%1$s">Security → Activity</a> and look for a temporary block and its recorded IP. The <strong>Currently blocked</strong> filter helps find restrictions still in effect.', 'thinkio-labs-edge-relay-cdn'), esc_url(page_url('security', 'activity')))
                . '</p><p>'
                . __('Changing a Pro counting period from 15 to 60 minutes lets new counters collect attempts over a longer period. Existing counters keep their original deadline, and the block duration keeps its separately saved value.', 'thinkio-labs-edge-relay-cdn')
                . '</p>',
            ],
            ['undo', __('Release one address or stop automatic blocking', 'thinkio-labs-edge-relay-cdn'),
                '<p>'
                . /* translators: Placeholders are links to settings in WordPress. */
                sprintf(__('To release one address, open <a href="%1$s">Security → Activity</a> and use <strong>Release a sign-in block by IP</strong> for that IP. To stop automatic failed-sign-in blocking across the site, turn the switch off under <strong>Protection</strong> and save. Manual IP rules have their own controls under <a href="%2$s">IP rules</a>.', 'thinkio-labs-edge-relay-cdn'), esc_url(page_url('security', 'activity')), esc_url(page_url('security', 'access')))
                . '</p>',
            ],
        ],
    ],
];
