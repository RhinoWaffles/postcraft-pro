<?php
/**
 * Installer: handles install and uninstall of generated CPTs.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Install a CPT + SCF field group from a definition array.
 *
 * @param array $definition {
 *     @type string $cpt_slug        Post type slug (max 20 chars).
 *     @type string $cpt_name        Singular label.
 *     @type string $cpt_plural      Plural label.
 *     @type string $cpt_description Description.
 *     @type string $menu_icon       Dashicons class.
 *     @type string $source          'template' or 'ai'.
 *     @type array  $fields          Array of field definitions.
 * }
 * @return bool|\WP_Error True on success, WP_Error on failure.
 */
function pcp_install_cpt( array $definition ): bool|\WP_Error {
	$slug = sanitize_key( $definition['cpt_slug'] ?? '' );
	if ( empty( $slug ) ) {
		return new \WP_Error( 'invalid_slug', __( 'CPT slug is required.', 'postcraft-pro' ) );
	}
	if ( strlen( $slug ) > 20 ) {
		return new \WP_Error( 'slug_too_long', __( 'CPT slug must be 20 characters or fewer.', 'postcraft-pro' ) );
	}

	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );

	if ( isset( $installed[ $slug ] ) ) {
		return new \WP_Error( 'already_installed', __( 'A CPT with this slug is already installed by PostCraft Pro.', 'postcraft-pro' ) );
	}

	$record = array(
		'cpt_slug'        => $slug,
		'cpt_name'        => sanitize_text_field( $definition['cpt_name'] ?? $slug ),
		'cpt_plural'      => sanitize_text_field( $definition['cpt_plural'] ?? $slug ),
		'cpt_description' => sanitize_textarea_field( $definition['cpt_description'] ?? '' ),
		'menu_icon'       => sanitize_text_field( $definition['menu_icon'] ?? 'dashicons-admin-post' ),
		'source'          => in_array( $definition['source'] ?? '', array( 'template', 'ai', 'csv' ), true ) ? $definition['source'] : 'template',
		'date_installed'  => current_time( 'mysql' ),
		'fields'          => pcp_sanitize_fields( $definition['fields'] ?? array() ),
		'taxonomies'      => pcp_sanitize_taxonomies( $definition['taxonomies'] ?? array() ),
	);

	$installed[ $slug ] = $record;
	update_option( PCP_OPTION_INSTALLED_CPTS, $installed );

	// Register CPT immediately so rewrites flush correctly.
	pcp_register_single_cpt( $record );

	// Register taxonomies immediately so term assignment works in the same request.
	if ( ! empty( $record['taxonomies'] ) ) {
		pcp_register_cpt_taxonomies( $record );
	}

	flush_rewrite_rules();

	return true;
}

/**
 * Uninstall a CPT installed by PostCraft Pro.
 *
 * @param string $slug CPT slug to remove.
 * @return bool|\WP_Error True on success, WP_Error on failure.
 */
function pcp_uninstall_cpt( string $slug ): bool|\WP_Error {
	$slug      = sanitize_key( $slug );
	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );

	if ( ! isset( $installed[ $slug ] ) ) {
		return new \WP_Error( 'not_found', __( 'CPT not found in PostCraft Pro records.', 'postcraft-pro' ) );
	}

	unset( $installed[ $slug ] );
	update_option( PCP_OPTION_INSTALLED_CPTS, $installed );

	// Unregister the post type if currently registered.
	if ( post_type_exists( $slug ) ) {
		unregister_post_type( $slug );
	}

	flush_rewrite_rules();

	return true;
}

/**
 * Sanitize an array of field definitions.
 *
 * @param array $fields Raw field definitions.
 * @return array Sanitized field definitions.
 */
function pcp_sanitize_fields( array $fields ): array {
	$allowed_types = array( 'text', 'textarea', 'number', 'email', 'url', 'date', 'select', 'checkbox', 'true_false', 'image', 'file', 'wysiwyg' );
	$sanitized     = array();

	foreach ( $fields as $field ) {
		if ( ! is_array( $field ) ) {
			continue;
		}
		$type = sanitize_key( $field['type'] ?? 'text' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			$type = 'text';
		}

		$clean = array(
			'key'           => sanitize_key( $field['key'] ?? '' ),
			'name'          => sanitize_key( $field['name'] ?? '' ),
			'label'         => sanitize_text_field( $field['label'] ?? '' ),
			'type'          => $type,
			'required'      => ! empty( $field['required'] ),
			'default_value' => sanitize_text_field( $field['default_value'] ?? '' ),
		);

		if ( 'select' === $type && ! empty( $field['choices'] ) && is_array( $field['choices'] ) ) {
			$clean['choices'] = array_map( 'sanitize_text_field', $field['choices'] );
		}

		if ( ! empty( $clean['key'] ) && ! empty( $clean['name'] ) ) {
			$sanitized[] = $clean;
		}
	}

	return $sanitized;
}



/**
 * Update the taxonomies for an installed CPT.
 *
 * @param string $slug       CPT slug.
 * @param array  $taxonomies New complete taxonomies array.
 * @return bool|\WP_Error True on success, WP_Error on failure.
 */
function pcp_update_cpt_taxonomies( string $slug, array $taxonomies ): bool|\WP_Error {
	$slug      = sanitize_key( $slug );
	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );

	if ( ! isset( $installed[ $slug ] ) ) {
		return new \WP_Error( 'not_found', __( 'CPT not found.', 'postcraft-pro' ) );
	}

	$installed[ $slug ]['taxonomies'] = pcp_sanitize_taxonomies( $taxonomies );
	update_option( PCP_OPTION_INSTALLED_CPTS, $installed );

	return true;
}
