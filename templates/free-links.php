<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;
?>
<section class="er-card er-community" aria-labelledby="er-community-heading">
    <span class="er-community-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 16v-6a9 9 0 0 1 18 0v6M3 12a2 2 0 0 1 2-2h2v8H5a2 2 0 0 1-2-2ZM21 12a2 2 0 0 0-2-2h-2v8h2a2 2 0 0 0 2-2ZM19 18v1a2 2 0 0 1-2 2h-5"/>
        </svg>
    </span>
    <div>
        <h2 id="er-community-heading"><?php esc_html_e('Community support', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <p><?php esc_html_e('Ask about Edge Relay Free on WordPress.org. Forum posts are public.', 'thinkio-labs-edge-relay-cdn'); ?></p>
    </div>
    <a class="er-community-link" href="https://wordpress.org/support/plugin/thinkio-labs-edge-relay-cdn/#new-post" target="_blank" rel="noopener noreferrer">
        <span><?php esc_html_e('Create a topic', 'thinkio-labs-edge-relay-cdn'); ?><span class="screen-reader-text"><?php esc_html_e(' (opens in a new tab)', 'thinkio-labs-edge-relay-cdn'); ?></span></span>
        <svg width="14" height="14" viewBox="0 0 16 16" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 12 12 4M4.5 4H12v7.5"/>
        </svg>
    </a>
</section>
