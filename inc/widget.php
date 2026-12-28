<?php
namespace EdgeRelay\Suite;
use EdgeRelay\Objects as OC;
defined('ABSPATH') || exit;

require_once __DIR__ . '/widget-icons.php';

function widget_labels() {
    $labels = [
        'redis'=>__('Redis Object Cache','thinkio-labs-edge-relay-cdn'),
        'page'=>__('Page Cache','thinkio-labs-edge-relay-cdn'),
        'cdn'=>__('CDN delivery','thinkio-labs-edge-relay-cdn'),
    ];
    if (has_filter('edge_relay_widget_statistics')) {
        $labels['speed'] = __('Homepage test','thinkio-labs-edge-relay-cdn');
        $labels['image'] = __('Images','thinkio-labs-edge-relay-cdn');
    }
    $labels['security'] = __('Security','thinkio-labs-edge-relay-cdn');
    $labels['database'] = __('Database','thinkio-labs-edge-relay-cdn');
    $labels['tools'] = __('Speed tools','thinkio-labs-edge-relay-cdn');
    return $labels;
}

add_action('admin_post_edge_relay_widget_sections', static function () {
    require_manager();
    check_admin_referer('edge_relay_widget_sections');
    $keys = array_keys(widget_labels());
    $selected = isset($_POST['show']) && is_array($_POST['show']) ? array_map('sanitize_key', wp_unslash($_POST['show'])) : [];
    $visible = array_intersect($keys, $selected);
    if ('POST' !== request_value('REQUEST_METHOD') || !$visible || !\EdgeRelay\dashboard_widget_visible()) {
        wp_die(esc_html__('Choose at least one section.', 'thinkio-labs-edge-relay-cdn'), '', ['response'=>400]);
    }
    $prior = (array) get_option('edge_relay_widget_hidden', []);
    $hidden = array_diff(array_unique(array_merge($prior, $keys)), $visible);
    update_option('edge_relay_widget_hidden', array_values($hidden), false);
    wp_safe_redirect(admin_url('index.php#edge_relay_dashboard'));
    exit;
});

function widget_redis($with_clear = false) {
    $online = (bool) OC\store();
    $values = $online ? OC\last_hour() : null;
    $cleared = $online ? OC\store()->last_clear() : 0;
    $total = $values ? array_sum($values) : 0;
    $notice = '';
    if (!$online) {
        $notice = __('Redis is unavailable. Check the connection in Object Cache.', 'thinkio-labs-edge-relay-cdn');
    } elseif (null === $values) {
        $notice = __('Redis is connected, but the statistics could not be read. Check Redis hash permissions.', 'thinkio-labs-edge-relay-cdn');
    } elseif (!$values) {
        $notice = __('Waiting for Redis readings. If counts stay empty after several visits, check Redis hash permissions.', 'thinkio-labs-edge-relay-cdn');
    } elseif (!$total) {
        $notice = __('No Redis lookups in this period. A hit rate needs at least one lookup.', 'thinkio-labs-edge-relay-cdn');
    }
    $metrics = [
        [__('Redis hit rate', 'thinkio-labs-edge-relay-cdn'), $total ? number_format_i18n(100 * $values[0] / $total, 1) . '%' : '—'],
        [__('Cache hits', 'thinkio-labs-edge-relay-cdn'), $values ? number_format_i18n($values[0]) : '—'],
        [__('Cache misses', 'thinkio-labs-edge-relay-cdn'), $values ? number_format_i18n($values[1]) : '—'],
    ];
    ?>
    <section class="redis <?php echo esc_attr(!$online ? 'offline' : ($total ? '' : 'waiting')); ?>">
        <div class="r-head">
            <?php widget_icon('redis'); ?>
            <h3><?php esc_html_e('Redis Object Cache','thinkio-labs-edge-relay-cdn'); ?></h3>
            <span class="redis-connection"><i class="dot"></i><?php echo esc_html($online ? __('Connected','thinkio-labs-edge-relay-cdn') : __('Offline','thinkio-labs-edge-relay-cdn')); ?></span>
            <div class="rtime"><?php widget_icon('clock',14); ?><span data-er-window><?php echo esc_html($cleared > time() - HOUR_IN_SECONDS ? __('Since last clear','thinkio-labs-edge-relay-cdn') : __('Last hour','thinkio-labs-edge-relay-cdn')); ?></span></div>
            <?php if ($with_clear && $online && OC\can_clear()) { OC\quick_clear(); } ?>
        </div>
        <dl class="nums">
            <?php foreach ($metrics as $index => [$label, $value]) : ?>
                <div class="figure">
                    <dt><?php echo esc_html($label); ?>
                    <?php if (!$index) : ?>
                        <button type="button" class="help" aria-label="<?php esc_attr_e('How is Redis hit rate calculated?', 'thinkio-labs-edge-relay-cdn'); ?>" aria-controls="er-widget-rate" aria-expanded="false"><?php widget_icon('info',14); ?></button>
                    <?php endif; ?></dt>
                    <dd><?php echo esc_html($value); ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <div hidden class="hint" id="er-widget-rate">
            <?php if ($total) {
                /* translators: 1: hits, 2: total Redis lookups. */
                echo '<b data-er-rate-detail>' . esc_html(sprintf(__('%1$s of %2$s lookups found data in Redis.', 'thinkio-labs-edge-relay-cdn'), number_format_i18n($values[0]), number_format_i18n($total))) . '</b> ';
            }
            esc_html_e('Hit rate is hits divided by all Redis lookups. A miss means WordPress had to look elsewhere. Reads served from PHP memory are excluded.', 'thinkio-labs-edge-relay-cdn'); ?>
            <?php echo esc_html(has_action('edge_relay_object_report') ? __('The summary uses the latest twelve five-minute intervals, including the current one.', 'thinkio-labs-edge-relay-cdn') : __('The summary uses the latest sixty one-minute intervals, including the current one.', 'thinkio-labs-edge-relay-cdn')); ?>
            <a href="<?php echo esc_url(OC\url()); ?>"><?php esc_html_e('Open Object Cache','thinkio-labs-edge-relay-cdn'); ?></a>
        </div>
        <?php if ($online) { OC\clear_note($cleared, HOUR_IN_SECONDS); } ?>
        <?php if ($notice) : ?><div class="hint" data-er-sample-message><?php echo esc_html($notice); ?>
            <?php if (!$online) : ?><a href="<?php echo esc_url(OC\url('connection')); ?>"><?php esc_html_e('Open connection settings','thinkio-labs-edge-relay-cdn'); ?></a><?php endif; ?>
        </div><?php endif; ?>
    </section>
    <?php
}

// Bound the work on Dashboard Home. Only count unexpired files in the current generation.
function widget_page_count() {
    $count = 0;
    $generation = epoch();
    $until = microtime(true) + 0.025;
    $checked = 0;
    try {
        foreach (cache_files('pages') as $entry) {
            if (++$checked > 300 || microtime(true) >= $until) { return null; }
            $file = $entry->getPathname();
            if (!is_readable($file)) { continue; }
            $meta = read_record($file, false);
            if (empty($meta['generation']) || $meta['expires'] <= time() || !is_string($meta['path'])) { continue; }
            $version = path_version($meta['path'], false, true);
            if ($version && $meta['generation'] === page_generation($generation, $version)) { ++$count; }
        }
    } catch (\Throwable $ignored) { return null; }
    return $count;
}

function widget_blocks() {
    global $wpdb;
    if ('1' !== get_option('edge_relay_security_schema')) { return null; }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Read only the current count, never individual IPs.
    $number = $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE scope=%s AND blocked_until>%d', $wpdb->prefix . 'edge_relay_limits', 'signin', time()));
    return null === $number ? null : (int) $number;
}

function widget_sections($hidden) {
    $cfg = conf();
    $rows = [];
    $master = \EdgeRelay\dashboard_widget_visible();
    $stats = $master ? apply_filters('edge_relay_widget_statistics', []) : [];
    $today = $stats['today'] ?? [];
    $on = __('On','thinkio-labs-edge-relay-cdn');
    $off = __('Off','thinkio-labs-edge-relay-cdn');
    if ($master && (OC\store() || ('ours' === OC\owner() && 'paused' !== OC\state()))) { $rows['redis'] = []; }
    if (($master && $cfg['page']) || local_widget_visible()) {
        $count = $cfg['page'] && !isset($hidden['page']) ? widget_page_count() : null;
        $row = ['value'=>$cfg['page'] ? $on : $off];
        if (null !== $count) {
            /* translators: %s: number of saved public page copies. */
            $row['value'] = sprintf(1 === $count ? __('%s page cached','thinkio-labs-edge-relay-cdn') : __('%s pages cached','thinkio-labs-edge-relay-cdn'), number_format_i18n($count));
            $row['count_label'] = true;
        }
        if ($today && $cfg['page'] && ($today['hit'] || $today['miss'])) {
            $sample = $stats['sample'] > 1;
            /* translators: %s: page cache hits recorded today. */
            $row['value'] = sprintf($sample ? __('%s sampled hits today','thinkio-labs-edge-relay-cdn') : __('%s hits today','thinkio-labs-edge-relay-cdn'), number_format_i18n($today['hit']));
            unset($row['count_label']);
            if (null !== $count) { $row['pairs'][] = [__('Pages cached now','thinkio-labs-edge-relay-cdn'), number_format_i18n($count), true]; }
            $row['pairs'][] = [__('Page Cache misses today','thinkio-labs-edge-relay-cdn'), number_format_i18n($today['miss'])];
            $row['pairs'][] = [__('Page Cache hit rate today','thinkio-labs-edge-relay-cdn'), number_format_i18n(100 * $today['hit'] / ($today['hit'] + $today['miss']), 1) . '%'];
            if ($sample) {
                /* translators: %d: sampling interval. */
                $row['note'] = sprintf(__('Counts include about one in %d eligible requests. They are not projected totals.', 'thinkio-labs-edge-relay-cdn'), $stats['sample']);
            }
        } elseif ($cfg['page']) {
            $test = get_transient('edge_relay_last_cache_test_' . get_current_user_id());
            if (!empty($test[0])) { $row['pairs'][] = [__('Last Page Cache test','thinkio-labs-edge-relay-cdn'), $test[0]]; }
            /* translators: %s: time in seconds. */
            $row['pairs'][] = [__('Cache lifetime','thinkio-labs-edge-relay-cdn'), sprintf(__('%s seconds','thinkio-labs-edge-relay-cdn'),number_format_i18n($cfg['ttl']))];
        }
        if (!local_widget_visible()) {
            $row['link'] = [page_url('cache','delivery'),__('Open Page Cache settings','thinkio-labs-edge-relay-cdn')];
            $row['note'] = ($row['note'] ?? '') . ' ' . __('A hit serves a saved public page. One page can have several cached copies.', 'thinkio-labs-edge-relay-cdn');
        }
        $rows['page'] = $row;
    }
    if (!$master) { return $rows; }
    $id = \EdgeRelay\active();
    if ($id) {
        [$status,$rewriting] = cdn_delivery_status($id);
        $provider = \EdgeRelay\providers()[$id] ?? $status;
        $rows['cdn'] = ['value'=>$rewriting ? ('cloudfront' === $id ? 'CloudFront' : $provider) : $status, 'dot'=>$rewriting];
    }
    if (isset($stats['latest'])) {
        $latest = $stats['latest'];
        $base = $stats['baseline'];
        $row = ['value'=>$latest ? __('Test failed','thinkio-labs-edge-relay-cdn') : __('Waiting for test','thinkio-labs-edge-relay-cdn')];
        if (!empty($latest['ok']) && isset($latest['ms'])) {
            $row['value'] = number_format_i18n($latest['ms']) . ' ms';
            if (!empty($base['ok']) && isset($base['ms']) && $base['time'] < $latest['time']) {
                $delta = (int) round($base['ms']) - (int) round($latest['ms']);
                /* translators: %s: difference between two server response times. */
                $row['value'] = !$delta ? __('No change','thinkio-labs-edge-relay-cdn') : sprintf($delta > 0 ? __('%s ms faster','thinkio-labs-edge-relay-cdn') : __('%s ms slower','thinkio-labs-edge-relay-cdn'), number_format_i18n(abs($delta)));
                $row['positive'] = $delta > 0;
                $row['pairs'][] = [__('Baseline response','thinkio-labs-edge-relay-cdn'), number_format_i18n($base['ms']) . ' ms'];
            }
            $row['pairs'][] = [__('Latest response','thinkio-labs-edge-relay-cdn'), number_format_i18n($latest['ms']) . ' ms'];
        }
        if (isset($latest['time'])) { $row['pairs'][] = [__('Last test','thinkio-labs-edge-relay-cdn'),wp_date('M j, H:i',$latest['time'])]; }
        $row['note'] = __('This test measures the homepage HTML response from the server. Visitor load times vary.', 'thinkio-labs-edge-relay-cdn');
        $row['link'] = [page_url('tools','delivery-watch'),__('Delivery monitoring','thinkio-labs-edge-relay-cdn')];
        $rows['speed'] = $row;
    }
    if ($today && ($cfg['auto_media'] || $today['files'])) {
        /* translators: %s: reduction in file size. */
        $rows['image'] = ['value'=>sprintf(__('%s saved today','thinkio-labs-edge-relay-cdn'), $today['image'] ? size_format($today['image'],1) : '0 B'),
            'pairs'=>[[__('Files optimized today','thinkio-labs-edge-relay-cdn'),number_format_i18n($today['files'])]],
            'note'=>__('This is the reduction in image file size from optimization. It excludes downloads and bandwidth estimates.', 'thinkio-labs-edge-relay-cdn'),
            'link'=>[page_url('media','images'),__('Image optimization','thinkio-labs-edge-relay-cdn')]];
    }
    $login = Login\enabled();
    if ($cfg['monitor'] || $cfg['autoblock'] || $login) {
        $blocks = $cfg['autoblock'] && !isset($hidden['security']) ? widget_blocks() : null;
        $row = ['value'=>$on, 'pairs'=>[
            [__('Security monitoring','thinkio-labs-edge-relay-cdn'),$cfg['monitor'] ? $on : $off],
            [__('Sign-in protection','thinkio-labs-edge-relay-cdn'),$cfg['autoblock'] ? $on : $off],
            [__('Hide Admin Login','thinkio-labs-edge-relay-cdn'),$login ? $on : $off]],
            'link'=>[page_url('security','activity'),__('Security activity','thinkio-labs-edge-relay-cdn')]];
        if (null !== $blocks) {
            /* translators: %s: number of temporary sign-in blocks. */
            $row['value'] = sprintf(1 === $blocks ? __('%s temporary block','thinkio-labs-edge-relay-cdn') : __('%s temporary blocks','thinkio-labs-edge-relay-cdn'), number_format_i18n($blocks));
            $row['note'] = __('Temporary sign-in blocks expire automatically.', 'thinkio-labs-edge-relay-cdn');
        }
        $rows['security'] = $row;
    }
    $counts = get_transient('edge_relay_candidate_counts');
    $scheduled = paid_maintenance() && 'off' !== $cfg['cleanup_cycle'] && !empty($cfg['cleanup_ids']);
    if (is_array($counts) || $scheduled) {
        $row = ['value'=>__('Scheduled','thinkio-labs-edge-relay-cdn'),'link'=>[page_url('database','cleanup'),__('Review cleanup','thinkio-labs-edge-relay-cdn')]];
        if (is_array($counts)) {
            $labels = categories();
            $counts = array_map('absint',array_intersect_key($counts,$labels));
            arsort($counts,SORT_NUMERIC);
            $n = array_sum($counts);
            /* translators: %s: cleanup candidates in the last review. */
            $row['value'] = sprintf(1 === $n ? __('%s item to review','thinkio-labs-edge-relay-cdn') : __('%s items to review','thinkio-labs-edge-relay-cdn'),number_format_i18n($n));
            foreach (array_filter($counts) as $key=>$count) { $row['pairs'][] = [$labels[$key],number_format_i18n($count)]; }
        }
        $row['note'] = __('Review candidates in Database before removing anything. Some categories may overlap.', 'thinkio-labs-edge-relay-cdn');
        $rows['database'] = $row;
    }
    $tools = [];
    $names = [
        'minify_html'=>__('Minify HTML','thinkio-labs-edge-relay-cdn'),
        'css_min'=>__('Minify CSS','thinkio-labs-edge-relay-cdn'),
        'js_min'=>__('Minify JavaScript','thinkio-labs-edge-relay-cdn'),
        'lazy'=>__('Lazy loading','thinkio-labs-edge-relay-cdn'),
        'widgets'=>__('Widget cache','thinkio-labs-edge-relay-cdn'),
        'auto_media'=>__('Optimize new uploads','thinkio-labs-edge-relay-cdn'),
    ];
    foreach ($names as $key=>$label) {
        if (!empty($cfg[$key]) && 'off' !== $cfg[$key]) { $tools[] = $label; }
    }
    if ($tools) {
        /* translators: %s: number of speed tools enabled. */
        $rows['tools'] = ['value'=>sprintf(__('%s enabled','thinkio-labs-edge-relay-cdn'),number_format_i18n(count($tools))),'list'=>$tools];
    }
    return $rows;
}

function widget_row($key, $label, $row) {
    ?>
    <div class="row">
        <button type="button" class="toggle-row" aria-controls="er-w-<?php echo esc_attr($key); ?>" aria-expanded="false">
            <?php widget_icon($key,18,'ico'); ?>
            <span class="rowname"><?php echo esc_html($label); ?></span>
            <span class="val"><?php if (!empty($row['dot'])) { echo '<span class="dot"></span>'; } ?>
                <span<?php if (!empty($row['positive'])) { echo ' class="positive"'; } if (!empty($row['count_label'])) { echo ' data-er-page-label'; } ?>><?php echo esc_html($row['value']); ?></span>
            </span>
            <?php widget_icon('down',15,'ch'); ?>
        </button>
        <div id="er-w-<?php echo esc_attr($key); ?>" class="extra" hidden>
            <?php
            foreach ($row['pairs'] ?? [] as $pair) {
                [$name, $value] = $pair;
                echo '<div class="pair"><span>' . esc_html($name) . '</span><strong'.(!empty($pair[2])?' data-er-page-count':'').'>' . esc_html($value) . '</strong></div>';
            }
            if (!empty($row['list'])) {
                echo '<ul>';
                foreach ($row['list'] as $name) {
                    echo '<li>'; widget_icon('ok',14,'smallcheck'); echo esc_html($name) . '</li>';
                }
                echo '</ul>';
            }
            if (!empty($row['note'])) { echo '<p>' . esc_html($row['note']) . '</p>'; }
            if ('page' === $key && local_widget_visible()) { local_cache_tools(true); }
            if ('cdn' === $key) {
                [$status] = cdn_delivery_status(\EdgeRelay\active());
                echo '<div class="pair"><span>' . esc_html__('Status', 'thinkio-labs-edge-relay-cdn') . '</span><strong>' . esc_html($status) . '</strong></div>';
                delivery_card('',true);
                echo '<p>' . esc_html__('When rewriting is on, eligible asset URLs use the configured CDN hostname. Proxy mode keeps the original URLs.', 'thinkio-labs-edge-relay-cdn') . '</p>';
            }
            if (!empty($row['link'])) { echo '<a href="' . esc_url($row['link'][0]) . '">' . esc_html($row['link'][1]) . '</a>'; }
            ?>
        </div>
    </div>
    <?php
}

function widget_home() {
    if (!current_user_can('manage_options')) { return; }
    $labels = widget_labels();
    $master = \EdgeRelay\dashboard_widget_visible();
    $hidden = $master ? array_fill_keys((array) get_option('edge_relay_widget_hidden', []), true) : [];
    $rows = widget_sections($hidden);
    $shown = array_diff_key($rows, $hidden);
    $pro = has_action('edge_relay_object_report');
    ?>
    <div class="er-pulse" data-edition="<?php echo esc_attr($pro ? __('Pro','thinkio-labs-edge-relay-cdn') : __('Free','thinkio-labs-edge-relay-cdn')); ?>" data-logo="<?php echo esc_url(plugins_url('images/edge-relay.png',EDGE_RELAY_SUITE_FILE)); ?>">
        <div class="body">
            <?php
            if (local_widget_visible()) {
                $key = 'er_notice_' . get_current_user_id();
                $notice = get_transient($key);
                if ($notice) {
                    delete_transient($key);
                    admin_feedback($notice[0], $notice[1]);
                }
            }
            if (!$rows) {
                echo '<p class="none">' . esc_html__('Enable a feature in Edge Relay to see it here.', 'thinkio-labs-edge-relay-cdn') . ' <a href="' . esc_url(general_url()) . '">' . esc_html__('Open Edge Relay','thinkio-labs-edge-relay-cdn') . '</a></p>';
            } elseif (!$shown) {
                echo '<p class="none">' . esc_html__('Use Customize to show your active features.', 'thinkio-labs-edge-relay-cdn') . '</p>';
            }
            if (isset($shown['redis'])) { widget_redis(true); unset($shown['redis']); }
            ?>
            <div class="rows">
                <?php foreach ($shown as $key=>$row) { widget_row($key, $labels[$key], $row); } ?>
            </div>
            <?php if ($rows) : ?>
                <div class="foot">
                    <?php if ($shown) : ?>
                        <button type="button" class="expand" aria-expanded="false" data-open="<?php esc_attr_e('Show all details','thinkio-labs-edge-relay-cdn'); ?>" data-close="<?php esc_attr_e('Hide details','thinkio-labs-edge-relay-cdn'); ?>"><?php widget_icon('more',16); ?><span><?php esc_html_e('Show all details','thinkio-labs-edge-relay-cdn'); ?></span></button>
                    <?php endif; ?>
                    <?php if ($master) : ?>
                        <button type="button" class="customize" aria-controls="er-widget-settings" aria-expanded="false"><?php widget_icon('tune',16); esc_html_e('Customize','thinkio-labs-edge-relay-cdn'); ?></button>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($master && $rows) : ?>
            <form method="post" id="er-widget-settings" hidden class="config" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('edge_relay_widget_sections'); ?>
                <input type="hidden" name="action" value="edge_relay_widget_sections">
                <h3><?php esc_html_e('Customize widget','thinkio-labs-edge-relay-cdn'); ?></h3>
                <p><?php esc_html_e('Choose what administrators see on this site. Hiding a row keeps the feature running.', 'thinkio-labs-edge-relay-cdn'); ?></p>
                <fieldset aria-label="<?php esc_attr_e('Visible sections','thinkio-labs-edge-relay-cdn'); ?>">
                    <?php foreach ($labels as $key=>$label) : ?>
                        <label class="option">
                            <input type="checkbox" name="show[]" value="<?php echo esc_attr($key); ?>" <?php checked(isset($rows[$key]) && !isset($hidden[$key])); disabled(!isset($rows[$key])); ?>>
                            <?php widget_icon($key,17); echo esc_html($label); ?>
                            <?php if (!isset($rows[$key])) : ?><span class="tail"><?php esc_html_e('Inactive','thinkio-labs-edge-relay-cdn'); ?></span><?php endif; ?>
                        </label>
                        <?php if (!isset($rows[$key]) && !isset($hidden[$key])) : ?><input type="hidden" name="show[]" value="<?php echo esc_attr($key); ?>"><?php endif; ?>
                    <?php endforeach; ?>
                </fieldset>
                <div class="control-bar">
                    <button type="button" class="cancel"><?php esc_html_e('Cancel','thinkio-labs-edge-relay-cdn'); ?></button>
                    <button type="submit" class="primary"><?php esc_html_e('Apply','thinkio-labs-edge-relay-cdn'); ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
