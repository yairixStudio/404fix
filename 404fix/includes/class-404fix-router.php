<?php
/**
 * 404 Router
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Router
 */
class FourOhFourFix_Router {

    /**
     * Handle 404 requests
     */
    public static function handle_404() {
        // Only handle 404 pages
        if ( ! is_404() ) {
            return;
        }

        // Don't handle admin pages
        if ( is_admin() ) {
            return;
        }

        // Never intercept 404s for the plugin's own CPT (e.g. a direct
        // ?post_type=404fix_page&p=123 request for a draft page). Generating
        // a new page for those would create a self-referential loop.
        $queried_post_type = get_query_var( 'post_type' );
        if ( FourOhFourFix_CPT_Manager::POST_TYPE === $queried_post_type
            || ( is_array( $queried_post_type ) && in_array( FourOhFourFix_CPT_Manager::POST_TYPE, $queried_post_type, true ) ) ) {
            return;
        }

        // Get the requested URL
        $requested_url = self::get_requested_url();

        // Log 404 detection
        if ( class_exists( 'FourOhFourFix_Support_Page' ) ) {
            FourOhFourFix_Support_Page::log( "404 Detected: {$requested_url}", 'info' );
        }

        // Skip certain paths
        if ( self::should_skip( $requested_url ) ) {
            if ( class_exists( 'FourOhFourFix_Support_Page' ) ) {
                FourOhFourFix_Support_Page::log( "404 Skipped (excluded path): {$requested_url}", 'info' );
            }
            return;
        }

        // Determine action
        $action = self::determine_action( $requested_url );

        // Log determined action
        if ( class_exists( 'FourOhFourFix_Support_Page' ) ) {
            FourOhFourFix_Support_Page::log( "404 Action: {$action->type} for {$requested_url}", 'info' );
        }

        // Execute action
        switch ( $action->type ) {
            case 'redirect':
                // Log the redirect
                if ( class_exists( 'FourOhFourFix_Logger' ) ) {
                    FourOhFourFix_Logger::log( $requested_url, 'redirect', array(
                        'redirect_to' => $action->target,
                        'detail'      => 'Fuzzy match redirect',
                    ) );
                }
                wp_redirect( $action->target, 301 );
                exit;

            case 'serve_cached':
                // Log serving cached page
                if ( class_exists( 'FourOhFourFix_Logger' ) ) {
                    FourOhFourFix_Logger::log( $requested_url, 'ai_page', array(
                        'page_id' => $action->page_id,
                        'detail'  => 'Served cached AI page',
                    ) );
                }

                // Always return 200 OK when serving 404fix content
                status_header( 200 );
                nocache_headers();

                // NEW APPROACH: Setup query state and use template_include
                if ( self::setup_query_for_404fix_page( $action->page_id ) ) {
                    // Store fuzzy match globally for template access
                    global $fourohfourfix_fuzzy_match;
                    $fourohfourfix_fuzzy_match = isset( $action->fuzzy_match ) ? $action->fuzzy_match : null;

                    // Use template_include filter to load our template
                    add_filter( 'template_include', function( $template ) {
                        return FOUROHFOURFIX_PLUGIN_DIR . 'templates/404fix-page.php';
                    }, 999 );

                    // Let WordPress continue with proper lifecycle
                    return;
                } else {
                    // Fallback to old method if query setup fails
                    $fuzzy_match = isset( $action->fuzzy_match ) ? $action->fuzzy_match : null;
                    FourOhFourFix_Page_Renderer::render( $action->page_id, $fuzzy_match );
                }
                break;

            case 'generate':
                // Log will happen after generation completes
                define( 'FOUROHFOURFIX_GENERATING', true );

                // Always return 200 OK when generating 404fix content
                status_header( 200 );
                nocache_headers();

                // Check if async loading is enabled
                $async_enabled = get_option( '404fix_async_loading', 1 );
                if ( $async_enabled ) {
                    // Show skeleton page immediately, load content via AJAX
                    // (the AJAX handler runs the rate limiter before generating)
                    FourOhFourFix_Page_Renderer::render_skeleton( $requested_url, $action->fuzzy_match );
                } else {
                    // Rate limit BEFORE any AI call on this public, unauthenticated
                    // path (CONTRACT.md: rate limiter before ANY AI call on the
                    // public generation path).
                    $ip         = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
                    $rate_check = FourOhFourFix_Rate_Limiter::check( $ip );

                    if ( is_wp_error( $rate_check ) ) {
                        if ( class_exists( 'FourOhFourFix_Support_Page' ) ) {
                            FourOhFourFix_Support_Page::log( "404 Generation rate limited: {$requested_url}", 'warning' );
                        }

                        // Fall through to the suggestions page (no AI call), or
                        // to the standard WordPress 404 when disabled.
                        status_header( 404 );

                        if ( get_option( '404fix_suggestions_enabled', 1 ) ) {
                            FourOhFourFix_Suggestions_Page::render( $requested_url );
                            break;
                        }

                        return;
                    }

                    // Synchronous generation
                    $page_id = self::generate_and_get_page_id( $requested_url, $action->fuzzy_match );
                    
                    if ( $page_id && ! is_wp_error( $page_id ) ) {
                        // Use new approach with query setup
                        if ( self::setup_query_for_404fix_page( $page_id ) ) {
                            // Store fuzzy match globally for template access
                            global $fourohfourfix_fuzzy_match;
                            $fourohfourfix_fuzzy_match = $action->fuzzy_match;

                            // Use template_include filter
                            add_filter( 'template_include', function( $template ) {
                                return FOUROHFOURFIX_PLUGIN_DIR . 'templates/404fix-page.php';
                            }, 999 );

                            // Let WordPress continue
                            return;
                        }
                    }
                    
                    // Fallback to old method
                    self::generate_and_render( $requested_url, $action->fuzzy_match );
                }
                break;

            case 'suggestions':
                // Log suggestions shown
                if ( class_exists( 'FourOhFourFix_Logger' ) ) {
                    FourOhFourFix_Logger::log( $requested_url, 'suggestions', array(
                        'detail' => 'Suggestions page shown',
                    ) );
                }

                // Render suggestions page with fuzzy matches, popular pages, and categories
                status_header( 404 );
                nocache_headers();
                FourOhFourFix_Suggestions_Page::render( $action->url );
                break;

            case 'fallback':
            default:
                // Log fallback
                if ( class_exists( 'FourOhFourFix_Logger' ) ) {
                    FourOhFourFix_Logger::log( $requested_url, 'fallback', array(
                        'detail' => 'WordPress 404 page',
                    ) );
                }
                // Let WordPress handle it normally
                return;
        }
    }

    /**
     * Set up WordPress query state for 404Fix page
     *
     * This is critical for theme/plugin compatibility. It removes the is_404 flag
     * which prevents the 'error404' body class and allows scripts like Elementor
     * to initialize properly.
     *
     * @param int $page_id The 404Fix page ID.
     * @return bool True on success, false on failure.
     */
    private static function setup_query_for_404fix_page( $page_id ) {
        global $wp_query, $post;

        // Get the post object. $post is the GLOBAL here (declared above) so
        // wp_head-time functions like get_the_ID() see the 404fix page.
        $post = get_post( $page_id );
        if ( ! $post ) {
            return false;
        }

        // Reset query flags - CRITICAL: This removes 'error404' body class
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        $wp_query->is_single = false;
        $wp_query->is_home = false;
        $wp_query->is_archive = false;

        // Set up the post
        $wp_query->post = $post;
        $wp_query->posts = array( $post );
        $wp_query->found_posts = 1;
        $wp_query->post_count = 1;
        $wp_query->queried_object = $post;
        $wp_query->queried_object_id = $post->ID;
        $wp_query->max_num_pages = 1;

        // Set up post data for compatibility ($post is already the global).
        setup_postdata( $post );

        return true;
    }

    /**
     * Get the requested URL path
     *
     * @return string
     */
    private static function get_requested_url() {
        $url = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
        // Remove query string
        $url = strtok( $url, '?' );
        // Decode percent-encoded octets BEFORE sanitizing: sanitize_text_field()
        // strips raw %XX sequences, which would mangle non-ASCII permalinks
        // (e.g. Hebrew/Arabic paths) into an empty/short path. The URL guard
        // expects the urldecoded path.
        $url = rawurldecode( (string) $url );
        return sanitize_text_field( $url );
    }

    /**
     * Check if URL should be skipped
     *
     * @param string $url URL to check.
     * @return bool
     */
    private static function should_skip( $url ) {
        // Skip WordPress system paths
        $skip_patterns = array(
            '/wp-admin',
            '/wp-login',
            '/wp-includes',
            '/wp-content',
            '/xmlrpc.php',
            '/wp-cron.php',
            '/favicon.ico',
            '/robots.txt',
            '/sitemap',
            '/.well-known',
        );

        foreach ( $skip_patterns as $pattern ) {
            if ( strpos( $url, $pattern ) !== false ) {
                return true;
            }
        }

        // Skip static files
        $extension = pathinfo( $url, PATHINFO_EXTENSION );
        $skip_extensions = array( 'css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'map' );
        if ( in_array( strtolower( $extension ), $skip_extensions, true ) ) {
            return true;
        }

        return false;
    }

    /**
     * Determine what action to take
     *
     * @param string $url Requested URL.
     * @return object Action object with 'type' and optional additional data.
     */
    public static function determine_action( $url ) {
        // Step 1: Check for existing 301 redirect (always check first)
        if ( get_option( '404fix_301_enabled', true ) ) {
            $redirect = FourOhFourFix_Redirect_Manager::find( $url );
            if ( $redirect ) {
                FourOhFourFix_Redirect_Manager::record_hit( $redirect->id );
                return (object) array(
                    'type'   => 'redirect',
                    'target' => $redirect->to_url,
                );
            }
        }

        // Step 2: Check for existing generated page (serve from cache)
        $cached_page = FourOhFourFix_CPT_Manager::find_by_original_url( $url );
        if ( $cached_page ) {
            return (object) array(
                'type'    => 'serve_cached',
                'page_id' => $cached_page->ID,
            );
        }

        // Step 3: Process response types in order of priority
        return self::determine_action_by_response_types( $url );
    }

    /**
     * Determine action based on configured response types order
     *
     * @param string $url Requested URL.
     * @return object Action object.
     */
    private static function determine_action_by_response_types( $url ) {
        // Get response types configuration
        $response_types_order = get_option( '404fix_response_types_order', array( 'redirect', 'ai_content', 'suggestions' ) );
        $redirect_enabled     = get_option( '404fix_redirect_enabled', 1 );
        $redirect_threshold   = (int) get_option( '404fix_redirect_threshold', 90 );
        $ai_content_enabled   = get_option( '404fix_ai_content_enabled', 1 );
        $suggestions_enabled  = get_option( '404fix_suggestions_enabled', 1 );

        // Pre-calculate fuzzy match (needed for redirect and suggestions)
        $fuzzy_match = FourOhFourFix_Fuzzy_Matcher::find_best_match( $url, null, 50 );

        // Process each response type in order
        foreach ( $response_types_order as $type ) {
            $result = null;

            switch ( $type ) {
                case 'redirect':
                    if ( $redirect_enabled && $fuzzy_match && $fuzzy_match->score >= $redirect_threshold ) {
                        // High confidence match - redirect to existing page
                        return (object) array(
                            'type'   => 'redirect',
                            'target' => home_url( $fuzzy_match->url ),
                        );
                    }
                    break;

                case 'ai_content':
                    if ( $ai_content_enabled ) {
                        // Generation is possible only when the stored AI provider
                        // API key is non-empty AND still decryptable (a key that
                        // no longer decrypts, e.g. after a WP salt change, must
                        // fall through to the next response type).
                        $can_generate = FourOhFourFix_AI_Generator::is_configured();

                        if ( $can_generate ) {
                            // Pass fuzzy match for suggestion bar if above display threshold
                            $suggestions_threshold = (int) get_option( '404fix_suggestions_threshold', 70 );
                            $fuzzy_data = null;
                            if ( $fuzzy_match && $fuzzy_match->score >= $suggestions_threshold ) {
                                $fuzzy_data = array(
                                    'url'   => $fuzzy_match->url,
                                    'score' => $fuzzy_match->score,
                                );
                            }

                            return (object) array(
                                'type'        => 'generate',
                                'fuzzy_match' => $fuzzy_data,
                            );
                        }
                    }
                    break;

                case 'suggestions':
                    if ( $suggestions_enabled ) {
                        // Suggestions page is always available as a fallback
                        return (object) array(
                            'type' => 'suggestions',
                            'url'  => $url,
                        );
                    }
                    break;
            }
        }

        // No response type matched - fallback to WordPress 404
        return (object) array( 'type' => 'fallback' );
    }

    /**
     * Apply configured fallback action for uninterpretable/off-topic URLs
     *
     * @param string $url The requested URL.
     */
    private static function apply_fallback_action( $url ) {
        $action = get_option( '404fix_fallback_action', 'error_page' );

        if ( FOUROHFOURFIX_DEBUG ) {
            error_log( '404Fix applying fallback action: ' . $action . ' for URL: ' . $url );
        }

        switch ( $action ) {
            case 'error_page':
                // Show branded error page (let it fall through to the template)
                return;

            case 'redirect_home':
                wp_redirect( home_url(), 302 );
                exit;

            case 'redirect_custom':
                $custom_url = get_option( '404fix_fallback_redirect_url', '' );
                if ( ! empty( $custom_url ) ) {
                    wp_redirect( esc_url( $custom_url ), 302 );
                    exit;
                }
                // Fall through to standard_404 if no custom URL
                break;

            case 'standard_404':
            default:
                // Let WordPress handle it as normal 404
                return;
        }
    }

    /**
     * Generate content and return page ID (without rendering)
     *
     * @param string $url         Requested URL.
     * @param array  $fuzzy_match Optional fuzzy match data.
     * @return int|WP_Error Page ID on success, WP_Error on failure.
     */
    private static function generate_and_get_page_id( $url, $fuzzy_match = null ) {
        // Get referrer
        $referrer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';

        // Generate content
        $result = FourOhFourFix_AI_Generator::generate( $url, $referrer );

        if ( is_wp_error( $result ) ) {
            // Check if this is a fallback error (uninterpretable, off-topic, abusive URL)
            if ( FourOhFourFix_AI_Generator::is_fallback_error( $result ) ) {
                if ( FOUROHFOURFIX_DEBUG ) {
                    error_log( '404Fix fallback triggered: ' . $result->get_error_code() . ' - ' . $result->get_error_message() );
                }
                self::apply_fallback_action( $url );
                return $result; // Return error
            }

            // Log error and return
            if ( FOUROHFOURFIX_DEBUG ) {
                error_log( '404Fix generation error: ' . $result->get_error_message() );
            }
            return $result; // Return error
        }

        // Get selected content and priorities
        $selected_products   = get_option( '404fix_selected_products', array() );
        $selected_posts      = get_option( '404fix_selected_posts', array() );
        $selected_pages      = get_option( '404fix_selected_pages', array() );
        $product_priorities  = get_option( '404fix_product_priorities', array() );
        $post_priorities     = get_option( '404fix_post_priorities', array() );
        $page_priorities     = get_option( '404fix_page_priorities', array() );

        // Get must_show items (always include these)
        $must_show_products = array_filter( $selected_products, function( $id ) use ( $product_priorities ) {
            return isset( $product_priorities[ $id ] ) && $product_priorities[ $id ] === 'must_show';
        } );
        $must_show_posts = array_filter( $selected_posts, function( $id ) use ( $post_priorities ) {
            return isset( $post_priorities[ $id ] ) && $post_priorities[ $id ] === 'must_show';
        } );
        $must_show_pages = array_filter( $selected_pages, function( $id ) use ( $page_priorities ) {
            return isset( $page_priorities[ $id ] ) && $page_priorities[ $id ] === 'must_show';
        } );

        // Start with must_show items
        $final_products = array_values( $must_show_products );
        $final_posts    = array_values( $must_show_posts );
        $final_pages    = array_values( $must_show_pages );

        // Add AI-suggested items (if not already included)
        if ( ! empty( $result['products'] ) ) {
            foreach ( $result['products'] as $index ) {
                if ( isset( $selected_products[ $index ] ) ) {
                    $product_id = $selected_products[ $index ];
                    if ( ! in_array( $product_id, $final_products, true ) ) {
                        $final_products[] = $product_id;
                    }
                }
            }
        }

        if ( ! empty( $result['posts'] ) ) {
            foreach ( $result['posts'] as $index ) {
                if ( isset( $selected_posts[ $index ] ) ) {
                    $post_id = $selected_posts[ $index ];
                    if ( ! in_array( $post_id, $final_posts, true ) ) {
                        $final_posts[] = $post_id;
                    }
                }
            }
        }

        // Save the generated page
        $page_data = array(
            'title'            => $result['title'],
            'subtitle'         => $result['subtitle'] ?? '',
            'content'          => $result['content'],
            'meta_description' => $result['meta_description'],
            'image_keywords'   => $result['image_keywords'] ?? '',
            'original_url'     => $url,
            'fuzzy_score'      => $fuzzy_match ? $fuzzy_match['score'] : 0,
            'fuzzy_match_url'  => $fuzzy_match ? $fuzzy_match['url'] : '',
            'ai_model'         => $result['ai_model'],
            'generation_time'  => $result['generation_time'],
            'language'         => get_option( '404fix_site_language', 'en' ),
            'referrer'         => $referrer,
            'products'         => $final_products,
            'posts'            => $final_posts,
            'pages'            => $final_pages,
        );

        $page_id = FourOhFourFix_CPT_Manager::create_page( $page_data );

        if ( is_wp_error( $page_id ) ) {
            if ( FOUROHFOURFIX_DEBUG ) {
                error_log( '404Fix save error: ' . $page_id->get_error_message() );
            }
        }

        return $page_id;
    }

    /**
     * Generate content and render page
     *
     * @param string $url         Requested URL.
     * @param array  $fuzzy_match Optional fuzzy match data.
     */
    private static function generate_and_render( $url, $fuzzy_match = null ) {
        // Get referrer
        $referrer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';

        // Generate content
        $result = FourOhFourFix_AI_Generator::generate( $url, $referrer );

        if ( is_wp_error( $result ) ) {
            // Check if this is a fallback error (uninterpretable, off-topic, abusive URL)
            if ( FourOhFourFix_AI_Generator::is_fallback_error( $result ) ) {
                if ( FOUROHFOURFIX_DEBUG ) {
                    error_log( '404Fix fallback triggered: ' . $result->get_error_code() . ' - ' . $result->get_error_message() );
                }
                self::apply_fallback_action( $url );
                return; // If apply_fallback_action returns, let WordPress handle 404
            }

            // Log error and fallback
            if ( FOUROHFOURFIX_DEBUG ) {
                error_log( '404Fix generation error: ' . $result->get_error_message() );
            }
            return; // Let WordPress handle 404
        }

        // Save the generated page
        $page_data = array(
            'title'            => $result['title'],
            'subtitle'         => $result['subtitle'] ?? '',
            'content'          => $result['content'],
            'meta_description' => $result['meta_description'],
            'image_keywords'   => $result['image_keywords'] ?? '',
            'original_url'     => $url,
            'fuzzy_score'      => $fuzzy_match ? $fuzzy_match['score'] : 0,
            'fuzzy_match_url'  => $fuzzy_match ? $fuzzy_match['url'] : '',
            'ai_model'         => $result['ai_model'],
            'generation_time'  => $result['generation_time'],
            'language'         => get_option( '404fix_site_language', 'en' ),
            'referrer'         => $referrer,
        );

        // Get selected content and priorities
        $selected_products   = get_option( '404fix_selected_products', array() );
        $selected_posts      = get_option( '404fix_selected_posts', array() );
        $selected_pages      = get_option( '404fix_selected_pages', array() );
        $product_priorities  = get_option( '404fix_product_priorities', array() );
        $post_priorities     = get_option( '404fix_post_priorities', array() );
        $page_priorities     = get_option( '404fix_page_priorities', array() );

        // Get must_show items (always include these)
        $must_show_products = array_filter( $selected_products, function( $id ) use ( $product_priorities ) {
            return isset( $product_priorities[ $id ] ) && $product_priorities[ $id ] === 'must_show';
        } );
        $must_show_posts = array_filter( $selected_posts, function( $id ) use ( $post_priorities ) {
            return isset( $post_priorities[ $id ] ) && $post_priorities[ $id ] === 'must_show';
        } );
        $must_show_pages = array_filter( $selected_pages, function( $id ) use ( $page_priorities ) {
            return isset( $page_priorities[ $id ] ) && $page_priorities[ $id ] === 'must_show';
        } );

        // Start with must_show items
        $page_data['products'] = array_values( $must_show_products );
        $page_data['posts']    = array_values( $must_show_posts );
        $page_data['pages']    = array_values( $must_show_pages );

        // Add AI-suggested items (if not already included)
        if ( ! empty( $result['products'] ) ) {
            foreach ( $result['products'] as $index ) {
                if ( isset( $selected_products[ $index ] ) ) {
                    $product_id = $selected_products[ $index ];
                    if ( ! in_array( $product_id, $page_data['products'], true ) ) {
                        $page_data['products'][] = $product_id;
                    }
                }
            }
        }

        if ( ! empty( $result['posts'] ) ) {
            foreach ( $result['posts'] as $index ) {
                if ( isset( $selected_posts[ $index ] ) ) {
                    $post_id = $selected_posts[ $index ];
                    if ( ! in_array( $post_id, $page_data['posts'], true ) ) {
                        $page_data['posts'][] = $post_id;
                    }
                }
            }
        }

        // If no products/posts were selected by AI, use must_show items only
        // (already done above)

        $page_id = FourOhFourFix_CPT_Manager::create_page( $page_data );

        if ( is_wp_error( $page_id ) ) {
            if ( FOUROHFOURFIX_DEBUG ) {
                error_log( '404Fix save error: ' . $page_id->get_error_message() );
            }
            return;
        }

        // Render the page
        FourOhFourFix_Page_Renderer::render( $page_id, $fuzzy_match );
    }
}
