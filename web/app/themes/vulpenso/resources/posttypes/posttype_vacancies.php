<?php
function create_vacancy() {
	$post_type = 'vacancy';

	register_post_type( $post_type, [
		'labels' => array(
			'name' => __('Vacatures'),
			'singular_name' => __('Vacature'),
			'add_new' => __('Nieuwe vacature'),
			'add_new_item' => __('Nieuwe vacature'),
			'edit_item' => __('Bewerk vacature'),
			'new_item' => __('Nieuwe vacature'),
			'view_item' => __('Bekijk vacature'),
			'search_items' => __('Zoek vacature'),
			'not_found' =>  __('Geen vacature gevonden'),
			'not_found_in_trash' => __('Geen vacature gevonden'),
			'parent_item_colon' => ''
		),
		'public' => true,
		'has_archive' => false,
		'show_ui' => true,
		'query_var' => true,
		'capability_type' => 'post',
		'hierarchical' => false,
		'show_in_rest' => true,
		'supports' => array( 'editor', 'title', 'revisions', 'page-attributes' ),
		'rewrite' => array( 'slug' => '/vacature', 'with_front' => false ),
		'menu_icon' => 'dashicons-businessperson',
	]);

	flush_rewrite_rules();
}

add_action( 'init', 'create_vacancy' );
