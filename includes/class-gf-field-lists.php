<?php
/**
 * GF_Field_Lists
 *
 * Custom Gravity Forms field that renders a static list (UL) of items.
 *
 * @package GravityFormsHelper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class GF_Field_Lists extends GF_Field {

	/**
	 * The field type.
	 *
	 * @var string
	 */
	public $type = 'custom_list';

	/**
	 * List type: 'unordered' (default) or 'ordered'.
	 *
	 * @var string
	 */
	public $list_type = 'unordered';

	/**
	 * Class constructor. Sets default list choices and list type if not already set.
	 *
	 * @param array $data Field properties.
	 */
	public function __construct( $data = array() ) {
		parent::__construct( $data );
		if ( empty( $this->choices ) || ! is_array( $this->choices ) ) {
			$this->choices = array(
				array( 'text' => 'First Item', 'value' => 'First Item' ),
				array( 'text' => 'Second Item', 'value' => 'Second Item' ),
				array( 'text' => 'Third Item', 'value' => 'Third Item' ),
			);
		}
		if ( empty( $this->list_type ) || ! in_array( $this->list_type, array( 'unordered', 'ordered' ), true ) ) {
			$this->list_type = 'unordered';
		}
	}

	/**
	 * Returns the field title to be displayed in the form editor sidebar.
	 *
	 * @return string The field title.
	 */
	public function get_form_editor_field_title() {
		return 'Lists';
	}

	/**
	 * Returns the description of the field for the form editor.
	 *
	 * @return string The field description.
	 */
	public function get_form_editor_field_description() {
		return 'Displays a list of items on the frontend. Users cannot input data into this field.';
	}

	/**
	 * Returns the SVG or Dashicon class representing the field in the editor panel.
	 *
	 * @return string Dashicon class.
	 */
	public function get_form_editor_field_icon() {
		return 'gform-icon--list';
	}

	/**
	 * Defines where the button should appear in the Gravity Forms editor.
	 *
	 * @return array The button configuration.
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
	 * @return array The settings field keys.
	 */
	public function get_form_editor_field_settings() {
		return array(
			'label_setting',
			'label_placement_setting',
			'description_setting',
			'description_placement_setting',
			'list_type_setting',
			'choices_setting',
			'css_class_setting',
			'conditional_logic_field_setting',
		);
	}

	/**
	 * Renders the List Type setting in the form editor (before Choices).
	 *
	 * @param int $position The position number of the settings row.
	 * @param int $form_id  The current Form ID.
	 * @return void
	 */
	public function field_settings_rows( $position, $form_id ) {
		if ( 1350 !== (int) $position ) {
			return;
		}
		?>
		<li class="list_type_setting field_setting">
			<label for="gf_list_type" class="section_label">
				<?php esc_html_e( 'List Type', 'gravityforms-helper' ); ?>
			</label>
			<select id="gf_list_type" onchange="SetFieldProperty('list_type', this.value); RefreshSelectedFieldPreview();">
				<option value="unordered"><?php esc_html_e( 'Unordered (ul)', 'gravityforms-helper' ); ?></option>
				<option value="ordered"><?php esc_html_e( 'Ordered (ol)', 'gravityforms-helper' ); ?></option>
			</select>
		</li>
		<?php
	}

	/**
	 * Inline JavaScript for the List Type setting in the form editor.
	 *
	 * @return string
	 */
	public function get_form_editor_inline_script_on_page_render() {
		ob_start();
		?>
		jQuery(document).on('gform_load_field_settings', function (event, field) {
			if (!field || field.type !== 'custom_list') {
				return;
			}
			var listType = field.list_type || 'unordered';
			if (listType !== 'ordered' && listType !== 'unordered') {
				listType = 'unordered';
			}
			jQuery('#gf_list_type').val(listType);
		});
		<?php
		return ob_get_clean();
	}

	/**
	 * Returns stylesheets to enqueue in the form editor.
	 *
	 * @return array Array of stylesheet URLs.
	 */
	public function get_form_editor_stylesheets() {
		return array(
			GF_HELPER_URL . 'assets/css/gravityforms-helper.css',
		);
	}

	/**
	 * Define the field content to be displayed on the frontend form canvas.
	 *
	 * @param array        $form  The form object.
	 * @param string|array $value The field value.
	 * @param array|null   $entry The entry object.
	 * @return string The field HTML structure.
	 */
	public function get_field_input( $form, $value = '', $entry = null ) {
		$choices = $this->choices;

		if ( empty( $choices ) || ! is_array( $choices ) ) {
			return '';
		}

		$tag  = ( $this->list_type === 'ordered' ) ? 'ol' : 'ul';
		$html = '<div class="ginput_container ginput_container_lists_field">';
		$html .= '<' . $tag . ' class="gf_custom_list_field">';
		foreach ( $choices as $choice ) {
			$text = isset( $choice['text'] ) ? esc_html( $choice['text'] ) : '';
			if ( ! empty( $text ) ) {
				$html .= '<li>' . $text . '</li>';
			}
		}
		$html .= '</' . $tag . '>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Returns the full field inner markup including labels and admin action buttons.
	 *
	 * @param string|array $value                The field value.
	 * @param bool         $force_frontend_label If true, the label will be output.
	 * @param array        $form                 The current Form object.
	 * @return string The field markup wrapper.
	 */
	public function get_field_content( $value, $force_frontend_label, $form ) {
		return parent::get_field_content( $value, $force_frontend_label, $form );
	}

	/**
	 * Disable saving data for this field since it is display-only.
	 *
	 * @param string|array $value      The value to be saved.
	 * @param array        $form       The current Form object.
	 * @param string       $input_name The input name property.
	 * @param int          $lead_id    The current entry ID.
	 * @param array        $lead       The current lead data.
	 * @return string Empty string to prevent saving.
	 */
	public function get_value_save_entry( $value, $form, $input_name, $lead_id, $lead ) {
		return '';
	}

	/**
	 * Returns true so that Gravity Forms knows there's no submitted input data to validate.
	 *
	 * @param int $form_id The current Form ID.
	 * @return bool True if value submission is empty.
	 */
	public function is_value_submission_empty( $form_id ) {
		return true;
	}

	/**
	 * Enable support for configured choices.
	 *
	 * @param string|array $value The value of choices.
	 * @return array The array of choices.
	 */
	public function get_choices( $value ) {
		return $this->choices;
	}
}

// Register the field with Gravity Forms.
GF_Fields::register( new GF_Field_Lists() );

/* --------------------------------------------------------------------------
 * Gravity Forms Editor Default Configuration Hook
 * -------------------------------------------------------------------------- */

add_action( 'gform_editor_js_set_default_values', 'gform_helper_lists_field_set_default_values' );

/**
 * Injects default values for the Lists field in the Gravity Forms editor JavaScript.
 *
 * @return void
 */
function gform_helper_lists_field_set_default_values() {
	?>
			case 'custom_list' :
			field.label = 'Lists';
			field.choices = [
				{ text: 'First Item', value: 'First Item', isSelected: false },
				{ text: 'Second Item', value: 'Second Item', isSelected: false },
				{ text: 'Third Item', value: 'Third Item', isSelected: false }
			];
			field.list_type = 'unordered'; // default list type
			break;

	<?php
}
