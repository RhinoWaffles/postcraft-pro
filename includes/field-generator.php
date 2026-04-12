<?php
/**
 * Field Generator: registers SCF (ACF) field groups for PostCraft Pro CPTs.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register all SCF field groups for installed CPTs.
 */
function pcp_register_all_field_groups(): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );
	if ( empty( $installed ) || ! is_array( $installed ) ) {
		return;
	}

	foreach ( $installed as $record ) {
		if ( is_array( $record ) ) {
			pcp_register_field_group( $record );
		}
	}
}
add_action( 'acf/init', 'pcp_register_all_field_groups' );

/**
 * Register a single SCF field group from a CPT record.
 *
 * @param array $record Installed CPT record.
 */
function pcp_register_field_group( array $record ): void {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}

	$slug   = sanitize_key( $record['cpt_slug'] ?? '' );
	$name   = sanitize_text_field( $record['cpt_name'] ?? $slug );
	$fields = $record['fields'] ?? array();

	if ( empty( $slug ) || empty( $fields ) ) {
		return;
	}

	$group_key  = 'group_pcp_' . $slug;
	$acf_fields = array();

	foreach ( $fields as $field ) {
		$acf_field = pcp_build_acf_field( $field, $slug, $group_key );
		if ( $acf_field ) {
			$acf_fields[] = $acf_field;
		}
	}

	if ( empty( $acf_fields ) ) {
		return;
	}

	acf_add_local_field_group( array(
		'key'                   => $group_key,
		'title'                 => sprintf( __( '%s Details', 'postcraft-pro' ), $name ),
		'fields'                => $acf_fields,
		'location'              => array( array( array(
			'param'    => 'post_type',
			'operator' => '==',
			'value'    => $slug,
		) ) ),
		'menu_order'            => 0,
		'position'              => 'normal',
		'style'                 => 'default',
		'label_placement'       => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen'        => '',
		'active'                => true,
		'description'           => sprintf( __( 'Custom fields for %s (managed by PostCraft Pro)', 'postcraft-pro' ), $name ),
	) );
}

/**
 * Build an ACF field array from a PostCraft Pro field definition.
 *
 * @param array  $field      Field definition.
 * @param string $cpt_slug   CPT slug for key namespacing.
 * @param string $parent_key Parent group or repeater key.
 * @return array|null ACF field array or null if invalid.
 */
function pcp_build_acf_field( array $field, string $cpt_slug, string $parent_key ): ?array {
	$name  = sanitize_key( $field['name'] ?? '' );
	$type  = sanitize_key( $field['type'] ?? 'text' );
	$label = sanitize_text_field( $field['label'] ?? $name );

	if ( empty( $name ) ) {
		return null;
	}

	$field_key = 'field_pcp_' . $cpt_slug . '_' . $name;

	$acf_field = array(
		'key'           => $field_key,
		'parent'        => $parent_key,
		'label'         => $label,
		'name'          => $name,
		'type'          => $type,
		'required'      => ! empty( $field['required'] ) ? 1 : 0,
		'default_value' => sanitize_text_field( $field['default_value'] ?? '' ),
		'wrapper'       => array( 'width' => '', 'class' => '', 'id' => '' ),
	);

	switch ( $type ) {

		case 'repeater':
			$acf_field['layout']        = 'table';
			$acf_field['min']           = 0;
			$acf_field['max']           = 0;
			$acf_field['button_label']  = __( 'Add Row', 'postcraft-pro' );
			$acf_field['collapsed']     = '';
			// Remove default_value — repeaters don't use it.
			unset( $acf_field['default_value'] );

			$sub_fields = array();
			foreach ( $field['sub_fields'] ?? array() as $sub ) {
				$built = pcp_build_acf_field( $sub, $cpt_slug . '_' . $name, $field_key );
				if ( $built ) {
					$sub_fields[] = $built;
				}
			}
			$acf_field['sub_fields'] = $sub_fields;
			break;

		case 'select':
			$choices_raw = $field['choices'] ?? array();
			$choices     = array();
			foreach ( $choices_raw as $choice ) {
				$c           = sanitize_text_field( $choice );
				$choices[$c] = $c;
			}
			$acf_field['choices']      = $choices;
			$acf_field['allow_null']   = 1;
			$acf_field['multiple']     = 0;
			$acf_field['ui']           = 0;
			$acf_field['return_format'] = 'value';
			break;

		case 'textarea':
			$acf_field['rows']      = 4;
			$acf_field['new_lines'] = 'wpautop';
			break;

		case 'number':
			$acf_field['min']  = '';
			$acf_field['max']  = '';
			$acf_field['step'] = '';
			break;

		case 'date':
			$acf_field['display_format'] = 'd/m/Y';
			$acf_field['return_format']  = 'Y-m-d';
			$acf_field['first_day']      = 1;
			break;

		case 'image':
			$acf_field['return_format'] = 'array';
			$acf_field['preview_size']  = 'medium';
			$acf_field['library']       = 'all';
			break;

		case 'file':
			$acf_field['return_format'] = 'array';
			$acf_field['library']       = 'all';
			break;

		case 'wysiwyg':
			$acf_field['tabs']         = 'all';
			$acf_field['toolbar']      = 'full';
			$acf_field['media_upload'] = 1;
			break;

		case 'checkbox':
			// checkbox requires choices array — convert to true_false.
			$acf_field['type']          = 'true_false';
			$acf_field['default_value'] = 0;
			$acf_field['ui']            = 0;
			break;

		case 'true_false':
			$acf_field['default_value'] = 0;
			$acf_field['ui']            = 0;
			break;

		case 'taxonomy':
			// Taxonomy fields are handled via wp_set_object_terms() — not stored as SCF meta.
			return null;

		case 'phone':
			$acf_field['type'] = 'text';
			break;

		case 'range':
			$acf_field['type'] = 'number';
			break;

		case 'color':
			$acf_field['type'] = 'color_picker';
			break;

		case 'time':
			$acf_field['type'] = 'time_picker';
			break;
	}

	return $acf_field;
}

/**
 * Update the fields for an installed CPT.
 *
 * @param string $cpt_slug CPT slug.
 * @param array  $fields   New fields array.
 * @return true|\WP_Error
 */
function pcp_update_cpt_fields( string $cpt_slug, array $fields ): bool|\WP_Error {
	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );

	if ( ! isset( $installed[ $cpt_slug ] ) ) {
		return new \WP_Error( 'not_found', __( 'CPT not found.', 'postcraft-pro' ) );
	}

	$installed[ $cpt_slug ]['fields'] = $fields;
	update_option( PCP_OPTION_INSTALLED_CPTS, $installed );
	return true;
}
