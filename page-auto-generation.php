<?php
/**
 * Plugin Name:       Page Auto Generator
 * Description:       Example block scaffolded with Create Block tool.
 * Version:           0.1.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            tharushak
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       page-auto-generation
 *
 * @package CreateBlock
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly.
}
// for fix the error 
/**
 * Convert curly apostrophes to standard apostrophes and sanitize text for WordPress
 */
function apg_clean_csv_text($text)
{
    // Remove surrounding double quotes if they exist
    $text = trim($text, '"');

    // Convert curly apostrophes / quotes to standard
    $text = str_replace("’", "'", $text);
    $text = str_replace("‘", "'", $text);
    $text = str_replace("“", '"', $text);
    $text = str_replace("”", '"', $text);

    // Clean for WordPress
    return wp_kses_post($text);
}



// for check files are loading or not
define('APG_PLUGIN_URL', plugin_dir_url(__FILE__));

// ADD THIS LINE TEMPORARILY:
error_log('APG Plugin loaded successfully');

// -------------------------
// Block Registration
// -------------------------
function create_block_page_auto_generation_block_init()
{
    if (function_exists('wp_register_block_types_from_metadata_collection')) {
        wp_register_block_types_from_metadata_collection(__DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php');
        return;
    }

    if (function_exists('wp_register_block_metadata_collection')) {
        wp_register_block_metadata_collection(__DIR__ . '/build', __DIR__ . '/build/blocks-manifest.php');
    }

    $manifest_data = require __DIR__ . '/build/blocks-manifest.php';
    foreach (array_keys($manifest_data) as $block_type) {
        register_block_type(__DIR__ . "/build/{$block_type}");
    }
}
add_action('init', 'create_block_page_auto_generation_block_init');

// -------------------------
// Admin Page
// -------------------------
function apg_add_admin_page()
{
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

function apg_admin_page_content()
{
    ?>
    <div class="wrap">
        <h1>Auto Page Generator</h1>

        <form method="post" enctype="multipart/form-data" action="admin.php?page=apg-auto-page-generator">
            <?php wp_nonce_field('apg_generate_pages', 'apg_nonce'); ?>

            <p>
                Number of Pages to Create:
                <input type="number" name="num_pages" max="100" required />
                Maximum 100 pages allowed
            </p>

            <p>
                Parent Page:
                <select name="parent_page" required>
                    <option value="">Select Page</option>
                    <?php
                    $pages = get_pages();
                    foreach ($pages as $page) {
                        echo '<option value="' . esc_attr($page->ID) . '">' . esc_html($page->post_title) . '</option>';
                    }
                    ?>
                </select>
            </p>
            <!-- 
update -->
            <p>
                Page Layout:
                <select name="page_layout" required>
                    <option value="">Select Layout</option>
                    <option value="layout_1">Cover + Content</option>
                    <option value="layout_2">Image center, Content</option>
                    <option value="layout_3">Image Left, Text Right</option>
                    <option value="layout_4">Minimal Text Only</option>
                    <option value="layout_5">Blog</option>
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


function apg_handle_csv_upload()
{
    // update
    $selected_layout = sanitize_text_field($_POST['page_layout'] ?? 'layout_1');


    error_log('Handler triggered'); // Check if handler runs at all

    // Check if form was submitted
    if (!isset($_POST['apg_generate'])) {
        error_log('Submit button not detected');
        return;
    }

    // Check nonce
    if (!isset($_POST['apg_nonce'])) {
        error_log('Nonce missing');
        return;
    }

    if (!wp_verify_nonce($_POST['apg_nonce'], 'apg_generate_pages')) {
        error_log('Nonce verification failed');
        return;
    } else {
        error_log('Nonce OK');
    }

    // Check CSV file
    if (empty($_FILES['csv_file']['tmp_name'])) {
        error_log('No CSV uploaded');
        error_log(print_r($_FILES, true)); // Show uploaded file info
        return;
    } else {
        error_log('CSV file detected: ' . $_FILES['csv_file']['name']);
    }

    // Get form values
    $parent_id = intval($_POST['parent_page']);
    $num_pages = intval($_POST['num_pages']);

    if ($num_pages > 100) {
        $num_pages = 100;
    }

    $parent_content = '';
    if ($parent_id) {
        $parent_post = get_post($parent_id);
        $parent_content = $parent_post ? $parent_post->post_content : '';
        error_log('Parent page content length: ' . strlen($parent_content));
    }

    // Open CSV
    $file = fopen($_FILES['csv_file']['tmp_name'], 'r');

    if (!$file) {
        error_log('Failed to open CSV');
        return;
    }

    $header = fgetcsv($file); // Read CSV header
    //  Fix Excel BOM issue on first column (page_title)
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
    if (!$header) {
        error_log('CSV header not found');
        fclose($file);
        return;
    }

    $count = 0;

    while (($row = fgetcsv($file)) !== false && $count < $num_pages) {
        // Debug column counts
        error_log('Header columns: ' . count($header));
        error_log('Row columns: ' . count($row));

        if (count($header) !== count($row)) {
            error_log('CSV column mismatch. Row skipped.');
            continue;
        }

        $data = array_combine($header, $row);


        $page_title = apg_clean_csv_text($data['page_title'] ?? '');

        $title1 = apg_clean_csv_text($data['title1'] ?? '');
        $content1 = apg_clean_csv_text($data['content1'] ?? '');

        $title2 = apg_clean_csv_text($data['title2'] ?? '');
        $content2 = apg_clean_csv_text($data['content2'] ?? '');

        $title3 = apg_clean_csv_text($data['title3'] ?? '');
        $content3 = apg_clean_csv_text($data['content3'] ?? '');

        $title4 = apg_clean_csv_text($data['title4'] ?? '');
        $content4 = apg_clean_csv_text($data['content4'] ?? '');

        $title5 = apg_clean_csv_text($data['title5'] ?? '');
        $content5 = apg_clean_csv_text($data['content5'] ?? '');

        $title6 = apg_clean_csv_text($data['title6'] ?? '');
        $content6 = apg_clean_csv_text($data['content6'] ?? '');


        $image_path = esc_url_raw($data['image_path'] ?? '');

        if (empty($page_title)) {
            error_log('Row skipped: missing page_title');
            continue;
        }

        $final_content = $parent_content;

        $final_content = str_replace('{{title1}}', $title1, $final_content);
        $final_content = str_replace('{{content1}}', $content1, $final_content);

        $final_content = str_replace('{{title2}}', $title2, $final_content);
        $final_content = str_replace('{{content2}}', $content2, $final_content);

        $final_content = str_replace('{{title3}}', $title3, $final_content);
        $final_content = str_replace('{{content3}}', $content3, $final_content);

        $final_content = str_replace('{{title4}}', $title4, $final_content);
        $final_content = str_replace('{{content4}}', $content4, $final_content);

        $final_content = str_replace('{{title5}}', $title5, $final_content);
        $final_content = str_replace('{{content5}}', $content5, $final_content);

        $final_content = str_replace('{{title6}}', $title6, $final_content);
        $final_content = str_replace('{{content6}}', $content6, $final_content);


        $final_content = str_replace('{{image_path}}', $image_path, $final_content);

        // Page template
        switch ($selected_layout) {

            case 'layout_1':
                $template = '
<!-- wp:cover {"url":"' . esc_url($image_path) . '","dimRatio":40,"align":"full"} -->
<div class="wp-block-cover alignfull" style="background-image:url(' . esc_url($image_path) . ')">
    <span class="wp-block-cover__background has-background-dim"></span>
    <div class="wp-block-cover__inner-container">
        <h1>' . esc_html($title1) . '</h1>
        <p>' . wp_kses_post($content1) . '</p>
    </div>
</div>
<!-- /wp:cover -->

<!-- wp:group -->
<div class="wp-block-group">
    <h2>' . esc_html($title2) . '</h2>
    <p>' . wp_kses_post($content2) . '</p>

    <h2>' . esc_html($title3) . '</h2>
    <p>' . wp_kses_post($content3) . '</p>

    <h2>' . esc_html($title4) . '</h2>
    <p>' . wp_kses_post($content4) . '</p>

    <h2>' . esc_html($title5) . '</h2>
    <p>' . wp_kses_post($content5) . '</p>

    <h2>' . esc_html($title6) . '</h2>
    <p>' . wp_kses_post($content6) . '</p>
</div>
<!-- /wp:group -->
';
                break;

            case 'layout_2':
                $template = '

<!-- wp:image {"align":"center","sizeSlug":"large"} -->
<figure class="wp-block-image aligncenter size-large">
    <img src="' . esc_url($image_path) . '" alt="" />
</figure>
<!-- /wp:image -->
<!-- wp:group -->
<div class="wp-block-group">
   <h1>' . esc_html($title1) . '</h1>
    <p>' . wp_kses_post($content1) . '</p>

    <h2>' . esc_html($title2) . '</h2>
    <p>' . wp_kses_post($content2) . '</p>

    <h2>' . esc_html($title3) . '</h2>
    <p>' . wp_kses_post($content3) . '</p>

    <h2>' . esc_html($title4) . '</h2>
    <p>' . wp_kses_post($content4) . '</p>

    <h2>' . esc_html($title5) . '</h2>
    <p>' . wp_kses_post($content5) . '</p>

    <h2>' . esc_html($title6) . '</h2>
    <p>' . wp_kses_post($content6) . '</p>
</div>
<!-- /wp:group -->


';
                break;


            case 'layout_3':
                $template = '
<!-- wp:columns -->
<div class="wp-block-columns">
    <div class="wp-block-column">
        <img src="' . esc_url($image_path) . '" />
    </div>
    <div class="wp-block-column">
        <h1>' . esc_html($title1) . '</h1>
        <p>' . wp_kses_post($content1) . '</p>

    <h2>' . esc_html($title2) . '</h2>
    <p>' . wp_kses_post($content2) . '</p>
    
    <h2>' . esc_html($title3) . '</h2>
    <p>' . wp_kses_post($content3) . '</p>

    <h2>' . esc_html($title4) . '</h2>
    <p>' . wp_kses_post($content4) . '</p>

    <h2>' . esc_html($title5) . '</h2>
    <p>' . wp_kses_post($content5) . '</p>

    <h2>' . esc_html($title6) . '</h2>
    <p>' . wp_kses_post($content6) . '</p>
    </div>
</div>
<!-- /wp:columns -->
';
                break;

            case 'layout_4':
                $template = '
<!-- wp:group -->
<div class="wp-block-group">
    <h1>' . esc_html($title1) . '</h1>
    <p>' . wp_kses_post($content1) . '</p>
    
    <h2>' . esc_html($title2) . '</h2>
    <p>' . wp_kses_post($content2) . '</p>
    
    <h2>' . esc_html($title3) . '</h2>
    <p>' . wp_kses_post($content3) . '</p>

    <h2>' . esc_html($title4) . '</h2>
    <p>' . wp_kses_post($content4) . '</p>

    <h2>' . esc_html($title5) . '</h2>
    <p>' . wp_kses_post($content5) . '</p>

    <h2>' . esc_html($title6) . '</h2>
    <p>' . wp_kses_post($content6) . '</p>
</div>
<!-- /wp:group -->
';
                break;


            case 'layout_5':
                $template = '
<h1>' . esc_html($title1) . '</h1>
<!-- wp:image {"align":"center","sizeSlug":"large"} -->
<figure class="wp-block-image aligncenter size-large">
    <img src="' . esc_url($image_path) . '" alt="" />
</figure>
<!-- /wp:image -->
<!-- wp:group -->
<div class="wp-block-group">
   
    <p>' . wp_kses_post($content1) . '</p>

    <h2>' . esc_html($title2) . '</h2>
    <p>' . wp_kses_post($content2) . '</p>

    <h2>' . esc_html($title3) . '</h2>
    <p>' . wp_kses_post($content3) . '</p>
    
    <h2>' . esc_html($title4) . '</h2>
    <p>' . wp_kses_post($content4) . '</p>

    <h2>' . esc_html($title5) . '</h2>
    <p>' . wp_kses_post($content5) . '</p>

    <h2>' . esc_html($title6) . '</h2>
    <p>' . wp_kses_post($content6) . '</p>
</div>
<!-- /wp:group -->


';
                break;


        }


        $final_content = $template;



        $insert_id = wp_insert_post([
            'post_title' => $page_title,
            'post_content' => $final_content,
            'post_status' => 'publish',
            'post_type' => 'page',
            'post_parent' => $parent_id
        ]);

        if (is_wp_error($insert_id)) {

            error_log('Failed to insert page: ' . $insert_id->get_error_message());

        } else {

            //  Set featured image from CSV image_path
            if ($image_path) {
                $attachment_id = attachment_url_to_postid($image_path);
                if ($attachment_id) {
                    set_post_thumbnail($insert_id, $attachment_id);
                } else {
                    error_log('Image not found in Media Library: ' . $image_path);
                }
            }

            error_log('Page created: ' . $page_title . ' (ID ' . $insert_id . ')');
        }


        $count++;
    }


    fclose($file);

    // Store success message
    set_transient(
        'apg_success_notice',
        sprintf('%d pages generated successfully!', $count),
        30
    );

    // Redirect to avoid resubmission
    wp_safe_redirect(
        add_query_arg('apg_status', 'success', menu_page_url('apg-auto-page-generator', false))
    );
    exit;


}

function apg_admin_success_notice()
{
    if (!isset($_GET['apg_status']) || $_GET['apg_status'] !== 'success') {
        return;
    }

    $message = get_transient('apg_success_notice');

    if ($message) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>✅ <?php echo esc_html($message); ?></strong></p>
        </div>
        <?php
        delete_transient('apg_success_notice');
    }
}
add_action('admin_notices', 'apg_admin_success_notice');


?>