<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'publishing-and-editing' => [
        __('Publishing and editing', 'thinkio-labs-edge-relay-cdn'),
        __('A changed story can appear in several places, including its own page and a list of recent posts. These settings decide which saved pages get rebuilt after an edit.', 'thinkio-labs-edge-relay-cdn'),
        __('Publish a headline, then look at the article, the home page and its category page as a guest.', 'thinkio-labs-edge-relay-cdn'),
        __('If a custom listing keeps the old headline, add its path to the extra paths instead of clearing the whole site after every edit.', 'thinkio-labs-edge-relay-cdn'),
        [__('Choose what to clear', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-publish' => [
        __('When publishing', 'thinkio-labs-edge-relay-cdn'),
        __('Choose which saved pages to clear when new content goes live. Use related pages when new posts appear in the usual WordPress listings.', 'thinkio-labs-edge-relay-cdn'),
        __('Publish a news story and open its category archive. If a custom highlights page lists it too, include that page in Additional paths.', 'thinkio-labs-edge-relay-cdn'),
        __('Clearing everything covers more pages, but their next visitors may wait for a rebuild. Keeping existing copies can leave new stories out of a list until expiry.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Clear related pages. Choices: Clear related pages / Clear entire Page Cache / Keep existing pages.', 'thinkio-labs-edge-relay-cdn'), 'er-publish', false, '',
    ],
    'field-update' => [
        __('When updating', 'thinkio-labs-edge-relay-cdn'),
        __('Choose what happens to cached pages when you edit an existing post or change its publication status.', 'thinkio-labs-edge-relay-cdn'),
        __('Correct a headline that also appears on a category page. With related pages selected, check the article and that listing after saving.', 'thinkio-labs-edge-relay-cdn'),
        __('If you keep existing copies, guests may continue to see the old headline. Clear the affected page if the correction is urgent.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Clear related pages. Choices: Clear related pages / Clear entire Page Cache / Keep existing pages.', 'thinkio-labs-edge-relay-cdn'), 'er-update', false, '',
    ],
    'field-extra' => [
        __('Additional paths to expire', 'thinkio-labs-edge-relay-cdn'),
        __('Enter other local page paths that display the content you edit. This helps when a custom listing falls outside WordPress\'s usual related pages.', 'thinkio-labs-edge-relay-cdn'),
        __('If /highlights/ shows your latest stories, enter /highlights/ on its own line. Use /latest/* for several pages under that path.', 'thinkio-labs-edge-relay-cdn'),
        __('Edit a story, then open the listing signed out. The updated headline should appear when its copy is rebuilt.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-extra', false, '',
    ],
    'other-changes' => [
        __('Other changes', 'thinkio-labs-edge-relay-cdn'),
        __('Comments, product changes and theme updates can also make a saved page out of date. Enable the events that actually change public information on your site.', 'thinkio-labs-edge-relay-cdn'),
        __('A news site might refresh an article when a comment is approved. A shop may need product pages refreshed after an inventory change.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the specific page affected by the event. Rebuilding more pages increases the work your server does.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', true, '',
    ],
    'field-comments' => [
        __('Refresh after comment changes', 'thinkio-labs-edge-relay-cdn'),
        __('Use this if approved comments appear on cached articles. It lets a change to the discussion trigger a fresh article copy.', 'thinkio-labs-edge-relay-cdn'),
        __('Approve a test comment on a public post and reopen the post as a guest.', 'thinkio-labs-edge-relay-cdn'),
        __('The approved comment should appear after the article rebuilds. Sites with comments closed may see little benefit.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: On.', 'thinkio-labs-edge-relay-cdn'), 'er-comments', false, '',
    ],
    'field-commerce' => [
        __('Refresh after product changes', 'thinkio-labs-edge-relay-cdn'),
        __('Use this when supported shop changes affect information displayed on public pages, such as a product\'s availability.', 'thinkio-labs-edge-relay-cdn'),
        __('Change a test product\'s stock and look at its public product page after saving.', 'thinkio-labs-edge-relay-cdn'),
        __('Check that guests see the current status. Leave customer-specific cart and checkout pages outside shared caching.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: On.', 'thinkio-labs-edge-relay-cdn'), 'er-commerce', false, '',
    ],
    'field-toolbar_roles' => [
        __('Roles allowed to clear the Page Cache', 'thinkio-labs-edge-relay-cdn'),
        __('Choose which additional WordPress roles can clear the Page Cache from the toolbar. A role slug is WordPress\'s short internal name for a role.', 'thinkio-labs-edge-relay-cdn'),
        __('Enter editor on one line if editors need to refresh corrected articles. Enter shop_manager on a separate line if that role also needs the shortcut.', 'thinkio-labs-edge-relay-cdn'),
        __('Sign in as a user with that role and check the toolbar. This grants the clear action rather than access to all plugin settings.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-toolbar_roles', false, '',
    ],
    'field-changes' => [
        __('Clear after plugin or theme changes', 'thinkio-labs-edge-relay-cdn'),
        __('Theme switches and supported plugin maintenance can change the HTML of many pages at once. Clearing the Page Cache lets the new design reach guests.', 'thinkio-labs-edge-relay-cdn'),
        __('If you change themes, a saved page could still refer to the old theme\'s stylesheets. Enable this option to refresh copies after supported maintenance events.', 'thinkio-labs-edge-relay-cdn'),
        __('Visit your homepage signed out after the change. The first visit may take longer while WordPress builds the new copy.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off.', 'thinkio-labs-edge-relay-cdn'), 'er-changes', false, '',
    ],
    'cache-summary' => [
        __('Page Cache summary', 'thinkio-labs-edge-relay-cdn'),
        __('This summary covers saved public pages only. See Object Cache for Redis status. To find out whether a particular visitor received a copy, test the page address.', 'thinkio-labs-edge-relay-cdn'),
        __('After setting the lifetime to an hour, test a public article and a page with a form. The same lifetime can apply differently to those requests.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the result for each page before increasing the lifetime or changing an exclusion.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
