<?php
/**
 * Plugin Name: Auto Page Generator
 * Plugin URI: https://example.com
 * Description: Automatically generate multiple pages from CSV data based on a parent page structure
 * Version: 1.0.0
 * Author: Tharusha Kavinda
 * Author URI: www.linkedin.com/in/tharusha-fullstackdeveloper
 * License: GPL v2 or later
 * Text Domain: auto-page-generator
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('APG_VERSION', '1.0.0');
define('APG_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('APG_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once APG_PLUGIN_DIR . 'includes/class-apg-admin.php';
require_once APG_PLUGIN_DIR . 'includes/class-apg-processor.php';

// Initialize the plugin
function apg_init() {
    $admin = new APG_Admin();
    $admin->init();
}
add_action('plugins_loaded', 'apg_init');

// Activation hook
register_activation_hook(__FILE__, 'apg_activate');
function apg_activate() {
    // Add any activation tasks here
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'apg_deactivate');
function apg_deactivate() {
    // Add any deactivation tasks here
}