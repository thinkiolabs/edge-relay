<?php
namespace EdgeRelay\Suite;
defined('ABSPATH') || exit;
function render_media($section, $tab) {
    wp_enqueue_media();
    wp_enqueue_script('er-media-workbench', plugins_url('js/media-workbench.js', EDGE_RELAY_SUITE_FILE), ['media-editor','wp-i18n'], EDGE_RELAY_SUITE_VERSION, true);
    wp_set_script_translations('er-media-workbench', 'thinkio-labs-edge-relay-cdn', dirname(EDGE_RELAY_SUITE_FILE) . '/languages');
    ?>
    <section class="er-guided-work" data-er-media data-nonce="<?php echo esc_attr(wp_create_nonce('edge_relay_guided_media')); ?>">
        <h2><?php echo esc_html__('Try one photo', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <p><?php echo esc_html__('Choose a JPEG or PNG you recognize. Edge Relay tries the saved format and quality on the image and its WordPress sizes. It keeps a smaller result when available. Zero savings is a normal result for an efficient image.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <button type="button" class="button" data-pick disabled><?php echo esc_html__('Choose a photo', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <div class="er-picked-photo" data-selection><?php echo esc_html__('No photo selected', 'thinkio-labs-edge-relay-cdn'); ?></div>
        <button type="button" class="button button-primary" data-action="optimize" disabled><?php echo esc_html__('Optimize this photo', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <button type="button" class="button" data-action="restore" disabled><?php echo esc_html__('Restore this photo', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <p data-restore-note><?php echo esc_html__('Select a previously processed photo to check its recovery options.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p role="status" data-photo-status></p>
        <section class="er-photo-receipt" aria-label="<?php echo esc_attr__('Single photo result', 'thinkio-labs-edge-relay-cdn'); ?>" data-photo-panel hidden></section>
        <h2><?php echo esc_html__('Optimize the library', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <p><?php echo esc_html__('Apply your saved format and quality to eligible JPEG and PNG photos and their WordPress sizes. This changes files when a smaller version is available. Stopping keeps the work already completed.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p><label><input type="checkbox" data-tested disabled> <?php echo esc_html__('I have tested at least one photo, reviewed the result, and am ready to optimize my library.', 'thinkio-labs-edge-relay-cdn'); ?></label></p>
        <button type="button" class="button button-primary" data-action="scan" disabled><?php echo esc_html__('Optimize All Photos', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <button type="button" class="button" data-action="stop" disabled><?php echo esc_html__('Stop library optimization', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <h3><?php echo esc_html__('Restore photos', 'thinkio-labs-edge-relay-cdn'); ?></h3>
        <p><?php echo esc_html__('Restore puts backed-up JPEG and PNG files and their WordPress sizes back and removes Edge Relay’s generated WebP or AVIF copies. It includes photos processed individually and in earlier scans. Newer edits are kept. The summary shows how many photos could not be fully restored.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <p data-recovery-count><?php echo esc_html__('Checking for recovery records…', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <button type="button" class="button" data-action="restore_library" disabled><?php echo esc_html__('Restore all optimized photos', 'thinkio-labs-edge-relay-cdn'); ?></button>
        <p data-progress-box hidden><progress data-progress aria-label="<?php echo esc_attr__('Media job progress', 'thinkio-labs-edge-relay-cdn'); ?>" value="0" max="1"></progress></p>
        <p role="status" data-state><?php echo esc_html__('Loading library status…', 'thinkio-labs-edge-relay-cdn'); ?></p><p role="status" data-message></p>
        <p data-recovery-summary hidden></p>
        <details data-history><summary><?php echo esc_html__('View photo history', 'thinkio-labs-edge-relay-cdn'); ?></summary>
        <p><?php echo esc_html__('Choose a previously processed photo to inspect or restore it. Each count includes its WordPress sizes.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <div data-results></div>
        <div class="er-page-controls"><button class="button" type="button" data-prev disabled><?php echo esc_html__('Previous', 'thinkio-labs-edge-relay-cdn'); ?></button><span data-page></span><button class="button" type="button" data-next disabled><?php echo esc_html__('Next', 'thinkio-labs-edge-relay-cdn'); ?></button></div>
        </details>
        <noscript><?php echo esc_html__('Enable JavaScript for the image picker and live progress.', 'thinkio-labs-edge-relay-cdn'); ?></noscript>
    </section>
    <?php
    grid([__('WebP server support', 'thinkio-labs-edge-relay-cdn'),__('AVIF server support', 'thinkio-labs-edge-relay-cdn')], [[wp_image_editor_supports(['mime_type'=>'image/webp'])?__('Available', 'thinkio-labs-edge-relay-cdn'):__('Unavailable', 'thinkio-labs-edge-relay-cdn'),wp_image_editor_supports(['mime_type'=>'image/avif'])?__('Available', 'thinkio-labs-edge-relay-cdn'):__('Unavailable', 'thinkio-labs-edge-relay-cdn')]]);
}
