<?php
namespace EdgeRelay;
use EdgeRelay\Suite as UI;
defined('ABSPATH') || exit;

function cdn_row($key, $type, $label, $value, $detail, $example = null, $choices = []) {
    UI\setting_row($key, [$type, '', $label, $detail, $choices], $value, $example);
}

function provider_button($op, $label, $detail, $primary = false) {
    echo '<div class="er-action-pair"><button type="submit" class="button' . ($primary ? ' button-primary' : '') . '" name="operation" value="' . esc_attr($op) . '">' . esc_html($label) . '</button>';
    UI\field_help($label, $detail);
    echo '</div>';
}

function render_provider_tab($names, $active_id, $message, $tab, $cfg) {
    $tips = UI\cdn_field_help();
    UI\admin_header('cdn', __('CDN','thinkio-labs-edge-relay-cdn'), null, $tab);
    $labels = [];
    foreach ($names as $id => $name) {
        $suffix = $active_id === $id ? __(' (Active)','thinkio-labs-edge-relay-cdn') : (configured_provider($id) ? __(' (Configured)','thinkio-labs-edge-relay-cdn') : '');
        $labels[$id] = $name . $suffix;
    }
    echo '<nav id="er-provider-tabs" class="er-tabs er-provider-tabs" aria-label="' . esc_attr__('CDN providers', 'thinkio-labs-edge-relay-cdn') . '">';
    UI\tab_link(settings_url(), __('Overview', 'thinkio-labs-edge-relay-cdn'), 'overview' === $tab);
    // Browse the same read-only pages as the tabs. Activation still requires a separate confirmed action.
    ?>
    <form class="er-provider-picker er-mode-specific" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="thinkiolabs-edge-relay-cdn">
        <label for="er-provider-browse"><?php esc_html_e('CDN provider', 'thinkio-labs-edge-relay-cdn'); ?></label>
        <select required name="provider" id="er-provider-browse" aria-describedby="er-provider-browse-hint">
            <option value=""><?php esc_html_e('Choose a provider', 'thinkio-labs-edge-relay-cdn'); ?></option>
            <?php foreach ($labels as $id => $label) : ?>
                <option value="<?php echo esc_attr($id); ?>" <?php selected($tab, $id); ?>><?php echo esc_html($label); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="button"><?php esc_html_e('Open settings', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <small id="er-provider-browse-hint"><?php esc_html_e('Opening settings leaves the active CDN unchanged.', 'thinkio-labs-edge-relay-cdn'); ?></small>
    </form>
    <?php
    foreach ($labels as $id => $label) {
        UI\tab_link(settings_url($id), $label, $tab === $id);
    }
    echo '</nav>';
    if ($message) {
        UI\admin_feedback($message[1] ? 'error' : 'success', $message[0]);
    }
    echo 'overview' === $tab ? '<div class="er-cdn-overview"><div class="er-stack">' : '<div class="er-columns"><div class="er-stack">';
    if ('overview' === $tab) {
        require_once __DIR__ . '/overview.php';
        if (!empty($message[3]['existing']) && isset($names[$message[3]['existing']])) {
            echo '<p><a class="button" href="' . esc_url(settings_url($message[3]['existing'])) . '">' . esc_html__('Open existing provider', 'thinkio-labs-edge-relay-cdn') . '</a></p>';
        }
        UI\delivery_card($tab);
        custom_provider_card();
        /* translators: %s is the selected CDN provider name. */
        if ($active_id) { echo '<p><a href="' . esc_url(settings_url($active_id)) . '">' . esc_html(sprintf(__('Open %s settings', 'thinkio-labs-edge-relay-cdn'), $names[$active_id])) . '</a></p>'; }
        $configured = array_filter($names, __NAMESPACE__ . '\\configured_provider', ARRAY_FILTER_USE_KEY);
        $others = $configured;
        unset($others[$active_id]);
        if ($others) {
            echo '<section class="er-card er-tools"><h2>' . esc_html__('Switch CDN','thinkio-labs-edge-relay-cdn') . '</h2><form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
            wp_nonce_field('edge_relay_select','edge_relay_select_nonce',false);
            echo '<input type="hidden" name="action" value="edge_relay_select"><div class="er-label"><label for="er-select-cdn">' . esc_html__('Saved provider','thinkio-labs-edge-relay-cdn') . '</label>';
            UI\field_help(__('Saved provider','thinkio-labs-edge-relay-cdn'), __('Choose a saved provider and click Activate this CDN to switch. Opening provider settings leaves the current selection in place.', 'thinkio-labs-edge-relay-cdn'));
            echo '</div><select id="er-select-cdn" name="provider" required><option value="">' . esc_html__('Choose a CDN','thinkio-labs-edge-relay-cdn') . '</option>';
            foreach ($others as $id=>$name) {
                echo '<option value="' . esc_attr($id) . '">' . esc_html($name) . '</option>';
            }
            echo '</select>';
            if (enabled() && isset($others['cloudfront'])) { cloudfront_check_hint(); }
            echo '<p><button class="button">' . esc_html__('Activate this CDN','thinkio-labs-edge-relay-cdn') . '</button></p></form></section>';
        }
        echo '<section class="er-card er-operations"><h2>' . esc_html__('Choose a provider', 'thinkio-labs-edge-relay-cdn') . '</h2><p>' . esc_html__('Open your provider settings, enter the delivery hostname and save. Test the hostname before choosing Activate this CDN. Use URL rewriting on Overview to pause or resume rewriting without changing the active provider.', 'thinkio-labs-edge-relay-cdn') . '</p></section>';
        configured_checks_card($configured, $message[3]['checks'] ?? []);
        echo '</div></div></div>';
        return;
    }
    echo '<form class="er-stack" id="er-provider-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    wp_nonce_field('edge_relay_settings');
    echo '<input type="hidden" name="action" value="edge_relay_save"><input type="hidden" name="provider" value="' . esc_attr($tab) . '">';
    if ($tab === 'cloudflare') {
        UI\card_start(__('Delivery mode','thinkio-labs-edge-relay-cdn'));
        cdn_row('mode', 'select', __('Cloudflare mode','thinkio-labs-edge-relay-cdn'), $cfg['mode'], $tips['mode'], null, [
            'hostname'=>__('Rewrite to an asset hostname','thinkio-labs-edge-relay-cdn'),
            'proxy'=>__('Site hostname already proxied','thinkio-labs-edge-relay-cdn'),
        ]);
        UI\card_end();
    }
    echo '<fieldset id="er-host-fields" class="er-stack"><legend class="screen-reader-text">' . esc_html__('Asset hostname settings','thinkio-labs-edge-relay-cdn') . '</legend>';
    UI\card_start(__('Delivery hostname','thinkio-labs-edge-relay-cdn'));
    [$label, $example] = UI\provider_host_spec($tab);
    cdn_row('host', 'text', $label, $cfg['host'], __('Enter the delivery hostname issued by your provider. Enter only the name, without https:// or a file path.', 'thinkio-labs-edge-relay-cdn'), $example);
    if (offers_custom_hostname($tab)) {
        cdn_row('alias', 'text', __('Custom delivery hostname','thinkio-labs-edge-relay-cdn'), $cfg['alias'], $tips['alias']);
        echo '<p id="er-custom-host-note" class="er-dependency" hidden>' . esc_html__('The custom delivery hostname is in use. Clear it to use the provider hostname.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    UI\card_end();
    echo '<div class="er-deep er-stack">';
    UI\card_start(__('Asset rules','thinkio-labs-edge-relay-cdn'));
    foreach (['extensions'=>__('File extensions','thinkio-labs-edge-relay-cdn'), 'dirs'=>__('Include directories','thinkio-labs-edge-relay-cdn'), ASSET_EXCLUSION_KEY=>__('Exclude asset URL fragments','thinkio-labs-edge-relay-cdn'), 'pages'=>__('Exclude pages','thinkio-labs-edge-relay-cdn')] as $key=>$label) {
        cdn_row($key, 'lines', $label, $cfg[$key], $tips[$key]);
    }
    UI\card_end();
    UI\card_start(__('Rewrite options','thinkio-labs-edge-relay-cdn'));
    $root = shared_content_root();
    if ('' !== $root) {
        echo '<input type="hidden" name="content_root" value="' . esc_attr($root) . '">';
        cdn_row('shared_content', 'bool', __('Rewrite shared WordPress content', 'thinkio-labs-edge-relay-cdn'),
            ($cfg['shared_content'] ?? '') === $root,
            __('Enable only if this CDN serves the displayed directory. A different content URL needs new approval.', 'thinkio-labs-edge-relay-cdn'));
        echo '<p class="er-hint"><code>' . esc_html($root) . '</code></p>';
    }
    foreach (['relative'=>__('Rewrite root-relative URLs','thinkio-labs-edge-relay-cdn'), 'skip_query'=>__('Skip URLs containing a query string','thinkio-labs-edge-relay-cdn'), 'skip_login'=>__('Skip signed-in visitors','thinkio-labs-edge-relay-cdn'), 'skip_https'=>__('Skip HTTPS page requests','thinkio-labs-edge-relay-cdn')] as $key=>$label) {
        cdn_row($key, 'bool', $label, $cfg[$key], $tips[$key]);
    }
    UI\card_end();
    echo '</div>';
    echo '<details class="er-card er-disclosure"><summary>' . esc_html__('Test delivery settings','thinkio-labs-edge-relay-cdn') . '</summary><div class="er-rows">';
    echo '<p class="er-hint">' . esc_html__('Enter a page path and one asset from that page. Choose Show resulting URL to preview the current form values, or Test hostname to request a real WordPress stylesheet over HTTPS.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    cdn_row('preview_page','text',__('Example page path','thinkio-labs-edge-relay-cdn'),$cfg['preview_page'] ?? '/', $tips['preview_page'], '/booking/');
    cdn_row('preview_asset','text',__('Example asset URL','thinkio-labs-edge-relay-cdn'),$cfg['preview_asset'] ?? '/wp-content/uploads/photo.webp', $tips['preview_asset'], '/wp-content/uploads/photo.webp');
    echo '<div class="er-actions er-row">';
    provider_button('preview', __('Show resulting URL','thinkio-labs-edge-relay-cdn'), $tips['preview']);
    provider_button('test', __('Test hostname','thinkio-labs-edge-relay-cdn'), $tips['test']);
    echo '</div></div></details></fieldset>';
    if ($tab === 'cloudflare') {
        echo '<section class="er-card er-operations" id="er-proxy-note" hidden><h2>' . esc_html__('Proxied site','thinkio-labs-edge-relay-cdn') . '</h2><p>' . esc_html__('Cloudflare serves assets at their original URLs. Choose hostname rewriting to use the asset rules and hostname test.', 'thinkio-labs-edge-relay-cdn') . '</p></section>';
    }
    echo '<div class="er-actions">';
    if ('cloudfront' === $tab) { cloudfront_check_hint(); }
    provider_button('save', __('Save settings','thinkio-labs-edge-relay-cdn'), $tips['save'], true);
    if ($active_id === $tab) {
        provider_button('disable', __('Clear active selection','thinkio-labs-edge-relay-cdn'), $tips['disable']);
    } else {
        provider_button('activate', __('Activate this CDN','thinkio-labs-edge-relay-cdn'), $tips['activate']);
    }
    echo '</div></form>';
    echo '<div id="er-pro-delivery">';
    do_action('edge_relay_provider_tools', $tab);
    $delivery_feature = UI\pro_catalog()['cdn-test'];
    if (!UI\pro_feature_available('cdn-test', $delivery_feature, [])) {
        UI\pro_preview('cdn-test', $delivery_feature, $tab === 'cloudflare' && $cfg['mode'] === 'proxy');
    }
    echo '</div>';
    echo '</div><aside class="er-rail" aria-label="' . esc_attr__('Provider summary', 'thinkio-labs-edge-relay-cdn') . '">';
    UI\provider_summary($names, $active_id, $tab);
    echo '</aside></div></div>';
}
