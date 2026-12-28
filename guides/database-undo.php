<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

return [
    'database-rollback' => [
        __('Database rollback', 'thinkio-labs-edge-relay-cdn'),
        __('A Pro rollback point records the changes from one eligible Edge Relay cleanup. You can use it for seven days to restore that batch on compatible database tables.', 'thinkio-labs-edge-relay-cdn'),
        __('If yesterday\'s cleanup removed revisions an editor needs, find the point with yesterday\'s time and the matching category.', 'thinkio-labs-edge-relay-cdn'),
        __('After restoring, open the editor\'s revision history. A missing or expired point needs another recovery source, such as a site backup. Free cleanups create no point.', 'thinkio-labs-edge-relay-cdn'),
        [__('Recovery points', 'thinkio-labs-edge-relay-cdn'), __('Manual cleanup', 'thinkio-labs-edge-relay-cdn'), __('Scheduled cleanup', 'thinkio-labs-edge-relay-cdn'), __('Restore this batch', 'thinkio-labs-edge-relay-cdn')], '', '', true, '',
    ],
    'recovery-point' => [
        __('Recovery point', 'thinkio-labs-edge-relay-cdn'),
        __('Choose the saved point for the particular operation you want to undo. Read its date, category and size before proceeding.', 'thinkio-labs-edge-relay-cdn'),
        __('If you ran two cleanups today, match the time and category to the one that removed the needed records.', 'thinkio-labs-edge-relay-cdn'),
        __('A point covers one batch and expires after seven days. Check availability while the records are still recoverable.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'restore-this-batch' => [
        __('Restore this batch', 'thinkio-labs-edge-relay-cdn'),
        __('This brings back the records from the entire recorded cleanup. Use it when you need to undo that operation together.', 'thinkio-labs-edge-relay-cdn'),
        __('If one paragraph from an older revision matters, restoring a batch of 12 revisions brings back all 12. Then open the relevant revision in WordPress.', 'thinkio-labs-edge-relay-cdn'),
        __('Confirm where the records returned. Revisions appear in revision history. An item originally in Trash returns to Trash.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'restore-conflict' => [
        __('Restore conflict', 'thinkio-labs-edge-relay-cdn'),
        __('A restore can stop if writing back an old record would overwrite newer data. That message means Edge Relay left the conflicting restore unapplied.', 'thinkio-labs-edge-relay-cdn'),
        __('An import may have reused a record number after the cleanup. Keep the new data while you review which version you need.', 'thinkio-labs-edge-relay-cdn'),
        __('Read the result before retrying. If you need both versions, ask the person who manages backups to compare the old and current records.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
    'database-summary' => [
        __('Database summary', 'thinkio-labs-edge-relay-cdn'),
        __('Look at the available recovery points to see which changes you can still undo and when each point expires.', 'thinkio-labs-edge-relay-cdn'),
        __('To bring back yesterday\'s revisions, look for a revision cleanup with yesterday\'s time.', 'thinkio-labs-edge-relay-cdn'),
        __('After restoring, open the post\'s revision history and check the version you needed.', 'thinkio-labs-edge-relay-cdn'),
        [], '', '', false, '',
    ],
];
