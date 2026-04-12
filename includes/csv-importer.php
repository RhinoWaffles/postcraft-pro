<?php
/**
 * CSV Importer: analyse a CSV via Claude, install CPT, import rows, generate dummy data.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ============================================================
// AJAX: Analyse CSV with Claude
// ============================================================

/**
 * AJAX: Accept an uploaded CSV, send headers + sample rows to Claude,
 * return a CPT definition preview (does NOT install yet).
 */
function pcp_ajax_analyse_csv(): void {
	check_ajax_referer( 'pcp_analyse_csv', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'postcraft-pro' ) ), 403 );
		return;
	}

	if ( empty( $_FILES['csv_file']['tmp_name'] ) ) {
		wp_send_json_error( array( 'message' => __( 'No CSV file uploaded.', 'postcraft-pro' ) ) );
		return;
	}

	$tmp = $_FILES['csv_file']['tmp_name'];
	if ( ! is_uploaded_file( $tmp ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid file upload.', 'postcraft-pro' ) ) );
		return;
	}

	// Parse CSV — grab headers + up to 3 sample rows.
	$handle = fopen( $tmp, 'r' );
	if ( ! $handle ) {
		wp_send_json_error( array( 'message' => __( 'Could not read the uploaded file.', 'postcraft-pro' ) ) );
		return;
	}

	$headers     = fgetcsv( $handle );
	$sample_rows = array();
	$row_count   = 0;

	while ( ( $row = fgetcsv( $handle ) ) !== false && $row_count < 3 ) {
		if ( array_filter( $row ) ) { // skip blank rows
			$sample_rows[] = $row;
			$row_count++;
		}
	}

	// Count total data rows (continue reading).
	$total_rows = $row_count;
	while ( fgetcsv( $handle ) !== false ) {
		$total_rows++;
	}
	fclose( $handle );

	if ( empty( $headers ) ) {
		wp_send_json_error( array( 'message' => __( 'CSV file appears to be empty or has no headers.', 'postcraft-pro' ) ) );
		return;
	}

	// Build a readable sample for the AI.
	$sample_text = implode( ', ', $headers ) . "\n";
	foreach ( $sample_rows as $row ) {
		$sample_text .= implode( ', ', $row ) . "\n";
	}

	$system_prompt = 'You are a WordPress developer assistant. When given CSV headers and sample data, respond ONLY with a valid JSON object and nothing else, no markdown, no explanation. The JSON must follow this exact structure: {"cpt_slug": "string max 20 chars lowercase underscores", "cpt_name": "string singular", "cpt_plural": "string plural", "cpt_description": "string", "menu_icon": "string dashicons name like dashicons-admin-users", "column_map": {"csv_header": "field_name_or_taxonomy_slug"}, "taxonomies": [{"slug": "string max 32 chars", "singular": "string", "plural": "string", "hierarchical": boolean}], "fields": [{"key": "string unique field key prefixed with field_", "name": "string lowercase underscores matching column_map values", "label": "string human readable", "type": "string one of: text, textarea, number, email, url, date, select, true_false, image, file, wysiwyg, taxonomy, range, color, time, phone", "required": boolean, "taxonomy_slug": "string only if type is taxonomy - must match a slug in the taxonomies array", "choices": "array of strings only if type is select and you can infer options from data otherwise omit", "default_value": "string or empty"}]}. IMPORTANT TAXONOMY RULES: If a column contains category, type, genre, status, tag, classification, or grouping data (especially if values repeat across rows), map it as type taxonomy. Add a corresponding entry to the taxonomies array. The column_map value for a taxonomy field must be the taxonomy slug. Set hierarchical true for category-style data, false for tag-style. The taxonomies array can be empty if no taxonomy columns are detected. Infer sensible field types from header names and sample values. Use number for prices, counts, measurements. Use true_false for boolean-style columns. Use date for date columns. Use email/url/phone for contact fields.';

	$user_message = "Here are the CSV headers and sample rows:\n\n" . $sample_text . "\nPlease create a WordPress CPT definition for this data.";

	$raw = pcp_call_active_provider_raw( $system_prompt, $user_message );

	if ( is_wp_error( $raw ) ) {
		wp_send_json_error( array( 'message' => $raw->get_error_message() ) );
		return;
	}

	$json_text = trim( $raw );
	$json_text = preg_replace( '/^```(?:json)?\s*/i', '', $json_text );
	$json_text = preg_replace( '/\s*```$/', '', $json_text );

	$definition = json_decode( $json_text, true );
	if ( ! $definition || empty( $definition['cpt_slug'] ) || empty( $definition['fields'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not parse AI response. Please try again.', 'postcraft-pro' ) ) );
		return;
	}

	$definition['source'] = 'csv';

	// Store the raw CSV temporarily so we can import after install.
	$csv_data = array();
	$handle   = fopen( $tmp, 'r' );
	$hdrs     = fgetcsv( $handle ); // skip header row
	while ( ( $row = fgetcsv( $handle ) ) !== false ) {
		if ( array_filter( $row ) ) {
			$csv_data[] = array_combine( $hdrs, $row );
		}
	}
	fclose( $handle );

	// Store CSV data in a transient (10 min TTL) keyed by a hash.
	$csv_key = 'pcp_csv_' . md5( $json_text . time() );
	set_transient( $csv_key, $csv_data, 10 * MINUTE_IN_SECONDS );

	wp_send_json_success(
		array(
			'definition' => $definition,
			'csv_key'    => $csv_key,
			'row_count'  => count( $csv_data ),
		)
	);
}
add_action( 'wp_ajax_pcp_analyse_csv', 'pcp_ajax_analyse_csv' );

// ============================================================
// AJAX: Install CSV CPT + import rows
// ============================================================

/**
 * AJAX: Install the CPT definition from CSV analysis, then import all rows as posts.
 */
function pcp_ajax_install_csv_cpt(): void {
	check_ajax_referer( 'pcp_install_csv_cpt', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'postcraft-pro' ) ), 403 );
		return;
	}

	$raw = isset( $_POST['definition'] ) ? wp_unslash( $_POST['definition'] ) : '';
	$csv_key = sanitize_key( $_POST['csv_key'] ?? '' );

	if ( ! is_string( $raw ) || empty( $raw ) ) {
		wp_send_json_error( array( 'message' => __( 'No definition provided.', 'postcraft-pro' ) ) );
		return;
	}

	$definition = json_decode( $raw, true );
	if ( ! $definition || ! is_array( $definition ) ) {
		wp_send_json_error( array( 'message' => __( 'Invalid definition data.', 'postcraft-pro' ) ) );
		return;
	}

	$definition['source'] = 'csv';

	// Install the CPT.
	$result = pcp_install_cpt( $definition );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		return;
	}

	// Flush rewrite rules so the CPT is available immediately.
	flush_rewrite_rules();

	$imported    = 0;
	$skipped     = 0;
	$column_map  = $definition['column_map'] ?? array();
	$cpt_slug    = sanitize_key( $definition['cpt_slug'] );

	// Build a label→name map from fields for fallback.
	$label_to_name = array();
	foreach ( $definition['fields'] as $field ) {
		$label_to_name[ strtolower( $field['label'] ?? '' ) ] = $field['name'];
	}

	// Build a map of field_name => taxonomy_slug AND taxonomy_slug => taxonomy_slug for taxonomy fields.
	$taxonomy_fields = array();
	foreach ( $definition['fields'] as $field ) {
		if ( ( $field['type'] ?? '' ) === 'taxonomy' && ! empty( $field['taxonomy_slug'] ) ) {
			$tax_slug = sanitize_key( $field['taxonomy_slug'] );
			// Map by field name
			$taxonomy_fields[ sanitize_key( $field['name'] ) ] = $tax_slug;
			// Also map by taxonomy slug directly (in case column_map points to slug)
			$taxonomy_fields[ $tax_slug ] = $tax_slug;
		}
	}

	// Also map any registered taxonomies directly by slug as a fallback.
	foreach ( $definition['taxonomies'] ?? array() as $tax ) {
		$tax_slug = sanitize_key( $tax['slug'] ?? '' );
		if ( ! empty( $tax_slug ) ) {
			$taxonomy_fields[ $tax_slug ] = $tax_slug;
		}
	}

	// Import CSV rows.
	if ( ! empty( $csv_key ) ) {
		$csv_data = get_transient( $csv_key );
		if ( is_array( $csv_data ) ) {
			foreach ( $csv_data as $row ) {
				// Try to find a title column.
				$title = '';
				foreach ( array( 'title', 'name', 'product', 'item', 'car', 'vehicle', 'listing' ) as $candidate ) {
					foreach ( $row as $col => $val ) {
						if ( stripos( $col, $candidate ) !== false && ! empty( $val ) ) {
							$title = sanitize_text_field( $val );
							break 2;
						}
					}
				}
				if ( empty( $title ) ) {
					$title = sanitize_text_field( reset( $row ) ); // first column as fallback
				}

				if ( empty( $title ) ) {
					$skipped++;
					continue;
				}

				$post_id = wp_insert_post(
					array(
						'post_title'  => $title,
						'post_status' => 'publish',
						'post_type'   => $cpt_slug,
					),
					true
				);

				if ( is_wp_error( $post_id ) ) {
					$skipped++;
					continue;
				}

				// Map CSV columns to meta fields or taxonomy terms.
				foreach ( $row as $csv_col => $value ) {
					$field_name = $column_map[ $csv_col ] ?? $label_to_name[ strtolower( $csv_col ) ] ?? sanitize_key( $csv_col );
					if ( empty( $field_name ) || '' === $value ) {
						continue;
					}
					// Check if this field maps to a taxonomy.
					if ( isset( $taxonomy_fields[ $field_name ] ) ) {
						$tax_slug  = $taxonomy_fields[ $field_name ];
						$term_name = sanitize_text_field( $value );
						if ( ! empty( $term_name ) && taxonomy_exists( $tax_slug ) ) {
							$term = term_exists( $term_name, $tax_slug );
							if ( ! $term ) {
								$term = wp_insert_term( $term_name, $tax_slug );
							}
							if ( ! is_wp_error( $term ) ) {
								$term_id = is_array( $term ) ? $term['term_id'] : $term;
								wp_set_object_terms( $post_id, (int) $term_id, $tax_slug, true );
							}
						}
					} elseif ( taxonomy_exists( $field_name ) ) {
						// Direct taxonomy slug match — assign term.
						$term_name = sanitize_text_field( $value );
						if ( ! empty( $term_name ) ) {
							$term = term_exists( $term_name, $field_name );
							if ( ! $term ) {
								$term = wp_insert_term( $term_name, $field_name );
							}
							if ( ! is_wp_error( $term ) ) {
								$term_id = is_array( $term ) ? $term['term_id'] : $term;
								wp_set_object_terms( $post_id, (int) $term_id, $field_name, true );
							}
						}
					} else {
						// Regular meta field.
						update_post_meta( $post_id, $field_name, sanitize_text_field( $value ) );
					}
				}

				$imported++;
			}
			delete_transient( $csv_key );
		}
	}

	$cpt_label = esc_html( $definition['cpt_plural'] ?? $cpt_slug );

	if ( $imported > 0 ) {
		$message = sprintf(
			/* translators: 1: CPT name, 2: imported count */
			__( '"%1$s" installed and %2$d posts imported successfully!', 'postcraft-pro' ),
			$cpt_label,
			$imported
		);
	} else {
		$message = sprintf(
			/* translators: %s: CPT name */
			__( '"%s" installed successfully! No rows were imported.', 'postcraft-pro' ),
			$cpt_label
		);
	}

	wp_send_json_success( array( 'message' => $message, 'imported' => $imported, 'skipped' => $skipped ) );
}
add_action( 'wp_ajax_pcp_install_csv_cpt', 'pcp_ajax_install_csv_cpt' );

// ============================================================
// AJAX: Generate dummy posts via active AI provider
// ============================================================

/**
 * Call any configured AI provider with a system + user prompt, return raw text.
 */
function pcp_call_active_provider_raw( string $system_prompt, string $user_message ): string|\WP_Error {
	$provider = get_option( PCP_OPTION_DEFAULT_PROVIDER, 'claude' );
	$map      = array(
		'claude'     => PCP_OPTION_KEY_CLAUDE,
		'openai'     => PCP_OPTION_KEY_OPENAI,
		'gemini'     => PCP_OPTION_KEY_GEMINI,
		'openrouter' => PCP_OPTION_KEY_OPENROUTER,
	);
	$api_key = get_option( $map[ $provider ] ?? PCP_OPTION_KEY_CLAUDE, '' );

	if ( empty( $api_key ) ) {
		return new \WP_Error( 'no_api_key', sprintf(
			__( 'No API key found for %s. Please save your API key in the AI Generator tab.', 'postcraft-pro' ),
			pcp_provider_label( $provider )
		) );
	}

	switch ( $provider ) {

		case 'openai':
			$response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
				'headers' => array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $api_key ),
				'body'    => wp_json_encode( array(
					'model'      => 'gpt-4o',
					'max_tokens' => 3000,
					'messages'   => array(
						array( 'role' => 'system', 'content' => $system_prompt ),
						array( 'role' => 'user',   'content' => $user_message ),
					),
				) ),
				'timeout' => 60,
			) );
			if ( is_wp_error( $response ) ) return $response;
			if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
				$err = json_decode( wp_remote_retrieve_body( $response ), true );
				return new \WP_Error( 'api_error', $err['error']['message'] ?? 'OpenAI error.' );
			}
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			return $data['choices'][0]['message']['content'] ?? new \WP_Error( 'invalid_response', 'Invalid OpenAI response.' );

		case 'gemini':
			$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode( $api_key );
			$response = wp_remote_post( $url, array(
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array(
					'contents'         => array( array( 'parts' => array( array( 'text' => $system_prompt . "\n\n" . $user_message ) ) ) ),
					'generationConfig' => array( 'maxOutputTokens' => 3000, 'temperature' => 0.2 ),
				) ),
				'timeout' => 60,
			) );
			if ( is_wp_error( $response ) ) return $response;
			if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
				$err = json_decode( wp_remote_retrieve_body( $response ), true );
				return new \WP_Error( 'api_error', $err['error']['message'] ?? 'Gemini error.' );
			}
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			return $data['candidates'][0]['content']['parts'][0]['text'] ?? new \WP_Error( 'invalid_response', 'Invalid Gemini response.' );

		case 'openrouter':
			$model    = get_option( PCP_OPTION_OPENROUTER_MODEL, 'moonshotai/kimi-k2' );
			$response = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', array(
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Authorization' => 'Bearer ' . $api_key,
					'HTTP-Referer'  => get_site_url(),
					'X-Title'       => 'PostCraft Pro',
				),
				'body' => wp_json_encode( array(
					'model'      => $model,
					'max_tokens' => 3000,
					'messages'   => array(
						array( 'role' => 'system', 'content' => $system_prompt ),
						array( 'role' => 'user',   'content' => $user_message ),
					),
				) ),
				'timeout' => 60,
			) );
			if ( is_wp_error( $response ) ) return $response;
			if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
				$err = json_decode( wp_remote_retrieve_body( $response ), true );
				return new \WP_Error( 'api_error', $err['error']['message'] ?? 'OpenRouter error.' );
			}
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			return $data['choices'][0]['message']['content'] ?? new \WP_Error( 'invalid_response', 'Invalid OpenRouter response.' );

		default: // Claude
			$response = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
				'headers' => array(
					'Content-Type'      => 'application/json',
					'x-api-key'         => $api_key,
					'anthropic-version' => '2023-06-01',
				),
				'body' => wp_json_encode( array(
					'model'      => 'claude-sonnet-4-20250514',
					'max_tokens' => 3000,
					'system'     => $system_prompt,
					'messages'   => array( array( 'role' => 'user', 'content' => $user_message ) ),
				) ),
				'timeout' => 60,
			) );
			if ( is_wp_error( $response ) ) return $response;
			if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
				$err = json_decode( wp_remote_retrieve_body( $response ), true );
				return new \WP_Error( 'api_error', $err['error']['message'] ?? 'Claude error.' );
			}
			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			return $data['content'][0]['text'] ?? new \WP_Error( 'invalid_response', 'Invalid Claude response.' );
		}
	}

/**
 * AJAX: Generate 10 realistic dummy posts using the active AI provider.
 */
function pcp_ajax_generate_dummy_posts(): void {
	check_ajax_referer( 'pcp_generate_dummy', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'postcraft-pro' ) ), 403 );
		return;
	}

	$cpt_slug = sanitize_key( $_POST['cpt_slug'] ?? '' );
	if ( empty( $cpt_slug ) ) {
		wp_send_json_error( array( 'message' => __( 'No CPT slug provided.', 'postcraft-pro' ) ) );
		return;
	}

	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );
	if ( ! isset( $installed[ $cpt_slug ] ) ) {
		wp_send_json_error( array( 'message' => __( 'CPT not found.', 'postcraft-pro' ) ) );
		return;
	}

	$record   = $installed[ $cpt_slug ];
	$cpt_name = $record['cpt_plural'] ?? $cpt_slug;
	$fields   = $record['fields'] ?? array();

	$field_summary = array();
	foreach ( $fields as $field ) {
		$entry = $field['name'] . ' (' . $field['type'];
		if ( ! empty( $field['choices'] ) ) {
			$entry .= ', options: ' . implode( '|', $field['choices'] );
		}
		$entry .= ')';
		$field_summary[] = $entry;
	}

	$system_prompt = 'You are a WordPress developer assistant generating realistic dummy data. Respond ONLY with a valid JSON array and nothing else. No markdown, no explanation. Each element is an object with a "title" key (the post title) and one key per field name containing a realistic value appropriate for the field type and context. For select fields use one of the provided options. For true_false fields use 0 or 1. For number fields use a realistic number as a string. For date fields use Y-m-d format. For email fields use a realistic fake email. For url fields use a realistic fake URL.';

	$user_message = sprintf(
		'Generate exactly 10 realistic dummy %s entries. Fields: %s. Return a JSON array of 10 objects.',
		$cpt_name,
		implode( '; ', $field_summary )
	);

	$raw = pcp_call_active_provider_raw( $system_prompt, $user_message );

	if ( is_wp_error( $raw ) ) {
		wp_send_json_error( array( 'message' => $raw->get_error_message() ) );
		return;
	}

	$json_text  = trim( $raw );
	$json_text  = preg_replace( '/^```(?:json)?\s*/i', '', $json_text );
	$json_text  = preg_replace( '/\s*```$/', '', $json_text );
	$posts_data = json_decode( $json_text, true );



	if ( ! is_array( $posts_data ) ) {
		wp_send_json_error( array( 'message' => __( 'Could not parse dummy data from AI response. Please try again.', 'postcraft-pro' ) ) );
		return;
	}

	$created = 0;
	foreach ( $posts_data as $post_data ) {
		if ( ! is_array( $post_data ) ) continue;

		$title = sanitize_text_field( $post_data['title'] ?? ( $cpt_name . ' ' . ( $created + 1 ) ) );
		unset( $post_data['title'] );

		$post_id = wp_insert_post(
			array(
				'post_title'  => $title,
				'post_status' => 'publish',
				'post_type'   => $cpt_slug,
			),
			true
		);

		if ( is_wp_error( $post_id ) ) continue;

		foreach ( $post_data as $meta_key => $meta_value ) {
			$clean_key = sanitize_key( $meta_key );
			if ( ! empty( $clean_key ) ) {
				update_post_meta( $post_id, $clean_key, sanitize_text_field( (string) $meta_value ) );
			}
		}

		$created++;
	}

	wp_send_json_success(
		array(
			'message' => sprintf(
				/* translators: 1: count, 2: CPT name */
				__( '%1$d dummy %2$s posts created successfully!', 'postcraft-pro' ),
				$created,
				esc_html( $cpt_name )
			),
			'created' => $created,
		)
	);
}
add_action( 'wp_ajax_pcp_generate_dummy_posts', 'pcp_ajax_generate_dummy_posts' );
