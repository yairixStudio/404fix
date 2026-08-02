<?php
/**
 * Content Selector Component
 * 
 * Shared component for selecting products, posts, and pages
 * Used in both Onboarding and Settings pages
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Class FourOhFourFix_Content_Selector
 */
class FourOhFourFix_Content_Selector {

    /**
     * Render the content selector component
     * 
     * @param array $args Configuration arguments
     *   - context: 'onboarding' or 'settings'
     *   - show_toggle: Whether to show the integrate toggle (default: true)
     *   - container_id: Custom container ID
     */
    public static function render( $args = array() ) {
        $defaults = array(
            'context'      => 'settings',
            'show_toggle'  => true,
            'container_id' => 'content-selection-section',
        );
        $args = wp_parse_args( $args, $defaults );
        
        $integrate_content = get_option( '404fix_integrate_content', 0 );

        // In onboarding context, always show the content (no toggle needed to show)
        $is_onboarding = $args['context'] === 'onboarding';
        $show_content = $is_onboarding ? true : (bool) $integrate_content;
        ?>
        
        <?php if ( $args['show_toggle'] ) : ?>
        <!-- Content Integration Toggle -->
        <div class="fourohfourfix-card fourohfourfix-integrate-toggle-card">
            <label class="fourohfourfix-toggle fourohfourfix-toggle-large">
                <input type="checkbox" id="integrate-content-toggle" name="404fix_integrate_content" value="1"
                    <?php checked( $integrate_content, 1 ); ?> <?php echo $is_onboarding ? '' : 'data-auto-save="1"'; ?>>
                <span class="toggle-slider"></span>
                <span class="toggle-label-large">
                    <span class="dashicons dashicons-portfolio"></span>
                    <?php esc_html_e( 'Integrate products & posts into content', '404fix' ); ?>
                </span>
            </label>
            <p class="description" style="margin: 10px 0 0 54px;">
                <?php esc_html_e( 'When enabled, the AI will naturally mention and link to your selected products and posts within the generated content.', '404fix' ); ?>
            </p>
        </div>
        <?php endif; ?>

        <!-- Content Selection -->
        <div class="fourohfourfix-card" id="<?php echo esc_attr( $args['container_id'] ); ?>" style="<?php echo ( $args['show_toggle'] && ! $show_content ) ? 'display:none;' : ''; ?>">
            <h2><span class="dashicons dashicons-portfolio"></span> <?php esc_html_e( 'Content Selection', '404fix' ); ?></h2>
            <p class="description">
                <?php esc_html_e( 'Select products, posts, and pages to recommend on 404 pages. The AI will choose the most relevant items based on the visited URL.', '404fix' ); ?>
            </p>
            <div class="fourohfourfix-card-body">

            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <!-- Products -->
            <div class="fourohfourfix-content-selector" data-type="products">
                <h3>
                    <span class="dashicons dashicons-products"></span>
                    <?php esc_html_e( 'Products', '404fix' ); ?>
                    <span class="count">(<span class="selected-count">0</span>)</span>
                </h3>
                <div class="selector-search">
                    <input type="text" class="search-input" placeholder="<?php esc_attr_e( 'Search products...', '404fix' ); ?>">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="selector-suggestions"></div>
                <div class="selector-results"></div>
                <div class="selector-selected">
                    <h4><?php esc_html_e( 'Selected Products', '404fix' ); ?></h4>
                    <div class="selected-items"></div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Posts -->
            <div class="fourohfourfix-content-selector" data-type="posts">
                <h3>
                    <span class="dashicons dashicons-admin-post"></span>
                    <?php esc_html_e( 'Blog Posts', '404fix' ); ?>
                    <span class="count">(<span class="selected-count">0</span>)</span>
                </h3>
                <div class="selector-search">
                    <input type="text" class="search-input" placeholder="<?php esc_attr_e( 'Search posts...', '404fix' ); ?>">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="selector-suggestions"></div>
                <div class="selector-results"></div>
                <div class="selector-selected">
                    <h4><?php esc_html_e( 'Selected Posts', '404fix' ); ?></h4>
                    <div class="selected-items"></div>
                </div>
            </div>

            <!-- Pages -->
            <div class="fourohfourfix-content-selector" data-type="pages">
                <h3>
                    <span class="dashicons dashicons-admin-page"></span>
                    <?php esc_html_e( 'Important Pages', '404fix' ); ?>
                    <span class="count">(<span class="selected-count">0</span>)</span>
                </h3>
                <div class="selector-search">
                    <input type="text" class="search-input" placeholder="<?php esc_attr_e( 'Search pages...', '404fix' ); ?>">
                    <span class="dashicons dashicons-search"></span>
                </div>
                <div class="selector-suggestions"></div>
                <div class="selector-results"></div>
                <div class="selector-selected">
                    <h4><?php esc_html_e( 'Selected Pages', '404fix' ); ?></h4>
                    <div class="selected-items"></div>
                </div>
            </div>
            </div><!-- .fourohfourfix-card-body -->
        </div>
        <?php
    }

    /**
     * Render inline styles for the component
     * Call this once per page where the component is used
     */
    public static function render_styles() {
        ?>
        <style>
        /* Toggle styles - WordPress Admin Style */
        .fourohfourfix-toggle {
            position: relative;
            display: inline-flex;
            align-items: center;
            cursor: pointer;
        }
        .fourohfourfix-toggle input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }
        .fourohfourfix-toggle .toggle-slider {
            width: 36px;
            height: 18px;
            background: #8c8f94;
            border-radius: 9px;
            position: relative;
            transition: background 0.15s;
            flex-shrink: 0;
        }
        .fourohfourfix-toggle .toggle-slider::after {
            content: '';
            position: absolute;
            width: 14px;
            height: 14px;
            background: #fff;
            border-radius: 7px;
            top: 2px;
            left: 2px;
            transition: transform 0.15s;
        }
        .fourohfourfix-toggle input:checked + .toggle-slider {
            background: #2271b1;
        }
        .fourohfourfix-toggle input:checked + .toggle-slider::after {
            transform: translateX(18px);
        }
        .fourohfourfix-toggle input:focus + .toggle-slider {
            box-shadow: 0 0 0 2px #fff, 0 0 0 4px #2271b1;
        }

        /* Large toggle for Content Integration - WordPress Admin Style */
        .fourohfourfix-integrate-toggle-card {
            padding: 16px !important;
            margin-bottom: 20px;
        }
        .fourohfourfix-toggle-large {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
        }
        .fourohfourfix-toggle-large .toggle-label-large {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #1d2327;
        }
        .fourohfourfix-toggle-large .toggle-label-large .dashicons {
            color: #2271b1;
        }

        /* Card styles - WordPress Admin Style */
        .fourohfourfix-card {
            background: #fff;
            border: 1px solid #c3c4c7;
            padding: 0;
            margin-bottom: 20px;
        }
        .fourohfourfix-card > h2 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 600;
            background: #f6f7f7;
            border-bottom: 1px solid #c3c4c7;
        }
        .fourohfourfix-card > h2 .dashicons {
            color: #2271b1;
        }
        .fourohfourfix-card > p.description {
            padding: 12px 16px;
            margin: 0;
            border-bottom: 1px solid #f0f0f1;
        }
        .fourohfourfix-card > .fourohfourfix-content-selector:first-of-type {
            border-top: none;
        }
        .fourohfourfix-card-body {
            padding: 16px;
        }
        .fourohfourfix-card-body .fourohfourfix-content-selector {
            margin-bottom: 16px;
        }
        .fourohfourfix-card-body .fourohfourfix-content-selector:last-child {
            margin-bottom: 0;
        }

        /* Content Selector styles - WordPress Admin Style */
        .fourohfourfix-content-selector {
            background: #fff;
            border: 1px solid #c3c4c7;
            margin-bottom: 20px;
        }
        .fourohfourfix-content-selector:last-child {
            margin-bottom: 0;
        }
        .fourohfourfix-content-selector h3 {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            padding: 12px 16px;
            font-size: 14px;
            font-weight: 600;
            background: #f6f7f7;
            border-bottom: 1px solid #c3c4c7;
        }
        .fourohfourfix-content-selector h3 .dashicons {
            color: #2271b1;
            font-size: 18px;
            width: 18px;
            height: 18px;
        }
        .fourohfourfix-content-selector h3 .count {
            font-weight: normal;
            color: #646970;
            font-size: 13px;
            margin-left: auto;
        }
        .fourohfourfix-content-selector .selector-search {
            position: relative;
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f1;
        }
        .fourohfourfix-content-selector .search-input {
            width: 100%;
            padding: 6px 32px 6px 10px;
            border: 1px solid #8c8f94;
            border-radius: 3px;
            font-size: 14px;
            line-height: 1.5;
            box-shadow: none;
        }
        .fourohfourfix-content-selector .search-input:focus {
            border-color: #2271b1;
            box-shadow: 0 0 0 1px #2271b1;
            outline: none;
        }
        .fourohfourfix-content-selector .selector-search .dashicons {
            position: absolute;
            right: 24px;
            top: 50%;
            transform: translateY(-50%);
            color: #8c8f94;
            font-size: 16px;
            width: 16px;
            height: 16px;
        }
        
        /* Suggestions - subtle, inline style */
        .fourohfourfix-content-selector .selector-suggestions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #f6f7f7;
            border-bottom: 1px solid #f0f0f1;
            font-size: 12px;
        }
        .fourohfourfix-content-selector .selector-suggestions:empty {
            display: none;
        }
        .fourohfourfix-content-selector .suggestion-item {
            display: inline-block;
            padding: 2px 8px;
            background: transparent;
            border: none;
            color: #2271b1;
            font-size: 12px;
            cursor: pointer;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .fourohfourfix-content-selector .suggestion-item:hover {
            color: #135e96;
            background: transparent;
        }
        
        /* Results - Clean WordPress list style */
        .fourohfourfix-content-selector .selector-results {
            max-height: 200px;
            overflow-y: auto;
            border-bottom: 1px solid #f0f0f1;
        }
        .fourohfourfix-content-selector .selector-results:empty {
            display: none;
        }
        .fourohfourfix-content-selector .selector-results.has-results {
            display: block;
        }
        .fourohfourfix-content-selector .result-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 16px;
            background: #fff;
            border: none;
            border-bottom: 1px solid #f0f0f1;
            font-size: 13px;
            cursor: pointer;
            transition: background 0.1s;
            border-radius: 0;
        }
        .fourohfourfix-content-selector .result-item:last-child {
            border-bottom: none;
        }
        .fourohfourfix-content-selector .result-item:hover {
            background: #f0f6fc;
        }
        .fourohfourfix-content-selector .result-item .item-title {
            flex: 1;
            color: #1d2327;
        }
        .fourohfourfix-content-selector .result-item .item-price {
            color: #646970;
            font-size: 12px;
            margin-left: 12px;
        }
        .fourohfourfix-content-selector .result-item .add-icon {
            color: #2271b1;
            margin-left: 8px;
            font-size: 14px;
        }
        
        /* Selected section */
        .fourohfourfix-content-selector .selector-selected {
            padding: 12px 16px;
        }
        .fourohfourfix-content-selector .selector-selected h4 {
            font-size: 12px;
            color: #646970;
            margin: 0 0 8px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .fourohfourfix-content-selector .selected-items {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            min-height: 36px;
            padding: 8px;
            background: #f6f7f7;
            border: 1px solid #c3c4c7;
        }
        .fourohfourfix-content-selector .selected-item {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            background: #2271b1;
            color: #fff;
            font-size: 12px;
            border-radius: 2px;
        }
        .fourohfourfix-content-selector .selected-item .remove-item {
            cursor: pointer;
            opacity: 0.8;
            font-size: 14px;
            line-height: 1;
            margin-left: 2px;
        }
        .fourohfourfix-content-selector .selected-item .remove-item:hover {
            opacity: 1;
        }
        .fourohfourfix-content-selector .selected-items:empty::before {
            content: attr(data-empty-text);
            color: #646970;
            font-style: italic;
            font-size: 12px;
        }
        </style>
        <?php
    }

    /**
     * Render inline JavaScript for the component
     * Call this once per page where the component is used
     * 
     * @param string $context 'onboarding' or 'settings'
     */
    public static function render_scripts( $context = 'settings' ) {
        $selected_products = array_map( 'intval', (array) get_option( '404fix_selected_products', array() ) );
        $selected_posts    = array_map( 'intval', (array) get_option( '404fix_selected_posts', array() ) );
        $selected_pages    = array_map( 'intval', (array) get_option( '404fix_selected_pages', array() ) );

        // Titles of already-selected items, rendered server-side (no extra AJAX round-trip).
        $selected_titles = array(
            'products' => array(),
            'posts'    => array(),
            'pages'    => array(),
        );
        if ( class_exists( 'WooCommerce' ) ) {
            foreach ( $selected_products as $product_id ) {
                $product = wc_get_product( $product_id );
                if ( $product ) {
                    $selected_titles['products'][ $product_id ] = $product->get_name();
                }
            }
        }
        foreach ( $selected_posts as $post_id ) {
            $selected_post = get_post( $post_id );
            if ( $selected_post ) {
                $selected_titles['posts'][ $post_id ] = $selected_post->post_title;
            }
        }
        foreach ( $selected_pages as $page_id ) {
            $selected_page = get_post( $page_id );
            if ( $selected_page ) {
                $selected_titles['pages'][ $page_id ] = $selected_page->post_title;
            }
        }

        // Existing per-item priorities (must_show / ai_decides), preserved when saving.
        $priorities = array(
            'products' => (array) get_option( '404fix_product_priorities', array() ),
            'posts'    => (array) get_option( '404fix_post_priorities', array() ),
            'pages'    => (array) get_option( '404fix_page_priorities', array() ),
        );

        // Get suggestions (recent/popular items)
        $product_suggestions = array();
        $post_suggestions = array();
        $page_suggestions = array();
        
        if ( class_exists( 'WooCommerce' ) ) {
            $products = wc_get_products( array( 'limit' => 5, 'status' => 'publish', 'orderby' => 'date' ) );
            foreach ( $products as $product ) {
                $product_suggestions[] = array(
                    'id'    => $product->get_id(),
                    'title' => $product->get_name(),
                );
            }
        }
        
        $posts = get_posts( array( 'posts_per_page' => 5, 'post_status' => 'publish' ) );
        foreach ( $posts as $post ) {
            $post_suggestions[] = array(
                'id'    => $post->ID,
                'title' => $post->post_title,
            );
        }
        
        $pages = get_posts( array( 'post_type' => 'page', 'posts_per_page' => 5, 'post_status' => 'publish' ) );
        foreach ( $pages as $page ) {
            $page_suggestions[] = array(
                'id'    => $page->ID,
                'title' => $page->post_title,
            );
        }
        ?>
        <script>
        jQuery(document).ready(function($) {
            var context = '<?php echo esc_js( $context ); ?>';
            var nonce = '<?php echo wp_create_nonce( '404fix_nonce' ); ?>';
            
            // Initial data
            var selectedData = {
                products: <?php echo wp_json_encode( $selected_products ); ?>,
                posts: <?php echo wp_json_encode( $selected_posts ); ?>,
                pages: <?php echo wp_json_encode( $selected_pages ); ?>
            };

            // Title lookup for selected items (kept up to date as items are added).
            var selectedTitles = {
                products: <?php echo wp_json_encode( (object) $selected_titles['products'] ); ?>,
                posts: <?php echo wp_json_encode( (object) $selected_titles['posts'] ); ?>,
                pages: <?php echo wp_json_encode( (object) $selected_titles['pages'] ); ?>
            };

            // Per-item priorities, preserved when the selection is saved.
            var priorityData = {
                products: <?php echo wp_json_encode( (object) $priorities['products'] ); ?>,
                posts: <?php echo wp_json_encode( (object) $priorities['posts'] ); ?>,
                pages: <?php echo wp_json_encode( (object) $priorities['pages'] ); ?>
            };

            var suggestions = {
                products: <?php echo wp_json_encode( $product_suggestions ); ?>,
                posts: <?php echo wp_json_encode( $post_suggestions ); ?>,
                pages: <?php echo wp_json_encode( $page_suggestions ); ?>
            };
            
            // Initialize selectors
            $('.fourohfourfix-content-selector').each(function() {
                var $selector = $(this);
                var type = $selector.data('type');
                
                // Set empty text
                $selector.find('.selected-items').attr('data-empty-text', '<?php echo esc_js( __( 'No items selected. Click items above to add.', '404fix' ) ); ?>');
                
                // Render suggestions
                renderSuggestions($selector, type);
                
                // Render selected items
                renderSelectedItems($selector, type);
                
                // Search functionality
                var searchTimeout;
                $selector.find('.search-input').on('input', function() {
                    var query = $(this).val();
                    clearTimeout(searchTimeout);
                    if (query.length >= 2) {
                        searchTimeout = setTimeout(function() {
                            searchItems($selector, type, query);
                        }, 300);
                    } else {
                        $selector.find('.selector-results').empty();
                    }
                });
            });
            
            function renderSuggestions($selector, type) {
                var $container = $selector.find('.selector-suggestions');
                $container.empty();
                
                if (!suggestions[type] || suggestions[type].length === 0) return;
                
                $container.append('<span style="color:#666;font-size:12px;margin-right:8px;"><?php echo esc_js( __( 'Quick add:', '404fix' ) ); ?></span>');
                
                suggestions[type].forEach(function(item) {
                    if (selectedData[type].indexOf(item.id) === -1) {
                        var $item = $('<span class="suggestion-item" data-id="' + item.id + '">' + escapeHtml(item.title) + '</span>');
                        $item.on('click', function() {
                            addItem($selector, type, item.id, item.title);
                            $(this).remove();
                        });
                        $container.append($item);
                    }
                });
            }
            
            function renderSelectedItems($selector, type) {
                var $container = $selector.find('.selected-items');
                $container.empty();

                // Update count
                $selector.find('.selected-count').text(selectedData[type].length);

                if (selectedData[type].length === 0) return;

                // Titles are rendered server-side and captured on add — no AJAX needed.
                selectedData[type].forEach(function(id) {
                    var title = selectedTitles[type][id] || ('#' + id);
                    var $item = $('<span class="selected-item" data-id="' + id + '">' +
                        escapeHtml(title) +
                        '<span class="remove-item">&times;</span></span>');
                    $item.find('.remove-item').on('click', function() {
                        removeItem($selector, type, id);
                    });
                    $container.append($item);
                });
            }
            
            function searchItems($selector, type, query) {
                var $results = $selector.find('.selector-results');
                $results.removeClass('has-results').html('<div style="padding:10px 16px;color:#646970;"><?php echo esc_js( __( 'Searching...', '404fix' ) ); ?></div>');
                
                $.post(ajaxurl, {
                    action: '404fix_search_content',
                    nonce: nonce,
                    type: type,
                    query: query
                }, function(response) {
                    $results.empty();
                    // The handler responds with { items: [...] } (see
                    // FourOhFourFix_Settings_Page::ajax_search_content).
                    var items = (response.success && response.data && response.data.items) ? response.data.items : [];
                    if (items.length > 0) {
                        var hasItems = false;
                        items.forEach(function(item) {
                            if (selectedData[type].indexOf(item.id) === -1) {
                                hasItems = true;
                                var priceHtml = item.price ? '<span class="item-price">' + escapeHtml(item.price) + '</span>' : '';
                                var $item = $('<div class="result-item" data-id="' + item.id + '">' +
                                    '<span class="item-title">' + escapeHtml(item.title) + '</span>' +
                                    priceHtml +
                                    '<span class="add-icon dashicons dashicons-plus-alt2"></span>' +
                                    '</div>');
                                $item.on('click', function() {
                                    addItem($selector, type, item.id, item.title);
                                    $(this).fadeOut(150, function() { $(this).remove(); });
                                    if ($results.children('.result-item').length <= 1) {
                                        $results.removeClass('has-results');
                                    }
                                });
                                $results.append($item);
                            }
                        });
                        if (hasItems) {
                            $results.addClass('has-results');
                        } else {
                            $results.html('<div style="padding:10px 16px;color:#646970;"><?php echo esc_js( __( 'All matching items already selected', '404fix' ) ); ?></div>');
                        }
                    } else {
                        $results.html('<div style="padding:10px 16px;color:#646970;"><?php echo esc_js( __( 'No results found', '404fix' ) ); ?></div>');
                    }
                });
            }
            
            function addItem($selector, type, id, title) {
                id = parseInt(id);
                if (selectedData[type].indexOf(id) === -1) {
                    selectedData[type].push(id);
                    selectedTitles[type][id] = title;
                    renderSelectedItems($selector, type);
                    saveSelection(type);
                }
            }
            
            function removeItem($selector, type, id) {
                id = parseInt(id);
                var index = selectedData[type].indexOf(id);
                if (index > -1) {
                    selectedData[type].splice(index, 1);
                    renderSelectedItems($selector, type);
                    renderSuggestions($selector, type);
                    saveSelection(type);
                }
            }
            
            function saveSelection(type) {
                <?php if ( $context === 'settings' ) : ?>
                // Auto-save in settings context, preserving per-item priorities.
                var priorities = {};
                selectedData[type].forEach(function(id) {
                    priorities[id] = priorityData[type][id] || 'ai_decides';
                });
                $.post(ajaxurl, {
                    action: '404fix_save_selected_items',
                    nonce: nonce,
                    type: type,
                    ids: selectedData[type],
                    priorities: priorities
                });
                <?php else : ?>
                // In onboarding, store in hidden fields for form submission
                $('input[name="selected_' + type + '"]').val(JSON.stringify(selectedData[type]));
                <?php endif; ?>
            }
            
            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            }
            
            // Toggle functionality
            $('#integrate-content-toggle').on('change', function() {
                var isChecked = $(this).is(':checked');
                if (isChecked) {
                    $('#content-selection-section').slideDown(200);
                } else {
                    $('#content-selection-section').slideUp(200);
                }
                <?php if ( $context === 'settings' ) : ?>
                // Auto-save in settings
                $.post(ajaxurl, {
                    action: '404fix_auto_save_setting',
                    nonce: nonce,
                    field: '404fix_integrate_content',
                    value: isChecked ? 1 : 0
                });
                <?php endif; ?>
            });
        });
        </script>
        <?php
    }
}
