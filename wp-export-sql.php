<?php
/**
 * Plugin Name: WP Export SQL Plugin
 * Description: A plugin to export blogs, posts, products, and pages into separate .sql files.
 * Version: 1.0
 * Author: Your Name
 * License: GPL2
 */

// Ensure WordPress has been loaded
defined('ABSPATH') or die('No script kiddies please!');

// Add the admin menu for the plugin
function wp_export_sql_plugin_menu() {
    add_menu_page('Export SQL', 'Export SQL', 'manage_options', 'wp-export-sql', 'wp_export_sql_plugin_page');
}
add_action('admin_menu', 'wp_export_sql_plugin_menu');

// Display the admin page
function wp_export_sql_plugin_page() {
    ?>
    <div class="wrap">
        <h1>Export WordPress Data to SQL</h1>
        <form method="post">
            <input type="submit" name="export_blogs" value="Export Blogs" class="button button-primary">
            <input type="submit" name="export_posts" value="Export Posts" class="button button-primary">
            <input type="submit" name="export_products" value="Export Products" class="button button-primary">
            <input type="submit" name="export_pages" value="Export Pages" class="button button-primary">
        </form>
        <?php
        if (isset($_POST['export_blogs'])) {
            wp_export_sql('blog');
        } elseif (isset($_POST['export_posts'])) {
            wp_export_sql('post');
        } elseif (isset($_POST['export_products'])) {
            wp_export_sql('product');
        } elseif (isset($_POST['export_pages'])) {
            wp_export_sql('page');
        }
        ?>
    </div>
    <?php
}

// Function to export data (blogs, posts, products, pages) to SQL file
function wp_export_sql($type) {
    global $wpdb;

    // Define the post types for export
    $post_types = array(
        'blog' => 'post', // Blogs are the same as 'posts' in WordPress
        'product' => 'product',
        'post' => 'post',
        'page' => 'page'
    );

    // Validate type and get posts for that type
    if (!isset($post_types[$type])) {
        echo '<p>Invalid export type.</p>';
        return;
    }

    // Get posts based on selected type
    $posts = $wpdb->get_results(
        $wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE post_type = %s", $post_types[$type])
    );

    if (empty($posts)) {
        echo "<p>No {$type}s found to export.</p>";
        return;
    }

    // Start SQL file content
    $sql = "-- WordPress Data Export: " . ucfirst($type) . "s\n-- Exported on: " . date('Y-m-d H:i:s') . "\n\n";

    // Export posts as INSERT statements
    foreach ($posts as $post) {
        $sql .= "INSERT INTO {$wpdb->posts} (ID, post_author, post_date, post_content, post_title, post_type) VALUES ";
        $sql .= "(" . $post->ID . ", '" . $post->post_author . "', '" . $post->post_date . "', '" . esc_sql($post->post_content) . "', '" . esc_sql($post->post_title) . "', '" . $post->post_type . "');\n";
    }

    // Define the file name based on the type
    $file_name = $type . 's_' . date('Y-m-d_H-i-s') . '.sql';

    // Force download of the SQL file
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $file_name . '"');
    echo $sql;
    exit;
}
