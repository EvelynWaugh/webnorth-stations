<?php

/**
 * Settings Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles admin settings page for API key configuration
 */
class Settings
{
    /**
     * Option name for storing API key
     *
     * @var string
     */
    const OPTION_NAME = 'webnorth_api_key';

    /**
     * Option name for storing nearest station distance
     *
     * @var string
     */
    const DISTANCE_OPTION = 'webnorth_nearest_distance';

    /**
     * Settings page slug
     *
     * @var string
     */
    const PAGE_SLUG = 'webnorth-settings';

    /**
     * Initialize settings
     *
     * @return void
     */
    public function init()
    {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_init', [$this, 'handle_settings_save']);
        add_action('admin_post_webnorth_clear_cache', [$this, 'handle_clear_cache']);
        add_filter('plugin_action_links_' . plugin_basename(WEBNORTH_PLUGIN_FILE), [$this, 'add_settings_link']);
    }

    /**
     * Handle settings form submission
     *
     * @return void
     */
    public function handle_settings_save()
    {
        // Check if this is our settings page submission
        if (!isset($_POST['webnorth_settings_submit'])) {
            return;
        }

        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Verify nonce
        if (!isset($_POST['webnorth_settings_nonce']) || !check_admin_referer('webnorth_settings_action', 'webnorth_settings_nonce')) {
            return;
        }

        // Save API key
        if (isset($_POST[self::OPTION_NAME])) {
            $api_key = $this->sanitize_api_key($_POST[self::OPTION_NAME]);
            update_option(self::OPTION_NAME, $api_key);
        }

        // Save distance setting
        if (isset($_POST[self::DISTANCE_OPTION])) {
            $distance = $this->sanitize_distance($_POST[self::DISTANCE_OPTION]);
            update_option(self::DISTANCE_OPTION, $distance);
        }

        // Redirect back with success message
        $redirect_url = add_query_arg(
            [
                'page' => self::PAGE_SLUG,
                'settings_updated' => 'true',
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect_url);
        exit;
    }

    /**
     * Add settings link to plugin actions
     *
     * @param array $links Existing plugin action links
     * @return array Modified plugin action links
     */
    public function add_settings_link($links)
    {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url('admin.php?page=' . self::PAGE_SLUG),
            __('Settings', 'webnorth')
        );
        array_unshift($links, $settings_link);
        return $links;
    }

    /**
     * Add settings page to WordPress admin menu
     *
     * @return void
     */
    public function add_settings_page()
    {
        add_submenu_page(
            'webnorth-weather-stations',
            __('Weather Station Settings', 'webnorth'),
            __('Settings', 'webnorth'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'render_settings_page']
        );
    }

    /**
     * Register settings and fields
     *
     * @return void
     */
    public function register_settings()
    {
        // Register API key setting
        register_setting(
            'webnorth_settings_group',
            self::OPTION_NAME,
            [
                'type' => 'string',
                'sanitize_callback' => [$this, 'sanitize_api_key'],
                'default' => '',
            ]
        );

        // Register nearest station distance setting
        register_setting(
            'webnorth_settings_group',
            self::DISTANCE_OPTION,
            [
                'type' => 'integer',
                'sanitize_callback' => [$this, 'sanitize_distance'],
                'default' => 500,
            ]
        );

        // API Configuration Section
        add_settings_section(
            'webnorth_api_section',
            __('OpenWeatherMap API Configuration', 'webnorth'),
            [$this, 'render_section_description'],
            self::PAGE_SLUG
        );

        add_settings_field(
            'webnorth_api_key_field',
            __('API Key', 'webnorth'),
            [$this, 'render_api_key_field'],
            self::PAGE_SLUG,
            'webnorth_api_section'
        );

        // Map Settings Section
        add_settings_section(
            'webnorth_map_section',
            __('Map Settings', 'webnorth'),
            [$this, 'render_map_section_description'],
            self::PAGE_SLUG
        );

        add_settings_field(
            'webnorth_nearest_distance_field',
            __('Nearest Station Distance', 'webnorth'),
            [$this, 'render_distance_field'],
            self::PAGE_SLUG,
            'webnorth_map_section'
        );

        // Cache Management Section
        add_settings_section(
            'webnorth_cache_section',
            __('Cache Management', 'webnorth'),
            [$this, 'render_cache_section_description'],
            self::PAGE_SLUG
        );

        add_settings_field(
            'webnorth_clear_cache_field',
            __('Clear Weather Cache', 'webnorth'),
            [$this, 'render_clear_cache_field'],
            self::PAGE_SLUG,
            'webnorth_cache_section'
        );
    }

    /**
     * Sanitize API key input
     *
     * @param string $value The API key value
     * @return string Sanitized API key
     */
    public function sanitize_api_key($value)
    {
        // Remove whitespace and sanitize
        $sanitized = sanitize_text_field(trim($value));

        // Validate API key format (alphanumeric, typically 32 characters)
        if (!empty($sanitized) && !preg_match('/^[a-zA-Z0-9]+$/', $sanitized)) {
            add_settings_error(
                self::OPTION_NAME,
                'invalid_api_key',
                __('API key should only contain letters and numbers.', 'webnorth'),
                'error'
            );
            // Return the old value if validation fails
            return get_option(self::OPTION_NAME, '');
        }

        return $sanitized;
    }

    /**
     * Render settings page
     *
     * @return void
     */
    public function render_settings_page()
    {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Show settings updated message
        if (isset($_GET['settings_updated'])) {
?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e('Settings saved successfully.', 'webnorth'); ?></p>
            </div>
            <?php
        }

        // Show cache cleared message
        if (isset($_GET['cache_cleared'])) {
            $status = $_GET['cache_cleared'];
            $deleted_count = isset($_GET['deleted_count']) ? intval($_GET['deleted_count']) : 0;

            if ($status === 'success') {
            ?>
                <div class="notice notice-success is-dismissible">
                    <p>
                        <?php
                        printf(
                            esc_html(_n('Successfully cleared cache for %d station.', 'Successfully cleared cache for %d stations.', $deleted_count, 'webnorth')),
                            $deleted_count
                        );
                        ?>
                    </p>
                </div>
            <?php
            } else {
            ?>
                <div class="notice notice-error is-dismissible">
                    <p><?php esc_html_e('Failed to clear cache. Please try again.', 'webnorth'); ?></p>
                </div>
        <?php
            }
        }

        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <form method="post" action="">
                <?php wp_nonce_field('webnorth_settings_action', 'webnorth_settings_nonce'); ?>
                <input type="hidden" name="webnorth_settings_submit" value="1" />
                <?php
                do_settings_sections(self::PAGE_SLUG);
                submit_button(__('Save Settings', 'webnorth'));
                ?>
            </form>
        </div>
    <?php
    }

    /**
     * Render section description
     *
     * @return void
     */
    public function render_section_description()
    {
    ?>
        <p>
            <?php esc_html_e('Configure your OpenWeatherMap API key to enable weather data fetching for your weather stations.', 'webnorth'); ?>
        </p>
    <?php
    }

    /**
     * Render API key input field
     *
     * @return void
     */
    public function render_api_key_field()
    {
        $api_key = get_option(self::OPTION_NAME, '');
    ?>
        <input
            type="text"
            id="<?php echo esc_attr(self::OPTION_NAME); ?>"
            name="<?php echo esc_attr(self::OPTION_NAME); ?>"
            value="<?php echo esc_attr($api_key); ?>"
            class="regular-text"
            placeholder="<?php esc_attr_e('Enter your API key', 'webnorth'); ?>" />

        <p class="description">
            <?php
            printf(
                /* translators: %s: URL to OpenWeatherMap API keys page */
                __('Don\'t have an API key? <a href="%s" target="_blank" rel="noopener noreferrer">Get one free from OpenWeatherMap</a>.', 'webnorth'),
                'https://home.openweathermap.org/api_keys'
            );
            ?>
        </p>

        <div style="margin-top: 15px; padding: 10px; background: #f0f0f1; border-left: 4px solid #2271b1;">
            <h4 style="margin-top: 0;"><?php esc_html_e('How to obtain an API key:', 'webnorth'); ?></h4>
            <ol style="margin-bottom: 0;">
                <li><?php esc_html_e('Visit OpenWeatherMap and create a free account', 'webnorth'); ?></li>
                <li><?php esc_html_e('Navigate to your API keys page', 'webnorth'); ?></li>
                <li><?php esc_html_e('Generate a new API key or copy an existing one', 'webnorth'); ?></li>
                <li><?php esc_html_e('Paste the API key in the field above and save', 'webnorth'); ?></li>
                <li><?php esc_html_e('Note: It may take a few minutes for new API keys to become active', 'webnorth'); ?></li>
            </ol>
        </div>
    <?php
    }

    /**
     * Sanitize distance value
     *
     * @param mixed $value The distance value
     * @return int Sanitized distance
     */
    public function sanitize_distance($value)
    {
        $distance = intval($value);

        // Ensure distance is between 1 and 10000 km
        if ($distance < 1) {
            $distance = 1;
        } elseif ($distance > 10000) {
            $distance = 10000;
        }

        return $distance;
    }

    /**
     * Render map section description
     *
     * @return void
     */
    public function render_map_section_description()
    {
    ?>
        <p>
            <?php esc_html_e('Configure map interaction settings.', 'webnorth'); ?>
        </p>
    <?php
    }

    /**
     * Render distance field
     *
     * @return void
     */
    public function render_distance_field()
    {
        $distance = get_option(self::DISTANCE_OPTION, 500);
    ?>
        <input
            type="number"
            id="<?php echo esc_attr(self::DISTANCE_OPTION); ?>"
            name="<?php echo esc_attr(self::DISTANCE_OPTION); ?>"
            value="<?php echo esc_attr($distance); ?>"
            min="1"
            max="10000"
            step="1"
            class="small-text" />
        <span><?php esc_html_e('kilometers', 'webnorth'); ?></span>

        <p class="description">
            <?php esc_html_e('Maximum distance (in kilometers) to activate a station when clicking on the map. Default: 500 km.', 'webnorth'); ?>
        </p>
    <?php
    }

    /**
     * Render cache section description
     *
     * @return void
     */
    public function render_cache_section_description()
    {
    ?>
        <p>
            <?php esc_html_e('Weather data is cached for 24 hours to improve performance and reduce API calls.', 'webnorth'); ?>
        </p>
    <?php
    }

    /**
     * Render clear cache field
     *
     * @return void
     */
    public function render_clear_cache_field()
    {
        $cache_manager = new CacheManager();
        $cache_count = $cache_manager->count_cached_stations();

        // Generate clear cache URL with nonce
        $clear_cache_url = wp_nonce_url(
            admin_url('admin-post.php?action=webnorth_clear_cache'),
            'webnorth_clear_cache_action',
            'webnorth_clear_cache_nonce'
        );

    ?>
        <p>
            <?php
            printf(
                esc_html(_n('Currently caching weather data for %d station.', 'Currently caching weather data for %d stations.', $cache_count, 'webnorth')),
                $cache_count
            );
            ?>
        </p>

        <a href="<?php echo esc_url($clear_cache_url); ?>" class="button button-secondary" onclick="return confirm('<?php esc_attr_e('Are you sure you want to clear all cached weather data? This will force fresh data to be fetched from the API.', 'webnorth'); ?>');">
            <span class="dashicons dashicons-update" style="margin-top: 3px;"></span>
            <?php esc_html_e('Clear All Cache', 'webnorth'); ?>
        </a>

        <p class="description">
            <?php esc_html_e('Clear all cached weather data. New data will be fetched from OpenWeatherMap on the next request.', 'webnorth'); ?>
        </p>
<?php
    }

    /**
     * Handle clear cache action
     *
     * @return void
     */
    public function handle_clear_cache()
    {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            wp_die(__('You do not have permission to perform this action.', 'webnorth'));
        }

        // Verify nonce (works for both GET and POST)
        if (!isset($_REQUEST['webnorth_clear_cache_nonce']) || !wp_verify_nonce($_REQUEST['webnorth_clear_cache_nonce'], 'webnorth_clear_cache_action')) {
            wp_die(__('Security check failed.', 'webnorth'));
        }

        // Use CacheManager to clear all cache
        $cache_manager = new CacheManager();
        $cleared_count = $cache_manager->clear_all_cache();

        // Redirect back with success message
        $redirect_url = add_query_arg(
            [
                'page' => self::PAGE_SLUG,
                'cache_cleared' => 'success',
                'deleted_count' => $cleared_count,
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($redirect_url);
        exit;
    }

    /**
     * Get the stored API key
     *
     * @return string The API key or empty string if not set
     */
    public static function get_api_key()
    {
        return get_option(self::OPTION_NAME, '');
    }

    /**
     * Get the nearest station distance setting
     *
     * @return int The distance in kilometers
     */
    public static function get_nearest_distance()
    {
        return intval(get_option(self::DISTANCE_OPTION, 500));
    }
}
