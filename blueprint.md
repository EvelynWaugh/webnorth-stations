# Webnorth wearther station
Build a production-ready plugin that lets admins create “weather station” custom posts and projects them onto an OpenStreetMap map

## Overview
Create a WordPress plugin that:
- Registers a weather_station custom post type (not publicly visible).
- On plugin activation, programmatically creates a page with slug /map and label Map Page.
- Stores stations with meta: title, lat, lng, and weather_data (cached for 24 hours).
- Front-end shows an OSM map (Leaflet suggested). All stations appear as pins.
- Clicking map activates the nearest station, centers map to lat/lng, updates URL hash /map#{id}.
- When a station is activated, request weather data (OpenWeatherMap) via REST, show in sidebar, cache for 24 hours.
- Smooth scroll-driven animation between header and map; sidebar translates in/out; gradient opacity transitions as user scrolls.
- Users can toggle Celsius/Fahrenheit; save bookmarked locations to localStorage and show a “My locations” page if saved.

## Constraints & Non-Functional Requirements
- Use class-based PHP for backend (namespaced classes).
- Front-end code is modular, class-based (ES modules). Use Vite (or any bundler) + SCSS.
- Don’t expose the OpenWeatherMap API key in client JS. Store it in plugin options (WP option), and use backend to proxy weather requests.
- Cache weather responses server-side for 24 hours (TTL = 24 * 60 * 60 seconds).
- nonce checks, capability checks for admin actions.
- Accessibility and responsive design.
- No external proprietary maps — use OpenStreetMap tiles + Leaflet (or equivalent).
- Use REST API endpoints for fetching weather and station data.
- PSR-4

## Structure
webnorth/
├─ includes/  
├─ assets/
├─ README.md
└─ webnorth.php

## Frontend
1. Map Page
- Use the /map page to display the app header and all weather stations.
- The header and map sections should each take 100% height of the user screen.
- As the user scrolls down:
 - The gradient changes opacity from 1 (fully visible) to 0 (fully transparent)
 - The app sidebar moves horizontally, transitioning from translateX -100% to 0%
 - The scroll action should be fluid (animation should play as-we-scroll) and be reversible
 - The gradient changes opacity from 0 to 1
 - The app sidebar translates from translateX 0% to -100%

2. Map interaction:
- On the map - all weather stations added to the WP dashboard should be displayed as pins (closed state if there is no /map#{id} in the url)
- When the user clicks anywhere on the map - it shall activate the closest weather station
- Center the map on the lat/lng of the station
- Update the URL so it reflects the current station, eg. /map#{id}
 - When the page is reloaded or /map#{id} is invoked manually - the correct location should be opened.
3. Location Clicked 
- When the station is activated - use AJAX to get weather data from openweathermap (or cache) and display it in the sidebar.
 - implement pleasant data loading animation
 - cache the response for 24 hours to avoid unnecessary requests to the API
- Users can toggle between Celsius and Fahrenheit.
4. Saved locations
- Save bookmarked locations on the user's machine
- Display “My locations” page if the state is saved on the user's machine..
- Display weather data under the active location
5. Styles: see Location-Clicked.png image

## Backend
Register a custom post type (weather_station). The post page should not be visible to the public. Post should have the following meta fields:
- title: Weather station title
- lat: Location latitude 
- lng: Location longitude.
- weather_data: Weather data stored for 24 hours.

