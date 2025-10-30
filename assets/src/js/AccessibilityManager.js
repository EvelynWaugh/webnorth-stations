/**
 * AccessibilityManager - Manages keyboard navigation and screen reader announcements
 */

class AccessibilityManager {
  /**
   * @param {Object} stationManager - StationManager instance
   * @param {Object} mapController - MapController instance
   * @param {Array} stations - Array of station objects
   */
  constructor(stationManager, mapController, stations) {
    this.stationManager = stationManager;
    this.mapController = mapController;
    this.stations = stations;
    this.currentFocusIndex = -1;
    this.announcer = null;
  }

  /**
   * Initialize accessibility features
   */
  init() {
    this.createScreenReaderAnnouncer();
    this.setupKeyboardNavigation();
    this.addAriaLabels();
    this.setupSkipLinks();
    console.log('AccessibilityManager initialized');
  }

  /**
   * Create a live region for screen reader announcements
   */
  createScreenReaderAnnouncer() {
    // Check if announcer already exists
    this.announcer = document.getElementById('sr-announcer');
    
    if (!this.announcer) {
      this.announcer = document.createElement('div');
      this.announcer.id = 'sr-announcer';
      this.announcer.className = 'sr-only';
      this.announcer.setAttribute('role', 'status');
      this.announcer.setAttribute('aria-live', 'polite');
      this.announcer.setAttribute('aria-atomic', 'true');
      document.body.appendChild(this.announcer);
    }
  }

  /**
   * Announce a message to screen readers
   * @param {string} message - Message to announce
   */
  announce(message) {
    if (!this.announcer) return;
    
    // Clear and set new message
    this.announcer.textContent = '';
    setTimeout(() => {
      this.announcer.textContent = message;
    }, 100);
  }

  /**
   * Setup keyboard navigation for station selection
   */
  setupKeyboardNavigation() {
    // Listen for keyboard events on the document
    document.addEventListener('keydown', (event) => {
      this.handleKeyboardNavigation(event);
    });

    // Make map container focusable
    const mapContainer = document.getElementById('map');
    if (mapContainer) {
      mapContainer.setAttribute('tabindex', '0');
      mapContainer.setAttribute('role', 'application');
      mapContainer.setAttribute('aria-label', 'Interactive weather station map. Use arrow keys to navigate between stations, Enter to select.');
    }
  }

  /**
   * Handle keyboard navigation events
   * @param {KeyboardEvent} event - Keyboard event
   */
  handleKeyboardNavigation(event) {
    const { key } = event;

    // Check if we're focused on the map or a station element
    const activeElement = document.activeElement;
    const isMapFocused = activeElement && activeElement.id === 'map';
    const isStationFocused = activeElement && activeElement.classList.contains('station-marker-btn');

    if (!isMapFocused && !isStationFocused) {
      return;
    }

    switch (key) {
      case 'ArrowRight':
      case 'ArrowDown':
        event.preventDefault();
        this.navigateToNextStation();
        break;
      case 'ArrowLeft':
      case 'ArrowUp':
        event.preventDefault();
        this.navigateToPreviousStation();
        break;
      case 'Enter':
      case ' ':
        event.preventDefault();
        this.activateCurrentStation();
        break;
      case 'Home':
        event.preventDefault();
        this.navigateToFirstStation();
        break;
      case 'End':
        event.preventDefault();
        this.navigateToLastStation();
        break;
      case 'Escape':
        event.preventDefault();
        this.clearStationFocus();
        break;
    }
  }

  /**
   * Navigate to the next station
   */
  navigateToNextStation() {
    if (this.stations.length === 0) return;

    this.currentFocusIndex = (this.currentFocusIndex + 1) % this.stations.length;
    this.focusStation(this.currentFocusIndex);
  }

  /**
   * Navigate to the previous station
   */
  navigateToPreviousStation() {
    if (this.stations.length === 0) return;

    this.currentFocusIndex = this.currentFocusIndex <= 0 
      ? this.stations.length - 1 
      : this.currentFocusIndex - 1;
    this.focusStation(this.currentFocusIndex);
  }

  /**
   * Navigate to the first station
   */
  navigateToFirstStation() {
    if (this.stations.length === 0) return;

    this.currentFocusIndex = 0;
    this.focusStation(this.currentFocusIndex);
  }

  /**
   * Navigate to the last station
   */
  navigateToLastStation() {
    if (this.stations.length === 0) return;

    this.currentFocusIndex = this.stations.length - 1;
    this.focusStation(this.currentFocusIndex);
  }

  /**
   * Focus on a specific station
   * @param {number} index - Station index in the stations array
   */
  focusStation(index) {
    if (index < 0 || index >= this.stations.length) return;

    const station = this.stations[index];
    
    // Center map on station
    this.mapController.centerOnStation(station.id);
    
    // Announce to screen readers
    this.announce(`Focused on ${station.title}. Press Enter to view weather data.`);
    
    // Visual feedback - highlight the marker
    this.highlightMarker(station.id);
  }

  /**
   * Activate the currently focused station
   */
  activateCurrentStation() {
    if (this.currentFocusIndex < 0 || this.currentFocusIndex >= this.stations.length) {
      return;
    }

    const station = this.stations[this.currentFocusIndex];
    this.stationManager.setActiveStation(station.id);
    
    // Announce activation
    this.announce(`Loading weather data for ${station.title}`);
  }

  /**
   * Clear station focus
   */
  clearStationFocus() {
    this.currentFocusIndex = -1;
    this.announce('Station focus cleared');
  }

  /**
   * Highlight a marker visually
   * @param {number} stationId - Station ID to highlight
   */
  highlightMarker(stationId) {
    // Remove previous highlights
    const markers = this.mapController.markers;
    Object.values(markers).forEach(marker => {
      const element = marker.getElement();
      if (element) {
        element.classList.remove('keyboard-focused');
      }
    });

    // Add highlight to current marker
    const marker = markers[stationId];
    if (marker) {
      const element = marker.getElement();
      if (element) {
        element.classList.add('keyboard-focused');
      }
    }
  }

  /**
   * Add ARIA labels to interactive elements
   */
  addAriaLabels() {
    // Add labels to Leaflet zoom controls
    setTimeout(() => {
      const zoomIn = document.querySelector('.leaflet-control-zoom-in');
      if (zoomIn) {
        zoomIn.setAttribute('aria-label', 'Zoom in');
        zoomIn.setAttribute('role', 'button');
      }

      const zoomOut = document.querySelector('.leaflet-control-zoom-out');
      if (zoomOut) {
        zoomOut.setAttribute('aria-label', 'Zoom out');
        zoomOut.setAttribute('role', 'button');
      }

      // Add labels to map markers
      this.addMarkerLabels();
    }, 1000);
  }

  /**
   * Add ARIA labels to map markers
   */
  addMarkerLabels() {
    const markers = this.mapController.markers;
    
    Object.entries(markers).forEach(([stationId, marker]) => {
      const station = this.stations.find(s => s.id === parseInt(stationId));
      if (station) {
        const element = marker.getElement();
        if (element) {
          element.setAttribute('role', 'button');
          element.setAttribute('aria-label', `Weather station: ${station.title}. Click to view weather data.`);
          element.setAttribute('tabindex', '0');
          element.classList.add('station-marker-btn');
          
          // Add keyboard support to markers
          element.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
              event.preventDefault();
              this.stationManager.setActiveStation(station.id);
            }
          });
        }
      }
    });
  }

  /**
   * Setup skip links for navigation
   */
  setupSkipLinks() {
    // Check if skip links already exist
    if (document.querySelector('.skip-links')) {
      return;
    }

    const skipLinks = document.createElement('div');
    skipLinks.className = 'skip-links';
    skipLinks.innerHTML = `
      <a href="#map" class="skip-link">Skip to map</a>
      <a href="#my-locations" class="skip-link">Skip to my locations</a>
    `;

    // Insert at the beginning of the body
    document.body.insertBefore(skipLinks, document.body.firstChild);
  }

  /**
   * Announce station activation to screen readers
   * @param {number} stationId - Activated station ID
   * @param {string} stationTitle - Station title
   */
  announceStationActivation(stationId, stationTitle) {
    this.announce(`${stationTitle} activated. Loading weather data.`);
  }

  /**
   * Announce weather data loaded
   * @param {string} stationTitle - Station title
   * @param {Object} weatherData - Weather data object
   */
  announceWeatherLoaded(stationTitle, weatherData) {
    const temp = Math.round(weatherData.temp);
    const description = weatherData.description;
    this.announce(`Weather data loaded for ${stationTitle}. Temperature: ${temp} degrees Celsius. Conditions: ${description}.`);
  }

  /**
   * Announce error
   * @param {string} message - Error message
   */
  announceError(message) {
    this.announce(`Error: ${message}`);
  }
}

export default AccessibilityManager;
