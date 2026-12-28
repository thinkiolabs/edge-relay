<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'site-urls' => [
        __('Subfolders, subdomains and mapped domains', 'thinkio-labs-edge-relay-cdn'),
        __('Open the dashboard for the site that owns the page. Use its public address for cache tests and preloading. If the content folder uses another host, verify its directory under CDN > Rewrite options. Enable shared WordPress content only if the CDN serves it. Check a real image or stylesheet.', 'thinkio-labs-edge-relay-cdn'),
        __('With Page Cache enabled on example.com/north/, enter /news/ in Warm page to prepare example.com/north/news/. For news.example.com or a mapped domain, switch to that site first.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the result signed out and check the hostname, folder and content. Clear Page Cache on the affected site if a saved page is stale. A local page clear leaves other sites and CDN copies alone.', 'thinkio-labs-edge-relay-cdn'),
        [__('Preload', 'thinkio-labs-edge-relay-cdn'), __('Warm page', 'thinkio-labs-edge-relay-cdn'), __('Page Cache', 'thinkio-labs-edge-relay-cdn')], '', '', true, 'cache-preload',
    ],
    'network-maintenance' => [
        __('Site deletion and shared updates', 'thinkio-labs-edge-relay-cdn'),
        __('Network activation lets Free clean up generated caches and plugin tables when WordPress permanently deletes a site. Original image backups are preserved.', 'thinkio-labs-edge-relay-cdn'),
        __('For per-site activation only, have the network administrator copy inc/edge-relay-network-maintenance.php from Free into wp-content/mu-plugins/ before deletion or shared updates. Keep the Free plugin folder installed. The helper loads only maintenance hooks.', 'thinkio-labs-edge-relay-cdn'),
        __('Back up first. Check the helper in Network Admin under Must-Use plugins. It cannot clean up a site already deleted. Remove the copy when switching to network activation or uninstalling Free.', 'thinkio-labs-edge-relay-cdn'),
        [__('Site deletion', 'thinkio-labs-edge-relay-cdn'), __('Network activation', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'shared-redis' => [
        __('One Redis Object Cache for the installation', 'thinkio-labs-edge-relay-cdn'),
        __('Network-activate Free. A Super Admin with plugin installation and file permissions manages Redis from the main site of the main network. WordPress shares global groups and keeps site-specific keys separate.', 'thinkio-labs-edge-relay-cdn'),
        __('For a stale public page, clear that page first. A full Object Cache clear invalidates cached objects and transients for every site, including shared groups.', 'thinkio-labs-edge-relay-cdn'),
        __('If the controls are read-only, check the site, account permissions and ownership of object-cache.php with your host. Confirm the impact on all sites before clearing or disabling Redis.', 'thinkio-labs-edge-relay-cdn'),
        [__('Shared Object Cache', 'thinkio-labs-edge-relay-cdn'), __('Super Admin', 'thinkio-labs-edge-relay-cdn')], '', '', true, 'object-cache-overview',
    ],
    'server-rules' => [
        __('Browser delivery and shared server rules', 'thinkio-labs-edge-relay-cdn'),
        __('Automatic .htaccess edits for shared theme and WordPress folders are disabled on Multisite. Those folders can serve several sites.', 'thinkio-labs-edge-relay-cdn'),
        __('For a theme stylesheet, save the original file settings in Browser delivery. Open Instructions for your hosting provider and ask your host to review the folder and the sites it serves.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the response headers for the same file on each affected site. A CDN can apply its own browser cache policy.', 'thinkio-labs-edge-relay-cdn'),
        [__('Apache', 'thinkio-labs-edge-relay-cdn'), __('Folder to update', 'thinkio-labs-edge-relay-cdn')], '', '', true, 'speed-network',
    ],
    'sign-in' => [
        __('Sign-in and password recovery', 'thinkio-labs-edge-relay-cdn'),
        __('Save each site’s sign-in address privately. Keep an administrator session open while testing a changed address in a private window.', 'thinkio-labs-edge-relay-cdn'),
        __('If a subsite has its own sign-in address, open it and use Lost your password? with a test account. Follow the email link and sign in again. A password change applies to that account across the network.', 'thinkio-labs-edge-relay-cdn'),
        __('Test the main site and a subsite separately. Check the site address, network activation and any other login plugin if a reset link opens the wrong site. Keep reset links out of public support posts.', 'thinkio-labs-edge-relay-cdn'),
        [__('Hidden login', 'thinkio-labs-edge-relay-cdn'), __('Reset password', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'site-cleanup' => [
        __('Database cleanup and scheduled tasks', 'thinkio-labs-edge-relay-cdn'),
        __('Review cleanup candidates and schedules in the affected site’s dashboard. Manual and scheduled cleanup skip orphaned user metadata because accounts are shared across the network.', 'thinkio-labs-edge-relay-cdn'),
        __('A cleanup on a subsite can remove its selected revisions. Removing a user from that site does not make the account’s network data eligible for cleanup.', 'thinkio-labs-edge-relay-cdn'),
        __('Back up the database before deleting records. Check the site address and selected categories first, then review the result on the same site.', 'thinkio-labs-edge-relay-cdn'),
        [__('Orphaned user metadata', 'thinkio-labs-edge-relay-cdn'), __('WP-Cron', 'thinkio-labs-edge-relay-cdn')], '', '', true, 'database-cleanup',
    ],
];
