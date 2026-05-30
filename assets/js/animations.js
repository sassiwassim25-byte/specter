/**
 * Spectre — Global Visual & Scroll Animations
 */
(function () {
  'use strict';

  // Boot on DOMContentLoaded
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
  } else {
    initAll();
  }

  function initAll() {
    initScrollAnimations();
    initCountUps();
    initProgressBars();
    initParallax();
  }

  /**
   * Scroll animations using IntersectionObserver (.animate-on-scroll)
   */
  function initScrollAnimations() {
    const scrollElements = document.querySelectorAll('.animate-on-scroll');
    if (scrollElements.length === 0) return;

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      }, {
        threshold: 0.1,
        rootMargin: '0px 0px -40px 0px'
      });

      scrollElements.forEach((el) => observer.observe(el));
    } else {
      // Fallback
      scrollElements.forEach((el) => el.classList.add('is-visible'));
    }
  }

  /**
   * Count-up numbers on scroll/appear (.animate-count)
   */
  function initCountUps() {
    const countElements = document.querySelectorAll('.animate-count');
    if (countElements.length === 0) return;

    const runCountUp = (el) => {
      const rawText = el.textContent.trim();
      // Extract decimal numbers
      const numericMatches = rawText.match(/[\d.]+/);
      if (!numericMatches) return;

      const target = parseFloat(numericMatches[0]);
      if (isNaN(target)) return;

      // Retain surrounding symbols or strings
      const prefix = rawText.substring(0, rawText.indexOf(numericMatches[0])) || '';
      const suffix = rawText.substring(rawText.indexOf(numericMatches[0]) + numericMatches[0].length) || '';

      const duration = 1500; // 1.5 seconds
      const startTime = performance.now();

      const updateNumber = (currentTime) => {
        const elapsedTime = currentTime - startTime;
        const progress = Math.min(elapsedTime / duration, 1);
        
        // Easing: easeOutQuad
        const easeProgress = progress * (2 - progress);
        const currentValue = (easeProgress * target);

        // Keep float decimals if target has decimal places, otherwise integer
        const hasDecimals = target % 1 !== 0;
        const formattedValue = hasDecimals ? currentValue.toFixed(1) : Math.floor(currentValue);

        el.textContent = `${prefix}${formattedValue}${suffix}`;

        if (progress < 1) {
          requestAnimationFrame(updateNumber);
        } else {
          el.textContent = rawText; // set exact final target text
        }
      };

      requestAnimationFrame(updateNumber);
    };

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            runCountUp(entry.target);
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.1 });

      countElements.forEach((el) => observer.observe(el));
    } else {
      countElements.forEach((el) => runCountUp(el));
    }
  }

  /**
   * Progress bar trigger animations (.animate-progress)
   */
  function initProgressBars() {
    const progressBars = document.querySelectorAll('.animate-progress');
    if (progressBars.length === 0) return;

    const animateProgress = (el) => {
      const fill = el.querySelector('.progress-bar__fill');
      if (!fill) return;

      // Extract target width from inline style or attribute
      let targetWidth = fill.style.width || fill.dataset.width || '100%';
      if (!targetWidth.endsWith('%')) {
        targetWidth = targetWidth + '%';
      }

      fill.style.setProperty('--target-width', targetWidth);
      fill.style.width = '0%';

      requestAnimationFrame(() => {
        el.classList.add('is-visible');
        fill.style.width = targetWidth;
      });
    };

    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animateProgress(entry.target);
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.05 });

      progressBars.forEach((bar) => observer.observe(bar));
    } else {
      progressBars.forEach((bar) => animateProgress(bar));
    }
  }

  /**
   * Hero parallax helper (desktop only)
   */
  function initParallax() {
    const parallaxBg = document.querySelector('.hero__watermark');
    if (!parallaxBg || window.innerWidth < 768) return;

    window.addEventListener('scroll', () => {
      const scrolled = window.pageYOffset;
      // move watermarked bg at 0.3x speed
      parallaxBg.style.transform = `translateY(${scrolled * 0.3}px)`;
    }, { passive: true });
  }
})();
