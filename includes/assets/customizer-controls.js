( function( $ ) {
	var switching = false;

	$( '.email-customizer-popup-close' ).on( 'click', function() {
		if ( ! switching ) {
			$( '.email-customizer-change-theme-popup' ).removeClass( 'email-customizer-change-theme-popup-show' );
		}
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
			$( '.email-customizer-change-theme-popup' ).addClass( 'email-customizer-change-theme-popup-show' );
		} );

	$( '.email-customizer-change-theme-popup-submit' ).on( 'click', function( e ) {
		e.preventDefault();
		var api = wp.customize;
		if ( switching || api.state( 'saving' ).get() ) {
			return;
		}

		var popup = $( '.email-customizer-change-theme-popup' );
		var template = popup.find( 'select' ).val();
		var controls = popup.find( 'select, input' );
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
