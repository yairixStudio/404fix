<?php
/**
 * Template for displaying 404Fix generated pages
 *
 * This template integrates properly with WordPress themes and page builders.
 * It uses the standard WordPress loop to ensure all theme/plugin scripts
 * are initialized correctly.
 *
 * @package 404Fix
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Get fuzzy match data if available
global $fourohfourfix_fuzzy_match;

get_header();

// Check if we have posts to display
if ( have_posts() ) {
	while ( have_posts() ) {
		the_post();
		
		// Render the 404Fix page content using the existing renderer
		FourOhFourFix_Page_Renderer::output_page_content( $post, $fourohfourfix_fuzzy_match );
	}
}

get_footer();
