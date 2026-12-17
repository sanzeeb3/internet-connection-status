/**
 * Internet Connection Status – settings page live preview.
 */
( function () {
	'use strict';

	var form = document.getElementById( 'icstatus-form' );

	if ( ! form || ! window.icstatus ) {
		return;
	}

	var lastKind = null;

	function field( key ) {
		return form.querySelector( '[data-key="' + key + '"]' );
	}

	function value( key ) {
		var input = field( key );

		if ( ! input ) {
			return null;
		}

		return 'checkbox' === input.type ? input.checked : input.value;
	}

	function overrides() {
		var states = [ 'offline', 'online', 'slow' ];
		var colors = {};
		var messages = {};

		states.forEach( function ( state ) {
			colors[ state ] = value( state + '_color' );
			messages[ state ] = {
				title: value( state + '_title' ),
				text: value( state + '_text' )
			};
		} );

		return {
			style: value( 'style' ),
			position: value( 'position' ),
			theme: value( 'theme' ),
			colors: colors,
			messages: messages,
			onlineDuration: parseInt( value( 'online_duration' ), 10 ) || 4,
			showTimer: value( 'show_timer' ),
			showRetry: value( 'show_retry' ),
			sound: value( 'sound' )
		};
	}

	function syncDependents() {
		var pairs = {
			verify: 'verify_interval',
			show_online: 'online_duration'
		};

		Object.keys( pairs ).forEach( function ( toggle ) {
			var dependent = field( pairs[ toggle ] );
			if ( dependent ) {
				dependent.closest( '.icstatus-field' ).classList.toggle( 'is-disabled', ! value( toggle ) );
			}
		} );

		var position = field( 'position' );
		if ( position ) {
			position.closest( '.icstatus-field' ).classList.toggle( 'is-disabled', 'overlay' === value( 'style' ) );
		}
	}

	form.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-icstatus-preview]' );

		if ( ! button ) {
			return;
		}

		lastKind = button.getAttribute( 'data-icstatus-preview' );
		window.icstatus.preview( lastKind, overrides() );
	} );

	var refresh = function ( event ) {
		syncDependents();

		// Keep a visible preview in step with what is being edited (sound only plays on click).
		if ( lastKind && document.querySelector( '.icstatus.is-visible' ) && 'sound' !== event.target.getAttribute( 'data-key' ) ) {
			var opts = overrides();
			opts.sound = false;
			window.icstatus.preview( lastKind, opts );
		}
	};

	form.addEventListener( 'input', refresh );
	form.addEventListener( 'change', refresh );

	syncDependents();
}() );
