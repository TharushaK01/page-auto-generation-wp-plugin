<?php
/**
 * Plugin Name:       Page Auto Generation
 * Description:       Example block scaffolded with Create Block tool.
 * Version:           0.1.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            The WordPress Contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       page-auto-generation
 *
 * @package CreateBlock
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly.
}

// for check files are loading or not
define('APG_PLUGIN_URL', plugin_dir_url(__FILE__));

// ADD THIS LINE TEMPORARILY:
error_log('APG Plugin loaded successfully');

// -------------------------
// Block Registration
// -------------------------
function create_block_page_auto_generation_block_init() {
    if ( function_exists( 'wp_register_block_types_from_metadata_collection' ) ) {
        wp_register_block_types_from_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
        return;
    }

    if ( function_exists( 'wp_register_block_metadata_collection' ) ) {
        wp_register_block_metadata_collection( __DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php' );
    }

    $manifest_data = require __DIR__ . '/build/blocks-manifest.php';
    foreach ( array_keys( $manifest_data ) as $block_type ) {
        register_block_type( __DIR__ . "/build/{$block_type}" );
    }
}
add_action( 'init', 'create_block_page_auto_generation_block_init' );

// -------------------------
// Admin Page
// -------------------------
function apg_add_admin_page() {
    add_menu_page(
        'Auto Page Generator',          // Page title
        'Auto Page Generator',          // Menu title
        'manage_options',               // Capability
        'apg-auto-page-generator',      // Menu slug
        'apg_admin_page_content',       // Callback function
        'dashicons-admin-page',         // Icon
        20                              // Position
    );
}
add_action('admin_menu', 'apg_add_admin_page');

function apg_admin_page_content() {
    ?>
    <div class="wrap">
        <h1>Auto Page Generator</h1>

        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('apg_generate_pages', 'apg_nonce'); ?>

            <p>
                Number of Pages to Create:
                <input type="number" name="num_pages" max="100" required />
                Maximum 100 pages allowed
            </p>

            <p>
                Parent Page:
                <select name="parent_page">
                    <option value="">Select Page</option>
                    <?php
                    $pages = get_pages();
                    foreach ($pages as $page) {
                        echo '<option value="' . esc_attr($page->ID) . '">' . esc_html($page->post_title) . '</option>';
                    }
                    ?>
                </select>
            </p>

            <p>
                Upload your data:
                <input type="file" name="csv_file" accept=".csv" required />
            </p>

            <p>
                <input type="submit" name="apg_generate" class="button button-primary" value="Generate Pages">
            </p>
        </form>
    </div>
    <?php
}
add_action('admin_init', 'apg_handle_csv_upload');

function apg_handle_csv_upload() {

    if (!isset($_POST['apg_generate'])) {
        return;
    }

    // Security check
    if (
        !isset($_POST['apg_nonce']) ||
        !wp_verify_nonce($_POST['apg_nonce'], 'apg_generate_pages')
    ) {
        return;
    }

    if (empty($_FILES['csv_file']['tmp_name'])) {
        return;
    }

    // Get form values
    $parent_id = intval($_POST['parent_page']);
    $num_pages = intval($_POST['num_pages']);

    if ($num_pages > 100) {
        $num_pages = 100;
    }

    // ✅ PLACE YOUR CODE HERE
    $parent_content = '';

    if ($parent_id) {
        $parent_post = get_post($parent_id);
        $parent_content = $parent_post ? $parent_post->post_content : '';
    }

    // Open CSV
    $file = fopen($_FILES['csv_file']['tmp_name'], 'r');

    if (!$file) {
        return;
    }

    $header = fgetcsv($file); // Read CSV header
    $count = 0;

    while (($row = fgetcsv($file)) !== false && $count < $num_pages) {

        $data = array_combine($header, $row);

        $title   = sanitize_text_field($data['title'] ?? '');
        $content = wp_kses_post($data['content'] ?? '');

        if (empty($title)) {
            continue;
        }

        // Clone parent structure
        $final_content = $parent_content;

        // Replace placeholders
        $final_content = str_replace('{{page_title}}', $title, $final_content);
        $final_content = str_replace('{{page_content}}', $content, $final_content);

        wp_insert_post([
            'post_title'   => $title,
            'post_content' => $final_content,
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_parent'  => $parent_id
        ]);

        $count++;
    }

    fclose($file);
}


?>
