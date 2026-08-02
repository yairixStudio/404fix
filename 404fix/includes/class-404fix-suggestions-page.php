<?php
/**
 * Suggestions Page Generator
 *
 * Generates a page with suggestions from multiple sources:
 * - Fuzzy matched pages (similar URLs)
 * - AI-suggested relevant pages
 * - Popular pages on the site
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Suggestions_Page
 */
class FourOhFourFix_Suggestions_Page {

    /**
     * Generate and render suggestions page
     *
     * @param string $requested_url The URL that was requested.
     */
    public static function render( $requested_url ) {
        $language = get_option( '404fix_site_language', 'en' );
        $dir      = in_array( $language, array( 'he', 'ar' ), true ) ? 'rtl' : 'ltr';
        $class    = 'fourohfourfix-page fourohfourfix-suggestions-page ' . ( $dir === 'rtl' ? 'fourohfourfix-rtl' : '' );

        // Gather suggestions from all sources
        $suggestions = self::gather_suggestions( $requested_url );

        // Get theme header
        get_header();
        ?>
        <main id="fourohfourfix-content" class="<?php echo esc_attr( $class ); ?>" dir="<?php echo esc_attr( $dir ); ?>">
            <div class="fourohfourfix-suggestions-container">
                <!-- Header -->
                <header class="fourohfourfix-suggestions-header">
                    <div class="fourohfourfix-suggestions-icon">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <path d="m21 21-4.35-4.35"/>
                        </svg>
                    </div>
                    <h1 class="fourohfourfix-suggestions-title">
                        <?php esc_html_e( 'Page Not Found', '404fix' ); ?>
                    </h1>
                    <p class="fourohfourfix-suggestions-subtitle">
                        <?php esc_html_e( 'We couldn\'t find what you were looking for, but here are some pages you might find helpful:', '404fix' ); ?>
                    </p>
                </header>

                <?php if ( ! empty( $suggestions['fuzzy'] ) ) : ?>
                <!-- Fuzzy Matches - Similar Pages -->
                <section class="fourohfourfix-suggestions-section fourohfourfix-suggestions-fuzzy">
                    <h2 class="fourohfourfix-suggestions-section-title">
                        <span class="dashicons dashicons-randomize"></span>
                        <?php esc_html_e( 'Did You Mean?', '404fix' ); ?>
                    </h2>
                    <div class="fourohfourfix-suggestions-grid">
                        <?php foreach ( $suggestions['fuzzy'] as $item ) : ?>
                        <a href="<?php echo esc_url( $item['url'] ); ?>" class="fourohfourfix-suggestion-card fourohfourfix-suggestion-fuzzy">
                            <div class="suggestion-card-icon">
                                <span class="dashicons <?php echo esc_attr( $item['icon'] ); ?>"></span>
                            </div>
                            <div class="suggestion-card-content">
                                <h3 class="suggestion-card-title"><?php echo esc_html( $item['title'] ); ?></h3>
                                <?php if ( ! empty( $item['excerpt'] ) ) : ?>
                                <p class="suggestion-card-excerpt"><?php echo esc_html( $item['excerpt'] ); ?></p>
                                <?php endif; ?>
                                <span class="suggestion-card-match">
                                    <?php
                                    /* translators: %d: match percentage */
                                    printf( esc_html__( '%d%% match', '404fix' ), $item['score'] );
                                    ?>
                                </span>
                            </div>
                            <span class="suggestion-card-arrow">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php if ( ! empty( $suggestions['popular'] ) ) : ?>
                <!-- Popular Pages -->
                <section class="fourohfourfix-suggestions-section fourohfourfix-suggestions-popular">
                    <h2 class="fourohfourfix-suggestions-section-title">
                        <span class="dashicons dashicons-star-filled"></span>
                        <?php esc_html_e( 'Popular Pages', '404fix' ); ?>
                    </h2>
                    <div class="fourohfourfix-suggestions-grid">
                        <?php foreach ( $suggestions['popular'] as $item ) : ?>
                        <a href="<?php echo esc_url( $item['url'] ); ?>" class="fourohfourfix-suggestion-card">
                            <?php if ( ! empty( $item['thumbnail'] ) ) : ?>
                            <div class="suggestion-card-thumbnail">
                                <img src="<?php echo esc_url( $item['thumbnail'] ); ?>" alt="<?php echo esc_attr( $item['title'] ); ?>">
                            </div>
                            <?php else : ?>
                            <div class="suggestion-card-icon">
                                <span class="dashicons <?php echo esc_attr( $item['icon'] ); ?>"></span>
                            </div>
                            <?php endif; ?>
                            <div class="suggestion-card-content">
                                <h3 class="suggestion-card-title"><?php echo esc_html( $item['title'] ); ?></h3>
                                <?php if ( ! empty( $item['excerpt'] ) ) : ?>
                                <p class="suggestion-card-excerpt"><?php echo esc_html( $item['excerpt'] ); ?></p>
                                <?php endif; ?>
                                <span class="suggestion-card-type"><?php echo esc_html( $item['type_label'] ); ?></span>
                            </div>
                            <span class="suggestion-card-arrow">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <?php if ( ! empty( $suggestions['categories'] ) ) : ?>
                <!-- Browse by Category -->
                <section class="fourohfourfix-suggestions-section fourohfourfix-suggestions-categories">
                    <h2 class="fourohfourfix-suggestions-section-title">
                        <span class="dashicons dashicons-category"></span>
                        <?php esc_html_e( 'Browse by Category', '404fix' ); ?>
                    </h2>
                    <div class="fourohfourfix-suggestions-tags">
                        <?php foreach ( $suggestions['categories'] as $item ) : ?>
                        <a href="<?php echo esc_url( $item['url'] ); ?>" class="fourohfourfix-suggestion-tag">
                            <?php echo esc_html( $item['title'] ); ?>
                            <span class="tag-count"><?php echo esc_html( $item['count'] ); ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- Search & Home Links -->
                <section class="fourohfourfix-suggestions-actions">
                    <?php if ( get_search_form( false ) ) : ?>
                    <div class="fourohfourfix-suggestions-search">
                        <h3><?php esc_html_e( 'Search Our Site', '404fix' ); ?></h3>
                        <?php get_search_form(); ?>
                    </div>
                    <?php endif; ?>
                    <div class="fourohfourfix-suggestions-links">
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="fourohfourfix-btn fourohfourfix-btn-primary">
                            <span class="dashicons dashicons-admin-home"></span>
                            <?php esc_html_e( 'Go to Homepage', '404fix' ); ?>
                        </a>
                        <?php if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) : ?>
                        <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>" class="fourohfourfix-btn fourohfourfix-btn-secondary">
                            <span class="dashicons dashicons-cart"></span>
                            <?php esc_html_e( 'Browse Shop', '404fix' ); ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Disclaimer -->
                <footer class="fourohfourfix-suggestions-footer">
                    <p>
                        <?php
                        printf(
                            /* translators: %s: 404Fix link */
                            esc_html__( 'Powered by %s', '404fix' ),
                            '<a href="https://github.com/yairixStudio/404fix" target="_blank" rel="noopener noreferrer">404Fix</a>'
                        );
                        ?>
                    </p>
                </footer>
            </div>
        </main>

        <?php self::render_styles(); ?>

        <?php
        // Get theme footer
        get_footer();

        // Don't let WordPress continue
        exit;
    }

    /**
     * Gather suggestions from all sources
     *
     * @param string $requested_url The URL that was requested.
     * @return array Suggestions organized by source.
     */
    public static function gather_suggestions( $requested_url ) {
        $suggestions = array(
            'fuzzy'      => array(),
            'popular'    => array(),
            'categories' => array(),
        );

        // 1. Get fuzzy matches (similar URLs)
        $suggestions['fuzzy'] = self::get_fuzzy_suggestions( $requested_url, 5 );

        // 2. Get popular pages
        $suggestions['popular'] = self::get_popular_pages( 6 );

        // 3. Get categories for browsing
        $suggestions['categories'] = self::get_categories( 10 );

        return $suggestions;
    }

    /**
     * Get fuzzy matched suggestions
     *
     * @param string $requested_url The URL to match against.
     * @param int    $limit         Maximum number of results.
     * @return array Fuzzy match suggestions.
     */
    private static function get_fuzzy_suggestions( $requested_url, $limit = 5 ) {
        $suggestions = array();
        $site_urls   = FourOhFourFix_Fuzzy_Matcher::get_site_urls();
        $matches     = array();

        // Calculate similarity for all URLs
        foreach ( $site_urls as $url ) {
            $score = FourOhFourFix_Fuzzy_Matcher::compare( $requested_url, $url );
            if ( $score >= 50 ) { // Lower threshold for suggestions page
                $matches[] = array(
                    'url'   => $url,
                    'score' => $score,
                );
            }
        }

        // Sort by score descending
        usort( $matches, function( $a, $b ) {
            return $b['score'] - $a['score'];
        } );

        // Take top matches
        $matches = array_slice( $matches, 0, $limit );

        // Enrich with post data
        foreach ( $matches as $match ) {
            $post_id = url_to_postid( home_url( $match['url'] ) );
            if ( $post_id ) {
                $post = get_post( $post_id );
                if ( $post ) {
                    $suggestions[] = array(
                        'url'     => get_permalink( $post_id ),
                        'title'   => $post->post_title,
                        'excerpt' => wp_trim_words( $post->post_excerpt ?: $post->post_content, 15 ),
                        'score'   => $match['score'],
                        'icon'    => self::get_post_type_icon( $post->post_type ),
                    );
                }
            }
        }

        return $suggestions;
    }

    /**
     * Get popular pages
     *
     * @param int $limit Maximum number of results.
     * @return array Popular pages.
     */
    private static function get_popular_pages( $limit = 6 ) {
        $suggestions = array();

        // Get posts ordered by comment count (as a proxy for popularity)
        $post_types = array( 'post', 'page' );
        if ( class_exists( 'WooCommerce' ) ) {
            $post_types[] = 'product';
        }

        $posts = get_posts( array(
            'post_type'      => $post_types,
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'comment_count',
            'order'          => 'DESC',
        ) );

        // If not enough posts by comments, get recent ones
        if ( count( $posts ) < $limit ) {
            $existing_ids = wp_list_pluck( $posts, 'ID' );
            $more_posts   = get_posts( array(
                'post_type'      => $post_types,
                'post_status'    => 'publish',
                'posts_per_page' => $limit - count( $posts ),
                'orderby'        => 'date',
                'order'          => 'DESC',
                'post__not_in'   => $existing_ids,
            ) );
            $posts = array_merge( $posts, $more_posts );
        }

        foreach ( $posts as $post ) {
            $thumbnail = '';
            if ( has_post_thumbnail( $post->ID ) ) {
                $thumbnail = get_the_post_thumbnail_url( $post->ID, 'thumbnail' );
            } elseif ( $post->post_type === 'product' && function_exists( 'wc_get_product' ) ) {
                $product = wc_get_product( $post->ID );
                if ( $product ) {
                    $image_id = $product->get_image_id();
                    if ( $image_id ) {
                        $thumbnail = wp_get_attachment_image_url( $image_id, 'thumbnail' );
                    }
                }
            }

            $suggestions[] = array(
                'url'        => get_permalink( $post->ID ),
                'title'      => $post->post_title,
                'excerpt'    => wp_trim_words( $post->post_excerpt ?: $post->post_content, 12 ),
                'thumbnail'  => $thumbnail,
                'icon'       => self::get_post_type_icon( $post->post_type ),
                'type_label' => self::get_post_type_label( $post->post_type ),
            );
        }

        return $suggestions;
    }

    /**
     * Get categories for browsing
     *
     * @param int $limit Maximum number of results.
     * @return array Categories.
     */
    private static function get_categories( $limit = 10 ) {
        $suggestions = array();

        // Get post categories
        $categories = get_categories( array(
            'orderby'    => 'count',
            'order'      => 'DESC',
            'number'     => $limit,
            'hide_empty' => true,
        ) );

        foreach ( $categories as $category ) {
            $suggestions[] = array(
                'url'   => get_category_link( $category->term_id ),
                'title' => $category->name,
                'count' => $category->count,
            );
        }

        // Add WooCommerce product categories if available
        if ( class_exists( 'WooCommerce' ) ) {
            $product_cats = get_terms( array(
                'taxonomy'   => 'product_cat',
                'orderby'    => 'count',
                'order'      => 'DESC',
                'number'     => $limit,
                'hide_empty' => true,
            ) );

            if ( ! is_wp_error( $product_cats ) ) {
                foreach ( $product_cats as $cat ) {
                    $suggestions[] = array(
                        'url'   => get_term_link( $cat ),
                        'title' => $cat->name,
                        'count' => $cat->count,
                    );
                }
            }
        }

        // Sort by count and limit
        usort( $suggestions, function( $a, $b ) {
            return $b['count'] - $a['count'];
        } );

        return array_slice( $suggestions, 0, $limit );
    }

    /**
     * Get icon for post type
     *
     * @param string $post_type Post type.
     * @return string Dashicon class.
     */
    private static function get_post_type_icon( $post_type ) {
        $icons = array(
            'post'    => 'dashicons-admin-post',
            'page'    => 'dashicons-admin-page',
            'product' => 'dashicons-cart',
        );

        return isset( $icons[ $post_type ] ) ? $icons[ $post_type ] : 'dashicons-admin-post';
    }

    /**
     * Get label for post type
     *
     * @param string $post_type Post type.
     * @return string Post type label.
     */
    private static function get_post_type_label( $post_type ) {
        $labels = array(
            'post'    => __( 'Article', '404fix' ),
            'page'    => __( 'Page', '404fix' ),
            'product' => __( 'Product', '404fix' ),
        );

        return isset( $labels[ $post_type ] ) ? $labels[ $post_type ] : __( 'Content', '404fix' );
    }

    /**
     * Render inline styles for suggestions page
     */
    private static function render_styles() {
        ?>
        <style>
        .fourohfourfix-suggestions-page {
            padding: 40px 20px;
            min-height: 80vh;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8ec 100%);
        }
        .fourohfourfix-suggestions-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .fourohfourfix-suggestions-header {
            text-align: center;
            margin-bottom: 50px;
        }
        .fourohfourfix-suggestions-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            margin-bottom: 24px;
        }
        .fourohfourfix-suggestions-icon svg {
            color: #fff;
        }
        .fourohfourfix-suggestions-title {
            font-size: 32px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0 0 12px 0;
        }
        .fourohfourfix-suggestions-subtitle {
            font-size: 18px;
            color: #666;
            margin: 0;
            max-width: 500px;
            margin: 0 auto;
        }
        .fourohfourfix-suggestions-section {
            margin-bottom: 40px;
        }
        .fourohfourfix-suggestions-section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: 600;
            color: #1a1a2e;
            margin: 0 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid #e0e0e0;
        }
        .fourohfourfix-suggestions-section-title .dashicons {
            color: #667eea;
        }
        .fourohfourfix-suggestions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 16px;
        }
        .fourohfourfix-suggestion-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            background: #fff;
            border-radius: 12px;
            text-decoration: none;
            color: inherit;
            transition: all 0.2s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .fourohfourfix-suggestion-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        }
        .fourohfourfix-suggestion-fuzzy {
            border-left: 4px solid #667eea;
        }
        .suggestion-card-icon {
            flex-shrink: 0;
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f0f4ff;
            border-radius: 10px;
        }
        .suggestion-card-icon .dashicons {
            font-size: 24px;
            width: 24px;
            height: 24px;
            color: #667eea;
        }
        .suggestion-card-thumbnail {
            flex-shrink: 0;
            width: 64px;
            height: 64px;
            border-radius: 8px;
            overflow: hidden;
        }
        .suggestion-card-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .suggestion-card-content {
            flex: 1;
            min-width: 0;
        }
        .suggestion-card-title {
            font-size: 15px;
            font-weight: 600;
            color: #1a1a2e;
            margin: 0 0 4px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .suggestion-card-excerpt {
            font-size: 13px;
            color: #666;
            margin: 0 0 6px 0;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .suggestion-card-match {
            display: inline-block;
            padding: 2px 8px;
            background: #e8f5e9;
            color: #2e7d32;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        .suggestion-card-type {
            display: inline-block;
            padding: 2px 8px;
            background: #f0f0f0;
            color: #666;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 500;
        }
        .suggestion-card-arrow {
            flex-shrink: 0;
            color: #ccc;
            transition: color 0.2s, transform 0.2s;
        }
        .fourohfourfix-suggestion-card:hover .suggestion-card-arrow {
            color: #667eea;
            transform: translateX(4px);
        }
        .fourohfourfix-suggestions-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        .fourohfourfix-suggestion-tag {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 24px;
            text-decoration: none;
            color: #333;
            font-size: 14px;
            transition: all 0.2s;
        }
        .fourohfourfix-suggestion-tag:hover {
            background: #667eea;
            border-color: #667eea;
            color: #fff;
        }
        .fourohfourfix-suggestion-tag .tag-count {
            padding: 2px 8px;
            background: rgba(0,0,0,0.08);
            border-radius: 12px;
            font-size: 12px;
        }
        .fourohfourfix-suggestion-tag:hover .tag-count {
            background: rgba(255,255,255,0.2);
        }
        .fourohfourfix-suggestions-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            align-items: flex-start;
            justify-content: center;
            margin-top: 50px;
            padding-top: 30px;
            border-top: 1px solid #ddd;
        }
        .fourohfourfix-suggestions-search {
            flex: 1;
            min-width: 280px;
            max-width: 400px;
        }
        .fourohfourfix-suggestions-search h3 {
            font-size: 16px;
            margin: 0 0 12px 0;
            color: #333;
        }
        .fourohfourfix-suggestions-search .search-form {
            display: flex;
            gap: 8px;
        }
        .fourohfourfix-suggestions-search .search-field {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
        }
        .fourohfourfix-suggestions-search .search-submit {
            padding: 12px 20px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 15px;
            transition: background 0.2s;
        }
        .fourohfourfix-suggestions-search .search-submit:hover {
            background: #5a6fd6;
        }
        .fourohfourfix-suggestions-links {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        .fourohfourfix-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 14px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            transition: all 0.2s;
        }
        .fourohfourfix-btn .dashicons {
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .fourohfourfix-btn-primary {
            background: #667eea;
            color: #fff;
        }
        .fourohfourfix-btn-primary:hover {
            background: #5a6fd6;
            color: #fff;
        }
        .fourohfourfix-btn-secondary {
            background: #fff;
            color: #333;
            border: 1px solid #ddd;
        }
        .fourohfourfix-btn-secondary:hover {
            background: #f5f5f5;
            color: #333;
        }
        .fourohfourfix-suggestions-footer {
            text-align: center;
            margin-top: 50px;
            padding-top: 20px;
            color: #999;
            font-size: 13px;
        }
        .fourohfourfix-suggestions-footer a {
            color: #667eea;
            text-decoration: none;
        }
        .fourohfourfix-suggestions-footer a:hover {
            text-decoration: underline;
        }

        /* RTL Support */
        .fourohfourfix-rtl .fourohfourfix-suggestion-fuzzy {
            border-left: none;
            border-right: 4px solid #667eea;
        }
        .fourohfourfix-rtl .fourohfourfix-suggestion-card:hover .suggestion-card-arrow {
            transform: translateX(-4px);
        }
        .fourohfourfix-rtl .suggestion-card-arrow svg {
            transform: scaleX(-1);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .fourohfourfix-suggestions-page {
                padding: 30px 16px;
            }
            .fourohfourfix-suggestions-title {
                font-size: 26px;
            }
            .fourohfourfix-suggestions-subtitle {
                font-size: 16px;
            }
            .fourohfourfix-suggestions-grid {
                grid-template-columns: 1fr;
            }
            .fourohfourfix-suggestions-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .fourohfourfix-suggestions-search {
                max-width: none;
            }
            .fourohfourfix-suggestions-links {
                flex-direction: column;
            }
            .fourohfourfix-btn {
                justify-content: center;
            }
        }
        </style>
        <?php
    }
}
