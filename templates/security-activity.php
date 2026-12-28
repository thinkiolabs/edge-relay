<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

function activity_label($event) {
    $labels = ['Large request'=>__('Large request', 'thinkio-labs-edge-relay-cdn'),
        'Unusual file path'=>__('Unusual file path', 'thinkio-labs-edge-relay-cdn'),
        'Script-like input'=>__('Script-like input', 'thinkio-labs-edge-relay-cdn'),
        'Database-like input'=>__('Database-like input', 'thinkio-labs-edge-relay-cdn'),
        'Command-like input'=>__('Command-like input', 'thinkio-labs-edge-relay-cdn'),
        'Failed sign-in'=>__('Failed sign-in', 'thinkio-labs-edge-relay-cdn'),
        'Sign-in submission limit'=>__('Sign-in submission limit reached', 'thinkio-labs-edge-relay-cdn'),
        'Account registered'=>__('Account registered', 'thinkio-labs-edge-relay-cdn'),
        'Page missing'=>__('Page not found (404)', 'thinkio-labs-edge-relay-cdn'),
        'Temporary block'=>__('Temporary block', 'thinkio-labs-edge-relay-cdn')];
    if (preg_match('/^Page limit exceeded \((\d+) requests in (\d+) seconds\)$/D', $event, $m)) {
        /* translators: number of requests and interval in seconds. */
        return sprintf(__('Page limit exceeded (%1$d requests in %2$d seconds)', 'thinkio-labs-edge-relay-cdn'), (int) $m[1], (int) $m[2]);
    }
    return $labels[$event] ?? apply_filters('edge_relay_activity_label', $event);
}

function render_activity_list($cfg, $args)
{
    $groups = activity_connections($cfg);
    $views = [
        'login'=>__('Login security','thinkio-labs-edge-relay-cdn'),
        'all'=>__('All security activity','thinkio-labs-edge-relay-cdn'),
        'missing'=>__('Missing pages','thinkio-labs-edge-relay-cdn'),
        'blocked'=>__('Currently blocked','thinkio-labs-edge-relay-cdn'),
    ];
    [$rows, $total, $pages, $offset] = activity_sorted_page($groups, $args);
    $paths = missing_paths_for_rows($rows,$cfg['retention']);
    $date_format = get_option('date_format') . ' ' . get_option('time_format');
?>
<div class="er-activity">
    <div class="er-activity-heading">
        <h2><?php esc_html_e('Security activity', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <a class="button" href="<?php echo esc_url(page_url('security', 'security-reports')); ?>"><?php
            esc_html_e('404 report', 'thinkio-labs-edge-relay-cdn');
            if (!isset(registered_sections()['security'][1]['security-reports'])) { pro_link_badge(); }
        ?></a>
    </div>
    <p><?php
        $hints = [
            'login'=>__('Failed sign-ins, automatic sign-in blocks and limits on sign-in form submissions. Missing pages do not count as login attempts.', 'thinkio-labs-edge-relay-cdn'),
            'all'=>__('Each IP shows its latest security event and combined event count. Ordinary page views are not recorded.', 'thinkio-labs-edge-relay-cdn'),
            'missing'=>__('Old links and crawlers can cause missing pages. Check the paths before you block an address.', 'thinkio-labs-edge-relay-cdn'),
            'blocked'=>__('These connections have an active restriction. Check Current access for the reason.', 'thinkio-labs-edge-relay-cdn'),
        ];
        echo esc_html($hints[$args['view']]);
        echo ' ';
        /* translators: %s: number of days in the security history. */
        printf(esc_html(_n('Counts cover the last %s day.', 'Counts cover the last %s days.', $cfg['retention'], 'thinkio-labs-edge-relay-cdn')),esc_html(number_format_i18n($cfg['retention'])));
    ?></p>
    <?php if ($args['view']==='missing' && (!$cfg['record_missing'] || !$cfg['monitor'])) : ?>
        <p><?php esc_html_e('Recording is off. Earlier entries remain until they expire.', 'thinkio-labs-edge-relay-cdn'); ?> <a href="<?php echo esc_url(page_url('security','protection')); ?>"><?php esc_html_e('Review recording settings','thinkio-labs-edge-relay-cdn'); ?></a></p>
    <?php endif; ?>
    <details class="er-activity-tool">
        <summary><?php esc_html_e('Release a sign-in block by IP', 'thinkio-labs-edge-relay-cdn'); ?></summary>
        <p><?php esc_html_e('If someone was locked out after too many failed sign-ins, enter their connection IP below. Releasing the block resets their failed attempts so they can try again. People on the same network may share an IP.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p><?php esc_html_e('For a block you set yourself, open Currently blocked and choose End timed block or Remove exact block on the matching row.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <?php activity_form_start('unblock', $args, 'er-release-form'); ?>
        <label for="er-release-ip"><?php esc_html_e('Connection IP address', 'thinkio-labs-edge-relay-cdn'); ?></label>
        <div><input id="er-release-ip" name="value" type="text" required spellcheck="false" autocapitalize="none" placeholder="192.0.2.10" value="<?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- A validated optional address only prefills the field.
            echo esc_attr(isset($_GET['target']) && is_string($_GET['target']) ? address(sanitize_text_field(wp_unslash($_GET['target']))) : '');
        ?>"><button class="button" type="submit"><?php esc_html_e('Release sign-in block', 'thinkio-labs-edge-relay-cdn'); ?></button></div>
        </form>
    </details>

    <div class="er-activity-toolbar" id="er-activity-list" tabindex="-1">
        <nav class="er-activity-views" aria-label="<?php esc_attr_e('Activity views', 'thinkio-labs-edge-relay-cdn'); ?>">
        <?php foreach ($views as $view=>$label) :
            $number = count(activity_view_groups($groups,$view));
            $url = add_query_arg('er_remember',wp_create_nonce('er_activity_view_'.$view),activity_list_url(['view'=>$view,'activity_page'=>1]+$args));
            ?>
            <a href="<?php echo esc_url($url.'#er-activity-list'); ?>" <?php if ($args['view']===$view) { echo 'aria-current="page"'; } ?>><?php echo esc_html($label); ?> <span><?php echo esc_html(number_format_i18n($number)); ?></span></a>
        <?php endforeach; ?>
        </nav>
        <a href="<?php echo esc_url(page_url('security', 'access')); ?>"><?php esc_html_e('Manage IP rules', 'thinkio-labs-edge-relay-cdn'); ?></a>
    </div>
    <div class="er-table-scroll" role="region" aria-label="<?php esc_attr_e('Security activity', 'thinkio-labs-edge-relay-cdn'); ?>" tabindex="0">
        <table class="widefat striped er-activity-table">
            <thead><tr>
                <th scope="col"><span class="er-ip-heading"><?php esc_html_e('Connection IP', 'thinkio-labs-edge-relay-cdn'); ?></span><span class="er-activity-mobile-label" aria-hidden="true"><?php esc_html_e('Sort by', 'thinkio-labs-edge-relay-cdn'); ?></span></th>
                <?php activity_sort_heading('seen', __('Last seen', 'thinkio-labs-edge-relay-cdn'), $args); ?>
                <?php activity_sort_heading('count', $args['view']==='missing' ? __('Hits','thinkio-labs-edge-relay-cdn') : __('Events','thinkio-labs-edge-relay-cdn'), $args); ?>
                <th scope="col"><?php esc_html_e('Current access', 'thinkio-labs-edge-relay-cdn'); ?></th>
                <th scope="col"><?php esc_html_e('Actions', 'thinkio-labs-edge-relay-cdn'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $row) :
                $ip = $row['ip'];
                $automatic = $row['automatic'];
                $can_block = $ip && $ip !== current_ip() && ip_rules_enabled($cfg) && $row['rule'] === '';
                $has_actions = $row['exact'] || $can_block || $row['until'] || $row['page_until'] || $row['submission_until'] || $automatic || $row['rule'] === 'deny';
                $status = __('Allowed', 'thinkio-labs-edge-relay-cdn');
                if (!$ip) { $status = __('Unknown', 'thinkio-labs-edge-relay-cdn'); }
                elseif ($row['rule'] === 'allow') { $status = __('Allowlisted', 'thinkio-labs-edge-relay-cdn'); }
                elseif ($row['access'] === 'deny') { $status = __('Blocked by rule', 'thinkio-labs-edge-relay-cdn'); }
                elseif ($row['access'] === 'pages') {
                    $status = $row['submission_until'] ? __('Page and sign-in submission limits', 'thinkio-labs-edge-relay-cdn') : __('Page request limit', 'thinkio-labs-edge-relay-cdn');
                }
                elseif ($row['access'] === 'submissions') { $status = __('Sign-in submission limit', 'thinkio-labs-edge-relay-cdn'); }
                elseif ($row['access'] === 'temporary') {
                    $status = $row['until'] && ip_rules_enabled($cfg) ? __('Timed block', 'thinkio-labs-edge-relay-cdn') : __('Sign-in block', 'thinkio-labs-edge-relay-cdn');
                }
                ?>
                <tr>
                    <td>
                        <?php if ($ip) : ?><code><?php echo esc_html($ip); ?></code>
                        <?php else : ?><?php esc_html_e('IP not recorded', 'thinkio-labs-edge-relay-cdn'); ?><small><?php echo esc_html($row['reference']); ?></small><?php endif; ?>
                        <?php if ($row['events']) : ?><small><?php echo esc_html(activity_label($row['events'][0]['event'])); ?></small><?php endif; ?>
                        <?php if (count($row['events']) > 1) : ?>
                        <details class="er-activity-events">
                            <summary><?php esc_html_e('Event totals and last seen', 'thinkio-labs-edge-relay-cdn'); ?></summary>
                            <ul><?php foreach ($row['events'] as $event) : ?>
                                <li><strong><?php echo esc_html(activity_label($event['event'])); ?></strong><small><?php echo esc_html(wp_date($date_format, $event['time'])); ?> · <?php
                                /* translators: %s is the number of occurrences in this event group. */
                                printf(esc_html(_n('%s event', '%s events', $event['count'], 'thinkio-labs-edge-relay-cdn')), esc_html(number_format_i18n($event['count'])));
                                ?></small></li>
                            <?php endforeach; ?></ul>
                        </details>
                        <?php endif; ?>
                        <?php foreach ($row['events'] as $event) :
                            if ($event['event']!=='Page missing') { continue; }
                            $samples=$paths[$ip]??[];
                            $other=max(0,$event['count']-array_sum($samples));
                            ?>
                            <details class="er-activity-events er-missing-paths">
                                <summary><?php esc_html_e('Requested paths','thinkio-labs-edge-relay-cdn'); ?></summary>
                                <ul>
                                    <?php foreach ($samples as $path=>$hits) : ?>
                                        <li><code dir="ltr"><?php echo esc_html($path); ?></code> <strong>× <?php echo esc_html(number_format_i18n($hits)); ?></strong></li>
                                    <?php endforeach; ?>
                                    <?php if ($other) : ?><li><?php esc_html_e('Other or unavailable paths','thinkio-labs-edge-relay-cdn'); ?> <strong>× <?php echo esc_html(number_format_i18n($other)); ?></strong></li><?php endif; ?>
                                </ul>
                                <small><?php esc_html_e('Up to ten paths. Older records, sensitive paths and query strings have limited detail.', 'thinkio-labs-edge-relay-cdn'); ?></small>
                            </details>
                        <?php endforeach; ?>
                        <?php if ($ip) : ?>
                        <details class="er-activity-events er-ip-lookup" data-ip="<?php echo esc_attr($ip); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('edge_relay_ip_'.$ip)); ?>" data-error="<?php esc_attr_e('Lookup unavailable. Reload the page and try again.', 'thinkio-labs-edge-relay-cdn'); ?>" data-wait="<?php esc_attr_e('Checking the network and hostname…','thinkio-labs-edge-relay-cdn'); ?>">
                            <summary><?php esc_html_e('IP details','thinkio-labs-edge-relay-cdn'); ?></summary>
                            <p><?php esc_html_e('Look up this IP using IPWhois and DNS. The address is shared for this check. Results are cached for up to 24 hours.', 'thinkio-labs-edge-relay-cdn'); ?> <a href="https://ipwhois.io/privacy" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Privacy policy','thinkio-labs-edge-relay-cdn'); ?></a></p>
                            <button type="button" class="button button-small" hidden><?php esc_html_e('Look up IP','thinkio-labs-edge-relay-cdn'); ?></button>
                            <div role="status" aria-live="polite"></div>
                            <small><?php esc_html_e('A shared network or proxy can represent more than one visitor.', 'thinkio-labs-edge-relay-cdn'); ?></small>
                        </details>
                        <?php endif; ?>
                    </td>
                    <td><span class="er-activity-mobile-label" aria-hidden="true"><?php esc_html_e('Last seen', 'thinkio-labs-edge-relay-cdn'); ?></span><?php echo $row['seen'] ? esc_html(wp_date($date_format, $row['seen'])) : esc_html__('No recorded event', 'thinkio-labs-edge-relay-cdn'); ?></td>
                    <td class="er-activity-count"><span class="er-activity-mobile-label" aria-hidden="true"><?php esc_html_e('Count', 'thinkio-labs-edge-relay-cdn'); ?></span><?php echo esc_html(number_format_i18n($row['count'])); ?></td>
                    <td><span class="er-access-state<?php if ($row['blocked']) { echo ' er-access-blocked'; } ?>"><?php echo esc_html($status); ?></span>
                        <?php if ($row['until']) : ?><small><?php echo esc_html(block_end_text($row['until'])); ?></small><?php endif; ?>
                    </td>
                    <td class="<?php echo $has_actions ? 'er-activity-row-actions' : 'er-activity-no-actions'; ?>"><?php
                        if ($row['page_until']) { activity_button('release_pages', $ip, __('Release page limit', 'thinkio-labs-edge-relay-cdn'), $args); }
                        if ($row['submission_until']) { activity_button('release_submissions', $ip, __('Release sign-in submission limit', 'thinkio-labs-edge-relay-cdn'), $args); }
                        if ($automatic) { activity_button('unblock', $ip, __('Release sign-in block', 'thinkio-labs-edge-relay-cdn'), $args); }
                        if ($row['until']) { activity_button('end_timed', $ip, __('End timed block', 'thinkio-labs-edge-relay-cdn'), $args); }
                        if ($row['exact']) {
                            activity_button('remove_ip', $ip, __('Remove exact block', 'thinkio-labs-edge-relay-cdn'), $args);
                        } elseif ($can_block) {
                            echo '<details class="er-row-block"><summary>' . ($row['blocked'] ? esc_html__('Set a manual block', 'thinkio-labs-edge-relay-cdn') : esc_html__('Block IP', 'thinkio-labs-edge-relay-cdn')) . '</summary>';
                            /* translators: %s is the connection IP address. */
                            echo '<p>' . esc_html(sprintf(__('Choose a block for %s. A new timer starts now and replaces its previous deadline.', 'thinkio-labs-edge-relay-cdn'), $ip)) . '</p>';
                            activity_button('block_1h', $ip, __('Block for 1 hour', 'thinkio-labs-edge-relay-cdn'), $args);
                            activity_button('block_24h', $ip, __('Block for 24 hours', 'thinkio-labs-edge-relay-cdn'), $args);
                            activity_button('block_ip', $ip, __('Block until I remove it', 'thinkio-labs-edge-relay-cdn'), $args);
                            echo '</details>';
                        }
                        if ($row['rule'] === 'deny' && !$row['exact']) { esc_html_e('Managed by a network rule', 'thinkio-labs-edge-relay-cdn'); }
                    ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) : ?>
                <tr><td colspan="5"><?php echo $args['view'] === 'blocked' ? esc_html__('No blocked connections to show.', 'thinkio-labs-edge-relay-cdn') : esc_html__('No events in this view for the selected history period.', 'thinkio-labs-edge-relay-cdn'); ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total) : ?>
    <div class="er-activity-footer">
        <span><?php
            /* translators: 1: first displayed connection, 2: last displayed connection, 3: total in this view. */
            printf(esc_html(_n('%1$s–%2$s of %3$s connection', '%1$s–%2$s of %3$s connections', $total, 'thinkio-labs-edge-relay-cdn')), esc_html(number_format_i18n($offset + 1)), esc_html(number_format_i18n($offset + count($rows))), esc_html(number_format_i18n($total)));
        ?></span>
        <?php if ($pages > 1) : ?>
        <nav aria-label="<?php esc_attr_e('Activity pages', 'thinkio-labs-edge-relay-cdn'); ?>"><?php
            echo wp_kses_post(paginate_links([
                'base' => activity_list_url(['activity_page' => 1] + $args) . '%_%',
                'format' => '&activity_page=%#%', 'current' => $args['activity_page'], 'total' => $pages,
                'mid_size' => 1, 'add_fragment' => '#er-activity-list',
                'prev_text' => __('Previous', 'thinkio-labs-edge-relay-cdn'), 'next_text' => __('Next', 'thinkio-labs-edge-relay-cdn'),
                'before_page_number' => '<span class="screen-reader-text">' . esc_html__('Page', 'thinkio-labs-edge-relay-cdn') . ' </span>',
            ]));
        ?></nav>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <details class="er-activity-tool er-activity-erase">
        <summary><?php esc_html_e('Erase activity', 'thinkio-labs-edge-relay-cdn'); ?></summary>
        <p><?php esc_html_e('This permanently clears all views, saved paths and IP lookup results. Existing IP rules and sign-in blocks still apply.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <?php activity_form_start('forget', $args, 'er-erase-form'); ?>
            <label><input type="checkbox" name="confirmed" value="1" required> <?php esc_html_e('I want to erase all recorded security activity.', 'thinkio-labs-edge-relay-cdn'); ?></label>
            <button class="button" type="submit"><?php esc_html_e('Erase activity', 'thinkio-labs-edge-relay-cdn'); ?></button>
        </form>
    </details>
</div>
<?php
}
