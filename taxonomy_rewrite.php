
/**
 * WooCommerce-style rewrite rules - no taxonomy base
 */
function puk_woocommerce_style_rewrite_rules() {
    // Get all taxonomy terms to create specific rules
    $terms = get_terms(array(
        'taxonomy' => 'products-family',
        'hide_empty' => false,
    ));
    
    if (!is_wp_error($terms) && !empty($terms)) {
        foreach ($terms as $term) {
            // Build hierarchical path - get all ancestors
            $path = '';
            $ancestors = get_ancestors($term->term_id, 'products-family');
            if (!empty($ancestors)) {
                $ancestors = array_reverse($ancestors);
                foreach ($ancestors as $ancestor_id) {
                    $ancestor = get_term($ancestor_id, 'products-family');
                    if ($ancestor && !is_wp_error($ancestor)) {
                        $path .= $ancestor->slug . '/';
                    }
                }
            }
            $path .= $term->slug;
            
            // Add rewrite rule for this specific term
            add_rewrite_rule(
                '^' . $path . '/?$',
                'index.php?puk_taxonomy_term=' . $term->slug . '&post_type=products',
                'top'
            );
            
            // Add pagination rule
            add_rewrite_rule(
                '^' . $path . '/page/([0-9]+)/?$',
                'index.php?puk_taxonomy_term=' . $term->slug . '&post_type=products&paged=$matches[1]',
                'top'
            );
        }
    }
}
add_action('init', 'puk_woocommerce_style_rewrite_rules');

/**
 * Custom rewrite rules for products with taxonomy hierarchy
 */
function puk_product_rewrite_rules() {
    // Get all products to create specific rules
    $products = get_posts(array(
        'post_type' => 'products',
        'numberposts' => -1,
        'post_status' => 'publish'
    ));
    
    if (!empty($products)) {
        foreach ($products as $product) {
            // Get the primary taxonomy term for this product
            $terms = wp_get_post_terms($product->ID, 'products-family');
            
            if (!empty($terms) && !is_wp_error($terms)) {
                $primary_term = $terms[0]; // Use first term as primary
                
                // Build hierarchical path
                $path = '';
                if ($primary_term->parent != 0) {
                    $parent = get_term($primary_term->parent, 'products-family');
                    if ($parent && !is_wp_error($parent)) {
                        $path = $parent->slug . '/';
                    }
                }
                $path .= $primary_term->slug . '/' . $product->post_name;
                
                // Add rewrite rule for this specific product
                add_rewrite_rule(
                    '^' . $path . '/?$',
                    'index.php?products=' . $product->post_name,
                    'top'
                );
            }
        }
    }
}
add_action('init', 'puk_product_rewrite_rules');

/**
 * Filter product permalink to include taxonomy hierarchy
 */
function puk_product_permalink($permalink, $post) {
    if ($post->post_type === 'products' && $post->post_status === 'publish') {
        // Get the primary taxonomy term for this product
        $terms = wp_get_post_terms($post->ID, 'products-family');
        
        if (!empty($terms) && !is_wp_error($terms)) {
            $primary_term = $terms[0]; // Use first term as primary
            
            // Build hierarchical path - get all ancestors
            $path = '';
            $ancestors = get_ancestors($primary_term->term_id, 'products-family');
            if (!empty($ancestors)) {
                $ancestors = array_reverse($ancestors);
                foreach ($ancestors as $ancestor_id) {
                    $ancestor = get_term($ancestor_id, 'products-family');
                    if ($ancestor && !is_wp_error($ancestor)) {
                        $path .= $ancestor->slug . '/';
                    }
                }
            }
            $path .= $primary_term->slug . '/' . $post->post_name;
            
            // Create new permalink
            $permalink = home_url('/' . $path . '/');
        }
    }
    
    return $permalink;
}
add_filter('post_type_link', 'puk_product_permalink', 10, 2);

/**
 * Handle the taxonomy request like WooCommerce
 */
function puk_handle_taxonomy_request($wp) {
    if (isset($wp->query_vars['puk_taxonomy_term']) && !empty($wp->query_vars['puk_taxonomy_term'])) {
        $term_slug = $wp->query_vars['puk_taxonomy_term'];
        
        // Verify it's a valid term
        $term = get_term_by('slug', $term_slug, 'products-family');
        if ($term && !is_wp_error($term)) {
            // Set proper WordPress query vars
            $wp->query_vars['products-family'] = $term_slug;
            $wp->query_vars['taxonomy'] = 'products-family';
            $wp->query_vars['term'] = $term_slug;
            $wp->query_vars['post_type'] = 'products';
        }
    }
}
add_action('parse_request', 'puk_handle_taxonomy_request');

/**
 * Filter term link to remove taxonomy base completely
 */
function puk_remove_taxonomy_base_completely($url, $term, $taxonomy) {
    if ($taxonomy === 'products-family') {
        // Remove any taxonomy base
        $url = str_replace('/products-family/', '/', $url);
        
        // Build hierarchical path - get all ancestors
        $path = '';
        $ancestors = get_ancestors($term->term_id, $taxonomy);
        if (!empty($ancestors)) {
            $ancestors = array_reverse($ancestors);
            foreach ($ancestors as $ancestor_id) {
                $ancestor = get_term($ancestor_id, $taxonomy);
                if ($ancestor && !is_wp_error($ancestor)) {
                    $path .= $ancestor->slug . '/';
                }
            }
        }
        $path .= $term->slug;
        
        // Create clean URL
        $url = home_url('/' . $path . '/');
    }
    return $url;
}
add_filter('term_link', 'puk_remove_taxonomy_base_completely', 10, 3);

/**
 * Use specific template for products-family taxonomy
 */
function puk_taxonomy_template($template) {
    if (is_tax('products-family')) {
        // Look for taxonomy-products-family.php first, then fall back to archive-products.php
        $specific_template = locate_template(array('taxonomy-products-family.php', 'archive-products.php'));
        if ($specific_template) {
            return $specific_template;
        }
    }
    return $template;
}
add_filter('template_include', 'puk_taxonomy_template');

/**
 * Flush rewrite rules on theme activation or when this file is updated
 */
function puk_flush_rewrite_rules() {
    puk_woocommerce_style_rewrite_rules();
    puk_product_rewrite_rules();
    flush_rewrite_rules();
}
add_action('after_switch_theme', 'puk_flush_rewrite_rules');

// Uncomment the line below once to flush rewrite rules, then comment it back
// add_action('init', 'puk_flush_rewrite_rules');
