<?php

/**
 * Cache Manager Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles server-side caching of weather data using WordPress transients
 */
class CacheManager
{
    /**
     * Cache TTL in seconds (24 hours)
     *
     * @var int
     */
    private const CACHE_TTL = 86400;

    /**
     * Cache key prefix
     *
     * @var string
     */
    private const CACHE_PREFIX = 'webnorth_weather_';

    /**
     * Generate cache key for a station
     *
     * @param int $station_id The weather station post ID.
     * @return string The cache key.
     */
    private function get_cache_key($station_id)
    {
        return self::CACHE_PREFIX . $station_id;
    }

    /**
     * Get cached weather data for a station
     *
     * @param int $station_id The weather station post ID.
     * @return array|null The cached weather data or null if not found/expired.
     */
    public function get_cached_weather($station_id)
    {
        $cache_key = $this->get_cache_key($station_id);
        $cached_data = get_transient($cache_key);

        if ($cached_data === false) {
            return null;
        }

        return $cached_data;
    }

    /**
     * Set cached weather data for a station with 24-hour TTL
     *
     * @param int   $station_id The weather station post ID.
     * @param array $data The weather data to cache.
     * @return void
     */
    public function set_cached_weather($station_id, $data)
    {
        $cache_key = $this->get_cache_key($station_id);
        set_transient($cache_key, $data, self::CACHE_TTL);
    }

    /**
     * Check if cached weather data is valid (exists and not expired)
     *
     * @param int $station_id The weather station post ID.
     * @return bool True if cache is valid, false otherwise.
     */
    public function is_cache_valid($station_id)
    {
        $cache_key = $this->get_cache_key($station_id);
        $cached_data = get_transient($cache_key);

        return $cached_data !== false;
    }

    /**
     * Clear cache for a specific station
     *
     * @param int $station_id The weather station post ID.
     * @return bool True if cache was deleted, false otherwise.
     */
    public function clear_station_cache($station_id)
    {
        $cache_key = $this->get_cache_key($station_id);
        return delete_transient($cache_key);
    }

    /**
     * Clear all weather cache
     *
     * Useful for admin actions or when weather data needs to be refreshed
     * across all stations (e.g., after API key change or data issues).
     * Iterates through all published weather stations and clears their cache.
     *
     * @return int Number of stations cleared
     */
    public function clear_all_cache()
    {
        global $wpdb;

        // Query all published weather station IDs from database
        $station_ids = $wpdb->get_col(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'weather_station' AND post_status = 'publish'"
        );

        // Clear cache for each station and count successful deletions
        $cleared = 0;
        foreach ($station_ids as $station_id) {
            if ($this->clear_station_cache($station_id)) {
                $cleared++;
            }
        }

        return $cleared;
    }

    /**
     * Count cached stations
     *
     * Useful for admin dashboard or debugging to see how many stations
     * currently have cached weather data. Queries the options table for
     * transients matching our cache key prefix.
     *
     * @return int Number of stations with cached data
     */
    public function count_cached_stations()
    {
        global $wpdb;

        // Count transients with our prefix in the options table
        // WordPress stores transients as options with '_transient_' prefix
        $count = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE %s",
                '_transient_' . self::CACHE_PREFIX . '%'
            )
        );

        return intval($count);
    }
}
