<?php
/**
 * Admin class for Auto Page Generator
 */

if (!defined('ABSPATH')) {
    exit;
}

class APG_Admin {
    
    public function init() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_apg_create_pages', array($this, 'ajax_create_pages'));
    }
    
    /**
     * Add menu item under Pages
     */
    public function add_admin_menu() {
        add_pages_page(
            __('Auto Page Generator', 'auto-page-generator'),
            __('Auto Page Generator', 'auto-page-generator'),
            'edit_pages',
            'auto-page-generator',
            array($this, 'render_admin_page')
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_scripts($hook) {
        // Only load on our plugin page
        if ($hook !== 'pages_page_auto-page-generator') {
            return;
        }
        
        wp_enqueue_style(
            'apg-admin-style',
            APG_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            APG_VERSION
        );
        
        wp_enqueue_script(
            'apg-admin-script',
            APG_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            APG_VERSION,
            true
        );
        
        wp_localize_script('apg-admin-script', 'apgData', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('apg_create_pages_nonce'),
            'max_pages' => 100
        ));
    }
    
    /**
     * Render the admin page
     */
    public function render_admin_page() {
        // Get all published pages for dropdown
        $pages = get_pages(array(
            'post_status' => 'publish',
            'sort_column' => 'post_title'
        ));
        
        ?>
        <div class="wrap apg-container">
            <h1><?php echo esc_html__('Auto Page Generator', 'auto-page-generator'); ?></h1>
            
            <div class="apg-card">
                <form id="apg-form" enctype="multipart/form-data">
                    
                    <!-- Number of Pages -->
                    <div class="apg-field">
                        <label for="apg-num-pages">
                            <?php echo esc_html__('Number of Pages to Create:', 'auto-page-generator'); ?>
                        </label>
                        <input 
                            type="number" 
                            id="apg-num-pages" 
                            name="num_pages" 
                            min="1" 
                            max="100" 
                            value="10"
                            required
                        >
                        <p class="description"><?php echo esc_html__('Maximum 100 pages allowed', 'auto-page-generator'); ?></p>
                    </div>
                    
                    <!-- Parent Page -->
                    <div class="apg-field">
                        <label for="apg-parent-page">
                            <?php echo esc_html__('Parent Page:', 'auto-page-generator'); ?>
                        </label>
                        <select id="apg-parent-page" name="parent_page" required>
                            <option value=""><?php echo esc_html__('-- Select a Parent Page --', 'auto-page-generator'); ?></option>
                            <?php foreach ($pages as $page): ?>
                                <option value="<?php echo esc_attr($page->ID); ?>">
                                    <?php echo esc_html($page->post_title); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><?php echo esc_html__('Select an existing page to copy the structure from', 'auto-page-generator'); ?></p>
                    </div>
                    
                    <!-- CSV Upload -->
                    <div class="apg-field">
                        <label for="apg-csv-file">
                            <?php echo esc_html__('Upload your data:', 'auto-page-generator'); ?>
                        </label>
                        <input 
                            type="file" 
                            id="apg-csv-file" 
                            name="csv_file" 
                            accept=".csv"
                            required
                        >
                        <p class="description">
                            <?php echo esc_html__('Upload a CSV file with columns: title, description, and other metadata', 'auto-page-generator'); ?>
                        </p>
                    </div>
                    
                    <!-- Submit Button -->
                    <div class="apg-field">
                        <button type="submit" class="button button-primary button-large" id="apg-create-btn">
                            <?php echo esc_html__('Create Pages', 'auto-page-generator'); ?>
                        </button>
                    </div>
                    
                </form>
                
                <!-- Progress and Messages -->
                <div id="apg-progress" style="display: none;">
                    <div class="apg-progress-bar">
                        <div class="apg-progress-fill" id="apg-progress-fill"></div>
                    </div>
                    <p id="apg-progress-text"></p>
                </div>
                
                <div id="apg-messages"></div>
            </div>
            
            <!-- CSV Format Help -->
            <div class="apg-card apg-help">
                <h2><?php echo esc_html__('CSV Format Guide', 'auto-page-generator'); ?></h2>
                <p><?php echo esc_html__('Your CSV file should have the following columns:', 'auto-page-generator'); ?></p>
                <ul>
                    <li><strong>title</strong> - Page title (required)</li>
                    <li><strong>description</strong> - Page description/excerpt (optional)</li>
                    <li><strong>meta_keywords</strong> - Meta keywords (optional)</li>
                    <li><strong>meta_description</strong> - Meta description (optional)</li>
                </ul>
                <p><strong><?php echo esc_html__('Example CSV:', 'auto-page-generator'); ?></strong></p>
                <code>title,description,meta_keywords,meta_description<br>
                "About Us","Learn more about our company","company, about","Company information"<br>
                "Contact","Get in touch with us","contact, email","Contact page"</code>
            </div>
        </div>
        <?php
    }
    
    /**
     * AJAX handler for page creation
     */
    public function ajax_create_pages() {
        check_ajax_referer('apg_create_pages_nonce', 'nonce');
        
        if (!current_user_can('edit_pages')) {
            wp_send_json_error(array('message' => __('Insufficient permissions', 'auto-page-generator')));
        }
        
        // Validate inputs
        $num_pages = isset($_POST['num_pages']) ? intval($_POST['num_pages']) : 0;
        $parent_id = isset($_POST['parent_page']) ? intval($_POST['parent_page']) : 0;
        
        if ($num_pages < 1 || $num_pages > 100) {
            wp_send_json_error(array('message' => __('Invalid number of pages', 'auto-page-generator')));
        }
        
        if (!$parent_id || get_post_status($parent_id) !== 'publish') {
            wp_send_json_error(array('message' => __('Invalid parent page', 'auto-page-generator')));
        }
        
        // Handle file upload
        if (empty($_FILES['csv_file']['tmp_name'])) {
            wp_send_json_error(array('message' => __('No CSV file uploaded', 'auto-page-generator')));
        }
        
        // Process the CSV and create pages
        $processor = new APG_Processor();
        $result = $processor->process_csv($_FILES['csv_file']['tmp_name'], $parent_id, $num_pages);
        
        if ($result['success']) {
            wp_send_json_success($result);
        } else {
            wp_send_json_error($result);
        }
    }
}