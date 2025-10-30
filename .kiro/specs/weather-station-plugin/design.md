# Design Document

## Overview

The Weather Station Plugin is a WordPress plugin that combines custom post types, REST API endpoints, and a modern JavaScript front-end to create an interactive weather station map experience. The architecture separates concerns between WordPress backend (data management, API proxying, caching) and a Leaflet-based front-end (map rendering, animations, user interactions).

## Architecture

### High-Level Architecture

```mermaid
graph TB
    A[WordPress Admin] -->|Create/Edit| B[Weather Station CPT]
    B -->|Store| C[WordPress Database]
    D[End User Browser] -->|Request| E[Map Page]
    E -->|Load| F[Leaflet Map + JS App]
    F -->|REST API| G[Weather Endpoint]
    G -->|Check Cache| H[Transient Cache]
    H -->|If Expired| I[OpenWeatherMap API]
    I -->|Response| H
    H -->|Return| G
    G -->|JSON| F
    F -->|Display| D
```

### Plugin Structure

```
webnorth/
├── webnorth.php                 # Main plugin file
├── includes/
│   ├── class-plugin.php         # Main plugin orchestrator
│   ├── class-custom-post-type.php   # CPT registration
│   ├── class-rest-controller.php    # REST API endpoints
│   ├── class-weather-service.php    # Weather API integration
│   ├── class-cache-manager.php      # Cache management
│   └── class-activator.php          # Plugin activation logic
├── assets/
│   ├── src/
│   │   ├── js/
│   │   │   ├── main.js              # Entry point
│   │   │   ├── MapController.js     # Map management
│   │   │   ├── StationManager.js    # Station logic
│   │   │   ├── WeatherService.js    # API client
│   │   │   ├── SidebarController.js # Sidebar UI
│   │   │   ├── ScrollAnimator.js    # Scroll animations
│   │   │   └── StorageManager.js    # localStorage handling
│   │   └── scss/
│   │       ├── main.scss
│   │       ├── _map.scss
│   │       ├── _sidebar.scss
│   │       └── _animations.scss
│   └── dist/                    # Built assets
├── README.md
└── composer.json                # PSR-4 autoloading
```

## Components and Interfaces

### Backend Components

#### 1. Plugin Class (`Webnorth\Plugin`)

Main orchestrator that initializes all components.

**Responsibilities:**
- Register autoloader
- Initialize all sub-components
- Enqueue scripts and styles on Map Page
- Register activation/deactivation hooks

**Key Methods:**
```php
public function init(): void
public function register_hooks(): void
private function enqueue_assets(): void
```

#### 2. Custom Post Type Class (`Webnorth\CustomPostType`)

Registers and manages the weather_station CPT.

**Responsibilities:**
- Register weather_station CPT with appropriate arguments
- Register meta fields (title, lat, lng, weather_data)
- Add admin columns for lat/lng display
- Implement meta box for location input

**Key Methods:**
```php
public function register(): void
public function register_meta_fields(): void
public function add_meta_boxes(): void
public function save_meta_data(int $post_id): void
private function validate_coordinates(float $lat, float $lng): bool
```

**Meta Fields:**
- `_station_lat` (float, -90 to 90)
- `_station_lng` (float, -180 to 180)
- `_weather_data` (serialized array)
- `_weather_cache_time` (timestamp)

#### 3. REST Controller Class (`Webnorth\RestController`)

Handles REST API endpoints for front-end communication.

**Responsibilities:**
- Register REST routes
- Handle station data requests
- Proxy weather API requests
- Implement nonce verification

**Endpoints:**
```
GET /wp-json/webnorth/v1/stations
  - Returns all published weather stations with coordinates
  - Response: [{id, title, lat, lng}, ...]

GET /wp-json/webnorth/v1/stations/{id}
  - Returns single station details
  - Response: {id, title, lat, lng}

POST /wp-json/webnorth/v1/weather/{id}
  - Fetches weather data for station
  - Checks cache first, then calls OpenWeatherMap
  - Requires nonce in header
  - Response: {temp, humidity, description, icon, ...}
```

**Key Methods:**
```php
public function register_routes(): void
public function get_stations(WP_REST_Request $request): WP_REST_Response
public function get_station(WP_REST_Request $request): WP_REST_Response
public function get_weather(WP_REST_Request $request): WP_REST_Response
private function verify_nonce(WP_REST_Request $request): bool
```

#### 4. Weather Service Class (`Webnorth\WeatherService`)

Manages OpenWeatherMap API integration.

**Responsibilities:**
- Make API requests to OpenWeatherMap
- Handle API errors gracefully
- Format weather data for front-end consumption

**Key Methods:**
```php
public function fetch_weather(float $lat, float $lng): array
private function build_api_url(float $lat, float $lng): string
private function parse_response(array $data): array
```


**API Integration:**
- Endpoint: `https://api.openweathermap.org/data/2.5/weather`
- Parameters: lat, lon, appid, units=metric
- API key stored in WordPress option: `webnorth_api_key`

#### Code approach 
Dont fix Undefined functions

#### 5. Cache Manager Class (`Webnorth\CacheManager`)

Handles server-side caching of weather data.

**Responsibilities:**
- Store weather responses in WordPress transients
- Check cache validity (24-hour TTL)
- Retrieve cached data
- Clear expired cache

**Key Methods:**
```php
public function get_cached_weather(int $station_id): ?array
public function set_cached_weather(int $station_id, array $data): void
public function is_cache_valid(int $station_id): bool
private function get_cache_key(int $station_id): string
```

**Cache Strategy:**
- Use WordPress transients API
- Key format: `webnorth_weather_{station_id}`
- TTL: 86400 seconds (24 hours)

#### 6. Activator Class (`Webnorth\Activator`)

Handles plugin activation tasks.

**Responsibilities:**
- Create Map Page on activation
- Check if page already exists
- Set up default options

**Key Methods:**
```php
public static function activate(): void
private static function create_map_page(): void
```

### Frontend Components

#### 1. MapController Class

Manages Leaflet map initialization and interactions.

**Responsibilities:**
- Initialize Leaflet map with OSM tiles
- Render station pins
- Handle map click events
- Center map on active station
- Calculate nearest station to click point

**Key Methods:**
```javascript
class MapController {
  constructor(containerId, stations)
  init()
  renderStations()
  handleMapClick(event)
  findNearestStation(lat, lng)
  centerOnStation(stationId)
  activateStation(stationId)
}
```

**Map Configuration:**
- Tiles: OpenStreetMap (https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png)
- Default center: Configurable or first station
- Default zoom: 6
- Max zoom: 18

#### 2. StationManager Class

Manages station state and URL hash synchronization.

**Responsibilities:**
- Track active station
- Update URL hash
- Handle hash changes (browser back/forward)
- Emit events for station activation

**Key Methods:**
```javascript
class StationManager {
  constructor(stations)
  setActiveStation(stationId)
  getActiveStation()
  syncFromHash()
  updateHash(stationId)
  handleHashChange()
}
```

#### 3. WeatherService Class

Client-side service for fetching weather data.

**Responsibilities:**
- Make REST API calls to WordPress backend
- Include nonce in requests
- Handle loading states
- Handle errors

**Key Methods:**
```javascript
class WeatherService {
  constructor(apiUrl, nonce)
  async fetchWeather(stationId)
  async fetchStations()
}
```

#### 4. SidebarController Class

Manages sidebar UI and weather data display.

**Responsibilities:**
- Show/hide sidebar
- Display loading animation
- Render weather data
- Handle temperature unit toggle
- Handle bookmark actions

**Key Methods:**
```javascript
class SidebarController {
  constructor(containerId)
  show()
  hide()
  showLoading()
  renderWeather(data, unit)
  toggleUnit()
  toggleBookmark(stationId)
}
```

**Weather Data Display:**
- Temperature (with unit toggle)
- Weather description
- Weather icon
- Humidity
- Wind speed
- Pressure

#### 5. ScrollAnimator Class

Handles scroll-driven animations.

**Responsibilities:**
- Track scroll position
- Calculate animation progress
- Apply gradient opacity transitions
- Apply sidebar translateX transitions
- Ensure smooth, reversible animations

**Key Methods:**
```javascript
class ScrollAnimator {
  constructor()
  init()
  handleScroll()
  calculateProgress()
  applyGradientOpacity(progress)
  applySidebarTransform(progress)
}
```

**Animation Logic:**
- Scroll range: 0 (header top) to viewport height (map top)
- Progress: scrollY / viewportHeight (0 to 1)
- Gradient opacity: 1 - progress
- Sidebar translateX: -100% + (progress * 100%)

#### 6. StorageManager Class

Manages localStorage for bookmarks and preferences.

**Responsibilities:**
- Save bookmarked stations
- Retrieve bookmarked stations
- Save temperature unit preference
- Retrieve temperature unit preference

**Key Methods:**
```javascript
class StorageManager {
  saveBookmark(stationId)
  removeBookmark(stationId)
  getBookmarks()
  saveUnit(unit)
  getUnit()
}
```

**localStorage Keys:**
- `webnorth_bookmarks`: JSON array of station IDs
- `webnorth_temp_unit`: 'celsius' or 'fahrenheit'

## Data Models

### Weather Station Post Type

**Post Type:** `weather_station`

**Arguments:**
```php
[
  'public' => false,
  'publicly_queryable' => false,
  'show_ui' => true,
  'show_in_menu' => true,
  'show_in_rest' => true,
  'capability_type' => 'post',
  'has_archive' => false,
  'rewrite' => false,
  'supports' => ['title']
]
```

**Custom Fields:**
- `_station_lat`: float (-90 to 90)
- `_station_lng`: float (-180 to 180)
- `_weather_data`: serialized array
- `_weather_cache_time`: Unix timestamp

### REST API Response Models

**Station List Response:**
```json
[
  {
    "id": 123,
    "title": "Downtown Station",
    "lat": 45.5231,
    "lng": -122.6765
  }
]
```

**Weather Data Response:**
```json
{
  "temp": 18.5,
  "feels_like": 17.2,
  "humidity": 65,
  "pressure": 1013,
  "description": "Partly cloudy",
  "icon": "02d",
  "wind_speed": 3.5,
  "cached": true,
  "cache_time": 1698765432
}
```

## Error Handling

### Backend Error Handling

**API Key Missing:**
- Check for API key in options on weather request
- Return WP_Error with message: "OpenWeatherMap API key not configured"
- HTTP status: 500

**Invalid Coordinates:**
- Validate lat/lng ranges on save
- Show admin notice if validation fails
- Prevent saving invalid data

**OpenWeatherMap API Errors:**
- Catch HTTP errors (timeout, 404, 401, etc.)
- Log error to WordPress debug log
- Return user-friendly error message
- HTTP status: 502 (Bad Gateway)

**Cache Errors:**
- If transient operations fail, proceed without cache
- Log warning but don't block functionality

**Nonce Verification Failure:**
- Return WP_Error with message: "Invalid security token"
- HTTP status: 403

### Frontend Error Handling

**Network Errors:**
- Display error message in sidebar: "Unable to load weather data"
- Provide retry button
- Log error to console

**Invalid Station ID:**
- Redirect to map without hash
- Show notification: "Station not found"

**Geolocation Calculation Errors:**
- Fall back to first station in list
- Log warning to console

## Testing Strategy

### Backend Testing

**Unit Tests:**
- Test coordinate validation logic
- Test cache key generation
- Test weather data parsing
- Test nearest station calculation

**Integration Tests:**
- Test CPT registration
- Test REST endpoint responses
- Test cache storage and retrieval
- Test OpenWeatherMap API integration (with mocked responses)

**Manual Testing:**
- Create weather stations in admin
- Verify meta fields save correctly
- Test REST endpoints with Postman/curl
- Verify cache expiration after 24 hours

### Frontend Testing

**Unit Tests:**
- Test distance calculation for nearest station
- Test scroll progress calculation
- Test temperature unit conversion
- Test localStorage operations

**Integration Tests:**
- Test map initialization with stations
- Test station activation flow
- Test weather data fetch and display
- Test bookmark save/retrieve

**Manual Testing:**
- Test on multiple browsers (Chrome, Firefox, Safari, Edge)
- Test responsive design on mobile/tablet/desktop
- Test scroll animations smoothness
- Test keyboard navigation
- Test screen reader compatibility
- Verify URL hash updates correctly
- Test browser back/forward navigation

### Performance Testing

- Measure map render time with 50+ stations
- Verify smooth scroll animations (60fps target)
- Test cache effectiveness (reduced API calls)
- Measure page load time

## Security Considerations

1. **API Key Protection:** Never expose OpenWeatherMap API key in client code
2. **Nonce Verification:** All AJAX requests must include and verify nonces
3. **Capability Checks:** Admin actions require appropriate WordPress capabilities
4. **Input Validation:** Validate and sanitize all user inputs (coordinates, station IDs)
5. **Output Escaping:** Escape all output in templates
6. **SQL Injection Prevention:** Use WordPress database API (wpdb prepared statements)
7. **XSS Prevention:** Sanitize weather data before display
8. **CORS:** Restrict REST API access if needed

## Accessibility Considerations

1. **Keyboard Navigation:** All interactive elements accessible via keyboard
2. **ARIA Labels:** Proper labels for map controls, buttons, and dynamic content
3. **Focus Management:** Maintain logical focus order
4. **Screen Reader Support:** Announce station activation and weather updates
5. **Color Contrast:** Ensure WCAG AA compliance for text and UI elements
6. **Responsive Text:** Support browser zoom up to 200%
7. **Alternative Text:** Provide text alternatives for weather icons

## Performance Optimizations

1. **Asset Bundling:** Use Vite to bundle and minify JS/CSS
2. **Lazy Loading:** Load Leaflet library only on Map Page
3. **Debouncing:** Debounce scroll event handlers
4. **Request Caching:** 24-hour server-side cache for weather data
5. **Efficient Rendering:** Use Leaflet's built-in clustering for many stations (if needed)
6. **Code Splitting:** Split JS into chunks for faster initial load
