# Implementation Plan

- [x] 1. Set up plugin structure and core files

  - Create main plugin file (webnorth.php) with plugin headers
  - Create composer.json with PSR-4 autoloading configuration
  - Create directory structure (includes/, assets/src/, assets/dist/)
  - Create main Plugin class with initialization logic
  - _Requirements: 10.1, 10.2, 10.3, 10.4_

- [x] 2. Implement plugin activation and Map Page creation

  - Create Activator class with activation hook
  - Implement logic to create /map page with slug and title
  - Add check to prevent duplicate page creation
  - Register activation hook in main plugin file
  - _Requirements: 2.1, 2.2, 2.3_

- [x] 3. Implement weather station custom post type

  - Create CustomPostType class
  - Register weather_station CPT with correct arguments (not publicly visible)
  - Register meta fields for lat, lng, weather_data, and cache_time
  - Implement coordinate validation (lat: -90 to 90, lng: -180 to 180)
  - Add admin meta box for location input fields
  - Implement meta data save handler with validation
  - _Requirements: 1.1, 1.2, 1.3, 1.4, 1.5_

- [x] 4. Implement caching system

  - Create CacheManager class
  - Implement cache key generation method
  - Implement get_cached_weather method using WordPress transients
  - Implement set_cached_weather method with 24-hour TTL
  - Implement is_cache_valid method to check expiration
  - _Requirements: 6.4, 6.5_

- [x] 5. Implement weather API integration

  - Create WeatherService class
  - Implement fetch_weather method to call OpenWeatherMap API
  - Build API URL with lat, lng, and API key from WordPress options
  - Parse API response and format for front-end
  - Implement error handling for API failures
  - _Requirements: 6.1, 7.1, 7.3_

- [x] 6. Implement REST API endpoints

  - Create RestController class
  - Register REST API namespace and routes
  - Implement GET /stations endpoint to return all weather stations
  - Implement GET /stations/{id} endpoint for single station
  - Implement POST /weather/{id} endpoint with cache check and API call
  - Implement nonce verification for weather endpoint
  - Add permission callbacks for security
  - _Requirements: 6.1, 7.2, 7.4, 7.5_

- [x] 7. Set up front-end build system

  - Initialize pnpm project in assets directory
  - Install Vite, Leaflet, and SCSS dependencies
  - Configure Vite for WordPress plugin structure
  - Create entry point files (main.js, main.scss)
  - Set up build scripts in package.json
  - _Requirements: 10.5, 11.1, 11.3, 11.4_

- [x] 8. Implement map initialization and station rendering

  - Create MapController class
  - Initialize Leaflet map with OSM tiles on Map Page
  - Fetch stations from REST API on page load
  - Render station pins at correct coordinates
  - Implement map configuration (center, zoom, max zoom)
  - _Requirements: 3.1, 3.2, 3.3_

- [x] 9. Implement station activation and map interaction

  - Create StationManager class for state management
  - Implement map click handler in MapController
  - Implement findNearestStation method using distance calculation
  - Implement centerOnStation method to pan map

  - Implement URL hash update on station activation

  - Implement hash change listener for browser navigation
  - Handle page load with existing hash to activate correct station
  - _Requirements: 4.1, 4.2, 4.3, 4.4, 4.5, 3.4_

- [x] 10. Implement weather data fetching and display

  - Create WeatherService class for API client
  - Create SidebarController class for UI management
  - Implement fetchWeather method with nonce header
  - Implement loading animation display
  - Implement weather data rendering in sidebar
  - Handle API errors with user-friendly messages
  - _Requirements: 6.1, 6.2, 6.3_

- [x] 11. Implement scroll-driven animations

  - Create ScrollAnimator class
  - Implement scroll event listener with progress calculation
  - Implement gradient opacity transition (1 to 0 on scroll down)
  - Implement sidebar translateX transition (-100% to 0% on scroll down)
  - Ensure animations are fluid and reversible
  - Apply CSS transforms and opacity based on scroll progress
  - _Requirements: 5.1, 5.2, 5.3, 5.4, 5.5_

- [x] 12. Implement temperature unit toggle

  - Add temperature unit toggle UI in SidebarController
  - Implement unit conversion logic (Celsius to Fahrenheit)
  - Update displayed temperatures when unit changes
  - Persist unit preference using StorageManager
  - Load saved preference on page load
  - _Requirements: 8.1, 8.2, 8.3_

- [x] 13. Implement bookmark functionality

  - Create StorageManager class for localStorage operations
  - Add bookmark button UI in SidebarController
  - Implement saveBookmark and removeBookmark methods
  - Store bookmarked station IDs in localStorage
  - Implement getBookmarks method to retrieve saved stations
  - Create "My locations" section that displays when bookmarks exist
  - Fetch and display weather data for bookmarked stations
  - _Requirements: 9.1, 9.2, 9.3, 9.4_

- [x] 14. Implement styles and responsive design


  - Create SCSS structure (\_map.scss, \_sidebar.scss, \_animations.scss)
  - Style header section (100vh height, gradient overlay)
  - Style map section (100vh height, full-width)
  - Style sidebar panel with weather data layout
  - Implement responsive breakpoints for mobile, tablet, desktop
  - Style station pins and active state
  - Style loading animation
  - Reference Location-Clicked.png for visual design
  - _Requirements: 3.3, 12.1_

- [x] 15. Implement accessibility features






  - Add ARIA labels to map controls and interactive elements
  - Implement keyboard navigation for station selection
  - Add focus styles for keyboard users
  - Implement screen reader announcements for station activation
  - Ensure color contrast meets WCAG AA standards
  - Add skip links for navigation
  - Test with keyboard-only navigation
  - _Requirements: 12.2, 12.3, 12.4_

- [ ] 16. Integrate all components and enqueue assets

  - Wire up all backend classes in main Plugin class
  - Implement asset enqueuing for Map Page only
  - Pass REST API URL and nonce to JavaScript
  - Pass initial stations data to avoid extra request
  - Initialize front-end app on page load
  - Verify all components communicate correctly
  - _Requirements: 10.1, 11.1_

- [x] 17. Create admin settings page for API key






  - Create settings page in WordPress admin
  - Add input field for OpenWeatherMap API key
  - Implement save handler with sanitization
  - Store API key in WordPress options securely
  - Add instructions for obtaining API key
  - _Requirements: 7.1_

- [x] 18. Write documentation






  - Create README.md with installation instructions
  - Document how to obtain OpenWeatherMap API key
  - Document how to create weather stations
  - Document front-end features for end users
  - Add code comments for complex logic
  - _Requirements: 10.1_
