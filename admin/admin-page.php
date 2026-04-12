<?php
/**
 * Admin Page: main UI for PostCraft Pro.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the top-level admin menu.
 */
function pcp_register_admin_menu(): void {
	add_menu_page(
		__( 'PostCraft Pro', 'postcraft-pro' ),
		__( 'PostCraft Pro', 'postcraft-pro' ),
		'manage_options',
		'postcraft-pro',
		'pcp_render_admin_page',
		'dashicons-hammer',
		58
	);
}
add_action( 'admin_menu', 'pcp_register_admin_menu' );

/**
 * Enqueue admin assets on the PostCraft Pro page.
 *
 * @param string $hook Current admin page hook.
 */
function pcp_enqueue_admin_assets( string $hook ): void {
	if ( 'toplevel_page_postcraft-pro' !== $hook ) {
		return;
	}

	// Prevent SCF/ACF admin JS from crashing on our page when no field groups exist.
	add_action( 'admin_print_scripts', static function() {
		foreach ( array( 'acf-input', 'acf', 'scf-input', 'scf', 'acf-pro', 'advanced-custom-fields' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
	}, 99 );

	wp_enqueue_style(
		'pcp-admin',
		PCP_PLUGIN_URL . 'admin/admin.css',
		array(),
		PCP_VERSION
	);

	wp_enqueue_script(
		'pcp-admin',
		PCP_PLUGIN_URL . 'admin/admin.js',
		array(),
		PCP_VERSION,
		true
	);

	wp_localize_script(
		'pcp-admin',
		'pcpData',
		array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'nonces'           => array(
				'installTemplate' => wp_create_nonce( 'pcp_install_template' ),
				'saveApiKey'      => wp_create_nonce( 'pcp_save_api_key' ),
				'generateCpt'     => wp_create_nonce( 'pcp_generate_cpt' ),
				'installAiCpt'    => wp_create_nonce( 'pcp_install_ai_cpt' ),
				'uninstallCpt'    => wp_create_nonce( 'pcp_uninstall_cpt' ),
				'analyseCsv'      => wp_create_nonce( 'pcp_analyse_csv' ),
				'installCsvCpt'   => wp_create_nonce( 'pcp_install_csv_cpt' ),
				'generateDummy'   => wp_create_nonce( 'pcp_generate_dummy' ),
				'updateFields'    => wp_create_nonce( 'pcp_update_fields' ),
				'updateTaxonomies'=> wp_create_nonce( 'pcp_update_taxonomies' ),
			),
			'i18n'             => array(
				'installing'        => __( 'Installing…', 'postcraft-pro' ),
				'generating'        => __( 'Generating…', 'postcraft-pro' ),
				'saving'            => __( 'Saving…', 'postcraft-pro' ),
				'analysing'         => __( 'Analysing CSV…', 'postcraft-pro' ),
				'importing'         => __( 'Installing & Importing…', 'postcraft-pro' ),
				'generatingDummy'   => __( 'Generating dummy data…', 'postcraft-pro' ),
				'confirmUninstall'  => __( 'Are you sure you want to uninstall this CPT? This cannot be undone.', 'postcraft-pro' ),
				'uninstalling'      => __( 'Uninstalling…', 'postcraft-pro' ),
				'viewFields'        => __( 'View Fields', 'postcraft-pro' ),
				'hideFields'        => __( 'Hide Fields', 'postcraft-pro' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'pcp_enqueue_admin_assets' );

/**
 * Render the main admin page.
 */
function pcp_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'postcraft-pro' ) );
	}

	$active_tab = sanitize_key( $_GET['tab'] ?? 'templates' );
	if ( ! in_array( $active_tab, array( 'templates', 'ai-generator', 'import', 'manage' ), true ) ) {
		$active_tab = 'templates';
	}
	?>
	<div class="wrap pcp-wrap">
		<div class="pcp-header">
			<span class="dashicons dashicons-hammer pcp-header-icon"></span>
			<h1><?php esc_html_e( 'PostCraft Pro', 'postcraft-pro' ); ?></h1>
			<p class="pcp-tagline"><?php esc_html_e( 'Custom Post Type &amp; Field Generator', 'postcraft-pro' ); ?></p>
		</div>

		<nav class="pcp-tabs nav-tab-wrapper" id="pcp-tabs">
			<a href="#" class="nav-tab <?php echo 'templates' === $active_tab ? 'nav-tab-active' : ''; ?>" data-tab="templates">
				<span class="dashicons dashicons-grid-view"></span>
				<?php esc_html_e( 'Templates', 'postcraft-pro' ); ?>
			</a>
			<a href="#" class="nav-tab <?php echo 'ai-generator' === $active_tab ? 'nav-tab-active' : ''; ?>" data-tab="ai-generator">
				<span class="dashicons dashicons-superhero-alt"></span>
				<?php esc_html_e( 'AI Generator', 'postcraft-pro' ); ?>
			</a>
			<a href="#" class="nav-tab <?php echo 'import' === $active_tab ? 'nav-tab-active' : ''; ?>" data-tab="import">
				<span class="dashicons dashicons-upload"></span>
				<?php esc_html_e( 'Import CSV', 'postcraft-pro' ); ?>
			</a>
			<a href="#" class="nav-tab <?php echo 'manage' === $active_tab ? 'nav-tab-active' : ''; ?>" data-tab="manage">
				<span class="dashicons dashicons-list-view"></span>
				<?php esc_html_e( 'Manage', 'postcraft-pro' ); ?>
			</a>
		</nav>

		<div class="pcp-tab-content">
			<div id="pcp-tab-templates" class="pcp-tab-panel <?php echo 'templates' === $active_tab ? 'pcp-tab-panel--active' : ''; ?>">
				<?php pcp_render_templates_tab(); ?>
			</div>
			<div id="pcp-tab-ai-generator" class="pcp-tab-panel <?php echo 'ai-generator' === $active_tab ? 'pcp-tab-panel--active' : ''; ?>">
				<?php pcp_render_ai_generator_tab(); ?>
			</div>
			<div id="pcp-tab-import" class="pcp-tab-panel <?php echo 'import' === $active_tab ? 'pcp-tab-panel--active' : ''; ?>">
				<?php pcp_render_import_tab(); ?>
			</div>
			<div id="pcp-tab-manage" class="pcp-tab-panel <?php echo 'manage' === $active_tab ? 'pcp-tab-panel--active' : ''; ?>">
				<?php pcp_render_manage_tab(); ?>
			</div>
		</div>

		<div id="pcp-toast" class="pcp-toast" aria-live="polite"></div>
	</div>
	<?php
}

/**
 * Render the Templates tab.
 */
function pcp_render_templates_tab(): void {
	$templates  = pcp_get_templates();
	$installed  = get_option( PCP_OPTION_INSTALLED_CPTS, array() );
	?>
	<div class="pcp-section">
		<div class="pcp-section-header">
			<h2><?php esc_html_e( 'Template Library', 'postcraft-pro' ); ?></h2>
			<p><?php esc_html_e( 'Choose a pre-built template to instantly add a Custom Post Type with ready-made fields.', 'postcraft-pro' ); ?></p>
		</div>
		<div class="pcp-template-grid">
			<?php foreach ( $templates as $template_slug => $template ) : ?>
				<?php
				$is_installed   = isset( $installed[ $template['cpt_slug'] ] );
				$field_count    = count( $template['fields'] );
				$icon           = esc_attr( $template['menu_icon'] );
				?>
				<div class="pcp-template-card <?php echo $is_installed ? 'pcp-template-card--installed' : ''; ?>">
					<div class="pcp-template-card__icon">
						<span class="dashicons <?php echo $icon; ?>"></span>
					</div>
					<div class="pcp-template-card__body">
						<h3 class="pcp-template-card__name"><?php echo esc_html( $template['cpt_plural'] ); ?></h3>
						<p class="pcp-template-card__desc"><?php echo esc_html( $template['cpt_description'] ); ?></p>
						<span class="pcp-badge"><?php echo esc_html( sprintf( _n( '%d field', '%d fields', $field_count, 'postcraft-pro' ), $field_count ) ); ?></span>
					</div>
					<div class="pcp-template-card__footer">
						<?php if ( $is_installed ) : ?>
							<button class="button button-disabled pcp-btn-installed" disabled>
								<span class="dashicons dashicons-yes"></span>
								<?php esc_html_e( 'Installed', 'postcraft-pro' ); ?>
							</button>
						<?php else : ?>
							<button
								class="button pcp-btn-install"
								data-template="<?php echo esc_attr( $template_slug ); ?>"
								data-name="<?php echo esc_attr( $template['cpt_plural'] ); ?>"
							>
								<span class="dashicons dashicons-download"></span>
								<?php esc_html_e( 'Install', 'postcraft-pro' ); ?>
							</button>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/**
 * Render the AI Generator tab.
 */
function pcp_render_ai_generator_tab(): void {
	$saved_claude  = get_option( PCP_OPTION_KEY_CLAUDE, '' );
	$saved_openai  = get_option( PCP_OPTION_KEY_OPENAI, '' );
	$saved_gemini  = get_option( PCP_OPTION_KEY_GEMINI, '' );
	$default_prov  = get_option( PCP_OPTION_DEFAULT_PROVIDER, 'claude' );

	$mask = fn( $key ) => ! empty( $key ) ? str_repeat( '•', 20 ) . substr( $key, -4 ) : '';
	?>
	<div class="pcp-section">
		<div class="pcp-section-header">
			<h2><?php esc_html_e( 'AI-Powered Generator', 'postcraft-pro' ); ?></h2>
			<p><?php esc_html_e( 'Describe your post type in plain English and let AI build it for you. Choose your preferred AI provider.', 'postcraft-pro' ); ?></p>
		</div>

		<div class="pcp-ai-layout">

			<!-- Provider + API Key Panel -->
			<div class="pcp-card pcp-api-key-panel">
				<h3><?php esc_html_e( 'AI Provider & API Key', 'postcraft-pro' ); ?></h3>

				<!-- Provider Tabs -->
				<div class="pcp-provider-tabs">
					<?php foreach ( array( 'claude' => 'Claude', 'openai' => 'OpenAI', 'gemini' => 'Gemini', 'openrouter' => 'OpenRouter' ) as $prov => $label ) : ?>
						<button
							type="button"
							class="pcp-provider-tab <?php echo $prov === $default_prov ? 'pcp-provider-tab--active' : ''; ?>"
							data-provider="<?php echo esc_attr( $prov ); ?>"
						>
							<?php echo esc_html( $label ); ?>
							<?php
							$key = $prov === 'claude' ? $saved_claude : ( $prov === 'openai' ? $saved_openai : $saved_gemini );
							if ( ! empty( $key ) ) echo '<span class="pcp-provider-tab-dot">●</span>';
							?>
						</button>
					<?php endforeach; ?>
				</div>

				<!-- Claude Key -->
				<div class="pcp-provider-key-panel" id="pcp-key-panel-claude" <?php echo $default_prov !== 'claude' ? 'style="display:none"' : ''; ?>>
					<p class="description">
						<?php printf(
							esc_html__( 'Get your key from %s', 'postcraft-pro' ),
							'<a href="https://console.anthropic.com/" target="_blank">console.anthropic.com</a>'
						); ?>
					</p>
					<div class="pcp-api-key-row">
						<input type="password" id="pcp-api-key-claude" class="regular-text" placeholder="sk-ant-…"
							value="<?php echo esc_attr( $saved_claude ); ?>" autocomplete="off" />
						<button type="button" class="button button-secondary pcp-save-key-btn" data-provider="claude">
							<?php esc_html_e( 'Save', 'postcraft-pro' ); ?>
						</button>
					</div>
					<?php if ( ! empty( $saved_claude ) ) : ?>
						<p class="pcp-key-status pcp-key-status--saved"><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Key saved', 'postcraft-pro' ); ?></p>
					<?php endif; ?>
					<p class="pcp-model-info">Model: <code>claude-sonnet-4-20250514</code></p>
				</div>

				<!-- OpenAI Key -->
				<div class="pcp-provider-key-panel" id="pcp-key-panel-openai" <?php echo $default_prov !== 'openai' ? 'style="display:none"' : ''; ?>>
					<p class="description">
						<?php printf(
							esc_html__( 'Get your key from %s', 'postcraft-pro' ),
							'<a href="https://platform.openai.com/api-keys" target="_blank">platform.openai.com</a>'
						); ?>
					</p>
					<div class="pcp-api-key-row">
						<input type="password" id="pcp-api-key-openai" class="regular-text" placeholder="sk-…"
							value="<?php echo esc_attr( $saved_openai ); ?>" autocomplete="off" />
						<button type="button" class="button button-secondary pcp-save-key-btn" data-provider="openai">
							<?php esc_html_e( 'Save', 'postcraft-pro' ); ?>
						</button>
					</div>
					<?php if ( ! empty( $saved_openai ) ) : ?>
						<p class="pcp-key-status pcp-key-status--saved"><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Key saved', 'postcraft-pro' ); ?></p>
					<?php endif; ?>
					<p class="pcp-model-info">Model: <code>gpt-4o</code></p>
				</div>

				<!-- Gemini Key -->
				<div class="pcp-provider-key-panel" id="pcp-key-panel-gemini" <?php echo $default_prov !== 'gemini' ? 'style="display:none"' : ''; ?>>
					<p class="description">
						<?php printf(
							esc_html__( 'Get your key from %s', 'postcraft-pro' ),
							'<a href="https://aistudio.google.com/app/apikey" target="_blank">aistudio.google.com</a>'
						); ?>
					</p>
					<div class="pcp-api-key-row">
						<input type="password" id="pcp-api-key-gemini" class="regular-text" placeholder="AIza…"
							value="<?php echo esc_attr( $saved_gemini ); ?>" autocomplete="off" />
						<button type="button" class="button button-secondary pcp-save-key-btn" data-provider="gemini">
							<?php esc_html_e( 'Save', 'postcraft-pro' ); ?>
						</button>
					</div>
					<?php if ( ! empty( $saved_gemini ) ) : ?>
						<p class="pcp-key-status pcp-key-status--saved"><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Key saved', 'postcraft-pro' ); ?></p>
					<?php endif; ?>
					<p class="pcp-model-info">Model: <code>gemini-1.5-flash</code></p>
				</div>

				<!-- OpenRouter Key -->
				<div class="pcp-provider-key-panel" id="pcp-key-panel-openrouter" <?php echo $default_prov !== 'openrouter' ? 'style="display:none"' : ''; ?>>
					<p class="description">
						<?php printf(
							esc_html__( 'Get your key from %s — access 100s of AI models with one API key.', 'postcraft-pro' ),
							'<a href="https://openrouter.ai/keys" target="_blank">openrouter.ai</a>'
						); ?>
					</p>
					<div class="pcp-api-key-row">
						<input type="password" id="pcp-api-key-openrouter" class="regular-text" placeholder="sk-or-…"
							value="<?php echo esc_attr( get_option( PCP_OPTION_KEY_OPENROUTER, '' ) ); ?>" autocomplete="off" />
						<button type="button" class="button button-secondary pcp-save-key-btn" data-provider="openrouter">
							<?php esc_html_e( 'Save', 'postcraft-pro' ); ?>
						</button>
					</div>
					<?php if ( ! empty( get_option( PCP_OPTION_KEY_OPENROUTER, '' ) ) ) : ?>
						<p class="pcp-key-status pcp-key-status--saved"><span class="dashicons dashicons-yes-alt"></span> <?php esc_html_e( 'Key saved', 'postcraft-pro' ); ?></p>
					<?php endif; ?>
					<div class="pcp-openrouter-model-row" style="margin-top:10px">
						<label for="pcp-openrouter-model" style="font-weight:600;display:block;margin-bottom:4px">
							<?php esc_html_e( 'Model', 'postcraft-pro' ); ?>
						</label>
						<input type="text" id="pcp-openrouter-model" class="regular-text"
							placeholder="moonshotai/kimi-k2"
							value="<?php echo esc_attr( get_option( PCP_OPTION_OPENROUTER_MODEL, 'moonshotai/kimi-k2' ) ); ?>"
							style="width:100%" />
						<p class="description" style="margin-top:4px">
							<?php printf(
								esc_html__( 'Any model from %s — e.g. %s', 'postcraft-pro' ),
								'<a href="https://openrouter.ai/models" target="_blank">openrouter.ai/models</a>',
								'<code>moonshotai/kimi-k2</code>, <code>google/gemini-2.5-pro</code>, <code>meta-llama/llama-3.1-8b-instruct:free</code>'
							); ?>
						</p>
					</div>
				</div>
			</div>

			<!-- Generator Panel -->
			<div class="pcp-card pcp-generator-panel">
				<h3><?php esc_html_e( 'Describe your post type', 'postcraft-pro' ); ?></h3>
				<textarea
					id="pcp-description"
					class="large-text pcp-description-input"
					rows="6"
					placeholder="<?php esc_attr_e( 'Example: I need a post type for a dog grooming business with fields for breed, size, grooming service type, price, and appointment date', 'postcraft-pro' ); ?>"
				></textarea>
				<div class="pcp-generator-actions">
					<button type="button" id="pcp-generate-btn" class="button pcp-btn-primary">
						<span class="dashicons dashicons-superhero-alt"></span>
						<?php esc_html_e( 'Generate', 'postcraft-pro' ); ?>
					</button>
					<span id="pcp-generate-spinner" class="pcp-spinner" aria-hidden="true" style="display:none;"></span>
					<span id="pcp-active-provider-label" class="pcp-active-provider-label">
						<?php echo esc_html( ucfirst( $default_prov === 'claude' ? 'Claude' : ( $default_prov === 'openai' ? 'OpenAI' : 'Gemini' ) ) ); ?>
					</span>
				</div>
			</div>
		</div>

		<!-- Preview Panel (hidden until generation) -->
		<div id="pcp-preview-panel" class="pcp-card pcp-preview-panel" style="display:none;">
			<div class="pcp-preview-header">
				<h3><?php esc_html_e( 'Preview', 'postcraft-pro' ); ?></h3>
				<span class="pcp-badge pcp-badge--ai"><?php esc_html_e( 'AI Generated', 'postcraft-pro' ); ?></span>
			</div>
			<div class="pcp-preview-meta">
				<div class="pcp-preview-meta-item">
					<span class="pcp-preview-meta-label"><?php esc_html_e( 'Name:', 'postcraft-pro' ); ?></span>
					<span id="pcp-preview-name" class="pcp-preview-meta-value"></span>
				</div>
				<div class="pcp-preview-meta-item">
					<span class="pcp-preview-meta-label"><?php esc_html_e( 'Slug:', 'postcraft-pro' ); ?></span>
					<code id="pcp-preview-slug" class="pcp-preview-meta-value"></code>
				</div>
				<div class="pcp-preview-meta-item">
					<span class="pcp-preview-meta-label"><?php esc_html_e( 'Description:', 'postcraft-pro' ); ?></span>
					<span id="pcp-preview-desc" class="pcp-preview-meta-value"></span>
				</div>
			</div>
			<h4><?php esc_html_e( 'Fields', 'postcraft-pro' ); ?></h4>
			<table class="wp-list-table widefat fixed striped pcp-preview-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Label', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Name', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Type', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Required', 'postcraft-pro' ); ?></th>
					</tr>
				</thead>
				<tbody id="pcp-preview-fields"></tbody>
			</table>
			<div class="pcp-preview-actions">
				<button type="button" id="pcp-install-ai-cpt" class="button pcp-btn-primary">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Install This CPT', 'postcraft-pro' ); ?>
				</button>
				<button type="button" id="pcp-discard-preview" class="button button-secondary">
					<?php esc_html_e( 'Discard', 'postcraft-pro' ); ?>
				</button>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Render the Import CSV tab.
 */
function pcp_render_import_tab(): void {
	?>
	<div class="pcp-section">
		<div class="pcp-section-header">
			<h2><?php esc_html_e( 'Import from CSV', 'postcraft-pro' ); ?></h2>
			<p><?php esc_html_e( 'Upload a CSV file and Claude will analyse the columns, create a matching CPT, and import all rows as posts automatically.', 'postcraft-pro' ); ?></p>
		</div>

		<div class="pcp-card pcp-import-panel">
			<h3><?php esc_html_e( 'Upload CSV File', 'postcraft-pro' ); ?></h3>
			<p class="description"><?php esc_html_e( 'The first row must be column headers. Claude will read up to 3 sample rows to determine field types.', 'postcraft-pro' ); ?></p>
			<div class="pcp-import-upload-row">
				<input type="file" id="pcp-csv-file" accept=".csv,text/csv" class="pcp-csv-file-input" />
				<button type="button" id="pcp-analyse-csv-btn" class="button pcp-btn-primary" disabled>
					<span class="dashicons dashicons-search"></span>
					<?php esc_html_e( 'Analyse with AI', 'postcraft-pro' ); ?>
				</button>
			</div>
			<p id="pcp-csv-file-info" class="pcp-csv-file-info" style="display:none;"></p>
		</div>

		<!-- CSV Preview Panel (hidden until analysis) -->
		<div id="pcp-csv-preview-panel" class="pcp-card pcp-preview-panel" style="display:none;">
			<div class="pcp-preview-header">
				<h3><?php esc_html_e( 'Preview', 'postcraft-pro' ); ?></h3>
				<span class="pcp-badge pcp-badge--csv"><?php esc_html_e( 'CSV Import', 'postcraft-pro' ); ?></span>
			</div>
			<div class="pcp-preview-meta">
				<div class="pcp-preview-meta-item">
					<span class="pcp-preview-meta-label"><?php esc_html_e( 'Name:', 'postcraft-pro' ); ?></span>
					<span id="pcp-csv-preview-name" class="pcp-preview-meta-value"></span>
				</div>
				<div class="pcp-preview-meta-item">
					<span class="pcp-preview-meta-label"><?php esc_html_e( 'Slug:', 'postcraft-pro' ); ?></span>
					<code id="pcp-csv-preview-slug" class="pcp-preview-meta-value"></code>
				</div>
				<div class="pcp-preview-meta-item">
					<span class="pcp-preview-meta-label"><?php esc_html_e( 'Rows to import:', 'postcraft-pro' ); ?></span>
					<span id="pcp-csv-row-count" class="pcp-preview-meta-value"></span>
				</div>
			</div>
			<h4><?php esc_html_e( 'Fields (mapped from CSV columns)', 'postcraft-pro' ); ?></h4>
			<table class="wp-list-table widefat fixed striped pcp-preview-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'CSV Column', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Field Name', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Type', 'postcraft-pro' ); ?></th>
					</tr>
				</thead>
				<tbody id="pcp-csv-preview-fields"></tbody>
			</table>
			<div class="pcp-preview-actions">
				<button type="button" id="pcp-install-csv-cpt" class="button pcp-btn-primary">
					<span class="dashicons dashicons-download"></span>
					<?php esc_html_e( 'Install CPT &amp; Import All Rows', 'postcraft-pro' ); ?>
				</button>
				<button type="button" id="pcp-discard-csv-preview" class="button button-secondary">
					<?php esc_html_e( 'Discard', 'postcraft-pro' ); ?>
				</button>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Render the Manage tab.
 */
function pcp_render_manage_tab(): void {
	$installed = get_option( PCP_OPTION_INSTALLED_CPTS, array() );
	?>
	<div class="pcp-section">
		<div class="pcp-section-header">
			<h2><?php esc_html_e( 'Manage Installed CPTs', 'postcraft-pro' ); ?></h2>
			<p><?php esc_html_e( 'All Custom Post Types created by PostCraft Pro. Use the actions to inspect or remove them.', 'postcraft-pro' ); ?></p>
		</div>

		<?php if ( empty( $installed ) ) : ?>
			<div class="pcp-empty-state">
				<span class="dashicons dashicons-hammer pcp-empty-icon"></span>
				<h3><?php esc_html_e( 'No CPTs installed yet', 'postcraft-pro' ); ?></h3>
				<p><?php esc_html_e( 'Install a template or generate one with AI to get started.', 'postcraft-pro' ); ?></p>
			</div>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped pcp-manage-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'CPT Name', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Slug', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Source', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Fields', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Taxonomies', 'postcraft-pro' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'postcraft-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $installed as $slug => $record ) : ?>
						<?php
						$cpt_name    = esc_html( $record['cpt_plural'] ?? $slug );
						$cpt_slug    = esc_html( $record['cpt_slug'] ?? $slug );
						$source      = esc_html( ucfirst( $record['source'] ?? 'template' ) );
						$fields      = $record['fields'] ?? array();
						$taxonomies  = $record['taxonomies'] ?? array();
						$field_count = count( $fields );
						$tax_count   = count( $taxonomies );
						?>
						<tr class="pcp-manage-row" data-slug="<?php echo esc_attr( $cpt_slug ); ?>">
							<td class="pcp-manage-name">
								<strong><?php echo $cpt_name; ?></strong>
							</td>
							<td><code><?php echo $cpt_slug; ?></code></td>
							<td>
								<span class="pcp-source-badge pcp-source-badge--<?php echo esc_attr( strtolower( $record['source'] ?? 'template' ) ); ?>">
									<?php echo $source; ?>
								</span>
							</td>
							<td>
								<span class="pcp-badge"><?php echo esc_html( $field_count ); ?></span>
							</td>
							<td>
								<span class="pcp-badge"><?php echo esc_html( $tax_count ); ?></span>
							</td>
							<td class="pcp-manage-actions">
								<button
									type="button"
									class="button button-small pcp-btn-edit-fields"
									data-slug="<?php echo esc_attr( $cpt_slug ); ?>"
									data-fields="<?php echo esc_attr( wp_json_encode( $fields ) ); ?>"
									data-name="<?php echo esc_attr( $record['cpt_plural'] ?? $slug ); ?>"
								>
									<span class="dashicons dashicons-edit"></span>
									<?php esc_html_e( 'Edit Fields', 'postcraft-pro' ); ?>
								</button>
								<button
									type="button"
									class="button button-small pcp-btn-edit-taxonomies"
									data-slug="<?php echo esc_attr( $cpt_slug ); ?>"
									data-taxonomies="<?php echo esc_attr( wp_json_encode( $taxonomies ) ); ?>"
									data-name="<?php echo esc_attr( $record['cpt_plural'] ?? $slug ); ?>"
								>
									<span class="dashicons dashicons-category"></span>
									<?php esc_html_e( 'Taxonomies', 'postcraft-pro' ); ?>
								</button>
								<button
									type="button"
									class="button button-small pcp-btn-dummy-data"
									data-slug="<?php echo esc_attr( $cpt_slug ); ?>"
									data-name="<?php echo esc_attr( $record['cpt_plural'] ?? $slug ); ?>"
								>
									<span class="dashicons dashicons-randomize"></span>
									<?php esc_html_e( 'Dummy Data', 'postcraft-pro' ); ?>
								</button>
								<button
									type="button"
									class="button button-small pcp-btn-uninstall"
									data-slug="<?php echo esc_attr( $cpt_slug ); ?>"
									data-name="<?php echo esc_attr( $record['cpt_plural'] ?? $slug ); ?>"
								>
									<span class="dashicons dashicons-trash"></span>
									<?php esc_html_e( 'Uninstall', 'postcraft-pro' ); ?>
								</button>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<!-- Edit Fields Modal -->
			<div id="pcp-edit-fields-modal" class="pcp-modal" style="display:none;">
				<div class="pcp-modal-box">
					<div class="pcp-modal-header">
						<h3 id="pcp-edit-fields-title"><?php esc_html_e( 'Edit Fields', 'postcraft-pro' ); ?></h3>
						<button type="button" class="pcp-modal-close" id="pcp-close-fields-modal">&times;</button>
					</div>
					<div class="pcp-modal-body">
						<p class="description"><?php esc_html_e( 'Add or remove fields. Changes take effect immediately on edit screens.', 'postcraft-pro' ); ?></p>
						<table class="wp-list-table widefat pcp-edit-fields-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Label', 'postcraft-pro' ); ?></th>
									<th><?php esc_html_e( 'Name (key)', 'postcraft-pro' ); ?></th>
									<th><?php esc_html_e( 'Type', 'postcraft-pro' ); ?></th>
									<th><?php esc_html_e( 'Required', 'postcraft-pro' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody id="pcp-fields-editor-body"></tbody>
						</table>
						<button type="button" id="pcp-add-field-row" class="button button-secondary" style="margin-top:10px;">
							<span class="dashicons dashicons-plus-alt2"></span>
							<?php esc_html_e( 'Add Field', 'postcraft-pro' ); ?>
						</button>
					</div>
					<div class="pcp-modal-footer">
						<button type="button" id="pcp-save-fields" class="button pcp-btn-primary">
							<?php esc_html_e( 'Save Fields', 'postcraft-pro' ); ?>
						</button>
						<button type="button" class="button button-secondary pcp-modal-close" id="pcp-cancel-fields-modal">
							<?php esc_html_e( 'Cancel', 'postcraft-pro' ); ?>
						</button>
					</div>
				</div>
			</div>

			<!-- Edit Taxonomies Modal -->
			<div id="pcp-edit-taxonomies-modal" class="pcp-modal" style="display:none;">
				<div class="pcp-modal-box">
					<div class="pcp-modal-header">
						<h3 id="pcp-edit-taxonomies-title"><?php esc_html_e( 'Edit Taxonomies', 'postcraft-pro' ); ?></h3>
						<button type="button" class="pcp-modal-close" id="pcp-close-taxonomies-modal">&times;</button>
					</div>
					<div class="pcp-modal-body">
						<p class="description"><?php esc_html_e( 'Add or remove taxonomies (categories/tags). Changes take effect on next page load.', 'postcraft-pro' ); ?></p>
						<table class="wp-list-table widefat pcp-edit-taxonomies-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Slug', 'postcraft-pro' ); ?></th>
									<th><?php esc_html_e( 'Singular', 'postcraft-pro' ); ?></th>
									<th><?php esc_html_e( 'Plural', 'postcraft-pro' ); ?></th>
									<th><?php esc_html_e( 'Hierarchical', 'postcraft-pro' ); ?></th>
									<th></th>
								</tr>
							</thead>
							<tbody id="pcp-taxonomies-editor-body"></tbody>
						</table>
						<button type="button" id="pcp-add-taxonomy-row" class="button button-secondary" style="margin-top:10px;">
							<span class="dashicons dashicons-plus-alt2"></span>
							<?php esc_html_e( 'Add Taxonomy', 'postcraft-pro' ); ?>
						</button>
					</div>
					<div class="pcp-modal-footer">
						<button type="button" id="pcp-save-taxonomies" class="button pcp-btn-primary">
							<?php esc_html_e( 'Save Taxonomies', 'postcraft-pro' ); ?>
						</button>
						<button type="button" class="button button-secondary pcp-modal-close" id="pcp-cancel-taxonomies-modal">
							<?php esc_html_e( 'Cancel', 'postcraft-pro' ); ?>
						</button>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
