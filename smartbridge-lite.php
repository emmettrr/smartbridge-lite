<?php
/*
Plugin Name: SmartBridge (Lite)
Description: AI-powered internal linking using local embeddings.
Version: 1.1
Author: Emmett Rushin
*/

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

// Similarity function
function dot_similarity($a, $b) {
    $a = array_map('floatval', $a);
    $b = array_map('floatval', $b);
    $dot = array_sum(array_map(fn($x, $y) => $x * $y, $a, $b));
    $magA = sqrt(array_sum(array_map(fn($x) => $x * $x, $a)));
    $magB = sqrt(array_sum(array_map(fn($y) => $y * $y, $b)));
    return $magA && $magB ? $dot / ($magA * $magB) : 0;
}

// AJAX: Get link suggestions
add_action('wp_ajax_get_smartbridge_links', function () {
    check_ajax_referer('smartbridge_nonce', 'nonce');

    $post_id = intval($_POST['post_id']);
    if (!get_post($post_id)) wp_send_json_error('Invalid post');

    $current = get_post_meta($post_id, '_smartbridge_embedding', true);
    if (!$current) wp_send_json_success([]);

    $file = plugin_dir_path(__FILE__) . 'embeddings/embeddings.json';
    $all_embeddings = file_exists($file) ? json_decode(file_get_contents($file), true) : [];

    $excluded_cats = array_map('intval', explode(',', get_option('smartbridge_excluded_cats', '')));
    $excluded_tags = array_map('intval', explode(',', get_option('smartbridge_excluded_tags', '')));

    $similarities = [];

    foreach ($all_embeddings as $id => $vec) {
        if ($id == $post_id || !$vec) continue;

        $post_categories = wp_get_post_categories($id);
        $post_tags = wp_get_post_tags($id, ['fields' => 'ids']);

        if (array_intersect($post_categories, $excluded_cats) || array_intersect($post_tags, $excluded_tags)) {
            continue;
        }

        $sim = dot_similarity(explode(',', $current), $vec);
        $similarities[$id] = $sim;
    }

    arsort($similarities);
    $top = array_slice($similarities, 0, 3, true);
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

// AJAX: Recalculate embedding
add_action('wp_ajax_recalculate_embedding', function () {
    check_ajax_referer('smartbridge_nonce', 'nonce');
    $post_id = intval($_POST['post_id']);
    $post = get_post($post_id);
    if (!$post) wp_send_json_error('Invalid post.');

    $text = strip_tags($post->post_title . '. ' . $post->post_content);
    $escaped = escapeshellarg($text);
    $cmd = "python3 " . plugin_dir_path(__FILE__) . "embed.py $escaped";
    $result = shell_exec($cmd);

    if ($result) {
        update_post_meta($post_id, '_smartbridge_embedding', trim($result));

        $file = plugin_dir_path(__FILE__) . 'embeddings/embeddings.json';
        $all = file_exists($file) ? json_decode(file_get_contents($file), true) : [];
        $all[$post_id] = explode(',', trim($result));
        file_put_contents($file, json_encode($all));
        wp_send_json_success('Embedding updated.');
    } else {
        wp_send_json_error('Failed to calculate embedding.');
    }
});

// Settings page
add_action('admin_menu', function () {
    add_options_page('SmartBridge Settings', 'SmartBridge', 'manage_options', 'smartbridge-settings', function () {
        ?>
        <div class="wrap">
            <h1>SmartBridge Settings</h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('smartbridge_options');
                do_settings_sections('smartbridge-settings');
                submit_button();
                ?>
            </form>
        </div>
        <?php
    });
});

add_action('admin_init', function () {
    register_setting('smartbridge_options', 'smartbridge_excluded_cats');
    register_setting('smartbridge_options', 'smartbridge_excluded_tags');

    add_settings_section('smartbridge_main', 'Exclusion Rules', null, 'smartbridge-settings');

    add_settings_field('smartbridge_excluded_cats', 'Exclude Categories (IDs, comma-separated)', function () {
        $val = esc_attr(get_option('smartbridge_excluded_cats', ''));
        echo "<input type='text' name='smartbridge_excluded_cats' value='$val' class='regular-text' />";
    }, 'smartbridge-settings', 'smartbridge_main');

    add_settings_field('smartbridge_excluded_tags', 'Exclude Tags (IDs, comma-separated)', function () {
        $val = esc_attr(get_option('smartbridge_excluded_tags', ''));
        echo "<input type='text' name='smartbridge_excluded_tags' value='$val' class='regular-text' />";
    }, 'smartbridge-settings', 'smartbridge_main');
});

// Cron: Rebuild embeddings
register_activation_hook(__FILE__, function () {
    if (!wp_next_scheduled('smartbridge_cron_hook')) {
        wp_schedule_event(time(), 'daily', 'smartbridge_cron_hook');
    }
});

add_action('smartbridge_cron_hook', function () {
    $query = new WP_Query(['post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => -1]);
    $file = plugin_dir_path(__FILE__) . 'embeddings/embeddings.json';
    $cache = file_exists($file) ? json_decode(file_get_contents($file), true) : [];

    while ($query->have_posts()) {
        $query->the_post();
        $id = get_the_ID();
        if (isset($cache[$id])) continue;

        $text = strip_tags(get_the_title() . '. ' . get_the_content());
        $escaped = escapeshellarg($text);
        $result = shell_exec("python3 " . plugin_dir_path(__FILE__) . "embed.py $escaped");

        if ($result) {
            $cache[$id] = explode(',', trim($result));
            update_post_meta($id, '_smartbridge_embedding', trim($result));
        }
    }
    wp_reset_postdata();
    file_put_contents($file, json_encode($cache));
});

register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('smartbridge_cron_hook');
});