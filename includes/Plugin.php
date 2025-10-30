<?php

/**
 * Main Plugin Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin orchestrator class
 */
class Plugin
{
    /**
     * Custom Post Type instance
     *
     * @var CustomPostType
     */
    private $custom_post_type;

    /**
     * REST Controller instance
     *
     * @var RestController
     */
    private $rest_controller;

    /**
     * Weather Service instance
     *
     * @var WeatherService
     */
    private $weather_service;

    /**
     * Cache Manager instance
     *
     * @var CacheManager
     */
    private $cache_manager;

    /**
     * Settings instance
     *
     * @var Settings
     */
    private $settings;

    /**
     * Admin Menu instance
     *
     * @var AdminMenu
     */
    private $admin_menu;

    /**
     * Initialize the plugin
     *
     * @return void
     */
    public function init()
    {
        // Initialize components
        $this->cache_manager = new CacheManager();
        $this->weather_service = new WeatherService();
        $this->custom_post_type = new CustomPostType();
        $this->rest_controller = new RestController($this->weather_service, $this->cache_manager);
        $this->settings = new Settings();
        $this->admin_menu = new AdminMenu();

        // Register hooks
        $this->register_hooks();
    }

    /**
     * Register WordPress hooks
     *
     * @return void
     */
    public function register_hooks()
    {
        // Register custom post type
        add_action('init', [$this->custom_post_type, 'register']);

        // Register REST API routes
        add_action('rest_api_init', [$this->rest_controller, 'register_routes']);

        // Initialize admin menu
        $this->admin_menu->init();

        // Initialize settings
        $this->settings->init();

        // Enqueue assets
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // Filter Map Page content
        add_filter('the_content', [$this, 'filter_map_page_content']);

        // Add Map Page state label in admin
        add_filter('display_post_states', [$this, 'add_map_page_state'], 10, 2);
    }

    /**
     * Enqueue scripts and styles on Map Page only
     *
     * This method loads all necessary assets for the interactive map:
     * 1. Leaflet library (CSS and JS) for map rendering
     * 2. Plugin's compiled assets (CSS and JS)
     * 3. Passes initial data to JavaScript to avoid extra AJAX requests
     *
     * @return void
     */
    public function enqueue_assets()
    {
        // Only enqueue on the Map Page to avoid loading unnecessary assets
        if (!is_page('map')) {
            return;
        }

        // Enqueue Leaflet CSS from CDN
        wp_enqueue_style(
            'leaflet',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
            [],
            '1.9.4'
        );

        // Enqueue Leaflet JS from CDN (loaded in footer)
        wp_enqueue_script(
            'leaflet',
            'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
            [],
            '1.9.4',
            true
        );

        // Enqueue plugin's compiled CSS
        wp_enqueue_style(
            'webnorth-styles',
            WEBNORTH_PLUGIN_URL . 'assets/dist/css/main.css',
            [],
            WEBNORTH_VERSION
        );

        // Enqueue plugin's compiled JS (depends on Leaflet, loaded in footer)
        wp_enqueue_script(
            'webnorth-app',
            WEBNORTH_PLUGIN_URL . 'assets/dist/js/main.js',
            ['leaflet'],
            WEBNORTH_VERSION,
            true
        );

        // Pass initial data to JavaScript via wp_localize_script
        // This avoids an extra AJAX request on page load for station data
        wp_localize_script(
            'webnorth-app',
            'webnorthData',
            [
                'restUrl' => rest_url('webnorth/v1'), // REST API base URL
                'nonce' => wp_create_nonce('wp_rest'), // Security nonce for authenticated requests
                'stations' => $this->get_initial_stations(), // Pre-load all stations
                'nearestDistance' => Settings::get_nearest_distance(), // Max distance for nearest station
            ]
        );
    }

    /**
     * Get initial stations data to avoid extra request
     *
     * @return array
     */
    private function get_initial_stations()
    {
        $args = [
            'post_type' => 'weather_station',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ];

        $query = new \WP_Query($args);
        $stations = [];

        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $post_id = get_the_ID();

                $lat = get_post_meta($post_id, '_station_lat', true);
                $lng = get_post_meta($post_id, '_station_lng', true);

                if ($lat && $lng) {
                    $stations[] = [
                        'id' => $post_id,
                        'title' => get_the_title(),
                        'lat' => floatval($lat),
                        'lng' => floatval($lng),
                    ];
                }
            }
            wp_reset_postdata();
        }

        return $stations;
    }

    /**
     * Add Map Page state label in admin pages list
     *
     * @param array $post_states An array of post display states
     * @param \WP_Post $post The current post object
     * @return array Modified post states
     */
    public function add_map_page_state($post_states, $post)
    {
        // Check if this is the Map Page
        $is_map_page = get_post_meta($post->ID, '_webnorth_map_page', true);

        if ($is_map_page && get_post_type($post) === 'page') {
            // Add state label like WooCommerce does with "Shop Page"
            $post_states['webnorth_map_page'] = __('Map Page', 'webnorth');
        }

        return $post_states;
    }

    /**
     * Filter Map Page content to inject HTML structure
     *
     * @param string $content The page content
     * @return string Modified content
     */
    public function filter_map_page_content($content)
    {
        // Only filter on the Map Page
        if (!is_page('map')) {
            return $content;
        }

        // Build the Map Page HTML structure
        $html = '<div class="map-page">';
        $html .= '<section class="header-section" aria-label="Weather Stations Header">';
        $html .= '<h1>Weather Stations</h1>';
        $html .= '<p class="subtitle">Explore real-time weather data from stations around the world</p>';
        $html .= '<div id="my-locations" class="my-locations" style="display: none;" aria-label="Bookmarked Locations">';
        $html .= '<h2>My Locations</h2>';
        $html .= '<div class="locations-list" role="list"></div>';
        $html .= '</div>';
        $html .= '<div class="scroll-indicator" aria-hidden="true">';
        $html .= '<span>Scroll Down</span>';
        $html .= '<div class="arrow">↓</div>';
        $html .= '</div>';
        $html .= '</section>';
        $html .= '<section class="map-section" aria-label="Interactive Map">';
        $html .= '<div id="map" role="application" aria-label="Weather station map"></div>';
        $html .= '</section>';
        $html .= '</div>';

        return $html;
    }
}
