<?php
namespace EdgeRelay;
defined('ABSPATH') || exit;

/** Create a profile under the same lock, even when two administrators submit together. */
function create_named_provider($raw_name) {
    $name = trim(preg_replace('/\s+/u', ' ', sanitize_text_field($raw_name)));
    if (!preg_match('/^.{1,80}$/usD', $name)) {
        return new \WP_Error('name', __('Enter a provider name of up to 80 characters.', 'thinkio-labs-edge-relay-cdn'));
    }
    $lock = Suite\acquire('custom_providers', 30);
    if (!$lock) {
        return new \WP_Error('busy', __('Another provider is being saved. Try again in a moment.', 'thinkio-labs-edge-relay-cdn'));
    }
    try {
        $custom = (array) Suite\fresh_option('edge_relay_custom_names', []);
        $names = providers();
        foreach ($names as $id => $label) {
            $label = trim(preg_replace('/\s+/u', ' ', $label));
            if (preg_match('/^' . preg_quote($label, '/') . '$/iuD', $name)) {
                return new \WP_Error('exists', __('A provider with that name already exists.', 'thinkio-labs-edge-relay-cdn'), $id);
            }
        }
        if (strcasecmp($name, __('Overview', 'thinkio-labs-edge-relay-cdn')) === 0 || $name === __('Overview', 'thinkio-labs-edge-relay-cdn')) {
            return new \WP_Error('reserved', __('Overview is reserved. Choose another provider name.', 'thinkio-labs-edge-relay-cdn'));
        }
        $id = 'custom_' . wp_generate_uuid4();
        $custom[$id] = $name;
        if (!update_option('edge_relay_custom_names', $custom, false)) {
            return new \WP_Error('save', __('WordPress could not save this provider. Try again.', 'thinkio-labs-edge-relay-cdn'));
        }
        return $id;
    } finally {
        Suite\release('custom_providers', $lock);
    }
}

/** Simulate one guest HTTPS visit for each saved configuration. No request is sent. */
function configured_cdn_checks() {
    $rows = [];
    $active = active();
    foreach (providers() as $id => $name) {
        if (!configured_provider($id)) { continue; }
        $cfg = profile($id);
        $row = ['name'=>$name, 'active'=>$id === $active, 'input'=>'', 'output'=>''];
        if ($id === 'cloudflare' && $cfg['mode'] === 'proxy') {
            $row['result'] = __('Proxy mode · original URLs expected', 'thinkio-labs-edge-relay-cdn');
        } else {
            $host = $cfg['alias'] ?: $cfg['host'];
            $types = preg_split('/[\s,]+/', strtolower($cfg['extensions']), -1, PREG_SPLIT_NO_EMPTY);
            $extension = in_array('webp', $types, true) ? 'webp' : reset($types);
            if (!is_string($extension) || !preg_match('/^[a-z0-9]{1,20}$/D', $extension) || is_wp_error(hostname($host))) {
                $row['result'] = __('Review the saved hostname and file extensions in the provider settings.', 'thinkio-labs-edge-relay-cdn');
            } else {
                $root = shared_content_root();
                $row['input'] = $root ? $root . 'uploads/edge-relay-sample.' . $extension
                    : home_url('/wp-content/uploads/edge-relay-sample.' . $extension, 'https');
                $rules = runtime_profile($id, $cfg, '/');
                $row['output'] = $rules ? rewrite_url($row['input'], $rules) : $row['input'];
                $row['result'] = $row['output'] === $row['input']
                    ? __('Original URL kept for this sample. Check page exclusions, included directories, asset exclusions and HTTPS settings.', 'thinkio-labs-edge-relay-cdn')
                    : __('Saved rules rewrote the sample URL.', 'thinkio-labs-edge-relay-cdn');
                if ($root && $row['input'] === $row['output'] && $cfg['shared_content'] !== $root) {
                    $row['result'] = __('Shared WordPress content is off. Check the directory under Rewrite options before enabling it.', 'thinkio-labs-edge-relay-cdn');
                }
            }
        }
        $rows[$id] = $row;
    }
    return $rows;
}

