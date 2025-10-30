<?php

/**
 * Weather Service Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages OpenWeatherMap API integration
 */
class WeatherService
{
    /**
     * OpenWeatherMap API base URL
     *
     * @var string
     */
    private $api_base_url = 'https://api.openweathermap.org/data/2.5/weather';

    /**
     * Fetch weather data from OpenWeatherMap API
     *
     * This method handles the complete flow of fetching weather data:
     * 1. Validates API key is configured
     * 2. Makes HTTP request to OpenWeatherMap
     * 3. Handles errors and validates response
     * 4. Parses and formats data for front-end consumption
     *
     * @param float $lat Latitude coordinate
     * @param float $lng Longitude coordinate
     * @return array Weather data or error information
     */
    public function fetch_weather($lat, $lng)
    {
        // Get API key from WordPress options using Settings class
        $api_key = Settings::get_api_key();

        // Validate API key is configured before making request
        if (empty($api_key)) {
            return [
                'error' => true,
                'message' => 'OpenWeatherMap API key not configured. Please configure it in Settings > Weather Station.',
            ];
        }

        // Build complete API URL with coordinates and API key
        $url = $this->build_api_url($lat, $lng, $api_key);

        // Make HTTP GET request to OpenWeatherMap API with 15 second timeout
        $response = wp_remote_get($url, [
            'timeout' => 15,
        ]);

        // Handle WordPress HTTP API errors (network issues, timeouts, etc.)
        if (is_wp_error($response)) {
            error_log('WeatherService: API request failed - ' . $response->get_error_message());
            return [
                'error' => true,
                'message' => 'Unable to fetch weather data',
            ];
        }

        // Extract HTTP status code from response
        $status_code = wp_remote_retrieve_response_code($response);

        // Parse JSON response body
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        // Handle non-200 status codes (API errors, invalid key, etc.)
        if ($status_code !== 200) {
            error_log('WeatherService: API returned status code ' . $status_code);
            error_log('WeatherService: API returned data ' . json_encode($data));
            return [
                'error' => true,
                'message' => 'Weather service unavailable',
                'body' =>  $data
            ];
        }

        // Validate JSON parsing was successful
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('WeatherService: Failed to parse API response');
            return [
                'error' => true,
                'message' => 'Invalid weather data received',
            ];
        }

        // Format and return weather data for front-end
        return $this->parse_response($data);
    }

    /**
     * Build OpenWeatherMap API URL with parameters
     *
     * @param float $lat Latitude coordinate
     * @param float $lng Longitude coordinate
     * @param string $api_key OpenWeatherMap API key
     * @return string Complete API URL
     */
    private function build_api_url($lat, $lng, $api_key)
    {
        $params = [
            'lat' => $lat,
            'lon' => $lng,
            'appid' => $api_key,
            'units' => 'metric',
        ];

        return $this->api_base_url . '?' . http_build_query($params);
    }

    /**
     * Parse and format OpenWeatherMap API response for front-end
     *
     * Extracts relevant weather data from the API response and formats it
     * into a consistent structure for the front-end. All values are sanitized
     * and type-cast to ensure data integrity.
     *
     * @param array $data Raw API response data
     * @return array Formatted weather data
     */
    private function parse_response($data)
    {
        // Validate response contains required fields (main weather data and conditions)
        if (!isset($data['main']) || !isset($data['weather'])) {
            return [
                'error' => true,
                'message' => 'Invalid weather data format',
            ];
        }

        // Extract and format weather data with fallback values
        // Temperature values are in Celsius (units=metric in API request)
        return [
            'temp' => isset($data['main']['temp']) ? floatval($data['main']['temp']) : 0,
            'feels_like' => isset($data['main']['feels_like']) ? floatval($data['main']['feels_like']) : 0,
            'humidity' => isset($data['main']['humidity']) ? intval($data['main']['humidity']) : 0,
            'pressure' => isset($data['main']['pressure']) ? intval($data['main']['pressure']) : 0,
            'main' => isset($data['weather'][0]['main']) ? sanitize_text_field($data['weather'][0]['main']) : '',
            'description' => isset($data['weather'][0]['description']) ? sanitize_text_field($data['weather'][0]['description']) : '',
            'icon' => isset($data['weather'][0]['icon']) ? sanitize_text_field($data['weather'][0]['icon']) : '',
            'wind_speed' => isset($data['wind']['speed']) ? floatval($data['wind']['speed']) : 0,
            'cached' => false, // Mark as fresh data (not from cache)
            'cache_time' => time(), // Store timestamp for cache management
        ];
    }
}
