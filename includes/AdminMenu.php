<?php
/**
 * Admin Menu Class
 *
 * @package Webnorth
 */

namespace Webnorth;

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles admin menu page for Weather Stations
 */
class AdminMenu
{
    /**
     * Menu page slug
     *
     * @var string
     */
    const MENU_SLUG = 'webnorth-weather-stations';

    /**
     * Initialize admin menu
     *
     * @return void
     */
    public function init()
    {
        add_action('admin_menu', [$this, 'add_menu_page']);
    }

    /**
     * Add main menu page to WordPress admin
     *
     * @return void
     */
    public function add_menu_page()
    {
        add_menu_page(
            __('Weather Stations', 'webnorth'),
            __('Weather Stations', 'webnorth'),
            'manage_options',
            self::MENU_SLUG,
            [$this, 'render_main_page'],
            'dashicons-location-alt',
            30
        );

        // Rename the first submenu item to "All Stations"
        add_submenu_page(
            self::MENU_SLUG,
            __('All Weather Stations', 'webnorth'),
            __('All Stations', 'webnorth'),
            'manage_options',
            'edit.php?post_type=weather_station'
        );

        // Add "Add New" submenu
        add_submenu_page(
            self::MENU_SLUG,
            __('Add New Weather Station', 'webnorth'),
            __('Add New', 'webnorth'),
            'manage_options',
            'post-new.php?post_type=weather_station'
        );
    }

    /**
     * Render main menu page
     *
     * @return void
     */
    public function render_main_page()
    {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>

            <div class="webnorth-dashboard">
                <div class="webnorth-dashboard-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
                    
                    <!-- Stations Overview Card -->
                    <div class="webnorth-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                        <h2 style="margin-top: 0;">
                            <span class="dashicons dashicons-location-alt" style="font-size: 24px; width: 24px; height: 24px;"></span>
                            <?php esc_html_e('Weather Stations', 'webnorth'); ?>
                        </h2>
                        <p><?php esc_html_e('Manage your weather station locations and view real-time weather data.', 'webnorth'); ?></p>
                        <?php
                        $station_count = wp_count_posts('weather_station');
                        $published_count = $station_count->publish ?? 0;
                        ?>
                        <p style="font-size: 32px; font-weight: bold; margin: 20px 0; color: #2271b1;">
                            <?php echo esc_html($published_count); ?>
                        </p>
                        <p style="margin-bottom: 15px;">
                            <?php
                            printf(
                                esc_html(_n('%s active station', '%s active stations', $published_count, 'webnorth')),
                                esc_html($published_count)
                            );
                            ?>
                        </p>
                        <a href="<?php echo esc_url(admin_url('edit.php?post_type=weather_station')); ?>" class="button button-primary">
                            <?php esc_html_e('View All Stations', 'webnorth'); ?>
                        </a>
                        <a href="<?php echo esc_url(admin_url('post-new.php?post_type=weather_station')); ?>" class="button">
                            <?php esc_html_e('Add New Station', 'webnorth'); ?>
                        </a>
                    </div>

                    <!-- Settings Card -->
                    <div class="webnorth-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                        <h2 style="margin-top: 0;">
                            <span class="dashicons dashicons-admin-settings" style="font-size: 24px; width: 24px; height: 24px;"></span>
                            <?php esc_html_e('Settings', 'webnorth'); ?>
                        </h2>
                        <p><?php esc_html_e('Configure your OpenWeatherMap API key and plugin settings.', 'webnorth'); ?></p>
                        <?php
                        $api_key = Settings::get_api_key();
                        $api_status = !empty($api_key) ? 'configured' : 'not_configured';
                        ?>
                        <p style="margin: 20px 0;">
                            <strong><?php esc_html_e('API Key Status:', 'webnorth'); ?></strong><br>
                            <?php if ($api_status === 'configured') : ?>
                                <span style="color: #00a32a;">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php esc_html_e('Configured', 'webnorth'); ?>
                                </span>
                            <?php else : ?>
                                <span style="color: #d63638;">
                                    <span class="dashicons dashicons-warning"></span>
                                    <?php esc_html_e('Not Configured', 'webnorth'); ?>
                                </span>
                            <?php endif; ?>
                        </p>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=webnorth-settings')); ?>" class="button button-primary">
                            <?php esc_html_e('Configure Settings', 'webnorth'); ?>
                        </a>
                    </div>

                    <!-- Map Page Card -->
                    <div class="webnorth-card" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04);">
                        <h2 style="margin-top: 0;">
                            <span class="dashicons dashicons-admin-site-alt3" style="font-size: 24px; width: 24px; height: 24px;"></span>
                            <?php esc_html_e('Map Page', 'webnorth'); ?>
                        </h2>
                        <p><?php esc_html_e('View your interactive weather station map on the front-end.', 'webnorth'); ?></p>
                        <?php
                        $map_page = get_page_by_path('map');
                        ?>
                        <?php if ($map_page) : ?>
                            <p style="margin: 20px 0;">
                                <span style="color: #00a32a;">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php esc_html_e('Map page exists', 'webnorth'); ?>
                                </span>
                            </p>
                            <a href="<?php echo esc_url(get_permalink($map_page)); ?>" class="button button-primary" target="_blank">
                                <?php esc_html_e('View Map', 'webnorth'); ?>
                            </a>
                            <a href="<?php echo esc_url(admin_url('post.php?post=' . $map_page->ID . '&action=edit')); ?>" class="button">
                                <?php esc_html_e('Edit Page', 'webnorth'); ?>
                            </a>
                        <?php else : ?>
                            <p style="margin: 20px 0;">
                                <span style="color: #d63638;">
                                    <span class="dashicons dashicons-warning"></span>
                                    <?php esc_html_e('Map page not found', 'webnorth'); ?>
                                </span>
                            </p>
                            <p class="description">
                                <?php esc_html_e('Create a page with the slug "map" to display the weather station map.', 'webnorth'); ?>
                            </p>
                            <a href="<?php echo esc_url(admin_url('post-new.php?post_type=page')); ?>" class="button">
                                <?php esc_html_e('Create Page', 'webnorth'); ?>
                            </a>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- Quick Start Guide -->
                <div class="webnorth-quick-start" style="background: #fff; padding: 20px; border: 1px solid #ccd0d4; box-shadow: 0 1px 1px rgba(0,0,0,.04); margin-top: 20px;">
                    <h2><?php esc_html_e('Quick Start Guide', 'webnorth'); ?></h2>
                    <ol style="line-height: 2;">
                        <li>
                            <strong><?php esc_html_e('Configure API Key:', 'webnorth'); ?></strong>
                            <?php esc_html_e('Get a free API key from OpenWeatherMap and configure it in Settings.', 'webnorth'); ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Add Weather Stations:', 'webnorth'); ?></strong>
                            <?php esc_html_e('Create weather station posts with latitude and longitude coordinates.', 'webnorth'); ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('Create Map Page:', 'webnorth'); ?></strong>
                            <?php esc_html_e('Create a page with the slug "map" to display the interactive map.', 'webnorth'); ?>
                        </li>
                        <li>
                            <strong><?php esc_html_e('View Your Map:', 'webnorth'); ?></strong>
                            <?php esc_html_e('Visit the map page to see your weather stations with real-time data.', 'webnorth'); ?>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
        <?php
    }
}
