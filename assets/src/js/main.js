/**
 * Main entry point for Weather Station Plugin front-end
 */

// Import Leaflet library and styles
import "leaflet/dist/leaflet.css";
import L from "leaflet";

// Import main styles
import "../scss/main.scss";

// Import controllers
import MapController from "./MapController.js";
import StationManager from "./StationManager.js";
import WeatherService from "./WeatherService.js";
import SidebarController from "./SidebarController.js";
import ScrollAnimator from "./ScrollAnimator.js";
import StorageManager from "./StorageManager.js";
import AccessibilityManager from "./AccessibilityManager.js";

// Fix Leaflet default marker icon paths for webpack/vite
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
  iconRetinaUrl:
    "https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png",
  iconUrl: "https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png",
  shadowUrl: "https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png",
});

// Initialize app when DOM is ready
document.addEventListener("DOMContentLoaded", () => {
  console.log("Weather Station Plugin initialized");

  // Check if we're on the Map Page
  const mapContainer = document.getElementById("map");
  if (!mapContainer) {
    console.warn("Map container not found");
    return;
  }

  // Get data passed from PHP
  const webnorthData = window.webnorthData || {};
  const stations = webnorthData.stations || [];
  const restUrl = webnorthData.restUrl || "";
  const nonce = webnorthData.nonce || "";
  const nearestDistance = webnorthData.nearestDistance || 500;

  console.log("Initializing map with", stations.length, "stations");
  console.log("Nearest station distance:", nearestDistance, "km");

  // Initialize StorageManager
  const storageManager = new StorageManager();

  // Initialize StationManager
  const stationManager = new StationManager(stations);

  // Initialize MapController
  const mapController = new MapController("map", stations);
  mapController.init();

  // Initialize WeatherService
  const weatherService = new WeatherService(restUrl, nonce);

  // Initialize SidebarController with StorageManager
  const sidebarController = new SidebarController(
    "weather-sidebar",
    storageManager
  );
  sidebarController.init();

  // Initialize ScrollAnimator
  const scrollAnimator = new ScrollAnimator();
  scrollAnimator.init();

  // Initialize AccessibilityManager
  const accessibilityManager = new AccessibilityManager(
    stationManager,
    mapController,
    stations
  );
  accessibilityManager.init();

  // Set up marker click handler to directly activate station
  mapController.handleMarkerClick((stationId) => {
    stationManager.setActiveStation(stationId);
  });

  // Set up map click handler to activate nearest station (with distance limit)
  mapController.handleMapClick((lat, lng) => {
    // Use configured distance from settings
    const nearestStation = mapController.findNearestStation(lat, lng, nearestDistance);
    if (nearestStation) {
      stationManager.setActiveStation(nearestStation.id);
    }
  });

  // Listen for station activation events
  stationManager.onStationActivated((stationId) => {
    if (stationId) {
      mapController.centerOnStation(stationId);
      mapController.activateStation(stationId);
      console.log("Station activated:", stationId);

      // Fetch and display weather data
      const station = stations.find((s) => s.id === stationId);
      if (station) {
        // Announce station activation to screen readers
        accessibilityManager.announceStationActivation(
          stationId,
          station.title
        );
        fetchAndDisplayWeather(stationId, station.title);
      }
    }
  });

  // Function to fetch and display weather data
  const fetchAndDisplayWeather = async (stationId, stationTitle) => {
    // Show loading state
    sidebarController.showLoading(stationTitle, stationId);

    try {
      // Fetch weather data
      const weatherData = await weatherService.fetchWeather(stationId);

      // Render weather data with saved unit preference
      sidebarController.renderWeather(weatherData, null, stationId);

      // Announce weather data loaded to screen readers
      accessibilityManager.announceWeatherLoaded(stationTitle, weatherData);
    } catch (error) {
      // Show error message
      const errorMessage =
        error.message || "Unable to load weather data. Please try again.";
      sidebarController.showError(errorMessage);

      // Announce error to screen readers
      accessibilityManager.announceError(errorMessage);
    }
  };

  // Set up retry handler for error cases
  sidebarController.onRetry(() => {
    const activeStationId = stationManager.getActiveStation();
    if (activeStationId) {
      const station = stations.find((s) => s.id === activeStationId);
      if (station) {
        fetchAndDisplayWeather(activeStationId, station.title);
      }
    }
  });

  // Initialize hash change listener for browser navigation
  stationManager.initHashListener();

  // Check if there's a station in the URL hash on page load
  const initialStationId = stationManager.syncFromHash();
  if (initialStationId) {
    stationManager.setActiveStation(initialStationId);
  }

  // Initialize "My locations" panel
  const initMyLocationsPanel = () => {
    const bookmarks = storageManager.getBookmarks();
    const locationsList = document.getElementById("my-locations-list");
    const activeStationId = stationManager.getActiveStation();

    if (!locationsList) {
      return;
    }

    // Clear existing content
    locationsList.innerHTML = "";

    if (bookmarks.length === 0) {
      locationsList.innerHTML = `
        <div class="empty-state">
          <p>No saved locations yet. Click the bookmark icon when viewing a station to save it here.</p>
        </div>
      `;
      return;
    }

    // Create location items for each bookmarked station
    bookmarks.forEach((stationId) => {
      const station = stations.find((s) => s.id === stationId);

      if (!station) {
        return;
      }

      const isSelected = stationId === activeStationId;

      // Create location item
      const item = document.createElement("div");
      item.className = `location-item ${isSelected ? "selected" : ""}`;
      item.dataset.stationId = stationId;
      item.setAttribute("role", "button");
      item.setAttribute("tabindex", "0");
      item.setAttribute(
        "aria-label",
        `Weather station: ${station.title}. Click to view details.`
      );
      item.innerHTML = `
        <div class="location-name">${station.title}</div>
        <div class="location-weather" aria-live="polite">
          ${isSelected ? '<div class="loading-mini" role="status">Loading...</div>' : ""}
        </div>
      `;

      locationsList.appendChild(item);

      // Fetch weather data only for selected station
      if (isSelected) {
        fetchWeatherForLocation(stationId, item);
      }

      // Add click handler to select station
      item.addEventListener("click", () => {
        // Toggle selection
        if (isSelected) {
          // If already selected, close panel
          sidebarController.hideMyLocationsPanel();
        } else {
          // Select this station
          stationManager.setActiveStation(stationId);
          // Refresh panel to show weather for newly selected station
          setTimeout(() => initMyLocationsPanel(), 100);
        }
      });

      // Add keyboard support
      item.addEventListener("keydown", (e) => {
        if (e.key === "Enter" || e.key === " ") {
          e.preventDefault();
          if (isSelected) {
            sidebarController.hideMyLocationsPanel();
          } else {
            stationManager.setActiveStation(stationId);
            setTimeout(() => initMyLocationsPanel(), 100);
          }
        }
      });
    });
  };

  // Fetch weather data for a location in the panel
  const fetchWeatherForLocation = async (stationId, itemElement) => {
    const weatherContainer = itemElement.querySelector(".location-weather");

    if (!weatherContainer) {
      return;
    }

    try {
      const weatherData = await weatherService.fetchWeather(stationId);
      const currentUnit = storageManager.getUnit();
      const temp =
        currentUnit === "fahrenheit"
          ? (weatherData.temp * 9) / 5 + 32
          : weatherData.temp;
      const feelsLike =
        currentUnit === "fahrenheit"
          ? (weatherData.feels_like * 9) / 5 + 32
          : weatherData.feels_like;
      const unitSymbol = currentUnit === "celsius" ? "°C" : "°F";

      weatherContainer.innerHTML = `
        <div class="weather-main">
          <div class="location-temp">${Math.round(temp)}${unitSymbol}</div>
          <div class="location-desc">${weatherData.description}</div>
        </div>
        <div class="weather-details">
          <div class="detail-item">
            <span class="detail-label">Feels like</span>
            <span class="detail-value">${Math.round(feelsLike)}${unitSymbol}</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Humidity</span>
            <span class="detail-value">${weatherData.humidity}%</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Wind Speed</span>
            <span class="detail-value">${weatherData.wind_speed} m/s</span>
          </div>
          <div class="detail-item">
            <span class="detail-label">Pressure</span>
            <span class="detail-value">${weatherData.pressure} hPa</span>
          </div>
        </div>
      `;
    } catch (error) {
      weatherContainer.innerHTML =
        '<div class="location-error">Unable to load weather data</div>';
    }
  };

  // Listen for My Locations panel opened event
  window.addEventListener("myLocationsOpened", () => {
    initMyLocationsPanel();
  });

  // Listen for bookmark changes to update My Locations
  window.addEventListener("bookmarkChanged", () => {
    initMyLocationsPanel();
  });

  // Add scroll detection for gradient fade
  const mapPage = document.querySelector(".map-page");
  const mapSection = document.querySelector(".map-section");

  if (mapPage && mapSection) {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            mapPage.classList.add("scrolled");
          } else {
            mapPage.classList.remove("scrolled");
          }
        });
      },
      {
        threshold: 0.1,
      }
    );

    observer.observe(mapSection);
  }

  // Store controller instances globally for future tasks
  window.webnorthMapController = mapController;
  window.webnorthStationManager = stationManager;
  window.webnorthWeatherService = weatherService;
  window.webnorthSidebarController = sidebarController;
  window.webnorthScrollAnimator = scrollAnimator;
  window.webnorthStorageManager = storageManager;
  window.webnorthAccessibilityManager = accessibilityManager;
});
