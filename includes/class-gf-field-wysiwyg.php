<?php
/**
 * GF_Field_Wysiwyg
 *
 * Custom Gravity Forms field that displays a label, description,
 * and rich HTML content configured via the WordPress editor.
 *
 * @package GravityFormsHelper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GF_Field_Wysiwyg extends GF_Field {

	/**
	 * The field type.
	 *
	 * @var string
	 */
	public $type = 'wysiwyg_editor';

	/**
	 * Rich HTML content from the WordPress editor.
	 *
	 * @var string
	 */
	public $wysiwygContent = '';

	/**
	 * Class constructor.
	 *
	 * @param array $data Field properties.
	 */
	public function __construct( $data = array() ) {
		parent::__construct( $data );

		if ( ! isset( $this->wysiwygContent ) ) {
			$this->wysiwygContent = '';
		}

		$this->migrate_legacy_properties();
	}

	/**
	 * Returns the default field label when none is set.
	 *
	 * @return string
	 */
	public function get_default_label() {
		return esc_html__( 'Untitled', 'gravityforms' );
	}

	/**
	 * Copies legacy wysiwygTitle/wysiwygDescription values into standard GF properties.
	 *
	 * @return void
	 */
	private function migrate_legacy_properties() {
		if ( ! empty( $this->wysiwygTitle ) && '' === $this->label ) {
			$this->label = $this->wysiwygTitle;
		}

		if ( ! empty( $this->wysiwygDescription ) && '' === $this->description ) {
			$this->description = $this->wysiwygDescription;
		}
	}

	/**
	 * Returns the field title for the form editor sidebar.
	 *
	 * @return string
	 */
	public function get_form_editor_field_title() {
		return esc_html__( 'WYSIWYG Editor', 'gravityforms-helper' );
	}

	/**
	 * Returns the field description for the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_field_description() {
		return esc_html__( 'Displays a field label, description, and rich content block. Users cannot input data into this field.', 'gravityforms-helper' );
	}

	/**
	 * Returns the icon class for the form editor panel.
	 *
	 * @return string
	 */
	public function get_form_editor_field_icon() {
		return 'gform-icon--embed';
	}

	/**
	 * Defines where the button appears in the Gravity Forms editor.
	 *
	 * @return array
	 */
	public function get_form_editor_button() {
		return array(
			'group' => 'advanced_fields',
			'text'  => $this->get_form_editor_field_title(),
		);
	}

	/**
	 * Returns the settings displayed for this field in the sidebar.
	 *
	 * @return array
	 */
	public function get_form_editor_field_settings() {
		return array(
			'label_setting',
			'description_setting',
			'label_placement_setting',
			'wysiwyg_content_settings',
			'css_class_setting',
			'conditional_logic_field_setting',
		);
	}

	/**
	 * Renders the Content editor setting.
	 *
	 * @param int $position The position number of the settings row.
	 * @param int $form_id  The current Form ID.
	 * @return void
	 */
	public function field_settings_rows( $position, $form_id ) {
		if ( 1200 !== (int) $position ) {
			return;
		}
		?>
		<li class="wysiwyg_content_settings field_setting">
			<label class="section_label">
				<?php esc_html_e( 'Content', 'gravityforms-helper' ); ?>
			</label>
			<div id="gf_wysiwyg_editor_wrap" class="gf-wysiwyg-editor-wrap gform-theme__no-reset">
				<?php
				wp_editor(
					'',
					'gf_wysiwyg_content',
					array(
						'textarea_name' => 'gf_wysiwyg_content',
						'media_buttons' => false,
						'teeny'         => false,
						'quicktags'     => true,
						'textarea_rows' => 12,
						'editor_class'  => 'gf-wysiwyg-content-editor',
						'editor_height' => 280,
						'tinymce'       => array(
							'wp_skip_init' => true,
						),
					)
				);
				?>
			</div>
		</li>
		<?php
	}

	/**
	 * Inline JavaScript for the WYSIWYG field settings in the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_inline_script_on_page_render() {
		return '';
	}

	/**
	 * Returns stylesheets to enqueue in the form editor.
	 *
	 * @return array
	 */
	public function get_form_editor_stylesheets() {
		return array(
			GF_HELPER_URL . 'assets/css/gravityforms-helper.css',
		);
	}

	/**
	 * Returns "Untitled" when the field label is empty.
	 *
	 * @param bool   $force_frontend_label Should the frontend label be displayed in the admin even if an admin label is configured.
	 * @param string $value                The field value.
	 * @return string
	 */
	public function get_field_label( $force_frontend_label, $value ) {
		$label = parent::get_field_label( $force_frontend_label, $value );

		if ( '' === $label ) {
			return $this->get_default_label();
		}

		return $label;
	}

	/**
	 * Renders the rich content on the frontend and in the form editor preview.
	 *
	 * @param array        $form  The form object.
	 * @param string|array $value The field value.
	 * @param array|null   $entry The entry object.
	 * @return string
	 */
	public function get_field_input( $form, $value = '', $entry = null ) {
		$content = isset( $this->wysiwygContent ) ? $this->wysiwygContent : '';

		if ( '' === $content ) {
			return '';
		}

		return sprintf(
			'<div class="ginput_container ginput_container_wysiwyg_editor"><div class="gf-wysiwyg-content">%s</div></div>',
			wp_kses_post( $content )
		);
	}

	/**
	 * Disable saving data for this display-only field.
	 *
	 * @param string|array $value      The value to be saved.
	 * @param array        $form       The current Form object.
	 * @param string       $input_name The input name property.
	 * @param int          $lead_id    The current entry ID.
	 * @param array        $lead       The current lead data.
	 * @return string
	 */
	public function get_value_save_entry( $value, $form, $input_name, $lead_id, $lead ) {
		return '';
	}

	/**
	 * Returns true so Gravity Forms skips validation for this field.
	 *
	 * @param int $form_id The current Form ID.
	 * @return bool
	 */
	public function is_value_submission_empty( $form_id ) {
		return true;
	}
}

GF_Fields::register( new GF_Field_Wysiwyg() );

add_action( 'gform_editor_js_set_default_values', 'gform_helper_wysiwyg_field_set_default_values' );

/**
 * Injects default values for the WYSIWYG field in the Gravity Forms editor.
 *
 * @return void
 */
function gform_helper_wysiwyg_field_set_default_values() {
	?>
			case 'wysiwyg_editor' :
			field.label = <?php echo wp_json_encode( esc_html__( 'Untitled', 'gravityforms' ) ); ?>;
			field.description = '';
			field.wysiwygContent = '<p>' + <?php echo wp_json_encode( esc_html__( 'Add your content here using the editor in field settings.', 'gravityforms-helper' ) ); ?> + '</p>';
			break;

	<?php
}
