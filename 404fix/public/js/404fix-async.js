/**
 * 404Fix Async Content Loader
 * Loads AI-generated content asynchronously for instant page display
 */
(function() {
    'use strict';

    // Configuration from WordPress
    const config = window.fourohfourfix_async || {};

    // State
    let isLoading = false;
    let retryCount = 0;
    const maxRetries = 2;
    let typewriterInterval = null;

    // Check if stealth mode
    const isStealthMode = config.display_mode === 'stealth';

    /**
     * Typewriter effect for loading text
     */
    function startTypewriter() {
        const element = document.getElementById('fourohfourfix-typewriter-text');
        if (!element || !config.loading_text) return;

        const text = config.loading_text;
        let index = 0;
        element.innerHTML = '<span class="fourohfourfix-typewriter-cursor"></span>';

        typewriterInterval = setInterval(() => {
            if (index < text.length) {
                element.innerHTML = text.substring(0, index + 1) + '<span class="fourohfourfix-typewriter-cursor"></span>';
                index++;
            } else {
                // Keep cursor blinking at the end
                clearInterval(typewriterInterval);
                typewriterInterval = null;
            }
        }, 50); // 50ms per character
    }

    /**
     * Stop typewriter effect
     */
    function stopTypewriter() {
        if (typewriterInterval) {
            clearInterval(typewriterInterval);
            typewriterInterval = null;
        }
    }

    /**
     * Initialize async loader
     */
    function init() {
        if (!config.ajax_url || !config.url) {
            console.error('404Fix: Missing configuration');
            return;
        }

        // Start loading content immediately
        loadContent();
    }

    /**
     * Load content via AJAX
     */
    function loadContent() {
        if (isLoading) return;
        isLoading = true;

        showLoadingState();

        // Check if there's a pending request from inline script (started before footer)
        let requestPromise = window.fourohfourfix_pending_request;

        if (!requestPromise) {
            // Fallback: make new request if no pending one
            const formData = new FormData();
            formData.append('action', '404fix_generate_content');
            formData.append('nonce', config.nonce);
            formData.append('url', config.url);
            formData.append('referrer', config.referrer || '');

            if (config.fuzzy_match) {
                formData.append('fuzzy_match', JSON.stringify(config.fuzzy_match));
            }

            requestPromise = fetch(config.ajax_url, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            }).then(response => response.json());
        }

        // Clear the pending request
        window.fourohfourfix_pending_request = null;

        requestPromise
        .then(data => {
            isLoading = false;

            if (data.success) {
                renderContent(data.data);
            } else {
                handleError(data.data?.message || config.strings?.error || 'Failed to load content', data.data);
            }
        })
        .catch(error => {
            isLoading = false;
            console.error('404Fix: Network error', error);
            handleError(config.strings?.error || 'Network error occurred');
        });
    }

    /**
     * Show loading state
     */
    function showLoadingState() {
        const indicator = document.getElementById('fourohfourfix-loading-indicator');
        if (indicator) {
            indicator.classList.add('visible');
            const text = indicator.querySelector('.loading-text');
            if (text) {
                text.textContent = config.strings?.loading || 'Creating personalized content...';
            }
        }

        // Start typewriter effect in stealth mode
        if (isStealthMode) {
            startTypewriter();
        }
    }

    /**
     * Hide loading state
     */
    function hideLoadingState() {
        const indicator = document.getElementById('fourohfourfix-loading-indicator');
        if (indicator) {
            indicator.classList.remove('visible');
        }

        // Stop typewriter effect
        stopTypewriter();
    }

    /**
     * Render loaded content with smooth transitions
     */
    function renderContent(data) {
        hideLoadingState();

        // Remove skeleton page class
        const mainContent = document.getElementById('fourohfourfix-content');
        if (mainContent) {
            mainContent.classList.remove('fourohfourfix-skeleton-page');
        }

        // Handle stealth mode hero section
        if (isStealthMode) {
            renderHeroSection(data);
        } else {
            // Update title with fade animation (error page mode)
            const titleElement = document.querySelector('.fourohfourfix-header');
            if (titleElement && data.title) {
                titleElement.innerHTML = `<h1 class="fourohfourfix-title fade-in">${escapeHtml(data.title)}</h1>`;
            }
        }

        // Update page title (site name from config; fall back to the theme's title tail)
        if (data.title) {
            const siteName = config.site_name || document.title.split(/ [–—-] /).pop() || '';
            document.title = siteName ? data.title + ' – ' + siteName : data.title;
        }

        // Replace the disclaimer skeleton with the same footer line the
        // server-rendered pages show ("Powered by 404Fix"); server-provided HTML.
        const disclaimer = document.querySelector('.fourohfourfix-disclaimer');
        if (disclaimer) {
            if (config.disclaimer_html) {
                disclaimer.innerHTML = '<p class="fade-in">' + config.disclaimer_html + '</p>';
            } else if (config.ai_disclaimer) {
                const disclaimerText = document.createElement('p');
                disclaimerText.className = 'fade-in';
                disclaimerText.textContent = config.ai_disclaimer;
                disclaimer.innerHTML = '';
                disclaimer.appendChild(disclaimerText);
            } else {
                disclaimer.remove();
            }
        }

        // Update content with fade animation
        const contentElement = document.querySelector('.fourohfourfix-content');
        if (contentElement && data.content) {
            contentElement.classList.remove('fourohfourfix-skeleton-content');
            let contentHtml = `<div class="fade-in">${data.content}</div>`;

            // Add CTA button if enabled
            if (config.cta && config.cta.enabled && config.cta.text && config.cta.url) {
                contentHtml += `
                    <div class="fourohfourfix-cta fade-in">
                        <a href="${escapeHtml(config.cta.url)}" class="fourohfourfix-cta-button">
                            ${escapeHtml(config.cta.text)}
                        </a>
                    </div>`;
            }

            contentElement.innerHTML = contentHtml;
        }

        // Update products section
        const productsSection = document.querySelector('.fourohfourfix-skeleton-products');
        if (productsSection) {
            if (data.products) {
                productsSection.outerHTML = `<div class="fade-in">${data.products}</div>`;
            } else {
                productsSection.remove();
            }
        }

        // Update posts section
        const postsSection = document.querySelector('.fourohfourfix-skeleton-posts');
        if (postsSection) {
            if (data.posts) {
                postsSection.outerHTML = `<div class="fade-in">${data.posts}</div>`;
            } else {
                postsSection.remove();
            }
        }

        // Add AI disclaimer
        if (config.ai_disclaimer) {
            const mainContent = document.getElementById('fourohfourfix-content');
            const existingDisclaimer = mainContent?.querySelector('.fourohfourfix-ai-disclaimer');
            if (mainContent && !existingDisclaimer) {
                const disclaimerHtml = `
                    <div class="fourohfourfix-ai-disclaimer fade-in">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2z"/>
                            <path d="M12 16v-4"/>
                            <path d="M12 8h.01"/>
                        </svg>
                        ${escapeHtml(config.ai_disclaimer)}
                    </div>`;
                const layout = mainContent.querySelector('.fourohfourfix-layout');
                if (layout) {
                    layout.insertAdjacentHTML('afterend', disclaimerHtml);
                }
            }
        }

        // Trigger fade-in animations
        requestAnimationFrame(() => {
            document.querySelectorAll('.fade-in').forEach(el => {
                el.classList.add('visible');
            });
        });
    }

    /**
     * Render hero section for stealth mode
     */
    function renderHeroSection(data) {
        const heroSection = document.querySelector('.fourohfourfix-hero');
        if (!heroSection) return;

        // Remove skeleton class
        heroSection.classList.remove('fourohfourfix-hero-skeleton');

        // Set background image
        if (data.cover_image_url) {
            heroSection.style.backgroundImage = `url('${data.cover_image_url}')`;
        }

        // Update hero content
        const heroContent = heroSection.querySelector('.fourohfourfix-hero-content');
        if (heroContent) {
            let heroHtml = '';

            if (data.title) {
                heroHtml += `<h1 class="fourohfourfix-hero-title fade-in">${escapeHtml(data.title)}</h1>`;
            }

            if (data.subtitle) {
                heroHtml += `<p class="fourohfourfix-hero-subtitle fade-in">${escapeHtml(data.subtitle)}</p>`;
            }

            heroContent.innerHTML = heroHtml;
        }

        // Preload the background image for smooth transition
        if (data.cover_image_url) {
            const img = new Image();
            img.onload = function() {
                heroSection.style.opacity = '1';
            };
            img.src = data.cover_image_url;
        }
    }

    /**
     * Handle errors
     *
     * @param {string} message Error message to display.
     * @param {object} errData Optional structured error data from the server
     *                         (fallback/no_retry/redirect_url for guard-rejected
     *                         URLs and rate limits).
     */
    function handleError(message, errData) {
        hideLoadingState();

        // Server said this request will never succeed (guard-rejected URL or
        // rate limit) — don't retry; honor the configured fallback action.
        if (errData && (errData.fallback || errData.no_retry)) {
            if (errData.redirect_url) {
                window.location.replace(errData.redirect_url);
                return;
            }
            // Fall through to the error UI without retrying
        } else if (retryCount < maxRetries) {
            // Retry logic (transient errors only)
            retryCount++;
            setTimeout(loadContent, 1000 * retryCount);
            return;
        }

        // Hide hero skeleton on error in stealth mode
        if (isStealthMode) {
            const heroSection = document.querySelector('.fourohfourfix-hero-skeleton');
            if (heroSection) {
                heroSection.remove();
            }
        }

        // Show error message
        const contentElement = document.querySelector('.fourohfourfix-content');
        if (contentElement) {
            contentElement.classList.remove('fourohfourfix-skeleton-content');
            contentElement.innerHTML = `
                <div class="fourohfourfix-error fade-in visible">
                    <div class="error-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <p class="error-message">${escapeHtml(message)}</p>
                    <button type="button" class="fourohfourfix-retry-btn" onclick="window.fourohfourfix_retry && window.fourohfourfix_retry()">
                        ${escapeHtml(config.strings?.retry || 'Try Again')}
                    </button>
                </div>
            `;
        }

        // Remove skeleton sections
        document.querySelectorAll('.fourohfourfix-skeleton-products, .fourohfourfix-skeleton-posts').forEach(el => {
            el.remove();
        });
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Retry function (exposed globally)
     */
    window.fourohfourfix_retry = function() {
        retryCount = 0;

        // Re-add skeleton for hero in stealth mode
        if (isStealthMode) {
            const mainContent = document.getElementById('fourohfourfix-content');
            const existingHero = document.querySelector('.fourohfourfix-hero');
            if (!existingHero && mainContent) {
                const heroHtml = `
                    <section class="fourohfourfix-hero fourohfourfix-hero-skeleton">
                        <div class="fourohfourfix-hero-overlay"></div>
                        <div class="fourohfourfix-hero-content">
                            <div class="fourohfourfix-typewriter">
                                <p class="fourohfourfix-typewriter-text" id="fourohfourfix-typewriter-text"></p>
                            </div>
                        </div>
                    </section>
                `;
                mainContent.insertAdjacentHTML('afterbegin', heroHtml);
            }

            // Remove existing disclaimer for retry
            const existingDisclaimer = mainContent?.querySelector('.fourohfourfix-ai-disclaimer');
            if (existingDisclaimer) {
                existingDisclaimer.remove();
            }
        }

        // Re-add skeleton for content
        const contentElement = document.querySelector('.fourohfourfix-content');
        if (contentElement) {
            contentElement.classList.add('fourohfourfix-skeleton-content');
            let skeletonHtml = `
                <div class="skeleton-text skeleton-animate"></div>
                <div class="skeleton-text skeleton-animate" style="width: 85%;"></div>
                <div class="skeleton-text skeleton-animate" style="width: 90%;"></div>
                <div class="skeleton-text skeleton-animate" style="width: 75%;"></div>
            `;

            if (isStealthMode) {
                skeletonHtml += `
                    <div class="skeleton-heading skeleton-animate" style="width: 40%; margin-top: 30px;"></div>
                    <div class="skeleton-text skeleton-animate"></div>
                    <div class="skeleton-text skeleton-animate" style="width: 92%;"></div>
                `;
            }

            contentElement.innerHTML = skeletonHtml;
        }

        loadContent();
    };

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
