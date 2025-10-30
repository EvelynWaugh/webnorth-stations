# WebNorth Weather Station Plugin

An interactive WordPress plugin that displays weather stations on an OpenStreetMap-based map with real-time weather data, smooth scroll animations, and an engaging user experience.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
  - [Getting an OpenWeatherMap API Key](#getting-an-openweathermap-api-key)
  - [Configuring the API Key](#configuring-the-api-key)
- [Creating Weather Stations](#creating-weather-stations)
- [Using the Map Page](#using-the-map-page)
  - [Viewing Weather Stations](#viewing-weather-stations)
  - [Activating a Station](#activating-a-station)
  - [Temperature Units](#temperature-units)
  - [Bookmarking Stations](#bookmarking-stations)
  - [Scroll Animations](#scroll-animations)
- [Accessibility Features](#accessibility-features)
- [Development](#development)
- [Technical Details](#technical-details)
- [Troubleshooting](#troubleshooting)
- [License](#license)

## Features

- **Custom Weather Stations**: Create and manage weather station locations through WordPress admin
- **Interactive Map**: OpenStreetMap-based map with Leaflet.js for smooth interactions
- **Real-Time Weather Data**: Fetch current weather conditions from OpenWeatherMap API
- **Smart Caching**: 24-hour server-side caching to reduce API calls and improve performance
- **Configurable Station Activation**: Set maximum distance for activating stations when clicking on the map
- **Scroll-Driven Animations**: Smooth transitions between header and map sections
- **Temperature Toggle**: Switch between Celsius and Fahrenheit with persistent preferences
- **Bookmark System**: Save favorite stations for quick access
- **Fully Responsive**: Optimized for mobile, tablet, and desktop devices
- **Accessible**: WCAG 2.1 Level AA compliant with keyboard navigation and screen reader support
- **Secure**: API keys stored server-side, nonce verification for all requests

## Requirements

- **WordPress**: 5.8 or higher
- **PHP**: 7.4 or higher
- **Node.js**: 16.x or higher (for development only)
- **pnpm**: Latest version (for development only)
- **OpenWeatherMap API Key**: Free account required

## Installation

### Standard Installation

1. Download the plugin files
2. Upload the `webnorth` folder to `/wp-content/plugins/`
3. Activate the plugin through the **Plugins** menu in WordPress
4. A new page called "Map Page" will be automatically created at `/map`
5. Configure your OpenWeatherMap API key (see [Configuration](#configuration))

### Manual Installation via FTP

1. Extract the plugin archive
2. Upload the `webnorth` folder to `/wp-content/plugins/` via FTP
3. Log in to WordPress admin
4. Navigate to **Plugins** and activate "WebNorth Weather Station Plugin"

### Installation via WP-CLI

```bash
wp plugin install webnorth.zip --activate
```

## Configuration

### Getting an OpenWeatherMap API Key

The plugin requires an OpenWeatherMap API key to fetch weather data. Follow these steps to obtain one:

1. **Create an Account**

   - Visit [OpenWeatherMap](https://home.openweathermap.org/users/sign_up)
   - Sign up for a free account
   - Verify your email address

2. **Generate an API Key**

   - Log in to your OpenWeatherMap account
   - Navigate to [API Keys](https://home.openweathermap.org/api_keys)
   - Your default API key will be displayed, or click "Generate" to create a new one
   - Copy the API key (it looks like: `a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6`)

3. **Important Notes**
   - New API keys may take **10-15 minutes** to become active
   - The free tier includes 1,000 API calls per day (sufficient for most sites with caching)
   - Keep your API key private and never commit it to version control

### Configuring the API Key

Once you have your API key:

1. In WordPress admin, navigate to **Weather Stations > Settings**
2. Paste your API key in the "OpenWeatherMap API Key" field
3. Click **Save Settings**
4. The plugin will validate the key format (32 alphanumeric characters)

**Security Note**: The API key is stored securely in WordPress options and is never exposed to client-side JavaScript. All weather requests are proxied through the WordPress REST API.

### Configuring Map Settings

The plugin includes configurable map interaction settings:

**Nearest Station Distance**

This setting controls the maximum distance for activating a weather station when clicking on the map:

1. Navigate to **Weather Stations > Settings**
2. Scroll to the "Map Settings" section
3. Set the "Nearest Station Distance" value (in kilometers)
   - **Default**: 500 km
   - **Range**: 1 to 10,000 km
4. Click **Save Settings**

**How it works:**
- When you click anywhere on the map, the plugin finds the nearest weather station to your click location
- If the nearest station is within the configured distance, it will be activated and its weather data displayed
- If no station is within the configured distance, no station will be activated
- This prevents accidentally activating distant stations when clicking on empty areas of the map
- Clicking directly on a station marker always activates that station, regardless of this setting

**Use cases:**
- **Small distance (50-100 km)**: For regions with many closely-spaced stations, prevents activating distant stations
- **Medium distance (500 km, default)**: Balanced setting suitable for most use cases
- **Large distance (1000+ km)**: For sparse station networks or global coverage

## Creating Weather Stations

Weather stations are managed as custom posts in WordPress admin.

### Adding a New Station

1. In WordPress admin, navigate to **Weather Stations > Add New**
2. Enter a **Title** for the station (e.g., "Downtown Seattle Station")
3. In the **Station Location** meta box, enter:
   - **Latitude**: Between -90 and 90 (e.g., `47.6062`)
   - **Longitude**: Between -180 and 180 (e.g., `-122.3321`)
4. Click **Publish**

### Finding Coordinates

To find latitude and longitude for a location:

- **Google Maps**: Right-click on a location and select "What's here?" - coordinates appear at the bottom
- **OpenStreetMap**: Click on a location and check the URL or use the "Share" feature
- **Coordinates Tool**: Use [LatLong.net](https://www.latlong.net/) to search by address

### Editing Stations

1. Navigate to **Weather Stations** in WordPress admin
2. Click on the station you want to edit
3. Update the title or coordinates
4. Click **Update**

### Deleting Stations

1. Navigate to **Weather Stations**
2. Hover over the station and click **Trash**
3. The station will be removed from the map immediately

**Note**: Weather stations are not publicly visible as individual posts - they only appear on the Map Page.

## Using the Map Page

The Map Page is automatically created at `/map` when you activate the plugin.

### Viewing Weather Stations

1. Navigate to `/map` on your site
2. The page displays a full-screen header section followed by a map section
3. All published weather stations appear as pins on the map
4. Scroll down to reveal the interactive map

### Activating a Station

There are multiple ways to activate a station and view its weather data:

**Method 1: Click on the Map**

- Click anywhere on the map
- The nearest weather station to your click will be activated (if within the configured distance limit)
- The map will center on the station
- The sidebar will slide in with weather data
- **Note**: The maximum activation distance can be configured in **Weather Stations > Settings** (default: 500 km)
- If no station is within the configured distance, nothing will happen

**Method 2: Direct URL**

- Navigate to `/map#123` (where 123 is the station ID)
- The station will be automatically activated on page load

**Method 3: Browser Navigation**

- Use browser back/forward buttons to navigate between activated stations
- The URL hash updates automatically

### Temperature Units

Toggle between Celsius and Fahrenheit:

1. Activate a weather station
2. In the sidebar, click the **°C / °F** toggle button
3. All temperatures will convert to the selected unit
4. Your preference is saved in browser storage and persists across sessions

### Bookmarking Stations

Save your favorite stations for quick access:

1. Activate a weather station
2. Click the **Bookmark** button (star icon) in the sidebar
3. The station is saved to your browser's local storage
4. Bookmarked stations appear in the "My Locations" section
5. Click the bookmark button again to remove a station

**My Locations Section**:

- Appears at the top of the sidebar when you have bookmarks
- Displays weather data for all bookmarked stations
- Click on a bookmarked station to center the map on it

### Scroll Animations

The Map Page features smooth scroll-driven animations:

- **Gradient Overlay**: Fades out as you scroll from header to map
- **Sidebar Panel**: Slides in from the left as you scroll down
- **Reversible**: Scroll back up to reverse the animations
- **Fluid**: Animations are tied to scroll position for smooth transitions

## Accessibility Features

The plugin is designed to be fully accessible:

- **Keyboard Navigation**: All interactive elements accessible via Tab, Enter, and Arrow keys
- **Screen Reader Support**: ARIA labels and live regions for dynamic content
- **Focus Indicators**: Clear visual focus styles for keyboard users
- **Color Contrast**: WCAG AA compliant contrast ratios
- **Responsive Text**: Supports browser zoom up to 200%
- **Skip Links**: Quick navigation for keyboard users

### Keyboard Shortcuts

- **Tab**: Navigate between interactive elements
- **Enter/Space**: Activate buttons and controls
- **Escape**: Close sidebar or deactivate station
- **Arrow Keys**: Navigate map (when focused)

## Development

### Setup

```bash
# Navigate to the assets directory
cd assets

# Install dependencies using pnpm
pnpm install

# Build assets for production
pnpm run build

# Watch for changes during development
pnpm run dev
```

### Project Structure

```
webnorth/
├── webnorth.php                 # Main plugin file
├── composer.json                # PHP dependencies and autoloading
├── includes/                    # PHP classes
│   ├── Plugin.php              # Main plugin orchestrator
│   ├── Activator.php           # Plugin activation logic
│   ├── CustomPostType.php      # Weather station CPT
│   ├── RestController.php      # REST API endpoints
│   ├── WeatherService.php      # OpenWeatherMap integration
│   ├── CacheManager.php        # Caching logic
│   └── Settings.php            # Admin settings page
├── assets/
│   ├── src/                    # Source files
│   │   ├── js/                 # JavaScript modules
│   │   └── scss/               # Stylesheets
│   ├── dist/                   # Built assets (generated)
│   ├── package.json
│   └── vite.config.js
└── README.md
```

### Building Assets

The plugin uses Vite for asset bundling:

- **Development**: `pnpm run dev` - Watches for changes and rebuilds
- **Production**: `pnpm run build` - Minifies and optimizes assets

### Code Standards

- **PHP**: PSR-4 autoloading, namespaced classes
- **JavaScript**: ES6+ modules, class-based architecture
- **CSS**: SCSS with BEM-like naming conventions
- **WordPress**: Follows WordPress Coding Standards

## Technical Details

### REST API Endpoints

The plugin exposes the following REST API endpoints:

```
GET /wp-json/webnorth/v1/stations
  Returns all published weather stations

GET /wp-json/webnorth/v1/stations/{id}
  Returns a single station by ID

POST /wp-json/webnorth/v1/weather/{id}
  Fetches weather data for a station (requires nonce)
```

### Caching Strategy

- Weather data is cached server-side using WordPress transients
- Cache TTL: 24 hours (86400 seconds)
- Cache key format: `webnorth_weather_{station_id}`
- Reduces API calls and improves performance

### Data Storage

- **Weather Stations**: Custom post type `weather_station`
- **Coordinates**: Post meta fields `_station_lat` and `_station_lng`
- **API Key**: WordPress option `webnorth_api_key`
- **Nearest Distance**: WordPress option `webnorth_nearest_distance` (default: 500 km)
- **Bookmarks**: Browser localStorage `webnorth_bookmarks`
- **Temperature Unit**: Browser localStorage `webnorth_temp_unit`

### Map Interaction Logic

The plugin uses the Haversine formula to calculate distances between coordinates:

1. When a user clicks on the map, the click coordinates are captured
2. The plugin calculates the distance from the click point to each weather station
3. The nearest station is identified
4. If the nearest station is within the configured maximum distance (from Settings), it is activated
5. If no station is within the maximum distance, no action is taken
6. Clicking directly on a station marker bypasses the distance check and always activates that station

This prevents accidentally activating distant stations when exploring the map and provides a better user experience.

### Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Troubleshooting

### Weather Data Not Loading

**Problem**: Sidebar shows "Unable to load weather data"

**Solutions**:

1. Verify your API key is configured in **Settings > Weather Station**
2. Check that your API key is active (wait 10-15 minutes after generation)
3. Ensure the station has valid coordinates (lat: -90 to 90, lng: -180 to 180)
4. Check browser console for error messages
5. Verify your site can make outbound HTTP requests to `api.openweathermap.org`

### Map Not Displaying

**Problem**: Map section is blank or shows errors

**Solutions**:

1. Check browser console for JavaScript errors
2. Ensure assets are built: `cd assets && pnpm run build`
3. Clear browser cache and hard reload (Ctrl+Shift+R)
4. Verify the Map Page exists at `/map`

### Stations Not Appearing

**Problem**: No pins visible on the map

**Solutions**:

1. Verify weather stations are published (not drafts)
2. Check that stations have valid latitude and longitude values
3. Ensure coordinates are within valid ranges
4. Try zooming out on the map

### Station Not Activating on Map Click

**Problem**: Clicking on the map doesn't activate any station

**Solutions**:

1. Check if there are any stations within the configured maximum distance
2. Increase the "Nearest Station Distance" in **Weather Stations > Settings** (default: 500 km)
3. Try clicking directly on a station marker instead of empty map areas
4. Verify stations have valid coordinates and are published
5. Check browser console for JavaScript errors

### API Key Errors

**Problem**: "Invalid API key" or "401 Unauthorized" errors

**Solutions**:

1. Verify the API key is exactly 32 characters
2. Check for extra spaces or characters when pasting
3. Wait 10-15 minutes if the key was just generated
4. Generate a new API key if the old one is invalid
5. Verify your OpenWeatherMap account is active

### Cache Issues

**Problem**: Weather data not updating

**Solutions**:

1. Weather data is cached for 24 hours by design
2. To force refresh, delete the transient: `delete_transient('webnorth_weather_{station_id}')`
3. Or use button 'Clear Cache' on Settings page.

### Performance Issues

**Problem**: Slow page load or laggy animations

**Solutions**:

1. Ensure assets are built for production: `pnpm run build`
2. Limit the number of weather stations (50+ may impact performance)
3. Check for browser extensions that may interfere
4. Test in an incognito/private window

## License

GPL v2 or later

## Support

For bug reports and feature requests, please contact the plugin developer or submit an issue to the project repository.

## Credits

- **Leaflet.js**: Interactive map library
- **OpenStreetMap**: Map tiles and data
- **OpenWeatherMap**: Weather data API
- **Vite**: Build tool and bundler
