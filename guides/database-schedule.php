<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'automatic-cleanup' => [
        __('Automatic cleanup', 'thinkio-labs-edge-relay-cdn'),
        __('Pro can run recurring cleanup for categories you select. Pick only data you would be comfortable removing without reviewing each batch by hand.', 'thinkio-labs-edge-relay-cdn'),
        __('Try Weekly and select only expired transients if your editors want to keep revisions and review the Trash themselves.', 'thinkio-labs-edge-relay-cdn'),
        __('Check the next scheduled run and the results afterward. WordPress needs a working scheduler. Choose Off and save to stop future runs.', 'thinkio-labs-edge-relay-cdn'),
        [__('Schedule database cleanup', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'field-cleanup_cycle' => [
        __('Automatic cleanup', 'thinkio-labs-edge-relay-cdn'),
        __('Choose how often WordPress should run the cleanup job. It also needs at least one selected category.', 'thinkio-labs-edge-relay-cdn'),
        __('Choose Weekly if a weekly housekeeping job fits your site. Choose Off before a period when editors need to keep all their history.', 'thinkio-labs-edge-relay-cdn'),
        __('Save and check the next run shown. A quiet site with traffic-driven scheduling can run the job after the displayed time.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Off. Choices: Off / Daily / Weekly.', 'thinkio-labs-edge-relay-cdn'), 'er-cleanup_cycle', false, '',
    ],
    'field-cleanup_ids' => [
        __('Scheduled categories', 'thinkio-labs-edge-relay-cdn'),
        __('These checkboxes give the scheduled job permission to clean each category you select. Review what your editors expect to keep.', 'thinkio-labs-edge-relay-cdn'),
        __('Select Expired transients and leave Post revisions unchecked if editors rely on revision history.', 'thinkio-labs-edge-relay-cdn'),
        __('After a run, review the category in the result and the available rollback point. You can change the selection before the next run.', 'thinkio-labs-edge-relay-cdn'),
        [], __('Default: Empty.', 'thinkio-labs-edge-relay-cdn'), 'er-cleanup_ids', false, '',
    ],
    'post-revisions' => [
        __('Post revisions', 'thinkio-labs-edge-relay-cdn'),
        __('WordPress saves older versions as you edit a post. Cleaning revisions removes those older copies and the ability to compare or restore that wording from the editor.', 'thinkio-labs-edge-relay-cdn'),
        __('If the owner still wants to compare last month\'s price list with today\'s wording, keep the revisions for now.', 'thinkio-labs-edge-relay-cdn'),
        __('Open the page editor and check its revision history. The latest page content should still appear on your site.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'trashed-posts-and-pages' => [
        __('Trashed posts and pages', 'thinkio-labs-edge-relay-cdn'),
        __('WordPress Trash gives you a second chance to recover deleted posts and pages. This cleanup empties eligible items out of that safety net.', 'thinkio-labs-edge-relay-cdn'),
        __('Open Pages → Trash before cleanup. Restore the seasonal landing page if you might publish it again.', 'thinkio-labs-edge-relay-cdn'),
        __('Cleaned pages disappear from Trash. A Pro rollback returns them to Trash, where you can choose Restore in WordPress.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'spam-and-trashed-comments' => [
        __('Spam and trashed comments', 'thinkio-labs-edge-relay-cdn'),
        __('This removes comments already marked Spam or placed in Trash. Use it after reviewing those two lists.', 'thinkio-labs-edge-relay-cdn'),
        __('If a customer\'s genuine question landed in Spam, mark it as a legitimate comment before cleanup.', 'thinkio-labs-edge-relay-cdn'),
        __('Check both lists afterward. Approved comments on your public posts should still be present.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'pingbacks-and-trackbacks' => [
        __('Pingbacks and trackbacks', 'thinkio-labs-edge-relay-cdn'),
        __('Some sites send WordPress a notice when they link to one of your posts. WordPress stores these notices with comments. Choose this category if you no longer want to keep that link history.', 'thinkio-labs-edge-relay-cdn'),
        __('An old article may have dozens of link notifications alongside two conversations with readers.', 'thinkio-labs-edge-relay-cdn'),
        __('The link notices can disappear. Open the article and check that the readers\' comments are still there.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'expired-transients' => [
        __('Expired transients', 'thinkio-labs-edge-relay-cdn'),
        __('Plugins sometimes save a temporary answer, called a transient, so WordPress can reuse it for a while. This category clears eligible entries whose time has run out.', 'thinkio-labs-edge-relay-cdn'),
        __('A plugin kept yesterday\'s list of popular posts for an hour. The expired copy can be cleaned up.', 'thinkio-labs-edge-relay-cdn'),
        __('The plugin can calculate and save another answer when it needs one. New temporary entries appearing later are normal.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'orphaned-post-metadata' => [
        __('Orphaned post metadata', 'thinkio-labs-edge-relay-cdn'),
        __('A post can have extra pieces of information, such as a custom subtitle. A leftover piece whose post no longer exists is called orphaned post metadata.', 'thinkio-labs-edge-relay-cdn'),
        __('An import removed a batch of test posts but left their custom subtitle rows behind.', 'thinkio-labs-edge-relay-cdn'),
        __('Only rows with no matching post qualify. Open a current post with a custom subtitle to check its saved value.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'orphaned-comment-metadata' => [
        __('Orphaned comment metadata', 'thinkio-labs-edge-relay-cdn'),
        __('Some plugins save extra details against a comment. When the comment has already been deleted, those details may be left behind.', 'thinkio-labs-edge-relay-cdn'),
        __('A comment-rating plugin kept a score for a comment that an administrator permanently deleted.', 'thinkio-labs-edge-relay-cdn'),
        __('The cleanup removes eligible leftovers. Details attached to existing comments should still be available.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'orphaned-user-metadata' => [
        __('Orphaned user metadata', 'thinkio-labs-edge-relay-cdn'),
        __('On a single site, this category checks for preferences left by deleted accounts. On Multisite, cleanup skips user metadata because the network shares user accounts.', 'thinkio-labs-edge-relay-cdn'),
        __('After a test user was deleted, a plugin left a preference linked to that old user number.', 'thinkio-labs-edge-relay-cdn'),
        __('On Multisite, a zero count means this category was skipped. On a single site, check the remaining count after cleanup.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'orphaned-term-metadata' => [
        __('Orphaned term metadata', 'thinkio-labs-edge-relay-cdn'),
        __('Categories and tags can have extra details, such as an image for a category. This category looks for details linked to a category or tag that has already gone.', 'thinkio-labs-edge-relay-cdn'),
        __('A deleted seasonal category left a saved colour with no category to use it.', 'thinkio-labs-edge-relay-cdn'),
        __('An existing category with a saved colour still has its setting. A drop in the count means eligible leftover rows were removed.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'broken-taxonomy-references' => [
        __('Broken taxonomy references', 'thinkio-labs-edge-relay-cdn'),
        __('WordPress stores links between content and its categories or tags. A leftover link can point to a category or tag record that no longer exists.', 'thinkio-labs-edge-relay-cdn'),
        __('A previous import removed a category but left a reference to its old number.', 'thinkio-labs-edge-relay-cdn'),
        __('The invalid references can disappear. Check a current article to see its valid category assignments.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'database-summary' => [
        __('Database summary', 'thinkio-labs-edge-relay-cdn'),
        __('Use the saved frequency, selected categories and next run to confirm the schedule you meant to set.', 'thinkio-labs-edge-relay-cdn'),
        __('If you selected expired transients but left the frequency Off, there is no recurring cleanup to wait for.', 'thinkio-labs-edge-relay-cdn'),
        __('Return after the next scheduled run and check which categories were processed.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
