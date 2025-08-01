<?php
/*
Plugin Name: SmartBridge Lite
Plugin URI: https://wordpress.org/plugins/smartbridge-lite
Description: Automatically suggests internal links between posts using keyword similarity.
Version: 1.1
Author: Rhetix
Author URI: https://emmettiv.info
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

add_action('save_post', function ($post_id) {
    if (wp_is_post_revision($post_id)) return;

    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'post' && $post->post_type !== 'page') return;

    $text = strtolower(strip_tags($post->post_title . ' ' . $post->post_content));

    $words = preg_split('/[\s\W]+/', $text);
    $stopwords = ['the','and','that','with','this','from','was','were','for','are','you','your','has','have','had','not','but','they','their','them','what','about','when','then','also','been','just','some','will','like','into','more','only','over','very','most','after','before','each','those','how','any','should','could','would','our','out','here','there','while','where','which','than','these','because','such','other'];

    $filtered = array_filter($words, function ($w) use ($stopwords) {
        return strlen($w) > 3 && !in_array($w, $stopwords);
    });

    $frequency = array_count_values($filtered);
    arsort($frequency);

    $top = array_slice(array_keys($frequency), 0, 10);
    update_post_meta($post_id, '_smartbridge_keywords', $top);
});

function extract_keywords($text) {
    $stopwords = ['the', 'and', 'is', 'in', 'at', 'of', 'to', 'a', 'it', 'for', 'with', 'on', 'that', 'this', 'was', 'are', 'as', 'be', 'by', 'from'];
    $text = strtolower(strip_tags($text));
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', '', $text);
    $words = str_word_count($text, 1);
    $filtered = array_filter($words, fn($w) => !in_array($w, $stopwords) && strlen($w) > 2);
    return array_values(array_unique($filtered));
}

function jaccard_similarity($a, $b) {
    $intersection = count(array_intersect($a, $b));
    $union = count(array_unique(array_merge($a, $b)));
    return $union ? $intersection / $union : 0;
}

add_action('enqueue_block_editor_assets', function () {
    global $post;
    if (!is_a($post, 'WP_Post')) return;

    wp_enqueue_script(
        'smartbridge-sidebar',
        plugin_dir_url(__FILE__) . 'smartbridge-sidebar.js',
        ['wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data'],
        filemtime(plugin_dir_path(__FILE__) . 'smartbridge-sidebar.js')
    );

    wp_localize_script('smartbridge-sidebar', 'SmartBridgeData', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'post_id' => $post->ID,
        'nonce' => wp_create_nonce('smartbridge_nonce')
    ]);
});

add_action('wp_ajax_get_smartbridge_links', function () {
    check_ajax_referer('smartbridge_nonce', 'nonce');

    $post_id = intval($_POST['post_id']);
    $current = get_post_meta($post_id, '_smartbridge_keywords', true);
    if (!$current) wp_send_json_success([]);

    $query = new WP_Query([
        'post_type' => 'post',
        'post_status' => 'publish',
        'posts_per_page' => -1,
        'post__not_in' => [$post_id]
    ]);

    $scores = [];

    while ($query->have_posts()) {
        $query->the_post();
        $other_id = get_the_ID();
        $other_keywords = get_post_meta($other_id, '_smartbridge_keywords', true);
        if (!$other_keywords) continue;

        $score = jaccard_similarity($current, $other_keywords);
        if ($score > 0) {
            $scores[$other_id] = $score;
        }
    }
    wp_reset_postdata();

    arsort($scores);
    $top = array_slice($scores, 0, 3, true);
    $links = [];

    foreach ($top as $id => $score) {
        $links[] = [
            'title' => get_the_title($id),
            'link' => get_permalink($id),
            'score' => round($score, 2)
        ];
    }

    wp_send_json_success($links);
});
