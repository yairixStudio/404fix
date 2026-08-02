<?php
/**
 * Fuzzy Matching Engine
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Fuzzy_Matcher
 */
class FourOhFourFix_Fuzzy_Matcher {

    /**
     * Cache key for site URLs
     */
    const CACHE_KEY = '404fix_site_urls';

    /**
     * Cache expiration in seconds (24 hours)
     */
    const CACHE_EXPIRATION = 86400;

    /**
     * Compare two URLs and return similarity percentage
     *
     * @param string $url1 First URL.
     * @param string $url2 Second URL.
     * @return int Similarity percentage (0-100).
     */
    public static function compare( $url1, $url2 ) {
        // Normalize URLs
        $url1 = self::normalize_url( $url1 );
        $url2 = self::normalize_url( $url2 );

        // Exact match
        if ( $url1 === $url2 ) {
            return 100;
        }

        // Use similar_text for percentage similarity
        similar_text( $url1, $url2, $percent );

        // Also check Levenshtein distance for short URLs
        $max_len = max( strlen( $url1 ), strlen( $url2 ) );
        if ( $max_len > 0 && $max_len <= 255 ) {
            $lev_distance = levenshtein( $url1, $url2 );
            $lev_percent  = ( 1 - ( $lev_distance / $max_len ) ) * 100;

            // Use the higher score
            $percent = max( $percent, $lev_percent );
        }

        return (int) round( $percent );
    }

    /**
     * Normalize URL for comparison
     *
     * @param string $url URL to normalize.
     * @return string Normalized URL.
     */
    private static function normalize_url( $url ) {
        // Remove protocol and domain if present
        $url = preg_replace( '#^https?://[^/]+#', '', $url );

        // Remove trailing slash
        $url = rtrim( $url, '/' );

        // Remove leading slash
        $url = ltrim( $url, '/' );

        // Convert to lowercase
        $url = strtolower( $url );

        // Remove common file extensions
        $url = preg_replace( '#\.(html?|php|aspx?)$#i', '', $url );

        // Remove query string
        $url = strtok( $url, '?' );

        return $url;
    }

    /**
     * Find the best matching URL from a list
     *
     * @param string $target_url URL to match against.
     * @param array  $urls       List of URLs to search.
     * @param int    $threshold  Minimum score threshold (default 80).
     * @return object|null Object with 'url' and 'score', or null if no match.
     */
    public static function find_best_match( $target_url, $urls = null, $threshold = 80 ) {
        if ( $urls === null ) {
            $urls = self::get_site_urls();
        }

        $best_match = null;
        $best_score = 0;

        foreach ( $urls as $url ) {
            $score = self::compare( $target_url, $url );

            if ( $score > $best_score && $score >= $threshold ) {
                $best_score = $score;
                $best_match = $url;
            }

            // If we found an exact match, no need to continue
            if ( $score === 100 ) {
                break;
            }
        }

        if ( $best_match === null ) {
            return null;
        }

        return (object) array(
            'url'   => $best_match,
            'score' => $best_score,
        );
    }

    /**
     * Get all URLs on the site
     *
     * @param bool $force_refresh Force cache refresh.
     * @return array List of URLs.
     */
    public static function get_site_urls( $force_refresh = false ) {
        // Try to get from transient cache
        if ( ! $force_refresh ) {
            $cached = get_transient( self::CACHE_KEY );
            if ( $cached !== false ) {
                return $cached;
            }
        }

        $urls = array();

        // Get all published posts
        $posts = get_posts( array(
            'post_type'      => array( 'post', 'page' ),
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );

        foreach ( $posts as $post_id ) {
            $permalink = get_permalink( $post_id );
            $path      = wp_parse_url( $permalink, PHP_URL_PATH );
            if ( $path ) {
                $urls[] = $path;
            }
        }

        // Get WooCommerce products if available
        if ( class_exists( 'WooCommerce' ) ) {
            $products = get_posts( array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ) );

            foreach ( $products as $product_id ) {
                $permalink = get_permalink( $product_id );
                $path      = wp_parse_url( $permalink, PHP_URL_PATH );
                if ( $path ) {
                    $urls[] = $path;
                }
            }

            // Get product categories
            $categories = get_terms( array(
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
            ) );

            foreach ( $categories as $category ) {
                $link = get_term_link( $category );
                if ( ! is_wp_error( $link ) ) {
                    $path = wp_parse_url( $link, PHP_URL_PATH );
                    if ( $path ) {
                        $urls[] = $path;
                    }
                }
            }
        }

        // Get category and tag archives
        $categories = get_categories( array( 'hide_empty' => true ) );
        foreach ( $categories as $category ) {
            $link = get_category_link( $category->term_id );
            $path = wp_parse_url( $link, PHP_URL_PATH );
            if ( $path ) {
                $urls[] = $path;
            }
        }

        $tags = get_tags( array( 'hide_empty' => true ) );
        foreach ( $tags as $tag ) {
            $link = get_tag_link( $tag->term_id );
            $path = wp_parse_url( $link, PHP_URL_PATH );
            if ( $path ) {
                $urls[] = $path;
            }
        }

        // Remove duplicates
        $urls = array_unique( $urls );

        // Cache the results
        set_transient( self::CACHE_KEY, $urls, self::CACHE_EXPIRATION );

        return $urls;
    }

    /**
     * Clear the URL cache
     */
    public static function clear_cache() {
        delete_transient( self::CACHE_KEY );
    }
}
