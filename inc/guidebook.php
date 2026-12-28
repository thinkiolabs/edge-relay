<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** Discover the same categories and provider profiles used by the settings menus. */
function guide_catalog() {
    static $catalog;
    if (isset($catalog)) { return $catalog; }
    $templates = require dirname(__DIR__) . '/guides/catalog.php';
    $catalog = ['general-home' => $templates['general-home'], 'cdn-overview' => $templates['cdn-overview']];
    foreach (\EdgeRelay\providers() as $provider => $name) {
        $id = 'cdn-' . $provider;
        $meta = $templates[$id] ?? $templates['cdn-custom'];
        $meta[1] = $provider;
        $meta[3] = $name;
        $catalog[$id] = $meta;
    }
    foreach (sections() as $area => [$category, $tabs]) {
        foreach ($tabs as $tab => $label) {
            $id = $area . '-' . $tab;
            if (isset($templates[$id])) {
                $catalog[$id] = [$area, $tab, $category, $id==='object-cache-overview'?$templates[$id][3]:$label, $templates[$id][4]];
            }
        }
    }
    $catalog['pro-home'] = $templates['pro-home'];
    $catalog['support-home'] = $templates['support-home'];
    $catalog['support-multisite'] = $templates['support-multisite'];
    return $catalog;
}

function guide_rows($id) {
    static $loaded = [];
    $catalog = guide_catalog();
    if (!isset($catalog[$id])) { return []; }
    if (isset($loaded[$id])) { return $loaded[$id]; }
    [$area, $tab] = $catalog[$id];
    $provider = 'cdn' === $area && 'overview' !== $tab;
    $template = $provider && !isset(\EdgeRelay\PROVIDERS[$tab]) ? 'cdn-custom' : $id;
    $rows = require dirname(__DIR__) . '/guides/' . $template . '.php';
    if ('support-home' === $id) {
        $rows = apply_filters('edge_relay_support_guide_rows', $rows);
    } elseif ('support-multisite' === $id) {
        $rows = apply_filters('edge_relay_multisite_guide_rows', $rows);
    }
    if ($provider) {
        [$label, $example] = provider_host_spec($tab);
        $rows['field-host'][0] = $label;
        $rows['field-host'][2] = sprintf($rows['field-host'][2], $example);
        if (\EdgeRelay\offers_custom_hostname($tab) && empty($rows['field-alias'])) {
            $rows['field-alias'] = guide_rows('cdn-bunny')['field-alias'];
        }
    }
    $loaded[$id] = $rows;
    return $rows;
}

function guide_url($id, $anchor = '') {
    return support_article_url($id) . ($anchor ? '#' . $anchor : '');
}

function guide_screen_url($id) {
    [$area, $tab] = guide_catalog()[$id];
    if ('general' === $area) { return general_url(); }
    if ('cdn' === $area) { return \EdgeRelay\settings_url('overview' === $tab ? '' : $tab); }
    return page_url($area, 'home' === $tab ? '' : $tab);
}

function guide_context_panel($area, $tab) {
    $id = $area . '-' . $tab;
    $catalog = guide_catalog();
    if ('support' === $area || !isset($catalog[$id])) { return; }
    $name = $catalog[$id][3];
    ?>
    <nav class="er-context-help" aria-label="<?php esc_attr_e('Help for this tab', 'thinkio-labs-edge-relay-cdn'); ?>">
        <a class="er-context-title" href="<?php echo esc_url(guide_url($id)); ?>" target="_blank" rel="noopener"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span><?php
            /* translators: %s is the name of the current settings tab. */
            echo esc_html(sprintf(__('%s guide', 'thinkio-labs-edge-relay-cdn'), $name)); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'thinkio-labs-edge-relay-cdn'); ?></span></a>
        <div class="er-help-options"><details><summary><?php esc_html_e('Help by section', 'thinkio-labs-edge-relay-cdn'); ?></summary><ul>
        <?php foreach (guide_rows($id) as $anchor => $row) : if (!$row[7]) { continue; } ?>
            <li><a href="<?php echo esc_url(guide_url($id, $anchor)); ?>" target="_blank" rel="noopener"><?php echo esc_html($row[0]); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'thinkio-labs-edge-relay-cdn'); ?></span></a></li>
        <?php endforeach; ?></ul></details>
        <a href="<?php echo esc_url(page_url('support')); ?>" target="_blank" rel="noopener"><?php esc_html_e('Search all guides', 'thinkio-labs-edge-relay-cdn'); ?><span class="screen-reader-text"> <?php esc_html_e('(opens in a new tab)', 'thinkio-labs-edge-relay-cdn'); ?></span></a></div>
    </nav>
    <?php
}

function guide_anchor($text, $url, $preview = false) {
    $badge = $preview ? ' <span class="er-pro-tag">' . esc_html__('Pro', 'thinkio-labs-edge-relay-cdn') . '</span>' : '';
    return '<a href="' . esc_url($url) . '">' . esc_html($text) . $badge . '</a>';
}

function guide_field_advice() {
    static $data;
    if (!isset($data)) { $data = require dirname(__DIR__) . '/guides/field-advice.php'; }
    return $data;
}

function guide_tab_intro($id) {
    static $all, $providers;
    if (!isset($all)) { $all = require dirname(__DIR__) . '/guides/first-use.php'; }
    if (isset($all[$id])) { return $all[$id]; }
    if (!isset($providers)) { $providers = require dirname(__DIR__) . '/guides/provider-intros.php'; }
    [, $tab, , $name] = guide_catalog()[$id];
    [$setup, $example] = $providers[$tab] ?? $providers['custom'];
    [$host_label, $host_example] = provider_host_spec($tab);
    $steps = [$setup];
    /* translators: 1: the provider's hostname field label; 2: an example hostname. */
    $steps[] = sprintf(__('For a separate asset hostname, enter the delivery address in %1$s. For example, %2$s shows the format. Replace it with your own address. Leave out https:// and everything after the first slash.', 'thinkio-labs-edge-relay-cdn'), $host_label, $host_example);
    if (\EdgeRelay\offers_custom_hostname($tab)) {
        $steps[] = __('Leave Custom delivery hostname empty for the first test unless the custom name already works at this provider. When filled in, it takes precedence over the provider hostname.', 'thinkio-labs-edge-relay-cdn');
    }
    if ('cloudflare' === $tab) {
        $steps[] = __('For Site hostname already proxied, save the mode and activate this CDN if needed. Your existing site URLs should remain visible. The following file-rewrite tests apply only to Rewrite to an asset hostname.', 'thinkio-labs-edge-relay-cdn');
    }
    $steps[] = __('Under Test delivery settings enter the path of a public page and the path to an image it contains. Pick Show resulting URL. Check that the address has the intended hostname and still ends with the same image path. Choose Test hostname to check an actual core stylesheet request.', 'thinkio-labs-edge-relay-cdn');
    $steps[] = __('Choose Save settings. To switch the site to this profile choose Activate this CDN. Check that URL rewriting is on in CDN Overview. Open the public page signed out and open the linked image to confirm that the correct picture appears.', 'thinkio-labs-edge-relay-cdn');
    return [
        /* translators: %s is the CDN provider shown in the admin tab. */
        sprintf(__('Set up %s here if you want visitors to receive files through that provider. The hostname is the site name in a file address. The origin is the server where the provider gets the original picture, video or stylesheet.', 'thinkio-labs-edge-relay-cdn'), $name),
        __('Have one real public image URL and access to the provider account that serves it. Each provider profile stores its own WordPress delivery rules. Your account, domain and HTTPS certificate must already be set up with that provider.', 'thinkio-labs-edge-relay-cdn'),
        $steps, $example,
        __('If the preview changes the address but the real image fails, open its original URL and its CDN URL separately. A different picture or a missing file can mean the service points at the wrong origin. If the real file works but the page still shows an old link, inspect the saved rules, active provider, URL rewriting and any existing page copy.', 'thinkio-labs-edge-relay-cdn'),
    ];
}

function guide_intro_html($id, $preview = false) {
    [$purpose, $before, $steps, $example, $trouble] = guide_tab_intro($id);
    $html = '<h3>' . esc_html__('Before you start', 'thinkio-labs-edge-relay-cdn') . '</h3><p>' . esc_html($before) . '</p>';
    [$area, $tab] = guide_catalog()[$id];
    if ($preview) {
        $html .= '<p class="er-guide-facts">' . esc_html__('Available in Pro. On this installation you can read the preview. The steps that apply changes require the active Pro feature.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    if (('cdn' === $area && 'overview' !== $tab) || in_array($id, ['general-home','database-cleanup','security-protection'], true)) {
        $html .= '<p class="er-guide-facts">' . esc_html__('The guide also covers optional features supplied by the separate Edge Relay Pro add-on.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    }
    if ('cdn' === $area && 'overview' !== $tab) {
        $setup = cdn_setup_guides()[$tab] ?? [];
        if ($setup) {
            $html .= '<p>' . esc_html($setup[0]) . '</p>';
            foreach (array_slice($setup, 1) as $index => $url) {
                $label = $index ? __('Additional provider guidance', 'thinkio-labs-edge-relay-cdn') : __('Official setup guidance', 'thinkio-labs-edge-relay-cdn');
                $html .= '<p><a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label) . '</a></p>';
            }
        }
    }
    $html .= '<h3>' . esc_html__('Recommended first steps', 'thinkio-labs-edge-relay-cdn') . '</h3><ol class="er-guide-steps">';
    foreach ($steps as $step) { $html .= '<li>' . esc_html($step) . '</li>'; }
    $html .= '</ol><h3>' . esc_html__('Example and expected result', 'thinkio-labs-edge-relay-cdn') . '</h3><p class="er-guide-example">' . esc_html($example) . '</p>';
    return $html . '<h3>' . esc_html__('If your result is different', 'thinkio-labs-edge-relay-cdn') . '</h3><p>' . esc_html($trouble) . '</p>';
}

function guide_default_value($spec) {
    [$type, $value] = $spec;
    if ('bool' === $type) { return state_label($value); }
    if ('select' === $type) { return $spec[4][$value]; }
    if ('theme' === $type && '' === $value) { return __('Use active theme', 'thinkio-labs-edge-relay-cdn'); }
    if ('' === $value) { return __('Empty', 'thinkio-labs-edge-relay-cdn'); }
    return (string) $value;
}

function guide_advice_rows($id, $anchor, $row, $specs, $groups) {
    static $by_tab;
    if (!isset($by_tab)) { $by_tab = require dirname(__DIR__) . '/guides/section-advice.php'; }
    [$area, $tab] = guide_catalog()[$id];
    $field_key = 0 === strpos($row[6], 'er-') ? substr($row[6], 3) : '';
    $keys = $groups[$row[0]] ?? ($field_key ? [$field_key] : []);
    $lines = [];
    $points = guide_field_advice();
    foreach ($keys as $key) {
        if (isset($specs[$key], $points[$key])) {
            $lines[] = [$specs[$key][2], guide_default_value($specs[$key]), $points[$key][0], $points[$key][1]];
        }
    }
    if ($lines) { return $lines; }
    $section = 'cdn' === $area && 'overview' !== $tab ? 'cdn-provider' : $id;
    if (isset($by_tab[$section][$anchor])) {
        $advice = $by_tab[$section][$anchor];
        if ('cdn-provider' === $section && 'field-extensions' === $anchor) { $advice[0] = \EdgeRelay\DEFAULTS['extensions']; }
        if ('cdn-provider' === $section && in_array($field_key, ['relative','skip_query','skip_login','skip_https'], true)) {
            $advice[0] = state_label(\EdgeRelay\DEFAULTS[$field_key]);
        }
        return [array_merge([''], $advice)];
    }
    if (isset($by_tab['shared'][$anchor])) { return [array_merge([''], $by_tab['shared'][$anchor])]; }
    if ('pro' === $area) {
        return [['', __('This directory displays the features and add-on availability for this installation.', 'thinkio-labs-edge-relay-cdn'), __('Open the feature and read its own settings guide before applying anything.', 'thinkio-labs-edge-relay-cdn'), __('Opening the listing preserves the current settings. Any operational change is made on the corresponding feature screen.', 'thinkio-labs-edge-relay-cdn')]];
    }
    if ('database' === $area && in_array($tab, ['cleanup','schedule'], true)) {
        return [['', 'schedule' === $tab ? __('This scheduled category starts unchecked.', 'thinkio-labs-edge-relay-cdn') : __('Viewing a candidate count does not remove any records.', 'thinkio-labs-edge-relay-cdn'), __('Leave this category out until you recognize the records described below and intend to remove them.', 'thinkio-labs-edge-relay-cdn'), __('Leaving it out preserves its entries. If you choose this category, the example below explains the effect on that particular data.', 'thinkio-labs-edge-relay-cdn')]];
    }
    return [];
}

function guide_article($id) {
    [$area, $tab, $category, $label, $edition] = guide_catalog()[$id];
    $rows = guide_rows($id);
    $screen = guide_screen_url($id);
    $specs = fields()[$tab] ?? [];
    if ($tab === 'schedule' && !$specs) { $specs = cleanup_schedule_preview(); }
    if ('protection' === $tab) {
        $specs['pro_window'] = ['int', 15, __('Time to count failed sign-ins (minutes)', 'thinkio-labs-edge-relay-cdn'), '', 1, 1440];
    }
    $groups = [];
    foreach (admin_field_groups()[$tab] ?? [] as $group) { $groups[$group[0]] = explode(' ', $group[1]); }
    if ('protection' === $tab) { $groups[__('Sign-in protection', 'thinkio-labs-edge-relay-cdn')][] = 'pro_window'; }
    $steps_title = __('Start here', 'thinkio-labs-edge-relay-cdn');
    $feature = pro_catalog()[$tab] ?? null;
    $preview = $feature && $feature['section'] === $area && $edition === __('Pro', 'thinkio-labs-edge-relay-cdn')
        && !pro_feature_available($tab, $feature, registered_sections());
    $sections = [['start-here', $steps_title, guide_intro_html($id, $preview)]];
    $names = []; $jumps = [];
    foreach ($rows as $anchor => $row) {
        [$name, $what, $example, $expect, $aliases, $note, $back, , $related] = $row;
        $body = '<p>' . esc_html($what) . '</p>';
        $body .= '<h3>' . esc_html__('Example', 'thinkio-labs-edge-relay-cdn') . '</h3><p class="er-guide-example">' . nl2br(esc_html($example)) . '</p>';
        $body .= '<h3>' . esc_html__('What to check', 'thinkio-labs-edge-relay-cdn') . '</h3><p>' . esc_html($expect) . '</p>';
        $key = 0 === strpos($back, 'er-') ? substr($back, 3) : '';
        $facts = [];
        if (isset($specs[$key])) {
            $spec = $specs[$key];
            $facts[__('Default on a new site', 'thinkio-labs-edge-relay-cdn')] = guide_default_value($spec);
            if ('select' === $spec[0]) {
                $facts[__('Choices', 'thinkio-labs-edge-relay-cdn')] = implode(' / ', $spec[4]);
            }
            if ('int' === $spec[0] && isset($spec[5]) && $spec[4] < $spec[5]) {
                $facts[__('Allowed range', 'thinkio-labs-edge-relay-cdn')] = $spec[4] . '–' . $spec[5];
            }
        } elseif ('cdn' === $area && $key && 'overview' !== $tab) {
            $advice = guide_advice_rows($id, $anchor, $row, $specs, $groups);
            if ($advice) { $facts[__('Default on a new site', 'thinkio-labs-edge-relay-cdn')] = $advice[0][1]; }
        }
        foreach ($facts as $fact => $value) {
            $body .= '<p class="er-guide-facts"><strong>' . esc_html($fact) . '</strong> · ' . nl2br(esc_html($value)) . '</p>';
        }
        if ('support-home' === $id && 'community-support' === $anchor) {
            $body .= '<p>' . guide_anchor(__('Create a topic', 'thinkio-labs-edge-relay-cdn'), 'https://wordpress.org/support/plugin/thinkio-labs-edge-relay-cdn/#new-post') . '</p>';
        }
        if (!$back && isset($groups[$name])) { $back = 'er-' . $groups[$name][0]; }
        if (!$back && $area === 'cdn' && 'overview' !== $tab) {
            $back = ['delivery-hostname'=>'er-host','asset-rules'=>'er-extensions','rewrite-options'=>'er-relative','delivery-mode'=>'er-mode'][$anchor] ?? '';
        }
        if ('support' !== $area) {
            $body .= '<p>' . guide_anchor($back ? __('Open this setting', 'thinkio-labs-edge-relay-cdn') : __('Open this settings tab', 'thinkio-labs-edge-relay-cdn'), $screen . ($back && !$preview ? '#' . $back : ''), $preview) . '</p>';
        }
        if ($related && isset(guide_catalog()[$related])) { $body .= '<p>' . guide_anchor(__('Read the feature walkthrough', 'thinkio-labs-edge-relay-cdn'), guide_url($related)) . '</p>'; }
        $names[] = $name . ' ' . implode(' ', $aliases);
        $jumps[$anchor] = [$name, implode(' ', $aliases)];
        $sections[] = [$anchor, $name, $body];
    }
    $path = [[__('Edge Relay', 'thinkio-labs-edge-relay-cdn'), general_url()]];
    if ($category !== $label) { $path[] = [$category, 'cdn' === $area ? \EdgeRelay\settings_url() : page_url($area)]; }
    $path[] = [$label, $screen, $preview];
    $first = reset($rows);
    if (!$preview && $first && isset($groups[$first[0]])) { $path[] = [$first[0], $screen . '#er-' . $groups[$first[0]][0]]; }
    return [
        'topic'=>$area, 'title'=>$category !== $label ? $category . ' · ' . $label : $label,
        'field'=>implode(' ', $names), 'keywords'=>implode(' ', $names), 'lead'=>guide_tab_intro($id)[0],
        'path'=>$path, 'sections'=>$sections, 'jumps'=>$jumps,
        'facts'=>[[__('Edition', 'thinkio-labs-edge-relay-cdn'), $edition], [__('Settings area', 'thinkio-labs-edge-relay-cdn'), $category]],
    ];
}

