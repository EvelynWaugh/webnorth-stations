<?php

/**
 * Custom Post Type Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles weather station custom post type registration and management
 */
class CustomPostType
{
    /**
     * Register the weather station custom post type
     *
     * @return void
     */
    public function register()
    {
        $this->register_post_type();
        $this->register_meta_fields();

        // Add meta boxes
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);

        // Save meta data
        add_action('save_post_weather_station', [$this, 'save_meta_data'], 10, 1);
    }

    /**
     * Register the weather_station custom post type
     *
     * @return void
     */
    private function register_post_type()
    {
        $args = [
            'labels' => [
                'name' => __('Weather Stations', 'webnorth'),
                'singular_name' => __('Weather Station', 'webnorth'),
                'add_new' => __('Add New', 'webnorth'),
                'add_new_item' => __('Add New Weather Station', 'webnorth'),
                'edit_item' => __('Edit Weather Station', 'webnorth'),
                'new_item' => __('New Weather Station', 'webnorth'),
                'view_item' => __('View Weather Station', 'webnorth'),
                'search_items' => __('Search Weather Stations', 'webnorth'),
                'not_found' => __('No weather stations found', 'webnorth'),
                'not_found_in_trash' => __('No weather stations found in trash', 'webnorth'),
            ],
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => 'webnorth-weather-stations',
            'show_in_rest' => true,
            'capability_type' => 'post',
            'has_archive' => false,
            'rewrite' => false,
            'supports' => ['title'],
            'menu_icon' => 'dashicons-location-alt',
        ];

        register_post_type('weather_station', $args);
    }

    /**
     * Register meta fields for weather station
     *
     * @return void
     */
    public function register_meta_fields()
    {
        // Latitude meta field
        register_post_meta('weather_station', '_station_lat', [
            'type' => 'number',
            'description' => __('Station latitude coordinate', 'webnorth'),
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => [$this, 'sanitize_coordinate'],
        ]);

        // Longitude meta field
        register_post_meta('weather_station', '_station_lng', [
            'type' => 'number',
            'description' => __('Station longitude coordinate', 'webnorth'),
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => [$this, 'sanitize_coordinate'],
        ]);

        // Weather data meta field
        register_post_meta('weather_station', '_weather_data', [
            'type' => 'string',
            'description' => __('Cached weather data', 'webnorth'),
            'single' => true,
            'show_in_rest' => false,
        ]);

        // Cache time meta field
        register_post_meta('weather_station', '_weather_cache_time', [
            'type' => 'integer',
            'description' => __('Weather data cache timestamp', 'webnorth'),
            'single' => true,
            'show_in_rest' => false,
        ]);
    }

    /**
     * Add meta boxes for weather station location
     *
     * @return void
     */
    public function add_meta_boxes()
    {
        add_meta_box(
            'weather_station_location',
            __('Station Location', 'webnorth'),
            [$this, 'render_location_meta_box'],
            'weather_station',
            'normal',
            'high'
        );
    }

    /**
     * Render the location meta box
     *
     * @param \WP_Post $post The post object.
     * @return void
     */
    public function render_location_meta_box($post)
    {
        // Add nonce for security
        wp_nonce_field('weather_station_location_nonce', 'weather_station_location_nonce');

        // Get current values
        $lat = get_post_meta($post->ID, '_station_lat', true);
        $lng = get_post_meta($post->ID, '_station_lng', true);

?>
        <div class="weather-station-location-fields">
            <p>
                <label for="station_lat">
                    <strong><?php esc_html_e('Latitude:', 'webnorth'); ?></strong>
                </label>
                <input
                    type="number"
                    id="station_lat"
                    name="station_lat"
                    value="<?php echo esc_attr($lat); ?>"
                    step="any"
                    min="-90"
                    max="90"
                    style="width: 100%;"
                    required />
                <span class="description">
                    <?php esc_html_e('Enter latitude between -90 and 90 degrees', 'webnorth'); ?>
                </span>
            </p>
            <p>
                <label for="station_lng">
                    <strong><?php esc_html_e('Longitude:', 'webnorth'); ?></strong>
                </label>
                <input
                    type="number"
                    id="station_lng"
                    name="station_lng"
                    value="<?php echo esc_attr($lng); ?>"
                    step="any"
                    min="-180"
                    max="180"
                    style="width: 100%;"
                    required />
                <span class="description">
                    <?php esc_html_e('Enter longitude between -180 and 180 degrees', 'webnorth'); ?>
                </span>
            </p>
        </div>
<?php
    }

    /**
     * Save meta data for weather station
     *
     * @param int $post_id The post ID.
     * @return void
     */
    public function save_meta_data($post_id)
    {
        // Check if nonce is set
        if (!isset($_POST['weather_station_location_nonce'])) {
            return;
        }

        // Verify nonce
        if (!wp_verify_nonce($_POST['weather_station_location_nonce'], 'weather_station_location_nonce')) {
            return;
        }

        // Check if this is an autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Check user permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Save latitude
        if (isset($_POST['station_lat'])) {
            $lat = floatval($_POST['station_lat']);

            if ($this->validate_latitude($lat)) {
                update_post_meta($post_id, '_station_lat', $lat);
            } else {
                add_settings_error(
                    'weather_station_location',
                    'invalid_latitude',
                    __('Invalid latitude. Must be between -90 and 90 degrees.', 'webnorth'),
                    'error'
                );
            }
        }

        // Save longitude
        if (isset($_POST['station_lng'])) {
            $lng = floatval($_POST['station_lng']);

            if ($this->validate_longitude($lng)) {
                update_post_meta($post_id, '_station_lng', $lng);
            } else {
                add_settings_error(
                    'weather_station_location',
                    'invalid_longitude',
                    __('Invalid longitude. Must be between -180 and 180 degrees.', 'webnorth'),
                    'error'
                );
            }
        }
    }

    /**
     * Sanitize coordinate value for meta field
     *
     * @param mixed $value The meta value to sanitize.
     * @return float The sanitized coordinate value.
     */
    public function sanitize_coordinate($value)
    {
        return floatval($value);
    }

    /**
     * Validate latitude coordinate
     *
     * @param float $lat The latitude value.
     * @return bool True if valid, false otherwise.
     */
    private function validate_latitude($lat)
    {
        return is_numeric($lat) && $lat >= -90 && $lat <= 90;
    }

    /**
     * Validate longitude coordinate
     *
     * @param float $lng The longitude value.
     * @return bool True if valid, false otherwise.
     */
    private function validate_longitude($lng)
    {
        return is_numeric($lng) && $lng >= -180 && $lng <= 180;
    }

    /**
     * Validate both coordinates
     *
     * @param float $lat The latitude value.
     * @param float $lng The longitude value.
     * @return bool True if both are valid, false otherwise.
     */
    private function validate_coordinates($lat, $lng)
    {
        return $this->validate_latitude($lat) && $this->validate_longitude($lng);
    }
}
