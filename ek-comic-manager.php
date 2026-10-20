<?php
/**
 * Plugin Name:       EK Comic Manager
 * Description:       Comic structure manager for Cascade.
 * Version:           1.1.0
 * Author:            Ev Karman
 * License:           GPLv2 or later
 */

// Prevent direct access to the file for security
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Creates a custom Comic post type. Part of the Volume -> Chapter -> [Page] structure.
function ek_register_comic_post_type() {
    $args = array(
        'labels' => array(
            'name'=> 'Comics',
            'singular_name' => 'Comic',
            'menu_name'     => 'Comics',
            'add_new'       => 'Add New',
            'add_new_item'  => 'New Comic Page',
            'new_item'      => 'New Comic Page',
            'edit_item'     => 'Edit Comic Page',
            'view_item'     => 'View Comic Page',
            'all_items'     => 'All Comic Pages',
        ),
        'public'            => true,
        'has_archive' => 'comics',
        'show_in_rest' => true,
        'rewrite' => array( 'slug' => 'comic/%chapter_title%'),
        'supports' => array( 'title', 'author', 'comments', 'thumbnail' )
    );

    register_post_type( 'comic', $args );
}
add_action( 'init', 'ek_register_comic_post_type' );

// Creates a taxonomy for Volumes & Chapters. Part of the [Volume] -> [Chapter] -> Page structure.
function ek_create_comic_hierarchy_taxonomy() {
    $labels = array(
        'name'              => _x( 'Comic Structures', 'taxonomy general name' ),
        'singular_name'     => _x( 'Comic Structure', 'taxonomy singular name' ),
        'search_items'      => __( 'Search Structure' ),
        'all_items'         => __( 'All Structures' ),
        'parent_item'       => __( 'Parent Series/Volume/Chapter' ),
        'parent_item_colon' => __( 'Parent Series/Volume/Chapter:' ),
        'edit_item'         => __( 'Edit Structure' ),
        'update_item'       => __( 'Update Structure' ),
        'add_new_item'      => __( 'Add New Series, Volume, or Chapter' ),
        'new_item_name'     => __( 'New Structure Name' ),
        'menu_name'         => __( 'Comic Structure' ),
    );

    $args = array(
        'hierarchical'      => true,
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'rewrite'           => array( 'slug' => 'comic-structure', 'with_front' => false )
    );

    register_taxonomy( 'comic_structure', array( 'comic' ), $args );
}
add_action( 'init', 'ek_create_comic_hierarchy_taxonomy', 0 );

// Replaces the placeholder slug in Comic posts with the comic page's chapter, i.e. /natural-predator/page-1
function ek_add_chapter_to_permalink($post_link, $post) {
    if ($post->post_type === 'comic') {
        // Fetch terms attached to this specific post
        $terms = wp_get_post_terms($post->ID, 'comic_structure');
        
        if (!empty($terms) && !is_wp_error($terms)) {
            // Use the slug of the first assigned term
            $post_link = str_replace('%chapter_title%', array_last($terms)->slug, $post_link);
        } else {
            // Fallback if no term is selected
            $post_link = str_replace('%chapter_title%', 'uncategorized', $post_link);
        }
    }
    return $post_link;
}
add_filter('post_type_link', 'ek_add_chapter_to_permalink', 10, 2);

function add_chapter_rewrite_rules() {
    add_rewrite_rule(
        '^comic/([^/]+)/([^/]+)/?$',
        'index.php?post_type=comic&chapter_title=$matches[1]&name=$matches[2]',
        'top'
    );
}
add_action('init', 'add_chapter_rewrite_rules');