/**
 * Spectre — High-Performance Vanilla JS Carousel
 */
'use strict';

class SpectreCarousel {
  constructor(selector, options = {}) {
    this.container = typeof selector === 'string' ? document.querySelector(selector) : selector;
    if (!this.container) return;

    this.options = Object.assign({
      autoplay: false,
      interval: 5000,
      loop: true,
      swipe: true,
      dots: true,
      arrows: true,
      visibleSlides: {
        0: 1,
        768: 2,
        1024: 3
      }
    }, options);

    // Look for track or fallback to grid or container
    this.track = this.container.querySelector('.carousel__track') || 
                 this.container.querySelector('.grid') || 
                 this.container;
    
    this.slides = Array.from(this.track.children).filter(child => {
      return !child.classList.contains('carousel__dots') && 
             !child.classList.contains('carousel__arrows') &&
             !child.classList.contains('carousel__arrow');
    });

    if (this.slides.length === 0) return;

    this.currentIndex = 0;
    this.autoplayTimer = null;
    this.isPaused = false;
    
    // Swipe tracking
    this.touchStartX = 0;
    this.touchEndX = 0;
    this.isSwiping = false;

    this.init();
  }

  init() {
    this.container.classList.add('spectre-carousel');
    this.track.classList.add('spectre-carousel__track');
    this.slides.forEach(slide => slide.classList.add('spectre-carousel__slide'));

    this.updateVisibleSlides();
    
    // Listen to resizes
    window.addEventListener('resize', () => {
      this.updateVisibleSlides();
      this.goTo(this.currentIndex);
    });

    // Create dots container
    if (this.options.dots) {
      this.createDots();
    }

    // Create/attach arrows
    if (this.options.arrows) {
      this.setupArrows();
    }

    // Swipe controls
    if (this.options.swipe) {
      this.setupSwipe();
    }

    // Autoplay routines
    if (this.options.autoplay) {
      this.startAutoplay();
      this.container.addEventListener('mouseenter', () => this.pause());
      this.container.addEventListener('mouseleave', () => this.resume());
    }

    this.goTo(0);
  }

  updateVisibleSlides() {
    const width = window.innerWidth;
    let visibleCount = 1;

    if (this.options.visibleSlides) {
      const keys = Object.keys(this.options.visibleSlides).map(Number).sort((a, b) => a - b);
      for (const breakpoint of keys) {
        if (width >= breakpoint) {
          visibleCount = this.options.visibleSlides[breakpoint];
        }
      }
    }

    this.visibleSlidesCount = visibleCount;
    this.maxIndex = Math.max(0, this.slides.length - this.visibleSlidesCount);

    // Set responsive slide sizing widths
    const slideWidth = 100 / this.visibleSlidesCount;
    this.slides.forEach(slide => {
      slide.style.flex = `0 0 ${slideWidth}%`;
      slide.style.maxWidth = `${slideWidth}%`;
    });
  }

  createDots() {
    let dotsContainer = this.container.querySelector('.carousel__dots');
    if (!dotsContainer) {
      dotsContainer = document.createElement('div');
      dotsContainer.className = 'carousel__dots';
      this.container.appendChild(dotsContainer);
    }
    this.dotsContainer = dotsContainer;
    this.renderDots();
  }

  renderDots() {
    if (!this.dotsContainer) return;
    this.dotsContainer.innerHTML = '';
    
    const dotsCount = this.maxIndex + 1;
    if (dotsCount <= 1) return;

    for (let i = 0; i < dotsCount; i++) {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'carousel__dot';
      dot.setAttribute('aria-label', `Go to slide ${i + 1}`);
      if (i === this.currentIndex) dot.classList.add('is-active');
      dot.addEventListener('click', () => {
        this.goTo(i);
        if (this.options.autoplay) this.startAutoplay();
      });
      this.dotsContainer.appendChild(dot);
    }
  }

  setupArrows() {
    let btnPrev = this.container.querySelector('.carousel__arrow--prev') || 
                  this.container.querySelector('.prev') ||
                  this.container.querySelector('[aria-label="Previous slide"]');
    let btnNext = this.container.querySelector('.carousel__arrow--next') || 
                  this.container.querySelector('.next') ||
                  this.container.querySelector('[aria-label="Next slide"]');

    if (!btnPrev && !btnNext && this.options.arrows === true) {
      const arrowsWrap = document.createElement('div');
      arrowsWrap.className = 'carousel__arrows';

      btnPrev = document.createElement('button');
      btnPrev.type = 'button';
      btnPrev.className = 'carousel__arrow carousel__arrow--prev';
      btnPrev.setAttribute('aria-label', 'Previous slide');
      btnPrev.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>`;
      
      btnNext = document.createElement('button');
      btnNext.type = 'button';
      btnNext.className = 'carousel__arrow carousel__arrow--next';
      btnNext.setAttribute('aria-label', 'Next slide');
      btnNext.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>`;

      arrowsWrap.appendChild(btnPrev);
      arrowsWrap.appendChild(btnNext);
      this.container.appendChild(arrowsWrap);
    }

    if (btnPrev) {
      this.btnPrev = btnPrev;
      btnPrev.addEventListener('click', () => {
        this.prev();
        if (this.options.autoplay) this.startAutoplay();
      });
    }

    if (btnNext) {
      this.btnNext = btnNext;
      btnNext.addEventListener('click', () => {
        this.next();
        if (this.options.autoplay) this.startAutoplay();
      });
    }

    this.updateArrowStates();
  }

  updateArrowStates() {
    if (!this.options.loop) {
      if (this.btnPrev) this.btnPrev.disabled = this.currentIndex === 0;
      if (this.btnNext) this.btnNext.disabled = this.currentIndex >= this.maxIndex;
    }
  }

  setupSwipe() {
    let startX = 0;
    
    this.track.addEventListener('touchstart', (e) => {
      startX = e.touches[0].clientX;
      this.isSwiping = true;
      this.pause();
    }, { passive: true });

    this.track.addEventListener('touchmove', (e) => {
      if (!this.isSwiping) return;
      this.touchEndX = e.touches[0].clientX;
    }, { passive: true });

    this.track.addEventListener('touchend', (e) => {
      if (!this.isSwiping) return;
      this.isSwiping = false;
      this.resume();

      const deltaX = startX - this.touchEndX;
      const threshold = 40; // Pixels delta limit

      if (Math.abs(deltaX) > threshold && this.touchEndX !== 0) {
        if (deltaX > 0) {
          this.next();
        } else {
          this.prev();
        }
        this.touchEndX = 0; // reset
        if (this.options.autoplay) this.startAutoplay();
      }
    }, { passive: true });
  }

  goTo(index) {
    if (index < 0) {
      this.currentIndex = this.options.loop ? this.maxIndex : 0;
    } else if (index > this.maxIndex) {
      this.currentIndex = this.options.loop ? 0 : this.maxIndex;
    } else {
      this.currentIndex = index;
    }

    const slideWidth = 100 / this.visibleSlidesCount;
    const translateX = -(this.currentIndex * slideWidth);
    this.track.style.transform = `translateX(${translateX}%)`;

    // Toggle active markers on slides
    this.slides.forEach((slide, idx) => {
      slide.classList.remove('is-active');
      if (idx >= this.currentIndex && idx < this.currentIndex + this.visibleSlidesCount) {
        slide.classList.add('is-active');
      }
    });

    this.updateArrowStates();
    this.updateDots();
  }

  updateDots() {
    if (!this.dotsContainer) return;
    const dots = Array.from(this.dotsContainer.children);
    dots.forEach((dot, idx) => {
      dot.classList.toggle('is-active', idx === this.currentIndex);
    });
  }

  next() {
    this.goTo(this.currentIndex + 1);
  }

  prev() {
    this.goTo(this.currentIndex - 1);
  }

  startAutoplay() {
    this.stopAutoplay();
    this.autoplayTimer = setInterval(() => {
      if (!this.isPaused) {
        this.next();
      }
    }, this.options.interval);
  }

  stopAutoplay() {
    if (this.autoplayTimer) {
      clearInterval(this.autoplayTimer);
      this.autoplayTimer = null;
    }
  }

  pause() {
    this.isPaused = true;
  }

  resume() {
    this.isPaused = false;
  }
}

// Bind to window for global access
window.SpectreCarousel = SpectreCarousel;
