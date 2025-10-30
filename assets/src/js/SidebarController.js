/**
 * SidebarController - Manages sidebar UI and weather data display
 */

class SidebarController {
  /**
   * @param {string} containerId - ID of the sidebar container element
   * @param {Object} storageManager - StorageManager instance
   */
  constructor(containerId, storageManager) {
    this.containerId = containerId;
    this.container = null;
    this.isVisible = false;
    this.currentStationTitle = "";
    this.currentStationId = null;
    this.storageManager = storageManager;
    this.currentUnit = storageManager ? storageManager.getUnit() : 'celsius';
    this.currentWeatherData = null;
  }

  /**
   * Initialize the sidebar
   */
  init() {
    // Create sidebar container if it doesn't exist
    this.container = document.getElementById(this.containerId);

    if (!this.container) {
      console.log("Creating sidebar...");
      this.createSidebar();
    } else {
      console.log("Sidebar already exists");
    }
  }

  /**
   * Create the sidebar HTML structure
   */
  createSidebar() {
    const sidebar = document.createElement("div");
    sidebar.id = this.containerId;
    sidebar.className = "weather-sidebar";
    sidebar.setAttribute("role", "complementary");
    sidebar.setAttribute("aria-label", "Weather information panel");
    sidebar.innerHTML = `
      <div class="sidebar-content">
        <div class="sidebar-header">
          <h2 class="station-title" id="station-title"></h2>
          <div class="header-controls" role="group" aria-label="Weather station controls">
            <button class="bookmark-btn" aria-label="Bookmark this station">
              <span class="bookmark-icon" aria-hidden="true">☆</span>
            </button>
            <div class="unit-toggle" role="group" aria-label="Temperature unit selector">
              <button class="unit-btn ${this.currentUnit === 'celsius' ? 'active' : ''}" data-unit="celsius" aria-label="Show temperature in Celsius" aria-pressed="${this.currentUnit === 'celsius'}">°C</button>
              <button class="unit-btn ${this.currentUnit === 'fahrenheit' ? 'active' : ''}" data-unit="fahrenheit" aria-label="Show temperature in Fahrenheit" aria-pressed="${this.currentUnit === 'fahrenheit'}">°F</button>
            </div>
          </div>
        </div>
        <div class="sidebar-body" role="region" aria-live="polite" aria-atomic="true">
          <!-- Weather data will be rendered here -->
        </div>
        <div class="my-locations-toggle">
          <button class="toggle-btn" aria-label="View my saved locations">
            <span>My Locations</span>
          </button>
        </div>
      </div>
    `;

    // Append to map section
    const mapSection = document.querySelector(".map-section");
    if (mapSection) {
      mapSection.appendChild(sidebar);
      console.log("Sidebar appended to map section");
    } else {
      console.warn("Map section not found, appending to body");
      document.body.appendChild(sidebar);
    }

    this.container = sidebar;
    this.attachUnitToggleHandler();
    this.attachBookmarkHandler();
    this.attachMyLocationsHandler();
    this.createMyLocationsPanel();
  }

  /**
   * Create My Locations panel
   */
  createMyLocationsPanel() {
    const panel = document.createElement("div");
    panel.id = "my-locations-panel";
    panel.className = "my-locations-panel";
    panel.innerHTML = `
      <div class="panel-header">
        <h2>My Locations</h2>
      </div>
      <div class="panel-body">
        <div class="locations-list" id="my-locations-list">
          <!-- Locations will be rendered here -->
        </div>
      </div>
      <div class="panel-footer">
        <button class="close-btn" aria-label="Close my locations panel">Close</button>
      </div>
    `;

    // Append to map section
    const mapSection = document.querySelector(".map-section");
    if (mapSection) {
      mapSection.appendChild(panel);
    } else {
      document.body.appendChild(panel);
    }

    this.myLocationsPanel = panel;
    this.attachMyLocationsPanelHandlers();
  }

  /**
   * Attach event handler for My Locations toggle button
   */
  attachMyLocationsHandler() {
    if (!this.container) {
      return;
    }

    this.container.addEventListener('click', (event) => {
      if (event.target.closest('.my-locations-toggle .toggle-btn')) {
        this.toggleMyLocationsPanel();
      }
    });
  }

  /**
   * Attach event handlers for My Locations panel
   */
  attachMyLocationsPanelHandlers() {
    if (!this.myLocationsPanel) {
      return;
    }

    // Close button handler
    this.myLocationsPanel.addEventListener('click', (event) => {
      if (event.target.classList.contains('close-btn')) {
        this.hideMyLocationsPanel();
      }
    });
  }

  /**
   * Toggle My Locations panel visibility
   */
  toggleMyLocationsPanel() {
    if (!this.myLocationsPanel) {
      return;
    }

    const isVisible = this.myLocationsPanel.classList.contains('visible');
    if (isVisible) {
      this.hideMyLocationsPanel();
    } else {
      this.showMyLocationsPanel();
    }
  }

  /**
   * Show My Locations panel
   */
  showMyLocationsPanel() {
    if (!this.myLocationsPanel) {
      return;
    }

    this.myLocationsPanel.classList.add('visible');
    
    // Trigger custom event to load locations
    const event = new CustomEvent('myLocationsOpened');
    window.dispatchEvent(event);
  }

  /**
   * Hide My Locations panel
   */
  hideMyLocationsPanel() {
    if (!this.myLocationsPanel) {
      return;
    }

    this.myLocationsPanel.classList.remove('visible');
  }

  /**
   * Show the sidebar
   */
  show() {
    if (this.container) {
      this.container.classList.add("visible");
      this.isVisible = true;
    }
  }

  /**
   * Hide the sidebar
   */
  hide() {
    if (this.container) {
      this.container.classList.remove("visible");
      this.isVisible = false;
    }
  }

  /**
   * Display loading animation
   * @param {string} stationTitle - Title of the station being loaded
   * @param {number} stationId - ID of the station being loaded
   */
  showLoading(stationTitle = "", stationId = null) {
    console.log("showLoading called for:", stationTitle);
    if (!this.container) {
      console.error("Container not found in showLoading");
      return;
    }

    this.currentStationTitle = stationTitle;
    this.currentStationId = stationId;

    const titleElement = this.container.querySelector(".station-title");
    const bodyElement = this.container.querySelector(".sidebar-body");

    if (titleElement) {
      titleElement.textContent = stationTitle;
    }

    if (bodyElement) {
      bodyElement.innerHTML = `
        <div class="loading-animation" role="status" aria-live="polite">
          <div class="spinner" aria-hidden="true"></div>
          <p>Loading weather data...</p>
        </div>
      `;
    }

    // Update bookmark button state
    this.updateBookmarkButton();

    this.show();
  }

  /**
   * Render weather data in the sidebar
   * @param {Object} weatherData - Weather data object from API
   * @param {string} unit - Temperature unit ('celsius' or 'fahrenheit')
   * @param {number} stationId - ID of the station (optional, for bookmark updates)
   */
  renderWeather(weatherData, unit = null, stationId = null) {
    if (!this.container) {
      return;
    }

    // Store weather data for re-rendering on unit change
    this.currentWeatherData = weatherData;
    
    // Update station ID if provided
    if (stationId !== null) {
      this.currentStationId = stationId;
    }
    
    // Use provided unit or current unit
    const displayUnit = unit || this.currentUnit;

    const bodyElement = this.container.querySelector(".sidebar-body");
    if (!bodyElement) {
      return;
    }

    // Convert temperature if needed
    const temp = this.convertTemperature(weatherData.temp, displayUnit);
    const feelsLike = this.convertTemperature(weatherData.feels_like, displayUnit);
    const unitSymbol = displayUnit === "celsius" ? "°C" : "°F";

    // Build weather HTML with simplified format
    const weatherHTML = `
      <div class="weather-data">
        <div class="weather-details simple-format" role="list" aria-label="Weather details">
          <div class="detail-item" role="listitem">
            <span class="detail-label">Weather:</span>
            <span class="detail-value">${weatherData.main} - ${weatherData.description}</span>
          </div>
          <div class="detail-item" role="listitem">
            <span class="detail-label">Temp:</span>
            <span class="detail-value">${Math.round(temp)} / ${Math.round(feelsLike)} ${unitSymbol}</span>
          </div>
          <div class="detail-item" role="listitem">
            <span class="detail-label">Pressure:</span>
            <span class="detail-value">${weatherData.pressure}</span>
          </div>
          <div class="detail-item" role="listitem">
            <span class="detail-label">Humidity:</span>
            <span class="detail-value">${weatherData.humidity}</span>
          </div>
        </div>

        ${
          weatherData.cached
            ? '<div class="cache-notice" role="note" aria-label="This data is cached">Cached data</div>'
            : ""
        }
      </div>
    `;

    bodyElement.innerHTML = weatherHTML;
    
    // Update bookmark button state
    this.updateBookmarkButton();
    
    this.show();
  }

  /**
   * Display error message
   * @param {string} message - Error message to display
   */
  showError(message) {
    if (!this.container) {
      return;
    }

    const bodyElement = this.container.querySelector(".sidebar-body");
    if (!bodyElement) {
      return;
    }

    bodyElement.innerHTML = `
      <div class="error-message" role="alert" aria-live="assertive">
        <div class="error-icon" aria-hidden="true">⚠️</div>
        <p>${message}</p>
        <button class="retry-button" aria-label="Retry loading weather data">Try Again</button>
      </div>
    `;

    this.show();
  }

  /**
   * Convert temperature between Celsius and Fahrenheit
   * @param {number} temp - Temperature value
   * @param {string} unit - Target unit ('celsius' or 'fahrenheit')
   * @returns {number} Converted temperature
   */
  convertTemperature(temp, unit) {
    if (unit === "fahrenheit") {
      return (temp * 9) / 5 + 32;
    }
    return temp;
  }

  /**
   * Toggle temperature unit
   * @param {string} newUnit - 'celsius' or 'fahrenheit'
   */
  toggleUnit(newUnit) {
    if (newUnit !== 'celsius' && newUnit !== 'fahrenheit') {
      return;
    }

    // Update current unit
    this.currentUnit = newUnit;

    // Save preference
    if (this.storageManager) {
      this.storageManager.saveUnit(newUnit);
    }

    // Update toggle button states
    const buttons = this.container.querySelectorAll('.unit-btn');
    buttons.forEach(btn => {
      if (btn.dataset.unit === newUnit) {
        btn.classList.add('active');
        btn.setAttribute('aria-pressed', 'true');
      } else {
        btn.classList.remove('active');
        btn.setAttribute('aria-pressed', 'false');
      }
    });

    // Re-render weather data with new unit if available
    if (this.currentWeatherData) {
      this.renderWeather(this.currentWeatherData, newUnit);
    }
  }

  /**
   * Attach event handler for unit toggle buttons
   */
  attachUnitToggleHandler() {
    if (!this.container) {
      return;
    }

    // Use event delegation for unit toggle buttons
    this.container.addEventListener('click', (event) => {
      if (event.target.classList.contains('unit-btn')) {
        const unit = event.target.dataset.unit;
        this.toggleUnit(unit);
      }
    });
  }

  /**
   * Set up retry button handler
   * @param {Function} callback - Callback function to execute on retry
   */
  onRetry(callback) {
    if (!this.container) {
      return;
    }

    // Use event delegation for dynamically created retry button
    this.container.addEventListener("click", (event) => {
      if (event.target.classList.contains("retry-button")) {
        callback();
      }
    });
  }

  /**
   * Attach event handler for bookmark button
   */
  attachBookmarkHandler() {
    if (!this.container) {
      return;
    }

    // Use event delegation for bookmark button
    this.container.addEventListener('click', (event) => {
      if (event.target.closest('.bookmark-btn')) {
        this.toggleBookmark();
      }
    });
  }

  /**
   * Toggle bookmark for current station
   */
  toggleBookmark() {
    if (!this.currentStationId || !this.storageManager) {
      return;
    }

    const bookmarks = this.storageManager.getBookmarks();
    const isBookmarked = bookmarks.includes(this.currentStationId);

    if (isBookmarked) {
      this.storageManager.removeBookmark(this.currentStationId);
      console.log('Removed bookmark for station:', this.currentStationId);
    } else {
      this.storageManager.saveBookmark(this.currentStationId);
      console.log('Added bookmark for station:', this.currentStationId);
    }

    // Update button state
    this.updateBookmarkButton();

    // Trigger custom event for bookmark change
    const event = new CustomEvent('bookmarkChanged', {
      detail: { stationId: this.currentStationId, isBookmarked: !isBookmarked }
    });
    window.dispatchEvent(event);
  }

  /**
   * Update bookmark button state based on current station
   */
  updateBookmarkButton() {
    if (!this.container || !this.currentStationId || !this.storageManager) {
      return;
    }

    const bookmarkBtn = this.container.querySelector('.bookmark-btn');
    if (!bookmarkBtn) {
      return;
    }

    const bookmarks = this.storageManager.getBookmarks();
    const isBookmarked = bookmarks.includes(this.currentStationId);

    const icon = bookmarkBtn.querySelector('.bookmark-icon');
    if (icon) {
      icon.textContent = isBookmarked ? '★' : '☆';
    }

    bookmarkBtn.setAttribute('aria-label', 
      isBookmarked ? 'Remove bookmark' : 'Bookmark this station'
    );
    
    if (isBookmarked) {
      bookmarkBtn.classList.add('bookmarked');
    } else {
      bookmarkBtn.classList.remove('bookmarked');
    }
  }

  /**
   * Check if a station is bookmarked
   * @param {number} stationId - Station ID to check
   * @returns {boolean} True if bookmarked
   */
  isBookmarked(stationId) {
    if (!this.storageManager) {
      return false;
    }
    const bookmarks = this.storageManager.getBookmarks();
    return bookmarks.includes(stationId);
  }
}

export default SidebarController;
