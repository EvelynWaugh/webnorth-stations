<?php
/**
 * REST Controller Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles REST API endpoints for front-end communication
 */
class RestController {
    /**
     * REST API namespace
     *
     * @var string
     */
    private $namespace = 'webnorth/v1';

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
     * Constructor
     *
     * @param WeatherService $weather_service Weather service instance
     * @param CacheManager   $cache_manager Cache manager instance
     */
    public function __construct($weather_service, $cache_manager) {
        $this->weather_service = $weather_service;
        $this->cache_manager = $cache_manager;
    }

    /**
     * Register REST API routes
     *
     * @return void
     */
    public function register_routes() {
        // GET /stations - Return all weather stations
        register_rest_route($this->namespace, '/stations', [
            'methods' => 'GET',
            'callback' => [$this, 'get_stations'],
            'permission_callback' => '__return_true',
        ]);

        // GET /stations/{id} - Return single station
        register_rest_route($this->namespace, '/stations/(?P<id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_station'],
            'permission_callback' => '__return_true',
            'args' => [
                'id' => [
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    },
                ],
            ],
        ]);

        // POST /weather/{id} - Fetch weather data for station
        register_rest_route($this->namespace, '/weather/(?P<id>\d+)', [
            'methods' => 'POST',
            'callback' => [$this, 'get_weather'],
            'permission_callback' => [$this, 'verify_nonce'],
            'args' => [
                'id' => [
                    'validate_callback' => function($param) {
                        return is_numeric($param);
                    },
                ],
            ],
        ]);
    }

    /**
     * Get all weather stations
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response Response object
     */
    public function get_stations($request) {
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

        return rest_ensure_response($stations);
    }

    /**
     * Get single weather station
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error Response object or error
     */
    public function get_station($request) {
        $station_id = $request->get_param('id');

        // Check if post exists and is a weather station
        $post = get_post($station_id);
        
        if (!$post || $post->post_type !== 'weather_station' || $post->post_status !== 'publish') {
            return new \WP_Error(
                'station_not_found',
                'Weather station not found',
                ['status' => 404]
            );
        }

        $lat = get_post_meta($station_id, '_station_lat', true);
        $lng = get_post_meta($station_id, '_station_lng', true);

        if (!$lat || !$lng) {
            return new \WP_Error(
                'invalid_station',
                'Station coordinates not configured',
                ['status' => 500]
            );
        }

        $station = [
            'id' => $station_id,
            'title' => get_the_title($station_id),
            'lat' => floatval($lat),
            'lng' => floatval($lng),
        ];

        return rest_ensure_response($station);
    }

    /**
     * Get weather data for a station
     *
     * This endpoint implements a cache-first strategy:
     * 1. Validates the station exists and has coordinates
     * 2. Checks for cached weather data (24-hour TTL)
     * 3. If cache miss, fetches fresh data from OpenWeatherMap API
     * 4. Caches the fresh data for future requests
     * 5. Returns weather data to front-end
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error Response object or error
     */
    public function get_weather($request) {
        $station_id = $request->get_param('id');

        // Validate station exists and is published
        $post = get_post($station_id);
        
        if (!$post || $post->post_type !== 'weather_station' || $post->post_status !== 'publish') {
            return new \WP_Error(
                'station_not_found',
                'Weather station not found',
                ['status' => 404]
            );
        }

        // Get station coordinates from post meta
        $lat = get_post_meta($station_id, '_station_lat', true);
        $lng = get_post_meta($station_id, '_station_lng', true);

        if (!$lat || !$lng) {
            return new \WP_Error(
                'invalid_station',
                'Station coordinates not configured',
                ['status' => 500]
            );
        }

        // Check cache first to avoid unnecessary API calls
        // Cache is valid for 24 hours (managed by CacheManager)
        $cached_weather = $this->cache_manager->get_cached_weather($station_id);
        
        if ($cached_weather !== null) {
            // Cache hit - return cached data immediately
            $cached_weather['cached'] = true;
            return rest_ensure_response($cached_weather);
        }

        // Cache miss - fetch fresh weather data from OpenWeatherMap API
        $weather_data = $this->weather_service->fetch_weather(floatval($lat), floatval($lng));

        // Check for API errors (network issues, invalid key, etc.)
        if (isset($weather_data['error']) && $weather_data['error'] === true) {
            return new \WP_Error(
                'weather_api_error',
                $weather_data['message'],
                ['status' => 502]
            );
        }

        // Store fresh data in cache for 24 hours
        $this->cache_manager->set_cached_weather($station_id, $weather_data);

        return rest_ensure_response($weather_data);
    }

    /**
     * Verify nonce for authenticated requests
     *
     * @param \WP_REST_Request $request Request object
     * @return bool True if nonce is valid, false otherwise
     */
    public function verify_nonce($request) {
        $nonce = $request->get_header('X-WP-Nonce');
        
        if (!$nonce) {
            return false;
        }

        return wp_verify_nonce($nonce, 'wp_rest');
    }
}
