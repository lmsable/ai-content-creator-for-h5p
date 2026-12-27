/**
 * LMSable AI Content Creator for H5P - creator screen.
 *
 * @package AiContentCreatorForH5P
 * @license GPL-2.0-or-later
 */
( function () {
	'use strict';

	var cfg = window.accfhConfig;
	if ( ! cfg ) {
		return;
	}
	var $ = function ( id ) {
		return document.getElementById( id );
	};
	var esc = function ( s ) {
		return String( s ).replace( /&/g, '&amp;' ).replace( /</g, '&lt;' ).replace( />/g, '&gt;' ).replace( /"/g, '&quot;' );
	};

	function syncCount() {
		var type = $( 'accfh-type' ).value;
		var b = cfg.bounds[ type ] || [ 1, 50, 1 ];
		var input = $( 'accfh-count' );
		$( 'accfh-count-label' ).textContent = cfg.countLabels[ type ] || '';
		input.min = b[ 0 ];
		input.max = b[ 1 ];
		input.placeholder = String( b[ 2 ] );
		input.disabled = b[ 0 ] === b[ 1 ];
		$( 'accfh-count-hint' ).textContent = b[ 0 ] === b[ 1 ] ? '' : cfg.i18n.range.replace( '%1$d', b[ 0 ] ).replace( '%2$d', b[ 1 ] );
	}
	$( 'accfh-type' ).addEventListener( 'change', syncCount );
	syncCount();

	// The content is created in the language chosen here, so the choice made for the prompt must
	// survive a page reload (for example after an expired session). It is kept in the address (#lang=de).
	var savedLang = /^#lang=([a-z-]+)$/.exec( window.location.hash );
	if ( savedLang && document.querySelector( '#accfh-lang option[value="' + savedLang[ 1 ] + '"]' ) ) {
		$( 'accfh-lang' ).value = savedLang[ 1 ];
	}

	function sourceMode() {
		var el = document.querySelector( 'input[name="accfh-source-mode"]:checked' );
		return el ? el.value : 'none';
	}
	function syncSource() {
		var mode = sourceMode();
		var src = $( 'accfh-source' );
		src.hidden = mode !== 'text';
		$( 'accfh-file-hint' ).hidden = mode !== 'file';
		$( 'accfh-fidelity' ).disabled = mode === 'none' || ( mode === 'text' && src.value.trim() === '' );
	}
	Array.prototype.forEach.call( document.querySelectorAll( 'input[name="accfh-source-mode"]' ), function ( r ) {
		r.addEventListener( 'change', syncSource );
	} );
	$( 'accfh-source' ).addEventListener( 'input', syncSource );
	syncSource();

	function post( action, fields, button, spin, done ) {
		if ( button.disabled ) {
			return;
		}
		// One request at a time: a double click must not create the content twice.
		button.disabled = true;
		function release() {
			button.disabled = false;
			spin.classList.remove( 'is-active' );
		}
		var fd = new FormData();
		fd.append( 'action', action );
		fd.append( 'nonce', cfg.nonce );
		Object.keys( fields ).forEach( function ( k ) {
			fd.append( k, fields[ k ] );
		} );
		spin.classList.add( 'is-active' );
		fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } )
			.then( function ( r ) {
				return r.json();
			} )
			.then( function ( j ) {
				release();
				done( j );
			} )
			.catch( function () {
				release();
				done( { success: false, data: { message: cfg.i18n.connection } } );
			} );
	}
	function message( j ) {
		if ( j === 0 || j === -1 ) {
			// Bare admin-ajax.php answers: logged out (0) or a rejected nonce (-1).
			return cfg.i18n.expired;
		}
		return j && j.data && j.data.message ? j.data.message : cfg.i18n.unknown;
	}

	$( 'accfh-gen' ).addEventListener( 'click', function () {
		var box = $( 'accfh-msg1' );
		var lang = $( 'accfh-lang' ).value;
		box.hidden = true;
		post( 'accfh_prompt', {
			type: $( 'accfh-type' ).value,
			topic: $( 'accfh-topic' ).value,
			audience: $( 'accfh-audience' ).value,
			level: $( 'accfh-level' ).value,
			goal: $( 'accfh-goal' ).value,
			lang: lang,
			tone: $( 'accfh-tone' ).value,
			fidelity: $( 'accfh-fidelity' ).value,
			count: $( 'accfh-count' ).value || 0,
			source_mode: sourceMode(),
			source_text: sourceMode() === 'text' ? $( 'accfh-source' ).value : ''
		}, $( 'accfh-gen' ), $( 'accfh-spin1' ), function ( j ) {
			if ( ! j.success ) {
				box.textContent = message( j );
				box.hidden = false;
				return;
			}
			$( 'accfh-prompt' ).value = j.data.prompt;
			$( 'accfh-manual' ).hidden = true;
			window.history.replaceState( null, '', '#lang=' + lang );
			$( 'accfh-prompt-box' ).hidden = false;
			$( 'accfh-remind' ).hidden = sourceMode() !== 'file';
			$( 'accfh-prompt' ).scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
		} );
	} );

	$( 'accfh-copy' ).addEventListener( 'click', function () {
		var ta = $( 'accfh-prompt' );
		var manual = $( 'accfh-manual' );
		manual.hidden = true;
		$( 'accfh-copied' ).hidden = true;
		function show() {
			$( 'accfh-copied' ).hidden = false;
			setTimeout( function () {
				$( 'accfh-copied' ).hidden = true;
			}, 2000 );
		}
		function legacy() {
			ta.select();
			try {
				if ( document.execCommand( 'copy' ) ) {
					show();
					return;
				}
			} catch ( error ) {
				// The browser may block clipboard access.
			}
			manual.hidden = false;
		}
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( ta.value ).then( show, legacy );
		} else {
			legacy();
		}
	} );

	$( 'accfh-download' ).addEventListener( 'click', function () {
		var blob = new Blob( [ $( 'accfh-prompt' ).value ], { type: 'text/markdown;charset=utf-8' } );
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( blob );
		a.download = 'prompt-h5p-' + $( 'accfh-type' ).value + '.md';
		a.click();
		URL.revokeObjectURL( a.href );
	} );

	$( 'accfh-create' ).addEventListener( 'click', function () {
		var box = $( 'accfh-result' );
		box.hidden = true;
		post( 'accfh_create', { payload: $( 'accfh-payload' ).value, lang: $( 'accfh-lang' ).value }, $( 'accfh-create' ), $( 'accfh-spin2' ), function ( j ) {
			box.hidden = false;
			if ( j.success ) {
				var d = j.data;
				var statusClass = d.warning ? 'notice notice-warning inline' : 'accfh-ok';
				box.innerHTML = '<div class="' + statusClass + '"><p><strong>' + esc( d.warning || cfg.i18n.created ) + '</strong> ' +
					esc( d.title ) + ' (ID ' + parseInt( d.id, 10 ) + ')</p>' +
					'<p>' + esc( cfg.i18n.shortcode ) + ' <code>' + esc( d.shortcode ) + '</code></p>' +
					'<p><a class="button button-primary" id="accfh-view" href="' + esc( d.view_url ) + '">' + esc( cfg.i18n.preview ) + '</a> ' +
					'<a class="button" href="' + esc( d.edit_url ) + '">' + esc( cfg.i18n.edit ) + '</a></p></div>';
			} else {
				box.innerHTML = '<div class="accfh-err">' + esc( message( j ) ) + '</div>';
			}
			box.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
		} );
	} );
}() );
