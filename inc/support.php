<?php
namespace EdgeRelay\Suite;

defined('ABSPATH') || exit;

/** Read-only filters and permalinks on the administrator's Support screen. */
function support_param($name) {
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This GET route only displays bundled documentation.
    return isset($_GET[$name]) && is_string($_GET[$name]) ? wp_html_excerpt(sanitize_text_field(wp_unslash($_GET[$name])), 180) : '';
}

function support_normalize($text) {
    $text = remove_accents(wp_strip_all_tags($text));
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

function support_search_index($article) {
    $body = [];
    foreach ($article['sections'] as $section) {
        $body[] = html_entity_decode($section[1] . ' ' . wp_strip_all_tags(str_replace('<', ' <', $section[2])), ENT_QUOTES, 'UTF-8');
    }
    return [
        support_normalize($article['title'] . ' ' . $article['field']),
        support_normalize($article['keywords'] . ' ' . $article['topic'] . ' ' . $article['lead']),
        support_normalize(implode(' ', $body)),
    ];
}

function support_score($index, $terms) {
    $score = 1;
    foreach ($terms as $term) {
        $found = false;
        foreach ($index as $i => $text) {
            if (strpos($text, $term) !== false) {
                $score += [8, 4, 1][$i];
                $found = true;
            }
        }
        if (!$found) { return 0; }
    }
    return $score;
}

function support_search_form($query, $topic, $topics) {
    ?>
    <form class="er-support-search" method="get" role="search" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="thinkiolabs-edge-relay-support">
        <label for="er-support-query"><?php esc_html_e('Search support articles', 'thinkio-labs-edge-relay-cdn'); ?>
            <input type="search" id="er-support-query" name="er_q" maxlength="180" value="<?php echo esc_attr($query); ?>" placeholder="<?php esc_attr_e('Try cache miss, mouse movement, or failed sign-in', 'thinkio-labs-edge-relay-cdn'); ?>">
        </label>
        <label for="er-support-topic"><?php esc_html_e('Topic', 'thinkio-labs-edge-relay-cdn'); ?>
            <select name="er_topic" id="er-support-topic">
                <option value=""><?php esc_html_e('All topics', 'thinkio-labs-edge-relay-cdn'); ?></option>
                <?php foreach ($topics as $key => $label) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($topic, $key); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="button button-primary"><?php esc_html_e('Search', 'thinkio-labs-edge-relay-cdn'); ?></button>
    </form>
    <?php
}

function support_browse_tabs($articles, $topics, $open) {
    ?>
    <section class="er-support-browse" data-er-browse <?php echo $open ? '' : 'hidden'; ?>>
        <?php if (is_multisite()) : ?>
            <p><a class="button" href="<?php echo esc_url(guide_url('support-multisite')); ?>"><?php esc_html_e('WordPress Multisite setup guide', 'thinkio-labs-edge-relay-cdn'); ?></a></p>
        <?php endif; ?>
        <h2><?php esc_html_e('Browse by category', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <div class="er-browse-grid">
        <?php foreach ($topics as $key => $name) : ?>
            <details class="er-card er-browse-category"><summary><?php echo esc_html($name); ?></summary><ul>
                <?php foreach ($articles as $id => $article) : if ($key !== $article['topic']) { continue; } ?>
                    <li><a href="<?php echo esc_url(guide_url($id)); ?>"><?php echo esc_html(guide_catalog()[$id][3]); ?></a></li>
                <?php endforeach; ?>
            </ul></details>
        <?php endforeach; ?>
        </div>
    </section>
    <?php
}

function support_index($articles, $topics, $query, $topic) {
    wp_enqueue_script('edge-relay-support-search', plugins_url('js/support.js', EDGE_RELAY_SUITE_FILE), [], EDGE_RELAY_SUITE_VERSION, true);
    $stop = explode(' ', 'a an the and of on to in my me our is it for i can how why does do did are when what was with this should as from be');
    $terms = array_unique(array_diff(preg_split('/[^\p{L}\p{N}]+/u', support_normalize($query), -1, PREG_SPLIT_NO_EMPTY), $stop));
    $indexes = [];
    $scores = [];
    foreach ($articles as $id => $article) {
        $indexes[$id] = $article['search'];
        $scores[$id] = $topic && $topic !== $article['topic'] ? 0 : support_score($indexes[$id], $terms);
    }
    arsort($scores, SORT_NUMERIC);
    $count = count(array_filter($scores));
    ?>
    <?php $browse = '' === $query && '' === $topic; support_browse_tabs($articles, $topics, $browse); ?>
    <div data-er-support-list <?php echo $browse ? 'hidden' : ''; ?> data-stop="<?php echo esc_attr(implode(' ', $stop)); ?>">
        <p role="status" aria-live="polite"><?php esc_html_e('Matching articles', 'thinkio-labs-edge-relay-cdn'); ?> <strong data-er-count><?php echo esc_html((string) $count); ?></strong></p>
        <div class="er-support-grid">
        <?php foreach ($scores as $id => $score) : $article = $articles[$id]; ?>
            <article class="er-card er-support-result" data-topic="<?php echo esc_attr($article['topic']); ?>" data-scope="<?php echo esc_attr(support_normalize($article['title'])); ?>" data-index="<?php echo esc_attr(wp_json_encode($indexes[$id])); ?>" <?php echo $score ? '' : 'hidden'; ?>>
                <span class="er-support-topic"><?php echo esc_html($topics[$article['topic']]); ?></span>
                <h2><a href="<?php echo esc_url(support_article_url($id)); ?>"><?php echo esc_html($article['title']); ?></a></h2>
                <p><?php echo esc_html($article['lead']); ?></p>
                <?php if (!empty($article['jumps'])) :
                    $matches = [];
                    $jump_terms = array_filter($terms, static function ($term) use ($article) { return false === strpos(support_normalize($article['title']), $term); });
                    foreach ($article['jumps'] as $anchor => [$heading, $aliases]) {
                        $jump_index = support_normalize($heading . ' ' . $aliases);
                        $matches[$anchor] = $jump_terms && !array_filter($jump_terms, static function ($term) use ($jump_index) { return false === strpos($jump_index, $term); });
                    }
                    ?>
                    <ul class="er-result-sections" aria-label="<?php esc_attr_e('Matching settings and actions', 'thinkio-labs-edge-relay-cdn'); ?>" <?php echo in_array(true, $matches, true) ? '' : 'hidden'; ?>>
                    <?php foreach ($article['jumps'] as $anchor => [$heading, $aliases]) : ?>
                        <li data-jump="<?php echo esc_attr(support_normalize($heading . ' ' . $aliases)); ?>" <?php echo $matches[$anchor] ? '' : 'hidden'; ?>><a href="<?php echo esc_url(guide_url($id, $anchor)); ?>"><?php echo esc_html($heading); ?></a></li>
                    <?php endforeach; ?></ul>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        </div>
        <div data-er-empty <?php echo $count ? 'hidden' : ''; ?>>
            <p><?php esc_html_e('No articles match. Try a shorter phrase or choose another topic.', 'thinkio-labs-edge-relay-cdn'); ?></p>
            <a href="<?php echo esc_url(page_url('support')); ?>"><?php esc_html_e('Show all articles', 'thinkio-labs-edge-relay-cdn'); ?></a>
        </div>
    </div>
    <?php
}

function support_article($article, $topics) {
    ?>
    <nav class="er-support-trail" aria-label="<?php esc_attr_e('Support navigation', 'thinkio-labs-edge-relay-cdn'); ?>">
        <a href="<?php echo esc_url(page_url('support')); ?>"><?php esc_html_e('Support home', 'thinkio-labs-edge-relay-cdn'); ?></a>
        <span aria-hidden="true"> / </span>
        <a href="<?php echo esc_url(add_query_arg('er_topic', $article['topic'], page_url('support'))); ?>"><?php echo esc_html($topics[$article['topic']]); ?></a>
    </nav>
    <section class="er-card er-support-path">
        <h2><?php esc_html_e('Where to find this setting', 'thinkio-labs-edge-relay-cdn'); ?></h2>
        <nav aria-label="<?php esc_attr_e('Open settings in WordPress', 'thinkio-labs-edge-relay-cdn'); ?>">
            <?php foreach ($article['path'] as $i => $step) : ?>
                <?php if ($i) : ?><span aria-hidden="true"> → </span><?php endif; ?>
                <?php tab_link($step[1], $step[0], false, !empty($step[2])); ?>
            <?php endforeach; ?>
        </nav>
    </section>
    <details class="er-card er-article-contents"><summary><?php esc_html_e('Jump to a setting, action or result', 'thinkio-labs-edge-relay-cdn'); ?></summary>
        <ul><?php foreach ($article['sections'] as $part) : ?><li><a href="#<?php echo esc_attr($part[0]); ?>"><?php echo esc_html($part[1]); ?></a></li><?php endforeach; ?></ul>
    </details>
    <div class="er-columns">
        <div class="er-stack">
            <?php foreach ($article['sections'] as [$id, $heading, $body]) : ?>
                <section id="<?php echo esc_attr($id); ?>" class="er-card er-support-section">
                    <h2><?php echo esc_html($heading); ?></h2>
                    <?php echo wp_kses_post($body); ?>
                </section>
            <?php endforeach; ?>
        </div>
        <aside class="er-rail">
            <?php summary_card(__('Setting details', 'thinkio-labs-edge-relay-cdn'), $article['facts']); ?>
            <nav class="er-card er-support-section" aria-label="<?php esc_attr_e('Article sections', 'thinkio-labs-edge-relay-cdn'); ?>">
                <h2><?php esc_html_e('On this page', 'thinkio-labs-edge-relay-cdn'); ?></h2>
                <ul><?php foreach ($article['sections'] as $section) : ?>
                    <li><a href="#<?php echo esc_attr($section[0]); ?>"><?php echo esc_html($section[1]); ?></a></li>
                <?php endforeach; ?></ul>
            </nav>
        </aside>
    </div>
    <?php
}

function support_screen() {
    require_manager();
    // With no contact provider, older bookmarks open the guides and community forum.
    if ('1' === support_param('er_contact') && has_action('edge_relay_support_contact')) {
        do_action('edge_relay_support_contact');
        return;
    }
    $articles = [];
    $topics = [];
    $id = sanitize_key(support_param('guide'));
    $catalog = guide_catalog();
    // Keep earlier help bookmarks useful while browsing and search follow the actual tabs.
    $former = ['public-page-cache'=>'cache-delivery', 'browser-cache-lifetime'=>'speed-network', 'failed-sign-in-window'=>'security-protection'];
    $id = $former[$id] ?? $id;
    if ('cdn-custom' === $id) {
        $provider = sanitize_key(support_param('er_provider'));
        if ($provider && isset($catalog['cdn-' . $provider])) { $id = 'cdn-' . $provider; }
    }
    foreach ($catalog as $meta) { $topics[$meta[0]] = $meta[2]; }
    $article = isset($catalog[$id]) ? guide_article($id) : null;
    if (!$article) {
        foreach ($catalog as $key => $meta) {
            $entry = guide_article($key);
            $index = support_search_index($entry);
            // Searches match individual terms. Store each body term once for live filtering.
            $index[2] = implode(' ', array_unique(preg_split('/[^\p{L}\p{N}]+/u', $index[2], -1, PREG_SPLIT_NO_EMPTY)));
            $articles[$key] = ['title'=>$entry['title'], 'topic'=>$entry['topic'], 'lead'=>$entry['lead'], 'jumps'=>$entry['jumps'], 'search'=>$index];
        }
    }
    $topic = sanitize_key(support_param('er_topic'));
    $topic = isset($topics[$topic]) ? $topic : '';
    $query = support_param('er_q');
    admin_header('support', $article['title'] ?? __('Help & Support', 'thinkio-labs-edge-relay-cdn'), $article['lead'] ?? null);
    echo '<div class="er-support">';
    support_search_form($query, $topic, $topics);
    if ($article) {
        support_article($article, $topics);
    } else {
        if ($id !== '') { admin_feedback('info', __('This guide is unavailable. Search the articles below.', 'thinkio-labs-edge-relay-cdn')); }
        support_index($articles, $topics, $query, $topic);
        require dirname(__DIR__) . '/templates/free-links.php';
    }
    echo '</div></div>';
}

