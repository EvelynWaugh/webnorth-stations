<?php

/**
 * Plugin Name: WebNorth Weather Station
 * Plugin URI: https://webnorth.com
 * Description: Interactive weather station map with OpenStreetMap integration and real-time weather data
 * Version: 1.0.0
 * Author: WebNorth
 * Author URI: https://webnorth.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: webnorth
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('WEBNORTH_VERSION', '1.0.0');
define('WEBNORTH_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('WEBNORTH_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WEBNORTH_PLUGIN_FILE', __FILE__);

// Register SPL autoloader for Webnorth namespace
spl_autoload_register(function ($class) {
    // Check if the class uses the Webnorth namespace
    $prefix = 'Webnorth\\';
    $base_dir = WEBNORTH_PLUGIN_DIR . 'includes/';

    // Does the class use the namespace prefix?
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // No, move to the next registered autoloader
        return;
    }

    // Get the relative class name
    $relative_class = substr($class, $len);

    // Replace namespace separators with directory separators
    // and append .php
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

    // If the file exists, require it
    if (file_exists($file)) {
        require $file;
    }
});

// Register activation hook
register_activation_hook(__FILE__, ['Webnorth\Activator', 'activate']);

// Initialize the plugin
add_action('plugins_loaded', function () {
    $plugin = new Webnorth\Plugin();
    $plugin->init();
});
