( function ( $ ) {
	'use strict';

	var editorId       = 'gf_wysiwyg_content';
	var syncTimer      = null;
	var previewTimer   = null;
	var isInitializing = false;
	var activeFieldId  = null;
	var defaultLabel   = ( window.gfHelperWysiwyg && window.gfHelperWysiwyg.defaultLabel ) || 'Untitled';

	function resolveField( fieldOrArgs ) {
		if ( Array.isArray( fieldOrArgs ) ) {
			return fieldOrArgs[0] || null;
		}

		return fieldOrArgs || null;
	}

	function getEditorContent() {
		if ( typeof tinymce !== 'undefined' ) {
			var editor = tinymce.get( editorId );
			if ( editor && ! editor.isHidden() ) {
				return editor.getContent();
			}
		}

		return $( '#' + editorId ).val() || '';
	}

	function removeTinyMCEInstance() {
		if ( typeof tinymce === 'undefined' ) {
			return;
		}

		var editor = tinymce.get( editorId );
		if ( editor ) {
			editor.remove();
		}
	}

	function isSettingsVisible() {
		return $( '.wysiwyg_content_settings' ).is( ':visible' );
	}

	function waitForVisibleSettings( callback, attempt ) {
		attempt = attempt || 0;

		if ( isSettingsVisible() ) {
			callback();
			return;
		}

		if ( attempt >= 30 ) {
			callback();
			return;
		}

		setTimeout( function () {
			waitForVisibleSettings( callback, attempt + 1 );
		}, 50 );
	}

	function bindEditorSync( editor ) {
		if ( ! editor || editor.gfWysiwygBound ) {
			return;
		}

		editor.on( 'change keyup undo redo', function () {
			if ( isInitializing ) {
				return;
			}
			scheduleSync();
		} );

		editor.on( 'blur', function () {
			if ( isInitializing ) {
				return;
			}
			syncContent( true );
		} );

		editor.gfWysiwygBound = true;
	}

	function initQuicktagsIfNeeded() {
		if ( typeof quicktags === 'undefined' || typeof tinyMCEPreInit === 'undefined' || ! tinyMCEPreInit.qtInit[ editorId ] ) {
			return;
		}

		if ( typeof QTags !== 'undefined' && QTags.getInstance( editorId ) ) {
			return;
		}

		quicktags( tinyMCEPreInit.qtInit[ editorId ] );
	}

	function bindSwitchTabs() {
		var $wrap = $( '#wp-' + editorId + '-wrap' );

		if ( ! $wrap.length ) {
			return;
		}

		$wrap.find( '.wp-switch-editor' ).off( 'click.gfWysiwyg' ).on( 'click.gfWysiwyg', function ( event ) {
			event.preventDefault();
			event.stopPropagation();

			if ( typeof switchEditors === 'undefined' ) {
				return;
			}

			var mode = $( this ).hasClass( 'switch-tmce' ) ? 'tmce' : 'html';
			switchEditors.go( editorId, mode );
		} );
	}

	function initTinyMCE( content ) {
		if ( typeof tinymce === 'undefined' || typeof tinyMCEPreInit === 'undefined' || ! tinyMCEPreInit.mceInit[ editorId ] ) {
			return false;
		}

		var init          = $.extend( true, {}, tinyMCEPreInit.mceInit[ editorId ] );
		var originalSetup = init.setup;

		init.wp_skip_init = false;

		init.setup = function ( editor ) {
			if ( typeof originalSetup === 'function' ) {
				originalSetup( editor );
			}

			editor.on( 'init', function () {
				editor.setContent( content || '' );
				isInitializing = false;
				bindEditorSync( editor );
				bindSwitchTabs();
			} );
		};

		tinymce.init( init );

		if ( typeof switchEditors !== 'undefined' ) {
			switchEditors.go( editorId, 'tmce' );
		}

		bindSwitchTabs();

		return true;
	}

	function initFromWpEditor( content ) {
		if ( typeof wp === 'undefined' || ! wp.editor || ! wp.editor.initialize || ! wp.editor.getDefaultSettings ) {
			return false;
		}

		wp.editor.initialize( editorId, {
			tinymce: {
				wpautop: true,
				height: 280,
				setup: function ( editor ) {
					editor.on( 'init', function () {
						editor.setContent( content || '' );
						isInitializing = false;
						bindEditorSync( editor );
						bindSwitchTabs();
					} );
				}
			},
			quicktags: true,
			mediaButtons: false
		} );

		return true;
	}

	function activateInlineEditor( content, attempt ) {
		var $textarea = $( '#' + editorId );
		var $wrap     = $( '#wp-' + editorId + '-wrap' );

		attempt = attempt || 0;

		if ( ! $textarea.length ) {
			return;
		}

		content = content || '';
		isInitializing = true;
		$textarea.val( content );

		var existing = typeof tinymce !== 'undefined' ? tinymce.get( editorId ) : null;

		if ( existing ) {
			existing.setContent( content );
			isInitializing = false;
			bindEditorSync( existing );
			bindSwitchTabs();

			if ( typeof switchEditors !== 'undefined' ) {
				switchEditors.go( editorId, 'tmce' );
			}

			return;
		}

		initQuicktagsIfNeeded();
		bindSwitchTabs();

		if ( $wrap.length && initTinyMCE( content ) ) {
			return;
		}

		if ( ! $wrap.length && initFromWpEditor( content ) ) {
			return;
		}

		if ( attempt < 15 ) {
			setTimeout( function () {
				activateInlineEditor( content, attempt + 1 );
			}, 200 );
			return;
		}

		isInitializing = false;
	}

	function syncContent( refreshPreview ) {
		if ( isInitializing || typeof SetFieldProperty !== 'function' ) {
			return;
		}

		SetFieldProperty( 'wysiwygContent', getEditorContent() );

		if ( refreshPreview && typeof RefreshSelectedFieldPreview === 'function' ) {
			RefreshSelectedFieldPreview();
		}
	}

	function scheduleSync() {
		clearTimeout( syncTimer );
		clearTimeout( previewTimer );

		syncTimer = setTimeout( function () {
			syncContent( false );
		}, 300 );

		previewTimer = setTimeout( function () {
			syncContent( true );
		}, 1200 );
	}

	function ensureFieldLabel( field ) {
		if ( ! field || field.type !== 'wysiwyg_editor' ) {
			return;
		}

		if ( field.label && $.trim( field.label ) ) {
			return;
		}

		field.label = defaultLabel;

		if ( typeof SetFieldLabel === 'function' ) {
			SetFieldLabel( field.label );
		}

		$( '#field_label' ).val( field.label );

		if ( typeof resetFieldError === 'function' ) {
			resetFieldError( 'label_setting' );
		}

		if ( typeof ResetFieldAccessibilityWarning === 'function' ) {
			ResetFieldAccessibilityWarning( 'label_setting' );
		}
	}

	function migrateLegacyFieldProperties( field ) {
		if ( ! field ) {
			return;
		}

		var migrated = false;

		if ( field.wysiwygTitle && ! field.label ) {
			field.label = field.wysiwygTitle;
			migrated = true;
		}

		if ( field.wysiwygDescription && ! field.description ) {
			field.description = field.wysiwygDescription;
			migrated = true;
		}

		if ( ! migrated ) {
			return;
		}

		if ( field.label && typeof SetFieldLabel === 'function' ) {
			SetFieldLabel( field.label );
			$( '#field_label' ).val( field.label );
		}

		if ( typeof SetFieldDescription === 'function' ) {
			SetFieldDescription( field.description || '' );
			$( '#field_description' ).val( field.description || '' );
		}

		if ( typeof resetFieldError === 'function' ) {
			resetFieldError( 'label_setting' );
		}
	}

	function handleFieldSettings( fieldOrArgs ) {
		var field = resolveField( fieldOrArgs );

		if ( ! field || field.type !== 'wysiwyg_editor' ) {
			if ( activeFieldId !== null ) {
				syncContent( false );
				removeTinyMCEInstance();
				activeFieldId = null;
			}
			return;
		}

		migrateLegacyFieldProperties( field );
		ensureFieldLabel( field );
		activeFieldId = field.id;

		waitForVisibleSettings( function () {
			activateInlineEditor( field.wysiwygContent || '' );
		} );
	}

	function bindEvents() {
		// Stop GF sidebar click handler from stealing focus, but allow Visual/Code tabs.
		$( document ).on( 'mousedown click', '#gf_wysiwyg_editor_wrap .wp-editor-container, #gf_wysiwyg_editor_wrap textarea', function ( event ) {
			event.stopPropagation();
		} );

		$( document ).on( 'blur', '#field_label', function () {
			var field = typeof GetSelectedField === 'function' ? GetSelectedField() : null;

			if ( ! field || field.type !== 'wysiwyg_editor' ) {
				return;
			}

			if ( ! $.trim( this.value ) ) {
				ensureFieldLabel( field );

				if ( typeof RefreshSelectedFieldPreview === 'function' ) {
					RefreshSelectedFieldPreview();
				}
			}
		} );

		$( document ).on( 'input change', '#' + editorId, function () {
			if ( isInitializing ) {
				return;
			}
			scheduleSync();
		} );
	}

	function registerFieldSettingsHook() {
		if ( typeof gform === 'undefined' || ! gform.addAction ) {
			return;
		}

		gform.addAction( 'gform_post_load_field_settings', handleFieldSettings );
	}

	bindEvents();
	registerFieldSettingsHook();
}( jQuery ) );
