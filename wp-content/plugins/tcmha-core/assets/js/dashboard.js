/**
 * Organizer dashboard: focus the notice after an action, add Copy buttons to share links,
 * warn before leaving a form with unsaved changes, and confirm before deleting.
 */
( function () {
	'use strict';

	var t = window.tcmhaDashboard || {};

	// Move focus to the "Saved" or error notice so screen reader users hear it.
	var notice = document.querySelector( '[data-tcmha-focus]' );
	if ( notice ) {
		notice.focus( { preventScroll: false } );
	}

	// Copy buttons next to read-only links (link to share, organizer link, shortcode).
	document.querySelectorAll( '.tcmha-dash-main input[readonly]' ).forEach( function ( input ) {
		if ( ! navigator.clipboard ) {
			return;
		}
		var wrap = document.createElement( 'span' );
		wrap.className = 'tcmha-dash-copy';
		input.parentNode.insertBefore( wrap, input );
		wrap.appendChild( input );

		var label = '';
		if ( input.id ) {
			var forLabel = document.querySelector( 'label[for="' + input.id + '"]' );
			label = forLabel ? forLabel.textContent.trim() : '';
		}
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'button';
		button.textContent = t.copy || 'Copy';
		if ( label ) {
			button.setAttribute( 'aria-label', ( t.copyFor || 'Copy: %s' ).replace( '%s', label ) );
		}
		var status = document.createElement( 'span' );
		status.setAttribute( 'role', 'status' );
		status.className = 'tcmha-dash-copy__status';
		wrap.appendChild( button );
		wrap.appendChild( status );

		button.addEventListener( 'click', function () {
			navigator.clipboard.writeText( input.value ).then( function () {
				status.textContent = t.copied || 'Copied';
				window.setTimeout( function () {
					status.textContent = '';
				}, 4000 );
			}, function () {
				input.focus();
				input.select();
			} );
		} );
	} );

	// Unsaved changes warning.
	document.querySelectorAll( 'form[data-tcmha-dirty-check]' ).forEach( function ( form ) {
		var dirty = false;
		var mark = function () {
			dirty = true;
		};
		form.addEventListener( 'input', mark );
		form.addEventListener( 'change', mark );
		// The question builder changes the form with buttons (add, move, remove, pick a picture).
		form.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( 'button[type="button"]' );
			// Opening and closing questions is not a change.
			if ( btn && ! btn.matches( '.tcmha-q__toggle, .tcmha-q-expand-all, .tcmha-q-collapse-all' ) ) {
				dirty = true;
			}
		} );
		form.addEventListener( 'submit', function () {
			dirty = false;
		} );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( dirty ) {
				e.preventDefault();
				e.returnValue = t.leave || '';
			}
		} );
	} );

	// Confirm before a form that deletes something.
	document.querySelectorAll( 'form[data-tcmha-confirm]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', function ( e ) {
			if ( ! window.confirm( form.getAttribute( 'data-tcmha-confirm' ) ) ) {
				e.preventDefault();
			}
		} );
	} );
}() );
