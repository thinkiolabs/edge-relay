<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** This card contains only editorial copy. Pro owns all collection and reporting. */
function performance_dashboard() {
    if (has_action('edge_relay_performance_dashboard')) {
        do_action('edge_relay_performance_dashboard');
        return;
    }
    if (get_option('edge_relay_hidden_stats_' . get_current_user_id())) { return; }
    ?>
    <section class="er-card er-stat-preview" aria-labelledby="er-stat-title">
        <div>
            <h2 id="er-stat-title"><?php esc_html_e('Did your changes help?', 'thinkio-labs-edge-relay-cdn'); ?> <?php pro_badge(); ?></h2>
            <p><?php echo esc_html(has_action('edge_relay_general_quick_setup')
                ? __('Update Pro to 1.13.0 or later to compare page checks and see what changed after saving.', 'thinkio-labs-edge-relay-cdn')
                : __('Preview how Pro compares page size, cache hits and image savings. Free does not collect performance statistics.', 'thinkio-labs-edge-relay-cdn')); ?></p>
            <a class="button" href="<?php echo esc_url(page_url('pro') . '#er-sample-report'); ?>"><?php esc_html_e('View sample report', 'thinkio-labs-edge-relay-cdn'); ?></a>
        </div>
        <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
            <?php wp_nonce_field('edge_relay_hide_stats'); ?>
            <input type="hidden" name="action" value="edge_relay_hide_stats">
            <button type="submit" class="button-link"><?php esc_html_e('Dismiss', 'thinkio-labs-edge-relay-cdn'); ?></button>
        </form>
    </section>
    <?php
}

add_action('admin_post_edge_relay_hide_stats', static function () {
    require_manager();
    check_admin_referer('edge_relay_hide_stats');
    if ('POST' !== request_value('REQUEST_METHOD')) { wp_die('', '', ['response' => 405]); }
    if (isset($_POST['restore_preview'])) {
        delete_option('edge_relay_hidden_stats_' . get_current_user_id());
    } else {
        update_option('edge_relay_hidden_stats_' . get_current_user_id(), 1, false);
    }
    wp_safe_redirect(general_url());
    exit;
});

function performance_sample_report() {
    if (has_action('edge_relay_performance_dashboard')) { return; }
    ?>
    <section class="er-card er-stat-sample" id="er-sample-report" tabindex="-1" aria-labelledby="er-sample-heading">
        <h2 id="er-sample-heading"><?php esc_html_e('Performance statistics', 'thinkio-labs-edge-relay-cdn'); ?> <?php pro_badge(); ?></h2>
        <p><strong><?php esc_html_e('Sample report', 'thinkio-labs-edge-relay-cdn'); ?></strong> &middot; <?php esc_html_e('These fictional examples illustrate Pro. They contain no measurements from your site.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <div class="er-stat-examples">
            <div><span><?php esc_html_e('Homepage HTML', 'thinkio-labs-edge-relay-cdn'); ?></span><strong><?php esc_html_e('20% smaller', 'thinkio-labs-edge-relay-cdn'); ?></strong><p><?php esc_html_e('150 KB before, 120 KB after. These sizes are measured before gzip.', 'thinkio-labs-edge-relay-cdn'); ?></p></div>
            <div><span><?php esc_html_e('Local page cache', 'thinkio-labs-edge-relay-cdn'); ?></span><strong><?php esc_html_e('84% hit rate', 'thinkio-labs-edge-relay-cdn'); ?></strong><p><?php esc_html_e('Edge Relay served 84 of 100 sampled requests from its page cache.', 'thinkio-labs-edge-relay-cdn'); ?></p></div>
            <div><span><?php esc_html_e('Contact page', 'thinkio-labs-edge-relay-cdn'); ?></span><strong><?php esc_html_e('Page Cache skipped', 'thinkio-labs-edge-relay-cdn'); ?></strong><p><?php esc_html_e('A form kept this page dynamic. Try another public page to verify caching.', 'thinkio-labs-edge-relay-cdn'); ?></p></div>
        </div>
        <p><?php esc_html_e('Pro can check up to five public pages after you save, chart results over time and email you when a slowdown persists. History starts when you enable monitoring.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <?php if (!has_action('edge_relay_general_quick_setup') && !paid_maintenance()) { pro_purchase_link(); } ?>
    </section>
    <?php
}
