# Settings Page Enhancements

## New Features Added

### 1. Clear Cache Button

**Location**: Settings > Weather Stations > Cache Management section

**Features**:
- Shows count of currently cached weather stations
- One-click button to clear all cached weather data
- Confirmation dialog before clearing
- Success/error messages after clearing
- Secure with nonce verification

**How it works**:
- Deletes all `_weather_data` and `_weather_cache_time` post meta entries
- Forces fresh data to be fetched from OpenWeatherMap API on next request
- Useful when API data seems stale or incorrect

### 2. Nearest Station Distance Setting

**Location**: Settings > Weather Stations > Map Settings section

**Features**:
- Configure maximum distance (in kilometers) for map click activation
- Default: 500 km
- Range: 1 - 10,000 km
- Validates input to ensure it's within acceptable range

**How it works**:
- When a user clicks on the map (not on a marker), the plugin finds the nearest station
- Only activates the station if it's within the configured distance
- Prevents accidental activation of far-away stations
- Setting is passed to JavaScript via `webnorthData.nearestDistance`

## Settings Page Structure

The settings page now has three sections:

### 1. OpenWeatherMap API Configuration
- API Key input field
- Instructions for obtaining API key
- Link to OpenWeatherMap

### 2. Map Settings
- Nearest Station Distance (km)
- Controls map click behavior

### 3. Cache Management
- Cache statistics
- Clear cache button
- Cache information

## Technical Implementation

### Backend (PHP)

**New Constants**:
```php
const DISTANCE_OPTION = 'webnorth_nearest_distance';
```

**New Methods**:
- `sanitize_distance()` - Validates distance input (1-10000 km)
- `render_map_section_description()` - Renders map section header
- `render_distance_field()` - Renders distance input field
- `render_cache_section_description()` - Renders cache section header
- `render_clear_cache_field()` - Renders cache stats and clear button
- `handle_clear_cache()` - Processes cache clearing action
- `get_nearest_distance()` - Static method to retrieve distance setting

**Database Operations**:
- Stores distance in `wp_options` as `webnorth_nearest_distance`
- Clears cache by deleting post meta with keys `_weather_data` and `_weather_cache_time`

### Frontend (JavaScript)

**Changes in main.js**:
```javascript
// Get distance from PHP
const nearestDistance = webnorthData.nearestDistance || 500;

// Use in map click handler
const nearestStation = mapController.findNearestStation(lat, lng, nearestDistance);
```

**Data Flow**:
1. Setting stored in WordPress options
2. Retrieved via `Settings::get_nearest_distance()`
3. Passed to JavaScript via `wp_localize_script()`
4. Used in `mapController.findNearestStation()` method

## User Benefits

1. **Better Control**: Admins can fine-tune map interaction behavior
2. **Cache Management**: Easy way to refresh stale weather data
3. **Transparency**: See how many stations have cached data
4. **Flexibility**: Adjust distance based on map scale and use case

## Use Cases

### Small Regional Map (e.g., city)
- Set distance to 50-100 km
- Prevents activating stations in neighboring cities

### Large Country/Continental Map
- Set distance to 500-1000 km
- Allows broader activation area

### Global Map
- Set distance to 2000+ km
- Enables activation across continents

### Cache Clearing Scenarios
- After changing API key
- When weather data seems incorrect
- After bulk importing/updating stations
- For testing purposes
