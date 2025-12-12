
/**
 * Check if ACF repeater field is empty or not
 *
 * @param string $field_name The name of the ACF repeater field
 * @param int $post_id Optional. The post ID to check against. Defaults to current post.
 * @return bool True if field has values, false if empty
 */
function is_array_empty($field_name, $post_id = null) {
    // If no post ID provided, use current post
    if ($post_id === null) {
        $post_id = get_the_ID();
    }
    
    // Check if the repeater field exists and has rows
    if (have_rows($field_name, $post_id)) {
        return false; // Not empty - has rows
    }
    return true; // Empty - no rows
}


/*
USAGE EXAMPLES:

1. Basic usage with current post:
   if (!is_array_empty('team_members')) {
       echo '<div class="team-section">';
       while (have_rows('team_members')) {
           the_row();
           $name = get_sub_field('name');
           $position = get_sub_field('position');
           echo '<div class="team-member">';
           echo '<h3>' . esc_html($name) . '</h3>';
           echo '<p>' . esc_html($position) . '</p>';
           echo '</div>';
       }
       echo '</div>';
   }

2. Usage with specific post ID:
   if (!is_array_empty('gallery_images', 123)) {
       // Display gallery for post ID 123
       while (have_rows('gallery_images', 123)) {
           the_row();
           $image = get_sub_field('image');
           echo '<img src="' . esc_url($image['url']) . '" alt="' . esc_attr($image['alt']) . '">';
       }
   }

3. Conditional display with fallback:
   if (!is_array_empty('testimonials')) {
       echo '<section class="testimonials">';
       while (have_rows('testimonials')) {
           the_row();
           echo '<blockquote>' . get_sub_field('testimonial_text') . '</blockquote>';
           echo '<cite>' . get_sub_field('client_name') . '</cite>';
       }
       echo '</section>';
   } else {
       echo '<p>No testimonials available at this time.</p>';
   }

4. Multiple repeater checks:
   $has_services = !is_array_empty('services');
   $has_portfolio = !is_array_empty('portfolio_items');
   
   if ($has_services || $has_portfolio) {
       echo '<div class="content-wrapper">';
       if ($has_services) {
           // Display services
       }
       if ($has_portfolio) {
           // Display portfolio items
       }
       echo '</div>';
   }
*/
