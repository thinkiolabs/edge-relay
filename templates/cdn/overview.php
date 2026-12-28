<?php
namespace EdgeRelay;
defined('ABSPATH') || exit;

function overview_action_fields($operation) {
    echo '<input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce('edge_relay_settings')) . '">';
    echo '<input type="hidden" name="action" value="edge_relay_save"><input type="hidden" name="operation" value="' . esc_attr($operation) . '">';
}

function custom_provider_card() {
    ?>
    <section class="er-card er-tools" id="er-custom-provider">
        <h2><?php esc_html_e('Custom CDN provider', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <p><?php esc_html_e('If your CDN is missing from the provider list, give it a name to open its settings. You can enter its delivery hostname there. Your current CDN stays active until you choose Activate this CDN.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php overview_action_fields('add'); ?>
            <label for="er-new-provider"><?php esc_html_e('Provider name', 'thinkio-labs-edge-relay-cdn'); ?></label>
            <div class="er-actions"><input id="er-new-provider" name="name" type="text" maxlength="80" required placeholder="<?php esc_attr_e('e.g. Regional CDN', 'thinkio-labs-edge-relay-cdn'); ?>">
            <button class="button"><?php esc_html_e('Add custom CDN provider', 'thinkio-labs-edge-relay-cdn'); ?></button></div>
        </form>
    </section>
    <?php
}

function configured_checks_card($configured, $results) {
    ?>
    <section class="er-card er-tools" id="er-configured-checks">
        <h2><?php esc_html_e('Check configured CDNs', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <p><?php esc_html_e('See how each saved profile handles a sample upload on a signed-out HTTPS visit to your homepage. Compare the original and resulting addresses. To check a live file in hostname rewriting mode, open the provider settings and choose Test hostname.', 'thinkio-labs-edge-relay-cdn'); ?></p>
        <?php if (!$configured) : ?>
            <p><?php esc_html_e('Save a provider first to run this check.', 'thinkio-labs-edge-relay-cdn'); ?> <a href="#er-provider-tabs"><?php esc_html_e('Choose a provider', 'thinkio-labs-edge-relay-cdn'); ?></a></p>
        <?php else : ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php overview_action_fields('checks'); ?>
                <button class="button"><?php esc_html_e('Check configured CDNs', 'thinkio-labs-edge-relay-cdn'); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($results) : ?>
            <table class="widefat striped"><thead><tr><th scope="col"><?php esc_html_e('Provider', 'thinkio-labs-edge-relay-cdn'); ?></th><th scope="col"><?php esc_html_e('Local check result', 'thinkio-labs-edge-relay-cdn'); ?></th></tr></thead><tbody>
            <?php foreach ($results as $id => $row) : ?>
                <tr><th scope="row"><a href="<?php echo esc_url(settings_url($id)); ?>"><?php echo esc_html($row['name']); ?></a>
                <?php if ($row['active']) { echo ' · ' . esc_html__('Active', 'thinkio-labs-edge-relay-cdn'); } ?></th>
                <td><?php echo esc_html($row['result']); ?>
                <?php if ($row['input']) : ?>
                    <dl><dt><?php esc_html_e('Original', 'thinkio-labs-edge-relay-cdn'); ?></dt><dd><code><?php echo esc_html($row['input']); ?></code></dd>
                    <dt><?php esc_html_e('Result', 'thinkio-labs-edge-relay-cdn'); ?></dt><dd><code><?php echo esc_html($row['output']); ?></code></dd></dl>
                <?php endif; ?></td></tr>
            <?php endforeach; ?></tbody></table>
        <?php endif; ?>
    </section>
    <?php
}

