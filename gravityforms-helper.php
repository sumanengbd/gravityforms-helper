<?php
/**
 * Plugin Name: Gravity Forms Helper
 * Plugin URI:  https://github.com/sumanengbd/gravityforms-helper/
 * Description: An ultimate helper pack for Gravity Forms containing custom fields like Table Field, Lists Field, WYSIWYG Editor, and more.
 * Version:     1.0.1
 * Author:      Suman Ali
 * Author URI:  https://github.com/sumanengbd/
 * License:     GPL-2.0+
 * Text Domain: gravityforms-helper
 *
 * @package GravityFormsHelper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/* --------------------------------------------------------------------------
 * Constants definition
 * -------------------------------------------------------------------------- */

define( 'GF_HELPER_VERSION', '1.0.1' );
define( 'GF_HELPER_PATH', plugin_dir_path( __FILE__ ) );
define( 'GF_HELPER_URL', plugin_dir_url( __FILE__ ) );

/* --------------------------------------------------------------------------
 * Main Initialization Hook
 * -------------------------------------------------------------------------- */

add_action( 'gform_loaded', 'gform_helper_init', 5 );
add_action( 'admin_enqueue_scripts', 'gform_helper_form_editor_assets', 5 );
add_filter( 'gform_noconflict_styles', 'gform_helper_register_noconflict_styles' );
add_filter( 'gform_noconflict_scripts', 'gform_helper_register_noconflict_scripts' );

/**
 * Initialize the plugin, load classes, and bind necessary hooks.
 *
 * @return void
 */
function gform_helper_init() {
	if ( ! class_exists( 'GF_Field' ) ) {
		return;
	}

	// Include custom field classes.
	require_once GF_HELPER_PATH . 'includes/class-gf-field-table.php';
	require_once GF_HELPER_PATH . 'includes/class-gf-field-lists.php';
	require_once GF_HELPER_PATH . 'includes/class-gf-field-wysiwyg.php';

	// Register setting hooks and asset loading hooks.
	add_action( 'gform_field_standard_settings', 'gform_helper_settings_rows', 10, 2 );
	add_action( 'gform_enqueue_scripts', 'gform_helper_enqueue_assets', 10, 2 );
	add_action( 'admin_enqueue_scripts', 'gform_helper_admin_assets' );
}

/**
 * Hook into field settings standard settings to render custom settings rows.
 *
 * @param int $position The position number of the settings row.
 * @param int $form_id  The current Form ID.
 * @return void
 */
function gform_helper_settings_rows( $position, $form_id ) {
	$table_field = GF_Fields::get( 'table_field' );
	if ( $table_field ) {
		$table_field->field_settings_rows( $position, $form_id );
	}

	$lists_field = GF_Fields::get( 'custom_list' );
	if ( $lists_field ) {
		$lists_field->field_settings_rows( $position, $form_id );
	}

	$wysiwyg_field = GF_Fields::get( 'wysiwyg_editor' );
	if ( $wysiwyg_field ) {
		$wysiwyg_field->field_settings_rows( $position, $form_id );
	}
}

/**
 * Enqueue scripts and styles on the front-end.
 *
 * @param array $form    The current Form object.
 * @param bool  $is_ajax True if the form is enqueued via AJAX.
 * @return void
 */
function gform_helper_enqueue_assets( $form, $is_ajax ) {
	wp_enqueue_style(
		'gravityforms-helper-css',
		GF_HELPER_URL . 'assets/css/gravityforms-helper.css',
		array(),
		GF_HELPER_VERSION
	);
}

/**
 * Enqueue scripts and styles in the WordPress admin area.
 *
 * @return void
 */
function gform_helper_admin_assets() {
	if ( class_exists( 'RGForms' ) && RGForms::is_gravity_page() ) {
		wp_enqueue_style(
			'gravityforms-helper-css',
			GF_HELPER_URL . 'assets/css/gravityforms-helper.css',
			array(),
			GF_HELPER_VERSION
		);
	}
}

/**
 * Register stylesheet in Gravity Forms no-conflict mode.
 *
 * @param array $styles The registered no-conflict style handles.
 * @return array The filtered style handles.
 */
function gform_helper_register_noconflict_styles( $styles ) {
	$styles[] = 'gravityforms-helper-css';

	$editor_styles = array(
		'editor-buttons',
		'dashicons',
		'media-views',
		'buttons',
		'thickbox',
	);

	return array_merge( $styles, $editor_styles );
}

/**
 * Register WordPress editor scripts in Gravity Forms no-conflict mode.
 *
 * @param array $scripts The registered no-conflict script handles.
 * @return array The filtered script handles.
 */
function gform_helper_register_noconflict_scripts( $scripts ) {
	$editor_scripts = array(
		'gf-helper-wysiwyg-editor',
		'wp-tinymce',
		'wp-tinymce-root',
		'wp-tinymce-lists',
		'editor',
		'quicktags',
		'word-count',
		'wpdialogs-popup',
		'wplink',
		'media-upload',
		'media-editor',
		'media-models',
		'media-views',
		'wp-plupload',
		'plupload',
		'plupload-html5',
		'plupload-html4',
		'plupload-flash',
		'mce-view',
		'imgareaselect',
		'thickbox',
		'utils',
	);

	return array_merge( $scripts, $editor_scripts );
}

/**
 * Enqueue form editor assets (WYSIWYG editor scripts) on the GF form editor page.
 *
 * @return void
 */
function gform_helper_form_editor_assets() {
	if ( ! class_exists( 'GFForms' ) || ! class_exists( 'RGForms' ) || ! RGForms::is_gravity_page() ) {
		return;
	}

	if ( 'gf_edit_forms' !== GFForms::get_page_query_arg() || rgget( 'view' ) ) {
		return;
	}

	wp_enqueue_editor();

	wp_enqueue_script(
		'gf-helper-wysiwyg-editor',
		GF_HELPER_URL . 'assets/js/gf-wysiwyg-editor.js',
		array( 'jquery', 'editor', 'quicktags', 'wp-tinymce', 'word-count' ),
		GF_HELPER_VERSION . '.8',
		true
	);

	wp_localize_script(
		'gf-helper-wysiwyg-editor',
		'gfHelperWysiwyg',
		array(
			'defaultLabel' => esc_html__( 'Untitled', 'gravityforms' ),
		)
	);
}
