/**
 * StorageManager - Manages localStorage for bookmarks and preferences
 */

class StorageManager {
  constructor() {
    this.BOOKMARKS_KEY = 'webnorth_bookmarks';
    this.TEMP_UNIT_KEY = 'webnorth_temp_unit';
  }

  /**
   * Save a bookmarked station
   * @param {number} stationId - Station ID to bookmark
   */
  saveBookmark(stationId) {
    const bookmarks = this.getBookmarks();
    if (!bookmarks.includes(stationId)) {
      bookmarks.push(stationId);
      localStorage.setItem(this.BOOKMARKS_KEY, JSON.stringify(bookmarks));
    }
  }

  /**
   * Remove a bookmarked station
   * @param {number} stationId - Station ID to remove
   */
  removeBookmark(stationId) {
    const bookmarks = this.getBookmarks();
    const filtered = bookmarks.filter(id => id !== stationId);
    localStorage.setItem(this.BOOKMARKS_KEY, JSON.stringify(filtered));
  }

  /**
   * Get all bookmarked stations
   * @returns {Array<number>} Array of station IDs
   */
  getBookmarks() {
    try {
      const bookmarks = localStorage.getItem(this.BOOKMARKS_KEY);
      return bookmarks ? JSON.parse(bookmarks) : [];
    } catch (error) {
      console.error('Error reading bookmarks:', error);
      return [];
    }
  }

  /**
   * Save temperature unit preference
   * @param {string} unit - 'celsius' or 'fahrenheit'
   */
  saveUnit(unit) {
    if (unit === 'celsius' || unit === 'fahrenheit') {
      localStorage.setItem(this.TEMP_UNIT_KEY, unit);
    }
  }

  /**
   * Get temperature unit preference
   * @returns {string} 'celsius' or 'fahrenheit' (defaults to 'celsius')
   */
  getUnit() {
    const unit = localStorage.getItem(this.TEMP_UNIT_KEY);
    return unit === 'fahrenheit' ? 'fahrenheit' : 'celsius';
  }
}

export default StorageManager;
