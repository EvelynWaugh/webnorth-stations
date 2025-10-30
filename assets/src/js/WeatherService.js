/**
 * WeatherService - Client-side service for fetching weather data
 */

class WeatherService {
  /**
   * @param {string} apiUrl - Base REST API URL
   * @param {string} nonce - WordPress REST API nonce
   */
  constructor(apiUrl, nonce) {
    this.apiUrl = apiUrl;
    this.nonce = nonce;
  }

  /**
   * Fetch weather data for a specific station
   * @param {number} stationId - Station ID
   * @returns {Promise<Object>} Weather data object
   * @throws {Error} If the request fails
   */
  async fetchWeather(stationId) {
    try {
      const response = await fetch(`${this.apiUrl}/weather/${stationId}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': this.nonce,
        },
      });

      if (!response.ok) {
        const errorData = await response.json().catch(() => ({}));
        throw new Error(
          errorData.message || `Failed to fetch weather data (${response.status})`
        );
      }

      const data = await response.json();
      return data;
    } catch (error) {
      console.error('Weather fetch error:', error);
      throw error;
    }
  }

  /**
   * Fetch all weather stations
   * @returns {Promise<Array>} Array of station objects
   * @throws {Error} If the request fails
   */
  async fetchStations() {
    try {
      const response = await fetch(`${this.apiUrl}/stations`, {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
        },
      });

      if (!response.ok) {
        throw new Error(`Failed to fetch stations (${response.status})`);
      }

      const data = await response.json();
      return data;
    } catch (error) {
      console.error('Stations fetch error:', error);
      throw error;
    }
  }
}

export default WeatherService;
