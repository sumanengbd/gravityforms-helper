<?php
/**
 * GF_Field_Table
 *
 * Custom Gravity Forms field that renders an HTML table.
 * Each cell supports: Plain Text, Text Input, Number, Textarea,
 * Select, Radio, Checkbox, Email, and Date.
 *
 * @package GravityFormsHelper
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

class GF_Field_Table extends GF_Field {

	/**
	 * The field type identifier.
	 *
	 * @var string
	 */
	public $type = 'table_field';

	/* --------------------------------------------------------------------------
	 * Form Editor — Labels & Placement
	 * -------------------------------------------------------------------------- */

	/**
	 * Returns the field title displayed in the form editor sidebar.
	 *
	 * @return string The field title.
	 */
	public function get_form_editor_field_title() {
		return 'Table Field';
	}

	/**
	 * Returns the description of the field for the form editor.
	 *
	 * @return string The field description.
	 */
	public function get_form_editor_field_description() {
		return 'An HTML table where each cell can contain plain text, inputs, radios, checkboxes, and more.';
	}

	/**
	 * Returns the icon class representing the field in the editor panel.
	 *
	 * @return string Dashicon or Gform icon class.
	 */
	public function get_form_editor_field_icon() {
		return 'gform-icon--entries';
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
			'gf_table_builder_setting',
			'css_class_setting',
			'conditional_logic_field_setting',
		);
	}

	/* --------------------------------------------------------------------------
	 * Form Editor — Inject Table Builder UI
	 * -------------------------------------------------------------------------- */

	/**
	 * Renders the Table Builder UI settings row at position 25.
	 *
	 * @param int $position The position number of the settings row.
	 * @param int $form     The current Form ID.
	 * @return void
	 */
	public function field_settings_rows( $position, $form ) {
        if ( 25 !== $position ) {
            return;
        }
        ?>
        <li class="gf_table_builder_setting field_setting" style="padding:12px 0;">

            <label class="section_label" style="margin-bottom:8px;display:block;">Table Configurator</label>

            <!-- Header row toggle in sidebar -->
            <label style="display:flex;gap:6px;align-items:center;margin-top:6px;margin-bottom:12px;font-size:13px;font-weight:600;">
                <input type="checkbox" id="gf_tb_has_header" style="clip:inherit;clip-path:inherit;position:inherit;margin:inherit;height:1rem;width:1rem;border:1px solid #9092b2;" checked onchange="gfTb.toggleHeaderSidebar(this.checked)">
                Use first row as header
            </label>

            <!-- Hidden field that stores JSON config -->
            <input type="hidden" id="gf_tb_json"
                   onchange="SetFieldProperty('tableConfig', this.value)">

            <!-- Visual Spreadsheet Container embedded in sidebar -->
            <div class="gf-tb-sidebar-wrapper">
                <div id="gf_tb_sidebar_grid"></div>
            </div>

        </li>
        <?php
    }

	/* --------------------------------------------------------------------------
	 * Form Editor — Inline JS for the Table Builder
	 * -------------------------------------------------------------------------- */

	/**
	 * Returns the inline JavaScript rendered on the form editor page.
	 *
	 * @return string The inline JavaScript code.
	 */
	public function get_form_editor_inline_script_on_page_render() {
        ob_start();
        ?>
/* ================================================================
   GF Table Builder — Editor JS
   ================================================================ */
window.gfTb = (function () {

    var CELL_TYPES = [
        { value: 'text_plain',  label: 'Plain Text'  },
        { value: 'text_input',  label: 'Text Input'  },
        { value: 'number',      label: 'Number'      },
        { value: 'textarea',    label: 'Textarea'    },
        { value: 'select',      label: 'Select'      },
        { value: 'radio',       label: 'Radio'       },
        { value: 'checkbox',    label: 'Checkbox'    },
        { value: 'email',       label: 'Email'       },
        { value: 'date',        label: 'Date'        },
    ];

    var state = { rows: 2, cols: 3, hasHeader: true, cells: {} };

    function key(r, c) { return 'r' + r + 'c' + c; }

    function defaultCell() {
        return { type: 'text_plain', content: '', placeholder: '', options: '', required: false };
    }

    function labelForType(t) {
        for (var i = 0; i < CELL_TYPES.length; i++) {
            if (CELL_TYPES[i].value === t) return CELL_TYPES[i].label;
        }
        return t;
    }

    function parseConfig(cfg) {
        var defaultCfg = { rows: 2, cols: 3, hasHeader: true, cells: {} };
        if (!cfg) return defaultCfg;
        try {
            var p = (typeof cfg === 'string') ? JSON.parse(cfg) : cfg;
            if (p && typeof p === 'object') {
                return {
                    rows:      p.rows      || 2,
                    cols:      p.cols      || 3,
                    hasHeader: (p.hasHeader !== undefined) ? p.hasHeader : true,
                    cells:     p.cells     || {}
                };
            }
        } catch (e) {
            console.warn('GF Table Field: failed to parse config', e);
        }
        return defaultCfg;
    }

    function syncState(parsed) {
        state.rows      = parsed.rows      || 2;
        state.cols      = parsed.cols      || 3;
        state.hasHeader = (parsed.hasHeader !== undefined) ? parsed.hasHeader : true;
        state.cells     = parsed.cells     || {};
    }

    function saveConfig() {
        var json = JSON.stringify({
            rows: state.rows,
            cols: state.cols,
            hasHeader: state.hasHeader,
            cells: state.cells
        });
        
        var jsonEl = document.getElementById('gf_tb_json');
        if (jsonEl) {
            jsonEl.value = json;
        }
        SetFieldProperty('tableConfig', json);
        renderSidebarGrid();
        RefreshSelectedFieldPreview();
    }

    function toggleHeaderSidebar(checked) {
        state.hasHeader = checked;
        saveConfig();
    }

    function insertRow(insertIdx) {
        var fresh = {};
        for (var r = state.rows - 1; r >= insertIdx; r--) {
            for (var c = 0; c < state.cols; c++) {
                var oldKey = key(r, c);
                var newKey = key(r + 1, c);
                if (state.cells[oldKey]) {
                    fresh[newKey] = state.cells[oldKey];
                }
            }
        }
        for (var r = 0; r < insertIdx; r++) {
            for (var c = 0; c < state.cols; c++) {
                var k = key(r, c);
                if (state.cells[k]) {
                    fresh[k] = state.cells[k];
                }
            }
        }
        for (var c = 0; c < state.cols; c++) {
            var k = key(insertIdx, c);
            fresh[k] = defaultCell();
        }
        state.cells = fresh;
        state.rows++;
        saveConfig();
    }

    function deleteRow(deleteIdx) {
        if (state.rows <= 1) {
            alert('Cannot delete the last row.');
            return;
        }
        var fresh = {};
        for (var r = 0; r < deleteIdx; r++) {
            for (var c = 0; c < state.cols; c++) {
                var k = key(r, c);
                if (state.cells[k]) {
                    fresh[k] = state.cells[k];
                }
            }
        }
        for (var r = deleteIdx + 1; r < state.rows; r++) {
            for (var c = 0; c < state.cols; c++) {
                var oldKey = key(r, c);
                var newKey = key(r - 1, c);
                if (state.cells[oldKey]) {
                    fresh[newKey] = state.cells[oldKey];
                }
            }
        }
        state.cells = fresh;
        state.rows--;
        saveConfig();
    }

    function insertColumn(insertIdx) {
        var fresh = {};
        for (var c = state.cols - 1; c >= insertIdx; c--) {
            for (var r = 0; r < state.rows; r++) {
                var oldKey = key(r, c);
                var newKey = key(r, c + 1);
                if (state.cells[oldKey]) {
                    fresh[newKey] = state.cells[oldKey];
                }
            }
        }
        for (var c = 0; c < insertIdx; c++) {
            for (var r = 0; r < state.rows; r++) {
                var k = key(r, c);
                if (state.cells[k]) {
                    fresh[k] = state.cells[k];
                }
            }
        }
        for (var r = 0; r < state.rows; r++) {
            var k = key(r, insertIdx);
            fresh[k] = defaultCell();
        }
        state.cells = fresh;
        state.cols++;
        saveConfig();
    }

    function deleteColumn(deleteIdx) {
        if (state.cols <= 1) {
            alert('Cannot delete the last column.');
            return;
        }
        var fresh = {};
        for (var c = 0; c < deleteIdx; c++) {
            for (var r = 0; r < state.rows; r++) {
                var k = key(r, c);
                if (state.cells[k]) {
                    fresh[k] = state.cells[k];
                }
            }
        }
        for (var c = deleteIdx + 1; c < state.cols; c++) {
            for (var r = 0; r < state.rows; r++) {
                var oldKey = key(r, c);
                var newKey = key(r, c - 1);
                if (state.cells[oldKey]) {
                    fresh[newKey] = state.cells[oldKey];
                }
            }
        }
        state.cells = fresh;
        state.cols--;
        saveConfig();
    }

    function renderSidebarGrid() {
        var grid = document.getElementById('gf_tb_sidebar_grid');
        if (!grid) return;

        var oldScrollLeft = 0;
        var oldScrollTop = 0;
        if (grid.firstElementChild) {
            oldScrollLeft = grid.firstElementChild.scrollLeft;
            oldScrollTop = grid.firstElementChild.scrollTop;
        }

        var html = '<div class="gf-tb-builder-wrap"><table class="gf-tb-builder-table">';
        
        // Header Row (Column Letters)
        html += '<thead><tr>';
        html += '<th class="gf-tb-corner"></th>'; // Top-left empty
        
        for (var c = 0; c < state.cols; c++) {
            var letter = String.fromCharCode(65 + c);
            html += '<th class="gf-tb-col-hdr">';
            
            // + on the top-left corner of this header
            html += '<button type="button" class="gf-tb-circle-btn add-col" style="left: -10px;" onclick="gfTb.insertColumn(' + c + ')" title="Add column before">+</button>';
            
            // If it's the last column, also add + on the top-right
            if (c === state.cols - 1) {
                html += '<button type="button" class="gf-tb-circle-btn add-col" style="right: -10px;" onclick="gfTb.insertColumn(' + (c + 1) + ')" title="Add column after">+</button>';
            }
            
            html += letter;
            html += '</th>';
        }
        
        html += '<th class="gf-tb-corner"></th>'; // Top-right empty for row deletes
        html += '</tr></thead>';

        // Body Rows
        html += '<tbody>';
        for (var r = 0; r < state.rows; r++) {
            var isHdr = state.hasHeader && r === 0;
            html += '<tr>';
            
            // Row Number Header
            html += '<td class="gf-tb-row-hdr">';
            // + on top-left of this row header
            html += '<button type="button" class="gf-tb-circle-btn add-row" style="top: -10px;" onclick="gfTb.insertRow(' + r + ')" title="Add row before">+</button>';
            
            // If it's the last row, also add + on the bottom-left
            if (r === state.rows - 1) {
                html += '<button type="button" class="gf-tb-circle-btn add-row" style="bottom: -10px;" onclick="gfTb.insertRow(' + (r + 1) + ')" title="Add row after">+</button>';
            }
            
            html += (r + 1);
            html += '</td>';

            // Data Cells
            for (var c = 0; c < state.cols; c++) {
                var k = key(r, c);
                var cell = state.cells[k] || defaultCell();
                var cellClass = isHdr ? 'gf-tb-data-cell gf-tb-is-hdr' : 'gf-tb-data-cell';

                html += '<td class="' + cellClass + '" onclick="gfTb.editCell(\'' + k + '\')">';
                html += '<div class="gf-tb-cell-inner">';
                html += '<span class="gf-tb-cell-badge">' + labelForType(cell.type) + '</span>';
                html += '<div class="gf-tb-cell-content">' 
                      + (cell.content ? escHtml(cell.content) : '<em style="opacity:0.4;">— empty —</em>') 
                      + '</div>';
                html += '</div>';
                html += '</td>';
            }

            // Row Delete Button
            html += '<td class="gf-tb-row-del-cell">';
            html += '<button type="button" class="gf-tb-circle-btn static" onclick="gfTb.deleteRow(' + r + ')" title="Delete row">-</button>';
            html += '</td>';
            
            html += '</tr>';
        }
        html += '</tbody>';

        // Footer Row (Column Deletes)
        html += '<tfoot><tr>';
        html += '<td class="gf-tb-corner"></td>'; // Bottom-left empty
        
        for (var c = 0; c < state.cols; c++) {
            html += '<td class="gf-tb-col-del-cell">';
            html += '<button type="button" class="gf-tb-circle-btn static" onclick="gfTb.deleteColumn(' + c + ')" title="Delete column">-</button>';
            html += '</td>';
        }
        
        html += '<td class="gf-tb-corner"></td>'; // Bottom-right empty
        html += '</tr></tfoot>';

        html += '</table></div>';
        grid.innerHTML = html;

        if (grid.firstElementChild) {
            // Restore scroll position
            grid.firstElementChild.scrollLeft = oldScrollLeft;
            grid.firstElementChild.scrollTop = oldScrollTop;
            
            // If they were at the far right, maybe they just added a column, keep it scrolled to the new far right.
            // A simple trick is to do a small timeout to let the DOM calculate the new scrollWidth.
            if (oldScrollLeft > 0) {
                setTimeout(function() {
                    // Try to restore again after layout
                    grid.firstElementChild.scrollLeft = oldScrollLeft;
                }, 10);
            }
        }
    }

    function editCell(k) {
        var cell     = state.cells[k] || defaultCell();
        var typeOpts = CELL_TYPES.map(function (t) {
            return '<option value="' + t.value + '"'
                 + (cell.type === t.value ? ' selected' : '')
                 + '>' + t.label + '</option>';
        }).join('');

        var overlay = document.createElement('div');
        overlay.id  = 'gf-tb-overlay';
        overlay.style.cssText = 'position:fixed;inset:0;background:rgba(15,23,42,.45);backdrop-filter:blur(2px);z-index:101000;'
                              + 'display:flex;align-items:center;justify-content:center;';

        overlay.innerHTML =
            '<div style="background:#fff;border-radius:8px;padding:20px;width:380px;'
          + 'max-width:95vw;box-shadow:0 20px 25px -5px rgba(0,0,0,0.15), 0 10px 10px -5px rgba(0,0,0,0.04); font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Oxygen, Ubuntu, Cantarell, \"Open Sans\", \"Helvetica Neue\", sans-serif;">'
          + '<h3 style="margin:0 0 14px;font-size:14px;font-weight:700;color:#1e293b;border-bottom:1px solid #e2e8f0;padding-bottom:8px;">Edit Cell [' + k + ']</h3>'

          + '<div style="margin-bottom:10px;">'
          + '<label style="display:block;font-size:11px;font-weight:600;color:#475569;margin-bottom:4px;">Cell Type</label>'
          + '<select id="gf_m_type" onchange="gfTb.updateModalFieldsVisibility()" style="width:100%;padding:5px 10px;border:1px solid #cbd5e1;border-radius:4px;">'
          + typeOpts + '</select></div>'

          + '<div id="gf_m_content_container" style="margin-bottom:10px;">'
          + '<label style="display:block;font-size:11px;font-weight:600;color:#475569;margin-bottom:4px;">Content / Label</label>'
          + '<input type="text" id="gf_m_content" value="' + escAttr(cell.content) + '"'
          + ' placeholder="Cell text or input label"'
          + ' style="width:100%;padding:5px 10px;border:1px solid #cbd5e1;border-radius:4px;box-sizing:border-box;"></div>'

          + '<div id="gf_m_placeholder_container" style="margin-bottom:10px;">'
          + '<label style="display:block;font-size:11px;font-weight:600;color:#475569;margin-bottom:4px;">Placeholder</label>'
          + '<input type="text" id="gf_m_placeholder" value="' + escAttr(cell.placeholder) + '"'
          + ' placeholder="Enter placeholder text"'
          + ' style="width:100%;padding:5px 10px;border:1px solid #cbd5e1;border-radius:4px;box-sizing:border-box;"></div>'

          + '<div id="gf_m_options_container" style="margin-bottom:10px;">'
          + '<label style="display:block;font-size:11px;font-weight:600;color:#475569;margin-bottom:4px;">Choices / Options <span style="font-weight:400;color:#64748b;">(comma-separated)</span></label>'
          + '<input type="text" id="gf_m_options" value="' + escAttr(cell.options) + '"'
          + ' placeholder="Option A, Option B, Option C"'
          + ' style="width:100%;padding:5px 10px;border:1px solid #cbd5e1;border-radius:4px;box-sizing:border-box;"></div>'

          + '<div id="gf_m_required_container" style="margin-bottom:14px;">'
          + '<label style="display:flex;gap:6px;align-items:center;font-size:12px;font-weight:600;color:#475569;cursor:pointer;">'
          + '<input type="checkbox" id="gf_m_required"' + (cell.required ? ' checked' : '') + ' style="margin:0;">'
          + ' Mark as required</label></div>'

          + '<div style="display:flex;gap:8px;justify-content:flex-end;border-top:1px solid #e2e8f0;padding-top:12px;margin-top:14px;">'
          + '<button type="button" class="button" onclick="gfTb.closeModal()" style="height:30px;line-height:28px;font-size:12px;">Cancel</button>'
          + '<button type="button" class="button button-primary" onclick="gfTb.saveCell(\'' + k + '\')" style="height:30px;line-height:28px;font-size:12px;">Save Cell</button>'
          + '</div>'
          + '</div>';

        document.body.appendChild(overlay);
        updateModalFieldsVisibility();
    }

    function updateModalFieldsVisibility() {
        var typeEl = document.getElementById('gf_m_type');
        if (!typeEl) return;
        var type = typeEl.value;
        
        var contentCont = document.getElementById('gf_m_content_container');
        var placeholderCont = document.getElementById('gf_m_placeholder_container');
        var optionsCont = document.getElementById('gf_m_options_container');
        var requiredCont = document.getElementById('gf_m_required_container');

        if (contentCont) contentCont.style.display = 'block';

        var showPlaceholder = ['text_input', 'number', 'textarea', 'email', 'date'].indexOf(type) !== -1;
        if (placeholderCont) {
            placeholderCont.style.display = showPlaceholder ? 'block' : 'none';
        }

        var showOptions = ['select', 'radio', 'checkbox'].indexOf(type) !== -1;
        if (optionsCont) {
            optionsCont.style.display = showOptions ? 'block' : 'none';
        }

        var showRequired = type !== 'text_plain';
        if (requiredCont) {
            requiredCont.style.display = showRequired ? 'block' : 'none';
        }
    }

    function saveCell(k) {
        var typeEl = document.getElementById('gf_m_type');
        var contentEl = document.getElementById('gf_m_content');
        var placeholderEl = document.getElementById('gf_m_placeholder');
        var optionsEl = document.getElementById('gf_m_options');
        var requiredEl = document.getElementById('gf_m_required');

        state.cells[k] = {
            type:        typeEl ? typeEl.value : 'text_plain',
            content:     contentEl ? contentEl.value : '',
            placeholder: placeholderEl ? placeholderEl.value : '',
            options:     optionsEl ? optionsEl.value : '',
            required:    requiredEl ? requiredEl.checked : false,
        };
        closeModal();
        saveConfig();
    }

    function closeModal() {
        var el = document.getElementById('gf-tb-overlay');
        if (el) el.parentNode.removeChild(el);
    }

    function escAttr(s) {
        return (s || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;')
                        .replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }
    function escHtml(s) {
        return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    return {
        syncState:                    syncState,
        toggleHeaderSidebar:          toggleHeaderSidebar,
        insertRow:                    insertRow,
        deleteRow:                    deleteRow,
        insertColumn:                 insertColumn,
        deleteColumn:                 deleteColumn,
        renderSidebarGrid:            renderSidebarGrid,
        editCell:                     editCell,
        updateModalFieldsVisibility:  updateModalFieldsVisibility,
        saveCell:                     saveCell,
        closeModal:                   closeModal,
        parseConfig:                  parseConfig
    };
})();

function SetDefaultValues_table_field(field) {
    field.label = 'Table Field';
    field.tableConfig = JSON.stringify({
        rows: 3,
        cols: 3,
        hasHeader: true,
        cells: {
            'r0c0': { type: 'text_plain', content: 'Header 1', placeholder: '', options: '', required: false },
            'r0c1': { type: 'text_plain', content: 'Header 2', placeholder: '', options: '', required: false },
            'r0c2': { type: 'text_plain', content: 'Header 3', placeholder: '', options: '', required: false },
            'r1c0': { type: 'text_input', content: '', placeholder: '', options: '', required: false },
            'r1c1': { type: 'text_input', content: '', placeholder: '', options: '', required: false },
            'r1c2': { type: 'text_input', content: '', placeholder: '', options: '', required: false },
            'r2c0': { type: 'text_input', content: '', placeholder: '', options: '', required: false },
            'r2c1': { type: 'text_input', content: '', placeholder: '', options: '', required: false },
            'r2c2': { type: 'text_input', content: '', placeholder: '', options: '', required: false }
        }
    });
}

jQuery(document).on('gform_load_field_settings', function (e, field) {
    if (field && field.type === 'table_field') {
        var cfg = field.tableConfig;
        if (!cfg) {
            cfg = GetFieldProperty('tableConfig');
        }
        var parsed = gfTb.parseConfig(cfg);

        gfTb.syncState(parsed);

        var jsonEl = document.getElementById('gf_tb_json');
        if (jsonEl) {
            jsonEl.value = typeof cfg === 'string' ? cfg : JSON.stringify(parsed);
        }

        var hdrEl = document.getElementById('gf_tb_has_header');
        if (hdrEl) {
            hdrEl.checked = parsed.hasHeader;
        }

        gfTb.renderSidebarGrid();
    }
});
        <?php
        return ob_get_clean();
    }

	/**
	 * Class constructor.
	 *
	 * @param array $data Field properties.
	 */
	public function __construct( $data = array() ) {
		parent::__construct( $data );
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

	/* --------------------------------------------------------------------------
	 * Front-end HTML
	 * -------------------------------------------------------------------------- */

	/**
	 * Generates the front-end HTML for the table field.
	 *
	 * @param array        $form  The form object.
	 * @param string|array $value The field value.
	 * @param array|null   $entry The entry object.
	 * @return string The rendered table HTML.
	 */
	public function get_field_input( $form, $value = '', $entry = null ) {
        $cfg = $this->_get_config();
        if ( empty( $cfg ) ) {
            return '<p style="color:red;">Table Field: not configured yet.</p>';
        }

        $rows      = (int) ( $cfg['rows']      ?? 2 );
        $cols      = (int) ( $cfg['cols']      ?? 3 );
        $hasHeader = (bool) ( $cfg['hasHeader'] ?? true );
        $cells     = $cfg['cells'] ?? array();
        $fid       = $this->id;

        $saved = array();
        if ( ! empty( $value ) ) {
            if ( is_array( $value ) ) {
                $saved = $value;
            } else {
                $dec = json_decode( $value, true );
                if ( is_array( $dec ) ) {
                    $saved = $dec;
                }
            }
        }

        ob_start();
        $tid = 'gf_table_field_' . $fid;
        echo '<div class="ginput_container ginput_container_table_field">';
        echo '<table class="gf-table-field" id="' . esc_attr( $tid ) . '">';

        for ( $r = 0; $r < $rows; $r++ ) {
            $is_hdr = $hasHeader && $r === 0;
            echo '<tr>';
            for ( $c = 0; $c < $cols; $c++ ) {
                $k    = 'r' . $r . 'c' . $c;
                $cell = $cells[ $k ] ?? array( 'type' => 'text_plain', 'content' => '' );
                $ct   = $cell['type']        ?? 'text_plain';
                $lbl  = $cell['content']     ?? '';
                $ph   = $cell['placeholder'] ?? '';
                $req  = ! empty( $cell['required'] );
                $opts = array_filter( array_map( 'trim', explode( ',', $cell['options'] ?? '' ) ) );
                $iname = 'input_' . $fid . '_' . $k;
                $sval  = $saved[ $k ] ?? '';
                $tag   = $is_hdr ? 'th' : 'td';

                echo '<' . $tag . '>';

                if ( $is_hdr || $ct === 'text_plain' ) {
                    echo esc_html( $lbl );

                } elseif ( in_array( $ct, array( 'text_input', 'number', 'email', 'date' ), true ) ) {
                    $itype = $ct === 'text_input' ? 'text' : $ct;
                    if ( $lbl ) echo '<label>' . esc_html( $lbl ) . ( $req ? ' <span class="gf-tf-req">*</span>' : '' ) . '</label>';
                    echo '<input type="' . esc_attr( $itype ) . '"'
                       . ' name="' . esc_attr( $iname ) . '"'
                       . ' value="' . esc_attr( $sval ) . '"'
                       . ( $ph  ? ' placeholder="' . esc_attr( $ph ) . '"' : '' )
                       . ( $req ? ' required' : '' ) . '>';

                } elseif ( $ct === 'textarea' ) {
                    if ( $lbl ) echo '<label>' . esc_html( $lbl ) . ( $req ? ' <span class="gf-tf-req">*</span>' : '' ) . '</label>';
                    echo '<textarea name="' . esc_attr( $iname ) . '"'
                       . ( $ph  ? ' placeholder="' . esc_attr( $ph ) . '"' : '' )
                       . ( $req ? ' required' : '' ) . '>'
                       . esc_textarea( $sval ) . '</textarea>';

                } elseif ( $ct === 'select' ) {
                    if ( $lbl ) echo '<label>' . esc_html( $lbl ) . ( $req ? ' <span class="gf-tf-req">*</span>' : '' ) . '</label>';
                    echo '<select name="' . esc_attr( $iname ) . '"' . ( $req ? ' required' : '' ) . '>';
                    echo '<option value="">-- Select --</option>';
                    foreach ( $opts as $o ) {
                        echo '<option value="' . esc_attr( $o ) . '"' . selected( $sval, $o, false ) . '>' . esc_html( $o ) . '</option>';
                    }
                    echo '</select>';

                } elseif ( $ct === 'radio' ) {
                    if ( $lbl ) echo '<div class="gf-tf-group-label">' . esc_html( $lbl ) . ( $req ? ' <span class="gf-tf-req">*</span>' : '' ) . '</div>';
                    foreach ( $opts as $o ) {
                        echo '<label class="gf-tf-choice"><input type="radio"'
                           . ' name="' . esc_attr( $iname ) . '"'
                           . ' value="' . esc_attr( $o ) . '"'
                           . checked( $sval, $o, false )
                           . ( $req ? ' required' : '' ) . '> '
                           . esc_html( $o ) . '</label>';
                    }

                } elseif ( $ct === 'checkbox' ) {
                    if ( $lbl ) echo '<div class="gf-tf-group-label">' . esc_html( $lbl ) . '</div>';
                    $saved_arr = is_array( $sval ) ? $sval : ( $sval ? explode( ',', $sval ) : array() );
                    foreach ( $opts as $o ) {
                        echo '<label class="gf-tf-choice"><input type="checkbox"'
                           . ' name="' . esc_attr( $iname ) . '[]"'
                           . ' value="' . esc_attr( $o ) . '"'
                           . ( in_array( $o, $saved_arr, true ) ? ' checked' : '' ) . '> '
                           . esc_html( $o ) . '</label>';
                    }
                }

                echo '</' . $tag . '>';
            }
            echo '</tr>';
        }
        echo '</table></div>';
        return ob_get_clean();
    }

	/* --------------------------------------------------------------------------
	 * Collect POST data as JSON string
	 * -------------------------------------------------------------------------- */

	/**
	 * Collects submitted POST data from each cell and returns a JSON string.
	 *
	 * @param array $field_values            The field values array.
	 * @param bool  $get_from_post_global_var Whether to read from $_POST.
	 * @return string JSON-encoded submitted values.
	 */
	public function get_value_submission( $field_values, $get_from_post_global_var = true ) {
        $cfg   = $this->_get_config();
        $rows  = (int) ( $cfg['rows'] ?? 0 );
        $cols  = (int) ( $cfg['cols'] ?? 0 );
        $cells = $cfg['cells'] ?? array();
        $fid   = $this->id;
        $out   = array();

        for ( $r = 0; $r < $rows; $r++ ) {
            for ( $c = 0; $c < $cols; $c++ ) {
                $k    = 'r' . $r . 'c' . $c;
                $cell = $cells[ $k ] ?? array();
                $ct   = $cell['type'] ?? 'text_plain';
                $iname = 'input_' . $fid . '_' . $k;

                if ( $ct === 'text_plain' ) {
                    $out[ $k ] = $cell['content'] ?? '';
                } elseif ( $ct === 'checkbox' ) {
                    $val = rgpost( $iname );
                    $out[ $k ] = is_array( $val ) ? implode( ', ', array_map( 'sanitize_text_field', $val ) ) : '';
                } else {
                    $out[ $k ] = sanitize_text_field( (string) rgpost( $iname ) );
                }
            }
        }

        return wp_json_encode( $out, JSON_UNESCAPED_UNICODE );
    }

	/* --------------------------------------------------------------------------
	 * Validation & Submission Empty Checks
	 * -------------------------------------------------------------------------- */

	/**
	 * Checks whether all input cells in the table are empty.
	 *
	 * @param int $form_id The current Form ID.
	 * @return bool True if all input cells are empty.
	 */
	public function is_value_submission_empty( $form_id ) {
        $cfg   = $this->_get_config();
        $rows  = (int) ( $cfg['rows'] ?? 0 );
        $cols  = (int) ( $cfg['cols'] ?? 0 );
        $cells = $cfg['cells'] ?? array();
        $fid   = $this->id;

        $has_input_fields = false;

        for ( $r = 0; $r < $rows; $r++ ) {
            for ( $c = 0; $c < $cols; $c++ ) {
                $k    = 'r' . $r . 'c' . $c;
                $cell = $cells[ $k ] ?? array();
                $ct   = $cell['type'] ?? 'text_plain';
                $iname = 'input_' . $fid . '_' . $k;

                if ( $ct === 'text_plain' ) {
                    continue;
                }

                $has_input_fields = true;
                $val = rgpost( $iname );

                if ( is_array( $val ) ) {
                    $val = array_filter( $val );
                    if ( ! empty( $val ) ) {
                        return false;
                    }
                } else {
                    if ( strlen( trim( (string) $val ) ) > 0 ) {
                        return false;
                    }
                }
            }
        }

        // If there are no input fields at all (plain text only), it's not "empty"
        if ( ! $has_input_fields ) {
            return false;
        }

        return true;
    }

	/**
	 * Validates submitted values, checking required cells.
	 *
	 * @param string|array $value The submitted field value.
	 * @param array        $form  The current Form object.
	 * @return void
	 */
	public function validate( $value, $form ) {
        $cfg   = $this->_get_config();
        $cells = $cfg['cells'] ?? array();
        $saved = is_array( $value ) ? $value : json_decode( $value, true );
        if ( ! is_array( $saved ) ) {
            return;
        }
        foreach ( $cells as $k => $cell ) {
            if ( ! empty( $cell['required'] ) && empty( $saved[ $k ] ) ) {
                $this->failed_validation  = true;
                $this->validation_message = sprintf(
                    'The "%s" cell is required.',
                    esc_html( $cell['content'] ?: $k )
                );
                return;
            }
        }
    }

	/* --------------------------------------------------------------------------
	 * Entry Detail View
	 * -------------------------------------------------------------------------- */

	/**
	 * Renders the entry detail view for this field.
	 *
	 * @param string|array $value    The saved value.
	 * @param string       $currency The currency format.
	 * @param bool         $use_text Whether to use text format.
	 * @param string       $format   Output format: 'html' or 'text'.
	 * @param string       $media    The media type: 'screen' or 'email'.
	 * @return string The rendered entry detail HTML or text.
	 */
	public function get_value_entry_detail( $value, $currency = '', $use_text = false, $format = 'html', $media = 'screen' ) {
        $cfg  = $this->_get_config();
        if ( empty( $cfg ) ) return $value;

        $rows      = (int) ( $cfg['rows']      ?? 0 );
        $cols      = (int) ( $cfg['cols']      ?? 0 );
        $hasHeader = (bool) ( $cfg['hasHeader'] ?? true );
        $cells     = $cfg['cells'] ?? array();
        $saved     = is_array( $value ) ? $value : json_decode( $value, true );

        if ( ! is_array( $saved ) ) return esc_html( $value );

        if ( $format === 'text' ) {
            $lines = array();
            foreach ( $saved as $k => $v ) {
                $label   = $cells[ $k ]['content'] ?? $k;
                $lines[] = $label . ': ' . $v;
            }
            return implode( "\n", $lines );
        }

        ob_start();
        echo '<table style="border-collapse:collapse;width:100%;font-size:13px;">';
        for ( $r = 0; $r < $rows; $r++ ) {
            $is_hdr = $hasHeader && $r === 0;
            echo '<tr>';
            for ( $c = 0; $c < $cols; $c++ ) {
                $k   = 'r' . $r . 'c' . $c;
                $tag = $is_hdr ? 'th' : 'td';
                $bg  = $is_hdr ? '#2c3e50' : ( $r % 2 === 0 ? '#f6f7f8' : '#fff' );
                $fg  = $is_hdr ? '#fff' : '#333';
                echo '<' . $tag . ' style="border:1px solid #ddd;padding:7px 10px;background:' . $bg . ';color:' . $fg . ';">';
                echo esc_html( $saved[ $k ] ?? ( $cells[ $k ]['content'] ?? '' ) );
                echo '</' . $tag . '>';
            }
            echo '</tr>';
        }
        echo '</table>';
        return ob_get_clean();
    }

	/* --------------------------------------------------------------------------
	 * Helper: Parse tableConfig
	 * -------------------------------------------------------------------------- */

	/**
	 * Parses the tableConfig property (may be JSON string or array).
	 *
	 * @return array The parsed table configuration.
	 */
	private function _get_config() {
        $raw = $this->tableConfig ?? '';
        if ( ! $raw ) return array();
        if ( is_array( $raw ) ) return $raw;
        $decoded = json_decode( $raw, true );
        return is_array( $decoded ) ? $decoded : array();
    }
}

// Register the field with Gravity Forms.
GF_Fields::register( new GF_Field_Table() );
