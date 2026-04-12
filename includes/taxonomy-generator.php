<?php
/**
 * Taxonomy Generator: registers taxonomies for PostCraft Pro CPTs.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register all taxonomies for installed CPTs on init.
 */
function pcp_register_all_taxonomies(): void {
	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );
	if ( empty( $installed ) || ! is_array( $installed ) ) {
		return;
	}
	foreach ( $installed as $record ) {
		if ( is_array( $record ) && ! empty( $record['taxonomies'] ) ) {
			pcp_register_cpt_taxonomies( $record );
		}
	}
}
add_action( 'init', 'pcp_register_all_taxonomies', 6 );

/**
 * Register taxonomies for a single CPT record.
 *
 * @param array $record Installed CPT record.
 */
function pcp_register_cpt_taxonomies( array $record ): void {
	$cpt_slug   = sanitize_key( $record['cpt_slug'] ?? '' );
	$taxonomies = $record['taxonomies'] ?? array();

	if ( empty( $cpt_slug ) || empty( $taxonomies ) ) {
		return;
	}

	foreach ( $taxonomies as $tax ) {
		$tax_slug        = sanitize_key( $tax['slug'] ?? '' );
		$tax_singular    = sanitize_text_field( $tax['singular'] ?? $tax_slug );
		$tax_plural      = sanitize_text_field( $tax['plural'] ?? $tax_singular . 's' );
		$tax_hierarchical = ! empty( $tax['hierarchical'] );

		if ( empty( $tax_slug ) || taxonomy_exists( $tax_slug ) ) {
			continue;
		}

		$labels = array(
			'name'              => $tax_plural,
			'singular_name'     => $tax_singular,
			'search_items'      => 'Search ' . $tax_plural,
			'all_items'         => 'All ' . $tax_plural,
			'parent_item'       => $tax_hierarchical ? 'Parent ' . $tax_singular : null,
			'parent_item_colon' => $tax_hierarchical ? 'Parent ' . $tax_singular . ':' : null,
			'edit_item'         => 'Edit ' . $tax_singular,
			'update_item'       => 'Update ' . $tax_singular,
			'add_new_item'      => 'Add New ' . $tax_singular,
			'new_item_name'     => 'New ' . $tax_singular . ' Name',
			'menu_name'         => $tax_plural,
		);

		register_taxonomy(
			$tax_slug,
			$cpt_slug,
			array(
				'labels'            => $labels,
				'hierarchical'      => $tax_hierarchical,
				'public'            => true,
				'show_ui'           => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => $tax_slug ),
				'show_in_rest'      => true,
			)
		);
	}
}

/**
 * Sanitize an array of taxonomy definitions.
 *
 * @param array $taxonomies Raw taxonomy definitions.
 * @return array Sanitized taxonomy definitions.
 */
function pcp_sanitize_taxonomies( array $taxonomies ): array {
	$sanitized = array();

	foreach ( $taxonomies as $tax ) {
		if ( ! is_array( $tax ) ) {
			continue;
		}

		$slug = sanitize_key( $tax['slug'] ?? '' );
		if ( empty( $slug ) || strlen( $slug ) > 32 ) {
			continue;
		}

		$sanitized[] = array(
			'slug'         => $slug,
			'singular'     => sanitize_text_field( $tax['singular'] ?? $slug ),
			'plural'       => sanitize_text_field( $tax['plural'] ?? $slug . 's' ),
			'hierarchical' => ! empty( $tax['hierarchical'] ),
		);
	}

	return $sanitized;
}
