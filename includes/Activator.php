<?php
/**
 * Plugin Activator Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles plugin activation tasks
 */
class Activator {
    /**
     * Run activation tasks
     *
     * @return void
     */
    public static function activate() {
        self::create_map_page();
    }

    /**
     * Create the Map Page on activation
     *
     * @return void
     */
    private static function create_map_page() {
        // Check if a page with slug 'map' already exists
        $existing_page = get_page_by_path('map');

        if ($existing_page) {
            // Page already exists, skip creation
            return;
        }

        // Create the Map Page
        $page_data = [
            'post_title'   => 'Map',
            'post_name'    => 'map',
            'post_content' => '',
            'post_status'  => 'publish',
            'post_type'    => 'page',
            'post_author'  => 1,
            'meta_input' => [
                '_webnorth_map_page' => '1'
            ]
        ];

        $page_id = wp_insert_post($page_data);

    }
}
