/**
 * MapController - Manages Leaflet map initialization and interactions
 */

import L from "leaflet";

class MapController {
  /**
   * @param {string} containerId - ID of the map container element
   * @param {Array} stations - Array of station objects with id, title, lat, lng
   */
  constructor(containerId, stations = []) {
    this.containerId = containerId;
    this.stations = stations;
    this.map = null;
    this.markers = {};
  }

  /**
   * Initialize the Leaflet map
   */
  init() {
    // Create map instance
    this.map = L.map(this.containerId, {
      center: this.getDefaultCenter(),
      zoom: 6,
      minZoom: 2,
      maxZoom: 18,
      zoomControl: true,
      scrollWheelZoom: true,
      worldCopyJump: false,
      maxBounds: [[-90, -180], [90, 180]],
      maxBoundsViscosity: 1.0,
    });

    // Add OpenStreetMap tile layer
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
      maxZoom: 18,
      noWrap: true,
    }).addTo(this.map);

    // Render station markers
    this.renderStations();

    return this.map;
  }

  /**
   * Get default map center based on stations
   * @returns {Array} [lat, lng]
   */
  getDefaultCenter() {
    if (this.stations.length === 0) {
      // Default to a reasonable center if no stations
      return [45.5231, -122.6765];
    }

    // Use first station as default center
    return [this.stations[0].lat, this.stations[0].lng];
  }

  /**
   * Render all station markers on the map
   */
  renderStations() {
    this.stations.forEach((station) => {
      this.renderStation(station);
    });
  }

  /**
   * Render a single station marker
   * @param {Object} station - Station object with id, title, lat, lng
   */
  renderStation(station) {
    const marker = L.marker([station.lat, station.lng], {
      title: station.title,
    }).addTo(this.map);

    // Store marker reference
    this.markers[station.id] = marker;

    // Add popup with station title
    marker.bindPopup(`<strong>${station.title}</strong>`);

    // Store station ID on marker for click handling
    marker.stationId = station.id;
  }

  /**
   * Handle map click events
   * @param {Function} callback - Callback function to handle click with lat, lng
   */
  handleMapClick(callback) {
    this.map.on("click", (event) => {
      const { lat, lng } = event.latlng;
      callback(lat, lng);
    });
  }

  /**
   * Handle marker click events
   * @param {Function} callback - Callback function to handle marker click with stationId
   */
  handleMarkerClick(callback) {
    Object.values(this.markers).forEach((marker) => {
      marker.on("click", () => {
        if (marker.stationId) {
          callback(marker.stationId);
        }
      });
    });
  }

  /**
   * Find nearest station to given coordinates
   * @param {number} lat - Latitude
   * @param {number} lng - Longitude
   * @param {number} maxDistance - Maximum distance in kilometers (optional)
   * @returns {Object|null} Nearest station object or null
   */
  findNearestStation(lat, lng, maxDistance = null) {
    if (this.stations.length === 0) {
      return null;
    }

    let nearestStation = null;
    let minDistance = Infinity;

    this.stations.forEach((station) => {
      const distance = this.calculateDistance(
        lat,
        lng,
        station.lat,
        station.lng
      );
      if (distance < minDistance) {
        minDistance = distance;
        nearestStation = station;
      }
    });

    // If maxDistance is specified and nearest station is too far, return null
    if (maxDistance !== null && minDistance > maxDistance) {
      return null;
    }

    return nearestStation;
  }

  /**
   * Calculate distance between two coordinates using Haversine formula
   * 
   * The Haversine formula calculates the great-circle distance between two points
   * on a sphere given their longitudes and latitudes. This is the shortest distance
   * over the earth's surface, giving an "as-the-crow-flies" distance.
   * 
   * Formula: a = sin²(Δφ/2) + cos φ1 ⋅ cos φ2 ⋅ sin²(Δλ/2)
   *          c = 2 ⋅ atan2(√a, √(1−a))
   *          d = R ⋅ c
   * 
   * @param {number} lat1 - Latitude 1
   * @param {number} lng1 - Longitude 1
   * @param {number} lat2 - Latitude 2
   * @param {number} lng2 - Longitude 2
   * @returns {number} Distance in kilometers
   */
  calculateDistance(lat1, lng1, lat2, lng2) {
    const R = 6371; // Earth's radius in kilometers
    
    // Calculate differences in coordinates (delta)
    const dLat = this.toRadians(lat2 - lat1);
    const dLng = this.toRadians(lng2 - lng1);

    // Haversine formula - calculate 'a' (square of half the chord length)
    const a =
      Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(this.toRadians(lat1)) *
        Math.cos(this.toRadians(lat2)) *
        Math.sin(dLng / 2) *
        Math.sin(dLng / 2);

    // Calculate 'c' (angular distance in radians)
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    
    // Calculate final distance by multiplying angular distance by Earth's radius
    const distance = R * c;

    return distance;
  }

  /**
   * Convert degrees to radians
   * @param {number} degrees
   * @returns {number} Radians
   */
  toRadians(degrees) {
    return degrees * (Math.PI / 180);
  }

  /**
   * Center map on a specific station
   * @param {number} stationId - Station ID
   */
  centerOnStation(stationId) {
    const station = this.stations.find((s) => s.id === stationId);
    if (station && this.map) {
      // Use zoom level 9 instead of 12 for less aggressive zoom
      this.map.setView([station.lat, station.lng], 9, {
        animate: true,
        duration: 0.5,
      });
    }
  }

  /**
   * Activate a station (visual feedback)
   * @param {number} stationId - Station ID
   */
  activateStation(stationId) {
    // Reset all markers to default state
    Object.values(this.markers).forEach((marker) => {
      marker.setOpacity(1);
    });

    // Highlight active marker
    const marker = this.markers[stationId];
    if (marker) {
      marker.setOpacity(1);
      marker.openPopup();
    }
  }

  /**
   * Get map instance
   * @returns {L.Map} Leaflet map instance
   */
  getMap() {
    return this.map;
  }
}

export default MapController;
