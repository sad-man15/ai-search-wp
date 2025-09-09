<?php
/*
Plugin Name: AI Search WP
Description: Crawls documentation and provides AI-powered search with a basic fallback.
Version: 0.1.0
Author: Your Team
Text Domain: ai-search-wp
*/

if (!defined('ABSPATH')) {
    exit;
}

define('AISW_PLUGIN_VERSION', '0.1.0');
define('AISW_PLUGIN_FILE', __FILE__);
define('AISW_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AISW_PLUGIN_URL', plugin_dir_url(__FILE__));

spl_autoload_register(function ($class) {
    $prefix = 'AIS\\';
    $base_dir = AISW_PLUGIN_DIR . 'src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

register_activation_hook(__FILE__, function () {
    // Create DB tables and schedule crawl
    AIS\Admin\Installer::activate();
});

register_deactivation_hook(__FILE__, function () {
    AIS\Admin\Installer::deactivate();
});

add_action('init', function () {
    load_plugin_textdomain('ai-search-wp', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

// Admin settings page
add_action('admin_menu', function () {
    (new AIS\Admin\SettingsPage())->register();
});

add_action('admin_init', function () {
    (new AIS\Admin\SettingsPage())->register_settings();
});

// REST API routes
add_action('rest_api_init', function () {
    (new AIS\Rest\Api())->register_routes();
});

// Scheduled crawler
add_action('aisw_crawl_event', function () {
    (new AIS\Crawler\Crawler())->run();
});

// Frontend assets and UI injection
add_action('wp_enqueue_scripts', function () {
    wp_register_style('aisw-search-ui', AISW_PLUGIN_URL . 'assets/css/search-ui.css', [], AISW_PLUGIN_VERSION);
    wp_register_script('aisw-search-ui', AISW_PLUGIN_URL . 'assets/js/search-ui.js', ['wp-i18n'], AISW_PLUGIN_VERSION, true);
    wp_localize_script('aisw-search-ui', 'AISW', [
        'rest' => [
            'base' => esc_url_raw(rest_url('ai-search-wp/v1')),
            'nonce' => wp_create_nonce('wp_rest'),
        ],
    ]);
});

add_action('wp_footer', function () {
    // Basic auto-inject on pages; can be toggled later via settings
    if (!is_admin()) {
        wp_enqueue_style('aisw-search-ui');
        wp_enqueue_script('aisw-search-ui');
        include AISW_PLUGIN_DIR . 'templates/search-ui.php';
    }
});

// Shortcode alternative
add_shortcode('ai_docs_search', function () {
    wp_enqueue_style('aisw-search-ui');
    wp_enqueue_script('aisw-search-ui');
    ob_start();
    include AISW_PLUGIN_DIR . 'templates/search-ui.php';
    return ob_get_clean();
});

