<?php
/**
 * AI Generator: multi-provider LLM integration for PostCraft Pro.
 * Supports Anthropic Claude, OpenAI, and Google Gemini.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Option keys for each provider's API key.
if ( ! defined( 'PCP_OPTION_KEY_CLAUDE' ) )        define( 'PCP_OPTION_KEY_CLAUDE',        'pcp_claude_api_key' );
if ( ! defined( 'PCP_OPTION_KEY_OPENAI' ) )        define( 'PCP_OPTION_KEY_OPENAI',        'pcp_openai_api_key' );
if ( ! defined( 'PCP_OPTION_KEY_GEMINI' ) )        define( 'PCP_OPTION_KEY_GEMINI',        'pcp_gemini_api_key' );
if ( ! defined( 'PCP_OPTION_KEY_OPENROUTER' ) )    define( 'PCP_OPTION_KEY_OPENROUTER',    'pcp_openrouter_api_key' );
if ( ! defined( 'PCP_OPTION_OPENROUTER_MODEL' ) )  define( 'PCP_OPTION_OPENROUTER_MODEL',  'pcp_openrouter_model' );
if ( ! defined( 'PCP_OPTION_DEFAULT_PROVIDER' ) )  define( 'PCP_OPTION_DEFAULT_PROVIDER',  'pcp_default_provider' );

// ============================================================
// Shared system prompt
// ============================================================

function pcp_get_system_prompt(): string {
	return 'You are a WordPress developer assistant. When given a description of a post type, respond ONLY with a valid JSON object and nothing else, no markdown, no explanation. The JSON must follow this exact structure: {"cpt_slug": "string max 20 chars lowercase underscores", "cpt_name": "string singular", "cpt_plural": "string plural", "cpt_description": "string", "menu_icon": "string dashicons name like dashicons-admin-users", "taxonomies": [{"slug": "string max 32 chars lowercase underscores", "singular": "string", "plural": "string", "hierarchical": boolean}], "fields": [{"key": "string unique field key prefixed with field_", "name": "string lowercase underscores", "label": "string human readable", "type": "string one of: text, textarea, number, email, url, date, select, true_false, image, file, wysiwyg, repeater, phone, color, time, range", "required": boolean, "choices": "array of strings only if type is select, otherwise omit", "default_value": "string or empty", "sub_fields": "array of field objects (same structure, no nesting) only if type is repeater, otherwise omit"}]}. Use repeater type when a field logically contains multiple rows of structured data, for example opening_hours with day/open/close, pricing_tiers with name/price/description, or team_members with name/role/bio. Sub-fields support all types except repeater. The taxonomies array should include relevant filterable categories for this post type. Use hierarchical: true for category-like taxonomies, false for tag-like ones. Omit taxonomies array if none are appropriate.';
}

// ============================================================
// Provider router
// ============================================================

function pcp_provider_label( string $provider ): string {
	return match ( $provider ) {
		'openai'      => 'OpenAI',
		'gemini'      => 'Google Gemini',
		'openrouter'  => 'OpenRouter',
		default       => 'Claude',
	};
}

function pcp_call_ai_provider( string $description, string $provider, string $api_key ): array|\WP_Error {
	if ( empty( $description ) ) {
		return new \WP_Error( 'empty_description', __( 'Please provide a description of your post type.', 'postcraft-pro' ) );
	}
	if ( empty( $api_key ) ) {
		return new \WP_Error( 'no_api_key', sprintf(
			__( '%s API key is required. Please save your API key first.', 'postcraft-pro' ),
			pcp_provider_label( $provider )
		) );
	}
	return match ( $provider ) {
		'openai'     => pcp_call_openai( $description, $api_key ),
		'gemini'     => pcp_call_gemini( $description, $api_key ),
		'openrouter' => pcp_call_openrouter( $description, $api_key ),
		default      => pcp_call_claude( $description, $api_key ),
	};
}

// ============================================================
// Parse + validate shared response
// ============================================================

function pcp_parse_ai_response( string $raw_text ): array|\WP_Error {
	$json_text = trim( $raw_text );
	$json_text = preg_replace( '/^```(?:json)?\s*/i', '', $json_text );
	$json_text = preg_replace( '/\s*```$/m', '', $json_text );
	$json_text = trim( $json_text );

	$definition = json_decode( $json_text, true );
	if ( ! $definition || ! is_array( $definition ) ) {
		return new \WP_Error( 'json_parse_error', __( 'Could not parse the AI response as JSON. Please try again.', 'postcraft-pro' ) );
	}

	foreach ( array( 'cpt_slug', 'cpt_name', 'cpt_plural', 'fields' ) as $key ) {
		if ( empty( $definition[ $key ] ) ) {
			return new \WP_Error( 'missing_field', sprintf( __( 'AI response is missing required field: %s', 'postcraft-pro' ), $key ) );
		}
	}

	$definition['source'] = 'ai';
	return $definition;
}

// ============================================================
// Claude
// ============================================================

function pcp_call_claude( string $description, string $api_key ): array|\WP_Error {
	$response = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
		'headers' => array(
			'Content-Type'      => 'application/json',
			'x-api-key'         => $api_key,
			'anthropic-version' => '2023-06-01',
		),
		'body' => wp_json_encode( array(
			'model'      => 'claude-sonnet-4-20250514',
			'max_tokens' => 2000,
			'system'     => pcp_get_system_prompt(),
			'messages'   => array( array( 'role' => 'user', 'content' => $description ) ),
		) ),
		'timeout' => 60,
	) );

	if ( is_wp_error( $response ) ) return $response;

	$status = wp_remote_retrieve_response_code( $response );
	$raw    = wp_remote_retrieve_body( $response );

	if ( 200 !== $status ) {
		$err = json_decode( $raw, true );
		return new \WP_Error( 'api_error', $err['error']['message'] ?? "Claude API returned HTTP $status." );
	}

	$data = json_decode( $raw, true );
	if ( ! isset( $data['content'][0]['text'] ) ) {
		return new \WP_Error( 'invalid_response', __( 'Invalid response from Claude API.', 'postcraft-pro' ) );
	}

	return pcp_parse_ai_response( $data['content'][0]['text'] );
}

// ============================================================
// OpenAI
// ============================================================

function pcp_call_openai( string $description, string $api_key ): array|\WP_Error {
	$response = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
		'headers' => array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $api_key,
		),
		'body' => wp_json_encode( array(
			'model'      => 'gpt-4o',
			'max_tokens' => 2000,
			'messages'   => array(
				array( 'role' => 'system', 'content' => pcp_get_system_prompt() ),
				array( 'role' => 'user',   'content' => $description ),
			),
		) ),
		'timeout' => 60,
	) );

	if ( is_wp_error( $response ) ) return $response;

	$status = wp_remote_retrieve_response_code( $response );
	$raw    = wp_remote_retrieve_body( $response );

	if ( 200 !== $status ) {
		$err = json_decode( $raw, true );
		return new \WP_Error( 'api_error', $err['error']['message'] ?? "OpenAI API returned HTTP $status." );
	}

	$data = json_decode( $raw, true );
	if ( ! isset( $data['choices'][0]['message']['content'] ) ) {
		return new \WP_Error( 'invalid_response', __( 'Invalid response from OpenAI API.', 'postcraft-pro' ) );
	}

	return pcp_parse_ai_response( $data['choices'][0]['message']['content'] );
}

// ============================================================
// Google Gemini
// ============================================================

function pcp_call_gemini( string $description, string $api_key ): array|\WP_Error {
	$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . urlencode( $api_key );

	$response = wp_remote_post( $url, array(
		'headers' => array( 'Content-Type' => 'application/json' ),
		'body'    => wp_json_encode( array(
			'contents' => array( array(
				'parts' => array( array( 'text' => pcp_get_system_prompt() . "\n\n" . $description ) ),
			) ),
			'generationConfig' => array( 'maxOutputTokens' => 2000, 'temperature' => 0.2 ),
		) ),
		'timeout' => 60,
	) );

	if ( is_wp_error( $response ) ) return $response;

	$status = wp_remote_retrieve_response_code( $response );
	$raw    = wp_remote_retrieve_body( $response );

	if ( 200 !== $status ) {
		$err = json_decode( $raw, true );
		return new \WP_Error( 'api_error', $err['error']['message'] ?? "Gemini API returned HTTP $status." );
	}

	$data = json_decode( $raw, true );
	if ( ! isset( $data['candidates'][0]['content']['parts'][0]['text'] ) ) {
		return new \WP_Error( 'invalid_response', __( 'Invalid response from Gemini API.', 'postcraft-pro' ) );
	}

	return pcp_parse_ai_response( $data['candidates'][0]['content']['parts'][0]['text'] );
}

// ============================================================
// OpenRouter (OpenAI-compatible, access to 100s of models)
// ============================================================

function pcp_call_openrouter( string $description, string $api_key ): array|\WP_Error {
	$response = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', array(
		'headers' => array(
			'Content-Type'  => 'application/json',
			'Authorization' => 'Bearer ' . $api_key,
			'HTTP-Referer'  => get_site_url(),
			'X-Title'       => 'PostCraft Pro',
		),
		'body' => wp_json_encode( array(
			'model'      => get_option( PCP_OPTION_OPENROUTER_MODEL, 'moonshotai/kimi-k2' ),
			'max_tokens' => 2000,
			'messages'   => array(
				array( 'role' => 'system', 'content' => pcp_get_system_prompt() ),
				array( 'role' => 'user',   'content' => $description ),
			),
		) ),
		'timeout' => 60,
	) );

	if ( is_wp_error( $response ) ) return $response;

	$status = wp_remote_retrieve_response_code( $response );
	$raw    = wp_remote_retrieve_body( $response );

	if ( 200 !== $status ) {
		$err = json_decode( $raw, true );
		return new \WP_Error( 'api_error', $err['error']['message'] ?? "OpenRouter API returned HTTP $status." );
	}

	$data = json_decode( $raw, true );
	if ( ! isset( $data['choices'][0]['message']['content'] ) ) {
		return new \WP_Error( 'invalid_response', __( 'Invalid response from OpenRouter API.', 'postcraft-pro' ) );
	}

	return pcp_parse_ai_response( $data['choices'][0]['message']['content'] );
}

// ============================================================

function pcp_ajax_save_api_key(): void {
	check_ajax_referer( 'pcp_save_api_key', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); return; }

	$provider = sanitize_key( $_POST['provider'] ?? 'claude' );
	$api_key  = sanitize_text_field( $_POST['api_key'] ?? '' );
	$map      = array( 'claude' => PCP_OPTION_KEY_CLAUDE, 'openai' => PCP_OPTION_KEY_OPENAI, 'gemini' => PCP_OPTION_KEY_GEMINI, 'openrouter' => PCP_OPTION_KEY_OPENROUTER );

	if ( ! isset( $map[ $provider ] ) ) { wp_send_json_error( array( 'message' => 'Unknown provider.' ) ); return; }

	update_option( $map[ $provider ], $api_key );
	update_option( PCP_OPTION_DEFAULT_PROVIDER, $provider );

	// Save OpenRouter model if provided.
	if ( 'openrouter' === $provider && ! empty( $_POST['openrouter_model'] ) ) {
		update_option( PCP_OPTION_OPENROUTER_MODEL, sanitize_text_field( $_POST['openrouter_model'] ) );
	}
	wp_send_json_success( array( 'message' => pcp_provider_label( $provider ) . ' API key saved.' ) );
}
add_action( 'wp_ajax_pcp_save_api_key', 'pcp_ajax_save_api_key' );

function pcp_ajax_generate_cpt(): void {
	check_ajax_referer( 'pcp_generate_cpt', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); return; }

	$description = sanitize_textarea_field( $_POST['description'] ?? '' );
	$provider    = sanitize_key( $_POST['provider'] ?? get_option( PCP_OPTION_DEFAULT_PROVIDER, 'claude' ) );
	$map         = array( 'claude' => PCP_OPTION_KEY_CLAUDE, 'openai' => PCP_OPTION_KEY_OPENAI, 'gemini' => PCP_OPTION_KEY_GEMINI, 'openrouter' => PCP_OPTION_KEY_OPENROUTER );
	$api_key     = get_option( $map[ $provider ] ?? PCP_OPTION_KEY_CLAUDE, '' );

	$result = pcp_call_ai_provider( $description, $provider, $api_key );
	if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); return; }
	wp_send_json_success( array( 'definition' => $result ) );
}
add_action( 'wp_ajax_pcp_generate_cpt', 'pcp_ajax_generate_cpt' );

function pcp_ajax_install_ai_cpt(): void {
	check_ajax_referer( 'pcp_install_ai_cpt', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); return; }

	$raw = isset( $_POST['definition'] ) ? wp_unslash( $_POST['definition'] ) : '';
	if ( empty( $raw ) ) { wp_send_json_error( array( 'message' => 'No definition provided.' ) ); return; }

	$definition = json_decode( $raw, true );
	if ( ! $definition ) { wp_send_json_error( array( 'message' => 'Invalid definition data.' ) ); return; }

	$definition['source'] = 'ai';
	$result = pcp_install_cpt( $definition );
	if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); return; }
	wp_send_json_success( array( 'message' => sprintf( '"%s" installed successfully!', esc_html( $definition['cpt_name'] ?? $definition['cpt_slug'] ) ) ) );
}
add_action( 'wp_ajax_pcp_install_ai_cpt', 'pcp_ajax_install_ai_cpt' );

function pcp_ajax_uninstall_cpt(): void {
	check_ajax_referer( 'pcp_uninstall_cpt', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); return; }

	$result = pcp_uninstall_cpt( sanitize_key( $_POST['cpt_slug'] ?? '' ) );
	if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); return; }
	wp_send_json_success( array( 'message' => 'CPT uninstalled successfully.' ) );
}
add_action( 'wp_ajax_pcp_uninstall_cpt', 'pcp_ajax_uninstall_cpt' );

function pcp_ajax_update_fields(): void {
	check_ajax_referer( 'pcp_update_fields', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); return; }

	$slug   = sanitize_key( $_POST['cpt_slug'] ?? '' );
	$fields = json_decode( isset( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : '[]', true );
	if ( empty( $slug ) || ! is_array( $fields ) ) { wp_send_json_error( array( 'message' => 'Invalid data.' ) ); return; }

	$result = pcp_update_cpt_fields( $slug, $fields );
	if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); return; }
	wp_send_json_success( array( 'message' => 'Fields updated. Reload the page to see changes on edit screens.' ) );
}
add_action( 'wp_ajax_pcp_update_fields', 'pcp_ajax_update_fields' );

function pcp_ajax_update_taxonomies(): void {
	check_ajax_referer( 'pcp_update_taxonomies', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 ); return; }

	$slug       = sanitize_key( $_POST['cpt_slug'] ?? '' );
	$taxonomies = json_decode( isset( $_POST['taxonomies'] ) ? wp_unslash( $_POST['taxonomies'] ) : '[]', true );
	if ( empty( $slug ) || ! is_array( $taxonomies ) ) { wp_send_json_error( array( 'message' => 'Invalid data.' ) ); return; }

	$result = pcp_update_cpt_taxonomies( $slug, $taxonomies );
	if ( is_wp_error( $result ) ) { wp_send_json_error( array( 'message' => $result->get_error_message() ) ); return; }
	wp_send_json_success( array( 'message' => 'Taxonomies updated. Reload the page to see changes.' ) );
}
add_action( 'wp_ajax_pcp_update_taxonomies', 'pcp_ajax_update_taxonomies' );
