/**
 * 404Fix Public JavaScript
 */

(function($) {
    'use strict';

    /**
     * Smooth scroll for anchor links
     */
    function initSmoothScroll() {
        $('a[href^="#"]').on('click', function(e) {
            var target = $(this.hash);

            if (target.length) {
                e.preventDefault();
                $('html, body').animate({
                    scrollTop: target.offset().top - 100
                }, 500);
            }
        });
    }

    /**
     * Lazy load images
     */
    function initLazyLoad() {
        if ('IntersectionObserver' in window) {
            var imageObserver = new IntersectionObserver(function(entries, observer) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        var img = entry.target;
                        img.src = img.dataset.src;
                        img.classList.remove('lazy');
                        imageObserver.unobserve(img);
                    }
                });
            });

            document.querySelectorAll('img.lazy').forEach(function(img) {
                imageObserver.observe(img);
            });
        } else {
            // Fallback for older browsers
            $('img.lazy').each(function() {
                $(this).attr('src', $(this).data('src')).removeClass('lazy');
            });
        }
    }

    /**
     * Initialize search functionality
     */
    function initSearch() {
        var $searchForm = $('.fourohfourfix-search form');
        var $searchInput = $searchForm.find('input[type="text"]');

        // Auto-focus search input on page load
        if ($searchInput.length && !$('input:focus').length) {
            // Only auto-focus on desktop
            if (window.innerWidth > 768) {
                setTimeout(function() {
                    $searchInput.focus();
                }, 500);
            }
        }
    }

    /**
     * Animate elements on scroll
     */
    function initScrollAnimations() {
        if ('IntersectionObserver' in window) {
            var animateObserver = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animated');
                    }
                });
            }, {
                threshold: 0.1
            });

            document.querySelectorAll('.fourohfourfix-product-card, .fourohfourfix-post-card').forEach(function(el) {
                animateObserver.observe(el);
            });
        }
    }

    /**
     * Handle fuzzy bar dismiss
     */
    function initFuzzyBar() {
        var $fuzzyBar = $('.fourohfourfix-fuzzy-bar');

        if (!$fuzzyBar.length) {
            return;
        }

        // Add close button if not exists
        if (!$fuzzyBar.find('.close-btn').length) {
            $fuzzyBar.append('<button class="close-btn" aria-label="Close">&times;</button>');
        }

        $fuzzyBar.on('click', '.close-btn', function(e) {
            e.preventDefault();
            $fuzzyBar.slideUp(300);

            // Store dismissal in session
            if (typeof sessionStorage !== 'undefined') {
                sessionStorage.setItem('fourohfourfix_fuzzy_dismissed', '1');
            }
        });

        // Check if was dismissed in this session
        if (typeof sessionStorage !== 'undefined' && sessionStorage.getItem('fourohfourfix_fuzzy_dismissed')) {
            $fuzzyBar.hide();
        }
    }

    /**
     * Product card hover effects
     */
    function initProductCards() {
        var $cards = $('.fourohfourfix-product-card');

        $cards.on('mouseenter', function() {
            $(this).addClass('hover');
        }).on('mouseleave', function() {
            $(this).removeClass('hover');
        });
    }

    /**
     * Prevent WooCommerce AJAX on our add-to-cart buttons
     * This fixes issues where the mini cart opens unexpectedly
     */
    function initAddToCart() {
        // Remove WooCommerce AJAX classes from our buttons if they were auto-added
        $('.fourohfourfix-add-to-cart').removeClass('ajax_add_to_cart add_to_cart_button');
        
        // Prevent WooCommerce from intercepting our buttons
        $(document).on('click', '.fourohfourfix-add-to-cart', function(e) {
            // Let it navigate normally to the product page with add-to-cart param
            // Don't let WooCommerce AJAX intercept this
            e.stopImmediatePropagation();
        });
    }

    /**
     * Initialize everything when DOM is ready
     */
    $(document).ready(function() {
        initSmoothScroll();
        initLazyLoad();
        initSearch();
        initScrollAnimations();
        initFuzzyBar();
        initProductCards();
        initAddToCart();
    });

    // Expose functions for external use if needed
    window.FourOhFourFix = {
        initLazyLoad: initLazyLoad
    };

})(jQuery);
