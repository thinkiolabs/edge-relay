<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;

/** Generate a host profile for an existing public static-files location. */
function original_profile($cfg,$server) {
    $mutable = (int)$cfg['original_ttl'];
    $versioned = (int)$cfg['fingerprint_ttl'];
    $gzip = !empty($cfg['original_gzip']);
    $ext = '(?:css|m?js|svg|png|jpe?g|gif|webp|avif|ico|woff2?|ttf|otf|mp[34]|webm|ogg|wav|pdf)';
    $hash = '[.-][0-9a-fA-F]{12,64}\.';
    if ($server === 'nginx') {
        // Nginx map belongs in http. expires "off" leaves any existing policy in charge.
        $map = "map \$uri \$er_static_ttl {\n    default off;\n";
        if ($versioned > 0) { $map .= "    \"~*".$hash.$ext."$\" ".$versioned."s;\n"; }
        if ($mutable > 0) { $map .= "    \"~*\\.".$ext."$\" ".$mutable."s;\n"; }
        $main = ($versioned || $mutable) ? $map."}\n\n# Inside your existing public static-files location:\nexpires \$er_static_ttl;\n" : '';
        if ($gzip) { $main .= "# Inside that same location, if compression is not already configured:\ngzip on;\ngzip_vary on;\ngzip_min_length 256;\ngzip_types text/css application/javascript text/javascript image/svg+xml application/json;\n"; }
        return $main;
    }
    $main = '';
    if ($gzip) {
        $main .= "<IfModule mod_filter.c>\n  <IfModule mod_deflate.c>\n    <IfModule !mod_brotli.c>\n      AddOutputFilterByType DEFLATE text/css application/javascript text/javascript image/svg+xml application/json\n    </IfModule>\n  </IfModule>\n</IfModule>\n";
    }
    if ($mutable || $versioned) {
        $main .= "<IfModule mod_headers.c>\n";
        if ($versioned) { $main .= '  <FilesMatch "(?i)'.$hash.$ext.'$">'."\n    Header setifempty Cache-Control \"max-age=".$versioned."\"\n  </FilesMatch>\n"; }
        if ($mutable) {
            $except = $versioned ? '(?!.*'.$hash.$ext.'$)' : '';
            $main .= '  <FilesMatch "(?i)^'.$except.'.*\.'.$ext.'$">'."\n    Header setifempty Cache-Control \"max-age=".$mutable."\"\n  </FilesMatch>\n";
        }
        $main .= "</IfModule>\n";
    }
    return $main;
}
function original_delivery_steps($config) {
    $apache = original_profile($config, 'apache');
    card_start(__('Use your saved settings on the server', 'thinkio-labs-edge-relay-cdn'));
    apache_controls($apache);
    if ($apache !== '') {
        echo '<details><summary>' . esc_html__('Instructions for your hosting provider', 'thinkio-labs-edge-relay-cdn') . '</summary>';
        foreach (['apache' => 'Apache', 'nginx' => 'Nginx'] as $server => $label) {
            echo '<h3>' . esc_html($label) . '</h3><p>' . esc_html($server === 'nginx'
                ? __('Place the map, if present, in the http section. Place the other directives in the existing public static-files location. Check the configuration before reloading.', 'thinkio-labs-edge-relay-cdn')
                : __('Use these directives in the selected public static-files directory. The compression rule requires mod_filter and mod_deflate and leaves compression to the host if mod_brotli is installed. The lifetime rule needs mod_headers and preserves an existing Cache-Control header.', 'thinkio-labs-edge-relay-cdn')) . '</p><pre>' . esc_html($server === 'apache' ? $apache : original_profile($config, $server)) . '</pre>';
        }
        echo '</details>';
    }
    card_end();
    card_start(__('Check what visitors receive', 'thinkio-labs-edge-relay-cdn'));
    if (!function_exists(__NAMESPACE__ . '\\delivery_readings')) {
        echo '<p>' . esc_html__('Ask your host to confirm compression and browser cache headers, or preview the sample report in Pro.', 'thinkio-labs-edge-relay-cdn') . '</p>';
        echo '<a class="button" href="' . esc_url(page_url('tools','headers')) . '">' . esc_html__('Delivery check', 'thinkio-labs-edge-relay-cdn');
        pro_link_badge();
        echo '</a>';
        card_end();
        return;
    }
    echo '<p>' . esc_html__('Open Delivery check and enter a public page that uses a file in your chosen folder. In the results, check the sample URL first. For compression, look for gzip or br. For a one-hour lifetime, look for max-age=3600. If the page samples a different folder, try another page or check the exact file with your host.', 'thinkio-labs-edge-relay-cdn') . '</p>';
    echo '<a class="button" href="' . esc_url(page_url('tools', 'headers')) . '">' . esc_html__('Open Delivery check', 'thinkio-labs-edge-relay-cdn') . '</a>';
    card_end();
}
