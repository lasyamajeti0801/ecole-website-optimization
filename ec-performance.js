/**
 * ECOLE GLOBALE — Performance JS Fixes
 * File: wp-content/themes/oceanwp-child/assets/js/ec-performance.js
 * Enqueue this in functions.php after removing old tawk / owl scripts.
 *
 * Fixes:
 *  - Tawk.to deferred until user interaction
 *  - OWL Carousel loaded only on mobile via matchMedia
 *  - EZ-TOC simplified scroll (replaces 4 separate EZ-TOC scripts)
 */

(function () {
  'use strict';

  /* ============================================================
     1. TAWK.TO — Defer until first user interaction
     Replaces the inline base64 script that loads on page load.
     Saves ~120 KB of JS + 1 extra TCP connection on cold loads.
     ============================================================ */
  var tawkLoaded = false;

  function loadTawk() {
    if (tawkLoaded) return;
    tawkLoaded = true;

    var Tawk_API = window.Tawk_API || {};
    var Tawk_LoadStart = new Date();

    (function () {
      var s1 = document.createElement('script');
      var s0 = document.getElementsByTagName('script')[0];
      s1.async = true;
      // Replace the widget ID below with your actual Tawk.to widget ID
      s1.src = 'https://embed.tawk.to/692969ae0d028919595450a1/1jb4s9l3s';
      s1.charset = 'UTF-8';
      s1.setAttribute('crossorigin', '*');
      s0.parentNode.insertBefore(s1, s0);
    })();
  }

  // Trigger on first interaction: scroll, mouse move, or touch
  var interactionEvents = ['scroll', 'mousemove', 'touchstart', 'keydown'];

  function onFirstInteraction() {
    loadTawk();
    // Remove listeners after first trigger
    interactionEvents.forEach(function (evt) {
      window.removeEventListener(evt, onFirstInteraction, { passive: true });
    });
  }

  // Also load after 5 seconds even without interaction (mobile users who don't scroll)
  var tawkTimer = setTimeout(loadTawk, 5000);

  interactionEvents.forEach(function (evt) {
    window.addEventListener(evt, onFirstInteraction, { passive: true });
  });


  /* ============================================================
     2. OWL CAROUSEL — Load only on mobile
     The slider (.wg-mob-hero-slide) is hidden on desktop via CSS.
     We avoid loading Owl's ~32 KB JS on desktop entirely.
     ============================================================ */
  var mobileQuery = window.matchMedia('(max-width: 599px)');

  function initMobileSlider() {
    if (!mobileQuery.matches) return; // Desktop: skip entirely

    var sliderEl = document.querySelector('.wg-mob-hero-slide');
    if (!sliderEl) return;

    // Dynamically load OWL Carousel only when on mobile and slider exists
    var owlCSS = document.createElement('link');
    owlCSS.rel = 'stylesheet';
    owlCSS.href = 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css';
    document.head.appendChild(owlCSS);

    var owlJS = document.createElement('script');
    owlJS.src = 'https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js';
    owlJS.onload = function () {
      if (typeof jQuery !== 'undefined') {
        jQuery('.wg-mob-hero-slide').owlCarousel({
          loop: true,
          margin: 10,
          dots: true,
          nav: false,
          autoplay: true,
          autoplayTimeout: 3000,
          responsive: { 0: { items: 1 } }
        });
      }
    };
    document.body.appendChild(owlJS);
  }

  // Run after DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMobileSlider);
  } else {
    initMobileSlider();
  }


  /* ============================================================
     3. LIGHTWEIGHT TOC SCROLL (replaces 4 EZ-TOC scripts)
     Adds active-state highlighting to the Table of Contents
     as the user scrolls. No jQuery dependency.
     ============================================================ */
  var tocLinks = [];
  var headings = [];
  var tocScrollOffset = 80; // px offset for sticky header

  function initTOC() {
    var tocNav = document.querySelector('#ez-toc-container nav');
    if (!tocNav) return;

    tocLinks = Array.from(tocNav.querySelectorAll('a'));
    headings = tocLinks.map(function (link) {
      var id = decodeURIComponent(link.getAttribute('href').replace('#', ''));
      return document.getElementById(id);
    }).filter(Boolean);

    // Smooth scroll on TOC link click
    tocLinks.forEach(function (link) {
      link.addEventListener('click', function (e) {
        e.preventDefault();
        var id = decodeURIComponent(this.getAttribute('href').replace('#', ''));
        var target = document.getElementById(id);
        if (!target) return;
        var top = target.getBoundingClientRect().top + window.pageYOffset - tocScrollOffset;
        window.scrollTo({ top: top, behavior: 'smooth' });
        // Update URL hash without scroll jump
        history.pushState(null, '', '#' + id);
      });
    });

    // Active link on scroll
    window.addEventListener('scroll', onTOCScroll, { passive: true });
  }

  function onTOCScroll() {
    var scrollTop = window.pageYOffset + tocScrollOffset + 10;
    var active = null;

    headings.forEach(function (heading) {
      if (heading && heading.offsetTop <= scrollTop) {
        active = heading;
      }
    });

    tocLinks.forEach(function (link) {
      link.style.fontWeight = '';
      link.style.color = '';
    });

    if (active) {
      var id = active.id;
      var activeLink = tocLinks.find(function (l) {
        return decodeURIComponent(l.getAttribute('href').replace('#', '')) === id;
      });
      if (activeLink) {
        activeLink.style.fontWeight = '500';
        activeLink.style.color = '#ec3237';
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initTOC);
  } else {
    initTOC();
  }


  /* ============================================================
     4. LAZY-LOAD IFRAME (Tawk widget iframe) — prevent layout shift
     ============================================================ */
  // Ensure no layout shift when Tawk widget loads
  window.addEventListener('load', function () {
    var tawkFrame = document.getElementById('tawkchat-container');
    if (tawkFrame) {
      tawkFrame.style.contain = 'layout';
    }
  });

})();
