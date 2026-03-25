<?php
/**
 * CPT Generator: registers all PostCraft Pro CPTs on the init hook.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register all installed CPTs on init.
 */
function pcp_register_all_cpts(): void {
	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );
	if ( empty( $installed ) || ! is_array( $installed ) ) {
		return;
	}
	foreach ( $installed as $record ) {
		if ( is_array( $record ) ) {
			pcp_register_single_cpt( $record );
		}
	}
}
add_action( 'init', 'pcp_register_all_cpts', 5 );

/**
 * Register a single CPT from a stored record.
 *
 * @param array $record Installed CPT record.
 */
function pcp_register_single_cpt( array $record ): void {
	$slug   = sanitize_key( $record['cpt_slug'] ?? '' );
	$name   = sanitize_text_field( $record['cpt_name'] ?? $slug );
	$plural = sanitize_text_field( $record['cpt_plural'] ?? $name . 's' );
	$icon   = sanitize_text_field( $record['menu_icon'] ?? 'dashicons-admin-post' );
	$desc   = sanitize_textarea_field( $record['cpt_description'] ?? '' );

	if ( empty( $slug ) ) {
		return;
	}

	$labels = array(
		'name'                  => $plural,
		'singular_name'         => $name,
		'menu_name'             => $plural,
		'name_admin_bar'        => $name,
		'add_new'               => sprintf(
			/* translators: %s: post type singular name */
			__( 'Add New %s', 'postcraft-pro' ),
			$name
		),
		'add_new_item'          => sprintf(
			/* translators: %s: post type singular name */
			__( 'Add New %s', 'postcraft-pro' ),
			$name
		),
		'new_item'              => sprintf(
			/* translators: %s: post type singular name */
			__( 'New %s', 'postcraft-pro' ),
			$name
		),
		'edit_item'             => sprintf(
			/* translators: %s: post type singular name */
			__( 'Edit %s', 'postcraft-pro' ),
			$name
		),
		'view_item'             => sprintf(
			/* translators: %s: post type singular name */
			__( 'View %s', 'postcraft-pro' ),
			$name
		),
		'all_items'             => sprintf(
			/* translators: %s: post type plural name */
			__( 'All %s', 'postcraft-pro' ),
			$plural
		),
		'search_items'          => sprintf(
			/* translators: %s: post type plural name */
			__( 'Search %s', 'postcraft-pro' ),
			$plural
		),
		'not_found'             => sprintf(
			/* translators: %s: post type plural name */
			__( 'No %s found.', 'postcraft-pro' ),
			strtolower( $plural )
		),
		'not_found_in_trash'    => sprintf(
			/* translators: %s: post type plural name */
			__( 'No %s found in Trash.', 'postcraft-pro' ),
			strtolower( $plural )
		),
		'featured_image'        => sprintf(
			/* translators: %s: post type singular name */
			__( '%s Image', 'postcraft-pro' ),
			$name
		),
		'set_featured_image'    => sprintf(
			/* translators: %s: post type singular name */
			__( 'Set %s image', 'postcraft-pro' ),
			strtolower( $name )
		),
		'remove_featured_image' => sprintf(
			/* translators: %s: post type singular name */
			__( 'Remove %s image', 'postcraft-pro' ),
			strtolower( $name )
		),
		'use_featured_image'    => sprintf(
			/* translators: %s: post type singular name */
			__( 'Use as %s image', 'postcraft-pro' ),
			strtolower( $name )
		),
		'archives'              => sprintf(
			/* translators: %s: post type singular name */
			__( '%s Archives', 'postcraft-pro' ),
			$name
		),
		'insert_into_item'      => sprintf(
			/* translators: %s: post type singular name */
			__( 'Insert into %s', 'postcraft-pro' ),
			strtolower( $name )
		),
		'uploaded_to_this_item' => sprintf(
			/* translators: %s: post type singular name */
			__( 'Uploaded to this %s', 'postcraft-pro' ),
			strtolower( $name )
		),
	);

	$args = array(
		'labels'             => $labels,
		'description'        => $desc,
		'public'             => true,
		'publicly_queryable' => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'query_var'          => true,
		'rewrite'            => array( 'slug' => $slug ),
		'capability_type'    => 'post',
		'has_archive'        => true,
		'hierarchical'       => false,
		'menu_position'      => null,
		'menu_icon'          => $icon,
		'supports'           => array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions' ),
		'show_in_rest'       => true,
	);

	register_post_type( $slug, $args );
}
