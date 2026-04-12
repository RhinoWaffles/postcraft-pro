<?php
/**
 * Plugin Name:       PostCraft Pro
 * Plugin URI:        https://github.com/YOUR_USERNAME/postcraft-pro
 * Description:       Custom Post Type and custom fields generator. Create CPTs and SCF field groups from templates or AI-powered descriptions.
 * Version:           3.4.9
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            PostCraft Pro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       postcraft-pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'PCP_VERSION', '3.4.9' );
define( 'PCP_PLUGIN_FILE', __FILE__ );
define( 'PCP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PCP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PCP_OPTION_INSTALLED_CPTS', 'pcp_installed_cpts' );
define( 'PCP_OPTION_API_KEY', 'pcp_claude_api_key' );

// Load includes.
require_once PCP_PLUGIN_DIR . 'includes/installer.php';
require_once PCP_PLUGIN_DIR . 'includes/cpt-generator.php';
require_once PCP_PLUGIN_DIR . 'includes/taxonomy-generator.php';
require_once PCP_PLUGIN_DIR . 'includes/field-generator.php';
require_once PCP_PLUGIN_DIR . 'includes/template-library.php';
require_once PCP_PLUGIN_DIR . 'includes/ai-generator.php';
require_once PCP_PLUGIN_DIR . 'includes/csv-importer.php';
require_once PCP_PLUGIN_DIR . 'admin/admin-page.php';

// Plugin Update Checker (YahnisElsts v5.x).
// TODO: Replace YOUR_USERNAME with your actual GitHub username.
$pcp_update_checker_path = PCP_PLUGIN_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
if ( file_exists( $pcp_update_checker_path ) ) {
	require_once $pcp_update_checker_path;
	$pcp_update_checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
		'https://github.com/RhinoWaffles/postcraft-pro',
		PCP_PLUGIN_FILE,
		'postcraft-pro'
	);
	$pcp_update_checker->setBranch( 'main' );
} else {
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p>';
			echo esc_html__( 'PostCraft Pro: Plugin Update Checker library is missing from vendor/plugin-update-checker/. Automatic updates are disabled.', 'postcraft-pro' );
			echo '</p></div>';
		}
	);
}

// Activation / deactivation hooks.
register_activation_hook( PCP_PLUGIN_FILE, 'pcp_activate' );
register_deactivation_hook( PCP_PLUGIN_FILE, 'pcp_deactivate' );

/**
 * Plugin activation callback.
 */
function pcp_activate(): void {
	if ( ! get_option( PCP_OPTION_INSTALLED_CPTS ) ) {
		update_option( PCP_OPTION_INSTALLED_CPTS, array() );
	}
	flush_rewrite_rules();
}

/**
 * Plugin deactivation callback.
 */
function pcp_deactivate(): void {
	flush_rewrite_rules();
}

/**
 * Admin notice when SCF (Secure Custom Fields / ACF) is not active.
 */
function pcp_scf_missing_notice(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( function_exists( 'acf_add_local_field_group' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>';
	printf(
		/* translators: %s: link to plugin page */
		esc_html__( 'PostCraft Pro requires Secure Custom Fields (SCF / Advanced Custom Fields) to be installed and activated. %s', 'postcraft-pro' ),
		'<a href="' . esc_url( admin_url( 'plugin-install.php?s=secure+custom+fields&tab=search&type=term' ) ) . '">' . esc_html__( 'Install SCF now', 'postcraft-pro' ) . '</a>'
	);
	echo '</p></div>';
}
add_action( 'admin_notices', 'pcp_scf_missing_notice' );
