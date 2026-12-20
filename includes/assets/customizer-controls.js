( function( $ ) {
	var switching = false;
	var opener;

	// Keep support navigation outside the email document so it remains clickable.
	$( '.email-customizer-sidebar-actions' ).appendTo( '#customize-theme-controls' ).prop( 'hidden', false );

	/** Closes the chooser and returns keyboard focus to the opening button. */
	function closeGallery() {
		if ( switching ) {
			return;
		}
		$( '.email-customizer-change-theme-popup' ).removeClass( 'email-customizer-change-theme-popup-show' );
		if ( opener ) {
			opener.focus();
		}
	}

	$( '.email-customizer-change-theme-popup' ).on( 'keydown', function( e ) {
		if ( e.key === 'Escape' ) {
			e.preventDefault();
			closeGallery();
		} else if ( e.key === 'Tab' ) {
			var controls = $( this ).find( 'button:enabled, input:checked:enabled, a[href]' );
			var first = controls[ 0 ];
			var last = controls[ controls.length - 1 ];
			if ( ! first ) {
				e.preventDefault();
			} else if ( e.shiftKey && e.target === first ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && e.target === last ) {
				e.preventDefault();
				first.focus();
			}
		}
	} );

	$( '.email-customizer-popup-close' ).on( 'click', function() {
		closeGallery();
	} );

	$( '#customize-info .customize-help-toggle' )
		.after( '<div style="text-align: right;"><button></button></div>' )
		.next()
		.find( 'button' )
		.text( email_customizer_i10n.changeTheme )
		.attr( 'aria-label', email_customizer_i10n.changeTheme )
		.attr( 'type', 'button' )
		.addClass( 'button change-theme email-customizer-change-theme-button' )
		.on( 'click', function( e ) {
			e.preventDefault();
			opener = this;
			var popup = $( '.email-customizer-change-theme-popup' );
			popup.addClass( 'email-customizer-change-theme-popup-show' );
			popup.find( 'input:checked' ).trigger( 'focus' );
		} );

	$( '.email-customizer-change-theme-popup-submit' ).on( 'click', function( e ) {
		e.preventDefault();
		var api = wp.customize;
		if ( switching || api.state( 'saving' ).get() ) {
			return;
		}

		var popup = $( '.email-customizer-change-theme-popup' );
		var template = popup.find( 'input[name="email-customizer-template"]:checked' ).val();
		var controls = popup.find( 'input, button' );
		var error = popup.find( '.email-customizer-switch-error' );
		error.prop( 'hidden', true );
		controls.prop( 'disabled', true );
		switching = true;

		/** Shows a save failure while keeping the current design available for retry. */
		function saveFailed() {
			switching = false;
			controls.prop( 'disabled', false );
			error.text( email_customizer_i10n.saveError ).prop( 'hidden', false );
		}

		/** Navigates only after settings are persisted, including pending changesets. */
		function switchTemplate() {
			window.location = email_customizer_i10n.switcherURL.replace( '%template%', encodeURIComponent( template ) );
		}

		if ( api.state( 'saved' ).get() && ! api.state( 'changesetStatus' ).get() ) {
			switchTemplate();
			return;
		}

		// The old save-button click raced the redirect and could lose recent edits.
		api.previewer.save( { status: 'publish' } ).done( function( response ) {
			// Let core finish updating dirty state before checking for edits made during save.
			setTimeout( function() {
				if ( response.changeset_status !== 'publish' || ! api.state( 'saved' ).get() ) {
					saveFailed();
					return;
				}
				switchTemplate();
			}, 0 );
		} ).fail( saveFailed );
	} );
} )( jQuery );
