/**
 * ScrollAnimator Class
 * Handles scroll-driven animations for gradient opacity and sidebar transitions
 */

class ScrollAnimator {
  constructor() {
    this.headerSection = null;
    this.gradientOverlay = null;
    this.sidebar = null;
    this.mapPage = null;
    this.mapSection = null;
    this.viewportHeight = window.innerHeight;
    this.isInitialized = false;
  }

  /**
   * Initialize the scroll animator
   */
  init() {
    // Get DOM elements
    this.headerSection = document.querySelector('.header-section');
    this.gradientOverlay = document.querySelector('.gradient-overlay');
    this.sidebar = document.querySelector('.weather-sidebar');
    this.mapPage = document.querySelector('.map-page');
    this.mapSection = document.querySelector('.map-section');

    if (!this.headerSection) {
      console.warn('ScrollAnimator: Header section not found');
      return;
    }

    // Create gradient overlay if it doesn't exist
    if (!this.gradientOverlay) {
      this.gradientOverlay = document.createElement('div');
      this.gradientOverlay.className = 'gradient-overlay';
      this.headerSection.appendChild(this.gradientOverlay);
    }

    // Update viewport height on resize
    window.addEventListener('resize', () => {
      this.viewportHeight = window.innerHeight;
    });

    // Set up scroll event listener
    this.handleScroll();
    window.addEventListener('scroll', () => this.handleScroll(), { passive: true });

    this.isInitialized = true;
    console.log('ScrollAnimator initialized');
  }

  /**
   * Handle scroll events and update animations
   */
  handleScroll() {
    const progress = this.calculateProgress();
    this.applyGradientOpacity(progress);
    this.applySidebarTransform(progress);
    this.applyMapGradientOpacity();
  }

  /**
   * Calculate scroll progress (0 to 1)
   * 0 = at header top
   * 1 = scrolled one viewport height
   */
  calculateProgress() {
    const scrollY = window.scrollY || window.pageYOffset;
    const progress = Math.min(Math.max(scrollY / this.viewportHeight, 0), 1);
    return progress;
  }

  /**
   * Apply gradient opacity transition
   * Opacity goes from 1 (visible) to 0 (invisible) as user scrolls down
   * Gradient fades over 2 viewport heights for a more gradual transition
   */
  applyGradientOpacity(progress) {
    if (!this.gradientOverlay) return;

    // Extend the fade duration to 2x viewport height
    const gradientProgress = Math.min(progress * 2, 1);
    const opacity = 1 - gradientProgress;
    this.gradientOverlay.style.opacity = opacity.toString();
  }

  /**
   * Apply sidebar translateX transition
   * Sidebar slides in from left (-100%) to visible (0%) as user scrolls down
   */
  applySidebarTransform(progress) {
    if (!this.sidebar) return;

    const translateX = -100 + (progress * 100);
    this.sidebar.style.transform = `translateX(${translateX}%)`;
  }

  /**
   * Apply map gradient opacity transition
   * Fades the .map-page gradient overlay based on scroll progress into .map-section
   * Gradient completely disappears when scrolled 50% into .map-section
   */
  applyMapGradientOpacity() {
    if (!this.mapPage || !this.mapSection) return;

    const scrollY = window.scrollY || window.pageYOffset;
    const mapSectionTop = this.mapSection.offsetTop;
    const mapSectionHeight = this.mapSection.offsetHeight;
    
    // Calculate how far we've scrolled past the start of .map-section
    const scrollPastMapStart = scrollY - mapSectionTop;
    
    // Calculate the scroll distance needed to reach 50% into the map section
    const halfMapHeight = mapSectionHeight * 0.5;
    
    // Calculate progress from 0 (map section just starting to enter) to 1 (scrolled 50% into map)
    const scrollProgress = Math.max(0, Math.min(scrollPastMapStart / halfMapHeight, 1));
    
    // Opacity goes from 1 to 0 as we scroll into the map section
    const opacity = 1 - scrollProgress;
    
    // Apply opacity to the ::before pseudo-element via CSS custom property
    this.mapPage.style.setProperty('--map-gradient-opacity', opacity.toString());
  }
}

export default ScrollAnimator;
