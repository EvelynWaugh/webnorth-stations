/**
 * StationManager - Manages station state and URL hash synchronization
 */

class StationManager {
  /**
   * @param {Array} stations - Array of station objects with id, title, lat, lng
   */
  constructor(stations = []) {
    this.stations = stations;
    this.activeStationId = null;
    this.listeners = [];
  }

  /**
   * Set the active station and trigger events
   * @param {number} stationId - Station ID to activate
   */
  setActiveStation(stationId) {
    // Validate station exists
    const station = this.stations.find(s => s.id === stationId);
    if (!station) {
      console.warn(`Station ${stationId} not found`);
      return;
    }

    this.activeStationId = stationId;
    this.updateHash(stationId);
    this.notifyListeners(stationId);
  }

  /**
   * Get the currently active station ID
   * @returns {number|null} Active station ID or null
   */
  getActiveStation() {
    return this.activeStationId;
  }

  /**
   * Update URL hash with station ID without scrolling
   * @param {number} stationId - Station ID
   */
  updateHash(stationId) {
    // Save current scroll position
    const scrollX = window.scrollX;
    const scrollY = window.scrollY;

    if (stationId) {
      // Use history.replaceState to update hash without triggering scroll
      const newUrl = `${window.location.pathname}${window.location.search}#${stationId}`;
      history.replaceState(null, '', newUrl);
    } else {
      // Remove hash
      const newUrl = `${window.location.pathname}${window.location.search}`;
      history.replaceState(null, '', newUrl);
    }

    // Restore scroll position (in case browser tried to scroll)
    window.scrollTo(scrollX, scrollY);
  }

  /**
   * Sync active station from URL hash
   * @returns {number|null} Station ID from hash or null
   */
  syncFromHash() {
    const hash = window.location.hash.replace('#', '');
    if (hash) {
      const stationId = parseInt(hash, 10);
      if (!isNaN(stationId)) {
        this.activeStationId = stationId;
        return stationId;
      }
    }
    return null;
  }

  /**
   * Handle hash change events (browser back/forward)
   */
  handleHashChange() {
    const stationId = this.syncFromHash();
    if (stationId) {
      this.activeStationId = stationId;
      this.notifyListeners(stationId);
    } else {
      this.activeStationId = null;
      this.notifyListeners(null);
    }
  }

  /**
   * Register a listener for station activation events
   * @param {Function} callback - Callback function(stationId)
   */
  onStationActivated(callback) {
    this.listeners.push(callback);
  }

  /**
   * Notify all listeners of station activation
   * @param {number|null} stationId - Activated station ID or null
   */
  notifyListeners(stationId) {
    this.listeners.forEach(callback => {
      callback(stationId);
    });
  }

  /**
   * Initialize hash change listener
   */
  initHashListener() {
    window.addEventListener('hashchange', () => {
      this.handleHashChange();
    });
  }
}

export default StationManager;
