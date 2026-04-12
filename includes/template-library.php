<?php
/**
 * Template Library: pre-built CPT templates for PostCraft Pro.
 *
 * @package PostCraft_Pro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return all pre-built templates.
 *
 * @return array[] Array of template definitions.
 */
function pcp_get_templates(): array {
	return array(
		'car_inventory'    => array(
			'cpt_slug'        => 'car_inventory',
			'cpt_name'        => 'Car',
			'cpt_plural'      => 'Car Inventory',
			'cpt_description' => 'Manage your vehicle inventory with detailed specs and status tracking.',
			'menu_icon'       => 'dashicons-car',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_car_inventory_make', 'name' => 'make', 'label' => 'Make', 'type' => 'text', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_model', 'name' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_year', 'name' => 'year', 'label' => 'Year', 'type' => 'number', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_color', 'name' => 'color', 'label' => 'Color', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_mileage', 'name' => 'mileage', 'label' => 'Mileage', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_price', 'name' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_condition', 'name' => 'condition', 'label' => 'Condition', 'type' => 'select', 'required' => false, 'choices' => array( 'new', 'used', 'certified' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_vin', 'name' => 'vin', 'label' => 'VIN', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_transmission', 'name' => 'transmission', 'label' => 'Transmission', 'type' => 'select', 'required' => false, 'choices' => array( 'automatic', 'manual' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_fuel_type', 'name' => 'fuel_type', 'label' => 'Fuel Type', 'type' => 'select', 'required' => false, 'choices' => array( 'gasoline', 'diesel', 'electric', 'hybrid' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_features', 'name' => 'features', 'label' => 'Features', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_car_inventory_status', 'name' => 'status', 'label' => 'Status', 'type' => 'select', 'required' => false, 'choices' => array( 'available', 'sold', 'reserved' ), 'default_value' => 'available' ),
			),
		),
		'real_estate'      => array(
			'cpt_slug'        => 'real_estate',
			'cpt_name'        => 'Listing',
			'cpt_plural'      => 'Real Estate Listings',
			'cpt_description' => 'Showcase property listings with full details, pricing, and status.',
			'menu_icon'       => 'dashicons-admin-home',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_real_estate_price', 'name' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_address', 'name' => 'address', 'label' => 'Address', 'type' => 'text', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_city', 'name' => 'city', 'label' => 'City', 'type' => 'text', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_state', 'name' => 'state', 'label' => 'State', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_zip', 'name' => 'zip', 'label' => 'ZIP Code', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_bedrooms', 'name' => 'bedrooms', 'label' => 'Bedrooms', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_bathrooms', 'name' => 'bathrooms', 'label' => 'Bathrooms', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_square_feet', 'name' => 'square_feet', 'label' => 'Square Feet', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_lot_size', 'name' => 'lot_size', 'label' => 'Lot Size', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_year_built', 'name' => 'year_built', 'label' => 'Year Built', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_property_type', 'name' => 'property_type', 'label' => 'Property Type', 'type' => 'select', 'required' => false, 'choices' => array( 'house', 'condo', 'townhouse', 'land' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_listing_status', 'name' => 'listing_status', 'label' => 'Listing Status', 'type' => 'select', 'required' => false, 'choices' => array( 'active', 'pending', 'sold' ), 'default_value' => 'active' ),
				array( 'key' => 'field_pcp_real_estate_description', 'name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_real_estate_features', 'name' => 'features', 'label' => 'Features', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
			),
		),
		'job_board'        => array(
			'cpt_slug'        => 'job_board',
			'cpt_name'        => 'Job',
			'cpt_plural'      => 'Job Board',
			'cpt_description' => 'Post and manage job listings with full details and application tracking.',
			'menu_icon'       => 'dashicons-businessman',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_job_board_company', 'name' => 'company', 'label' => 'Company', 'type' => 'text', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_location', 'name' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_salary_min', 'name' => 'salary_min', 'label' => 'Salary Min', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_salary_max', 'name' => 'salary_max', 'label' => 'Salary Max', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_job_type', 'name' => 'job_type', 'label' => 'Job Type', 'type' => 'select', 'required' => false, 'choices' => array( 'full-time', 'part-time', 'contract', 'remote' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_experience_level', 'name' => 'experience_level', 'label' => 'Experience Level', 'type' => 'select', 'required' => false, 'choices' => array( 'entry', 'mid', 'senior' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_department', 'name' => 'department', 'label' => 'Department', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_application_deadline', 'name' => 'application_deadline', 'label' => 'Application Deadline', 'type' => 'date', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_responsibilities', 'name' => 'responsibilities', 'label' => 'Responsibilities', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_requirements', 'name' => 'requirements', 'label' => 'Requirements', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_job_board_benefits', 'name' => 'benefits', 'label' => 'Benefits', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
			),
		),
		'team_members'     => array(
			'cpt_slug'        => 'team_members',
			'cpt_name'        => 'Team Member',
			'cpt_plural'      => 'Team Members',
			'cpt_description' => 'Showcase your team with bios, contact info, and roles.',
			'menu_icon'       => 'dashicons-groups',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_team_members_position', 'name' => 'position', 'label' => 'Position', 'type' => 'text', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_department', 'name' => 'department', 'label' => 'Department', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_phone', 'name' => 'phone', 'label' => 'Phone', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_linkedin_url', 'name' => 'linkedin_url', 'label' => 'LinkedIn URL', 'type' => 'url', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_bio', 'name' => 'bio', 'label' => 'Bio', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_hire_date', 'name' => 'hire_date', 'label' => 'Hire Date', 'type' => 'date', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_team_members_is_leadership', 'name' => 'is_leadership', 'label' => 'Leadership Team', 'type' => 'true_false', 'required' => false, 'default_value' => '0' ),
			),
		),
		'events'           => array(
			'cpt_slug'        => 'events',
			'cpt_name'        => 'Event',
			'cpt_plural'      => 'Events',
			'cpt_description' => 'Manage events with dates, venues, pricing, and registration.',
			'menu_icon'       => 'dashicons-calendar-alt',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_events_event_date', 'name' => 'event_date', 'label' => 'Event Date', 'type' => 'date', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_end_date', 'name' => 'end_date', 'label' => 'End Date', 'type' => 'date', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_location', 'name' => 'location', 'label' => 'Location', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_venue', 'name' => 'venue', 'label' => 'Venue', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_price', 'name' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_is_free', 'name' => 'is_free', 'label' => 'Free Event', 'type' => 'true_false', 'required' => false, 'default_value' => '0' ),
				array( 'key' => 'field_pcp_events_capacity', 'name' => 'capacity', 'label' => 'Capacity', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_event_type', 'name' => 'event_type', 'label' => 'Event Type', 'type' => 'select', 'required' => false, 'choices' => array( 'conference', 'workshop', 'webinar', 'social' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_registration_url', 'name' => 'registration_url', 'label' => 'Registration URL', 'type' => 'url', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_events_description', 'name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
			),
		),
		'portfolio'        => array(
			'cpt_slug'        => 'portfolio',
			'cpt_name'        => 'Project',
			'cpt_plural'      => 'Portfolio Projects',
			'cpt_description' => 'Display portfolio work with client info, technologies, and project links.',
			'menu_icon'       => 'dashicons-portfolio',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_portfolio_client', 'name' => 'client', 'label' => 'Client', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_portfolio_project_url', 'name' => 'project_url', 'label' => 'Project URL', 'type' => 'url', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_portfolio_github_url', 'name' => 'github_url', 'label' => 'GitHub URL', 'type' => 'url', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_portfolio_completion_date', 'name' => 'completion_date', 'label' => 'Completion Date', 'type' => 'date', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_portfolio_technologies', 'name' => 'technologies', 'label' => 'Technologies', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_portfolio_project_type', 'name' => 'project_type', 'label' => 'Project Type', 'type' => 'select', 'required' => false, 'choices' => array( 'web', 'mobile', 'branding', 'print' ), 'default_value' => '' ),
				array( 'key' => 'field_pcp_portfolio_is_featured', 'name' => 'is_featured', 'label' => 'Featured', 'type' => 'true_false', 'required' => false, 'default_value' => '0' ),
				array( 'key' => 'field_pcp_portfolio_description', 'name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
			),
		),
		'product_catalog'  => array(
			'cpt_slug'        => 'product_catalog',
			'cpt_name'        => 'Product',
			'cpt_plural'      => 'Product Catalog',
			'cpt_description' => 'Manage a product catalog with pricing, inventory, and specifications.',
			'menu_icon'       => 'dashicons-cart',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_product_catalog_sku', 'name' => 'sku', 'label' => 'SKU', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_price', 'name' => 'price', 'label' => 'Price', 'type' => 'number', 'required' => true, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_sale_price', 'name' => 'sale_price', 'label' => 'Sale Price', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_stock_quantity', 'name' => 'stock_quantity', 'label' => 'Stock Quantity', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_brand', 'name' => 'brand', 'label' => 'Brand', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_category_notes', 'name' => 'category_notes', 'label' => 'Category Notes', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_weight', 'name' => 'weight', 'label' => 'Weight', 'type' => 'number', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_dimensions', 'name' => 'dimensions', 'label' => 'Dimensions', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_product_catalog_is_featured', 'name' => 'is_featured', 'label' => 'Featured', 'type' => 'true_false', 'required' => false, 'default_value' => '0' ),
				array( 'key' => 'field_pcp_product_catalog_description', 'name' => 'description', 'label' => 'Description', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
			),
		),
		'staff_directory'  => array(
			'cpt_slug'        => 'staff_directory',
			'cpt_name'        => 'Staff Member',
			'cpt_plural'      => 'Staff Directory',
			'cpt_description' => 'Maintain a staff directory with contact info, bios, and organizational data.',
			'menu_icon'       => 'dashicons-id-alt',
			'source'          => 'template',
			'fields'          => array(
				array( 'key' => 'field_pcp_staff_directory_title', 'name' => 'title', 'label' => 'Title', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_department', 'name' => 'department', 'label' => 'Department', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_email', 'name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_phone', 'name' => 'phone', 'label' => 'Phone', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_office_location', 'name' => 'office_location', 'label' => 'Office Location', 'type' => 'text', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_bio', 'name' => 'bio', 'label' => 'Bio', 'type' => 'textarea', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_start_date', 'name' => 'start_date', 'label' => 'Start Date', 'type' => 'date', 'required' => false, 'default_value' => '' ),
				array( 'key' => 'field_pcp_staff_directory_reports_to', 'name' => 'reports_to', 'label' => 'Reports To', 'type' => 'text', 'required' => false, 'default_value' => '' ),
			),
		),
	);
}

/**
 * Handle AJAX request to install a template.
 */
function pcp_ajax_install_template(): void {
	check_ajax_referer( 'pcp_install_template', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'postcraft-pro' ) ), 403 );
	}

	$template_slug = sanitize_key( $_POST['template_slug'] ?? '' );
	$templates     = pcp_get_templates();

	if ( ! isset( $templates[ $template_slug ] ) ) {
		wp_send_json_error( array( 'message' => __( 'Template not found.', 'postcraft-pro' ) ) );
	}

	$result = pcp_install_cpt( $templates[ $template_slug ] );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success(
		array(
			'message' => sprintf(
				/* translators: %s: post type plural name */
				__( '"%s" installed successfully!', 'postcraft-pro' ),
				esc_html( $templates[ $template_slug ]['cpt_plural'] )
			),
		)
	);
}
add_action( 'wp_ajax_pcp_install_template', 'pcp_ajax_install_template' );
