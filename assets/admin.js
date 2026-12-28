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
	var brief = $( 'accfh-brief' );
	var generated = null; // Brief of the prompt shown now: { key, type }.

	// The same answer in the same language keeps its request ID, so repeating the request after
	// an error or a lost connection returns the saved content instead of creating a second copy.
	var request = { key: '', id: '', saved: false };
	function requestId( key ) {
		if ( request.key !== key ) {
			request = { key: key, id: Date.now().toString( 36 ) + Math.random().toString( 36 ).slice( 2 ), saved: false };
			keep();
		}
		return request.id;
	}
	function requestKey() {
		return $( 'accfh-create-lang' ).value + $( 'accfh-payload' ).value;
	}

	/* ---------- Brief ---------- */

	function bounds() {
		return cfg.bounds[ $( 'accfh-type' ).value ] || [ 1, 50, 1 ];
	}
	function range( text ) {
		return text.replace( '%1$d', bounds()[ 0 ] ).replace( '%2$d', bounds()[ 1 ] );
	}
	function syncCount() {
		var b = bounds();
		var input = $( 'accfh-count' );
		var fixed = b[ 0 ] === b[ 1 ];
		$( 'accfh-count-label' ).textContent = cfg.countLabels[ $( 'accfh-type' ).value ] || '';
		input.min = b[ 0 ];
		input.max = b[ 1 ];
		input.placeholder = String( b[ 2 ] );
		input.disabled = fixed;
		$( 'accfh-count-hint' ).textContent = fixed ? '' : range( cfg.i18n.range );
	}

	function sourceMode() {
		var el = document.querySelector( 'input[name="accfh-source-mode"]:checked' );
		return el ? el.value : 'none';
	}
	function syncSource() {
		var mode = sourceMode();
		$( 'accfh-source' ).hidden = mode !== 'text';
		$( 'accfh-file-hint' ).hidden = mode !== 'file';
		$( 'accfh-fidelity-field' ).hidden = mode === 'none';
	}
	function syncFidelity() {
		var labels = document.querySelectorAll( '.accfh-fidelity-labels span' );
		var input = $( 'accfh-fidelity' );
		input.setAttribute( 'aria-valuetext', labels[ ( input.value - 1 ) / 2 ].textContent );
	}

	function readBrief() {
		var mode = sourceMode();
		return {
			type: $( 'accfh-type' ).value,
			topic: $( 'accfh-topic' ).value,
			audience: $( 'accfh-audience' ).value,
			level: $( 'accfh-level' ).value,
			goal: $( 'accfh-goal' ).value,
			lang: $( 'accfh-lang' ).value,
			tone: $( 'accfh-tone' ).value,
			fidelity: $( 'accfh-fidelity' ).value,
			count: $( 'accfh-count' ).value || 0,
			source_mode: mode,
			source_text: mode === 'text' ? $( 'accfh-source' ).value : ''
		};
	}

	/*
	 * The brief and the pasted answer survive a reload (for example after an expired session).
	 * They stay in this browser tab only and disappear when it is closed. Another user who logs in
	 * in the same tab does not get them. A saved answer is not kept: the field is empty for the
	 * next exercise.
	 */
	var STORE = 'accfh-brief';
	var KEPT = [ 'type', 'count', 'topic', 'audience', 'level', 'goal', 'lang', 'tone', 'source', 'fidelity', 'payload', 'create-lang' ];
	function storage( method, value ) {
		try {
			return window.sessionStorage[ method ]( STORE, value );
		} catch ( error ) {
			return null; // Blocked or full; the form works without it.
		}
	}
	function keep() {
		var current = request.key === requestKey();
		var data = { user: cfg.user, mode: sourceMode(), request: current && ! request.saved ? request.id : '' };
		KEPT.forEach( function ( name ) {
			data[ name ] = $( 'accfh-' + name ).value;
		} );
		if ( current && request.saved ) {
			data.payload = '';
		}
		if ( storage( 'setItem', JSON.stringify( data ) ) === null ) {
			storage( 'removeItem' ); // An older copy must not come back.
		}
	}
	function restore() {
		var data;
		try {
			data = JSON.parse( storage( 'getItem' ) );
		} catch ( error ) {
			return; // Not readable; the form starts empty.
		}
		if ( ! data || data.user !== cfg.user ) {
			return;
		}
		KEPT.forEach( function ( name ) {
			var field = $( 'accfh-' + name );
			var option = field.options ? field.querySelector( 'option[value="' + data[ name ] + '"]' ) : null;
			if ( typeof data[ name ] === 'string' && ( ! field.options || ( option && ! option.disabled ) ) ) {
				field.value = data[ name ];
			}
		} );
		var mode = document.querySelector( 'input[name="accfh-source-mode"][value="' + data.mode + '"]' );
		if ( mode ) {
			mode.checked = true;
		}
		if ( data.request ) {
			request = { key: requestKey(), id: data.request, saved: false };
		}
	}

	function syncStale() {
		$( 'accfh-stale' ).hidden = ! generated || generated.key === JSON.stringify( readBrief() );
	}

	/* ---------- Requests ---------- */

	// One request at a time: a double click must not create the content twice. The button is not
	// disabled, because a disabled button loses the keyboard focus.
	function post( action, fields, button, spin, done ) {
		if ( button.getAttribute( 'aria-disabled' ) === 'true' ) {
			return;
		}
		button.setAttribute( 'aria-disabled', 'true' );
		spin.classList.add( 'is-active' );
		var fd = new FormData();
		fd.append( 'action', action );
		fd.append( 'nonce', cfg.nonce );
		Object.keys( fields ).forEach( function ( k ) {
			fd.append( k, fields[ k ] );
		} );
		function finish( j ) {
			button.removeAttribute( 'aria-disabled' );
			spin.classList.remove( 'is-active' );
			done( j );
		}
		function fail( text ) {
			finish( { success: false, data: { message: text } } );
		}
		fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: fd } ).then( function ( r ) {
			return r.text().then( function ( text ) {
				var j;
				try {
					// Another plugin may print a notice before the JSON.
					j = JSON.parse( text.slice( Math.max( 0, text.indexOf( '{"success":' ) ) ) );
				} catch ( error ) {
					j = null;
				}
				// 0 and -1 are answers of WordPress; other JSON comes from a proxy or a firewall.
				if ( j !== 0 && j !== -1 && ( ! j || typeof j.success !== 'boolean' ) ) {
					fail( cfg.i18n.server.replace( '%d', r.status ) );
					return;
				}
				finish( j );
			} );
		} ).catch( function () {
			fail( cfg.i18n.connection );
		} );
	}
	function message( j ) {
		if ( j === 0 || j === -1 ) {
			// Bare admin-ajax.php answers: logged out (0) or a rejected nonce (-1).
			return cfg.i18n.expired;
		}
		return j && j.data && j.data.message ? j.data.message : cfg.i18n.unknown;
	}
	function reveal( el ) {
		var still = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		el.scrollIntoView( { behavior: still ? 'auto' : 'smooth', block: 'nearest' } );
	}

	/* ---------- Step 1: prompt ---------- */

	var invalid = null; // Field with the error: { field, hint }.
	function briefError( text, field ) {
		var box = $( 'accfh-msg1' );
		if ( invalid ) {
			invalid.field.removeAttribute( 'aria-invalid' );
			invalid.field.setAttribute( 'aria-describedby', invalid.hint );
			invalid = null;
		}
		box.textContent = text;
		box.hidden = ! text;
		if ( field ) {
			invalid = { field: field, hint: field.getAttribute( 'aria-describedby' ) || '' };
			field.setAttribute( 'aria-invalid', 'true' );
			field.setAttribute( 'aria-describedby', ( invalid.hint + ' accfh-msg1' ).trim() );
			field.focus();
		}
	}

	brief.addEventListener( 'submit', function ( event ) {
		event.preventDefault();
		var data = readBrief();
		briefError( '' );
		if ( ! data.topic.trim() ) {
			briefError( cfg.i18n.topic, $( 'accfh-topic' ) );
			return;
		}
		if ( ! $( 'accfh-count' ).checkValidity() ) {
			briefError( range( cfg.i18n.count ), $( 'accfh-count' ) );
			return;
		}
		if ( data.source_mode === 'text' && ! data.source_text.trim() ) {
			briefError( cfg.i18n.source, $( 'accfh-source' ) );
			return;
		}
		post( 'accfh_prompt', data, $( 'accfh-gen' ), $( 'accfh-spin1' ), function ( j ) {
			if ( ! j.success ) {
				briefError( message( j ) );
				return;
			}
			generated = { key: JSON.stringify( data ), type: data.type };
			$( 'accfh-prompt' ).value = j.data.prompt;
			$( 'accfh-manual' ).hidden = true;
			$( 'accfh-prompt-box' ).hidden = false;
			$( 'accfh-remind' ).hidden = data.source_mode !== 'file';
			syncStale();
			reveal( $( 'accfh-prompt' ) );
		} );
	} );

	/* ---------- Copying ---------- */

	// The clipboard API needs HTTPS and a permission. Without it the text is selected and copied
	// the older way; if that fails too, it stays selected for Ctrl+C.
	function copy( text, select, done, failed ) {
		function fallback() {
			var copied = false;
			select();
			try {
				copied = document.execCommand( 'copy' );
			} catch ( error ) {
				// Blocked by the browser.
			}
			( copied ? done : failed )();
		}
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text ).then( done, fallback );
		} else {
			fallback();
		}
	}

	var copiedTimer;
	$( 'accfh-copy' ).addEventListener( 'click', function () {
		var ta = $( 'accfh-prompt' );
		$( 'accfh-manual' ).hidden = true;
		$( 'accfh-copied' ).hidden = true;
		function show() {
			$( 'accfh-copied' ).hidden = false;
			clearTimeout( copiedTimer );
			copiedTimer = setTimeout( function () {
				$( 'accfh-copied' ).hidden = true;
			}, 4000 );
		}
		copy( ta.value, function () {
			ta.select();
		}, show, function () {
			$( 'accfh-manual' ).hidden = false;
		} );
	} );

	$( 'accfh-download' ).addEventListener( 'click', function () {
		var blob = new Blob( [ $( 'accfh-prompt' ).value ], { type: 'text/markdown;charset=utf-8' } );
		var a = document.createElement( 'a' );
		a.href = URL.createObjectURL( blob );
		a.download = 'prompt-h5p-' + generated.type + '.md';
		a.click();
		URL.revokeObjectURL( a.href );
	} );

	/* ---------- Step 2: content ---------- */

	function link( id, url, text ) {
		var style = id === 'accfh-view' ? 'button button-primary' : 'button';
		return '<a class="' + style + '" id="' + id + '" href="' + esc( url ) + '" target="_blank" rel="noopener">' +
			esc( text ) + ' <span class="screen-reader-text">' + esc( cfg.i18n.newTab ) + '</span></a> ';
	}

	$( 'accfh-create' ).addEventListener( 'click', function () {
		var box = $( 'accfh-result' );
		var payload = $( 'accfh-payload' );
		box.hidden = true;
		payload.removeAttribute( 'aria-invalid' );
		function error( text, invalid ) {
			if ( invalid ) {
				payload.setAttribute( 'aria-invalid', 'true' );
			}
			box.innerHTML = '<div class="accfh-err">' + esc( text ) + '</div>';
			box.hidden = false;
			reveal( box );
		}
		if ( new Blob( [ payload.value ] ).size > cfg.maxInput ) {
			error( cfg.i18n.tooLarge, true );
			return;
		}
		post( 'accfh_create', {
			payload: payload.value,
			lang: $( 'accfh-create-lang' ).value,
			request: requestId( requestKey() )
		}, $( 'accfh-create' ), $( 'accfh-spin2' ), function ( j ) {
			if ( ! j.success ) {
				error( message( j ), j.data && j.data.invalid );
				return;
			}
			var d = j.data;
			var notes = d.notes || [];
			request.saved = true;
			keep();
			box.innerHTML = '<div class="' + ( d.warning ? 'notice notice-warning inline' : 'accfh-ok' ) + '"><p><strong>' +
				esc( d.warning || ( d.existing ? cfg.i18n.existing : cfg.i18n.created ) ) + '</strong> ' +
				esc( d.title ) + ' (ID ' + parseInt( d.id, 10 ) + ')</p>' +
				'<p>' + esc( cfg.i18n.shortcode ) + ' <code dir="ltr">' + esc( d.shortcode ) + '</code></p>' +
				'<p class="accfh-links">' + link( 'accfh-view', d.view_url, cfg.i18n.preview ) + link( 'accfh-edit', d.edit_url, cfg.i18n.edit ) +
				'<button type="button" class="button" id="accfh-copy-shortcode">' + esc( cfg.i18n.copy ) + '</button></p></div>' +
				( notes.length ? '<ul class="accfh-hintbox accfh-notes"><li>' + notes.map( esc ).join( '</li><li>' ) + '</li></ul>' : '' );
			box.hidden = false;
			$( 'accfh-copy-shortcode' ).addEventListener( 'click', function () {
				var button = this;
				copy( d.shortcode, function () {
					window.getSelection().selectAllChildren( box.querySelector( 'code' ) );
				}, function () {
					button.textContent = cfg.i18n.copied;
				}, function () {} );
			} );
			reveal( box );
		} );
	} );

	/* ---------- Start ---------- */

	$( 'accfh-type' ).addEventListener( 'change', function () {
		$( 'accfh-count' ).value = ''; // "10 flashcards" means nothing for the answers of a question.
		syncCount();
	} );
	$( 'accfh-lang' ).addEventListener( 'change', function () {
		$( 'accfh-create-lang' ).value = this.value;
	} );
	function sync() {
		syncSource();
		syncFidelity();
		syncStale();
		keep();
	}
	brief.addEventListener( 'input', sync );
	brief.addEventListener( 'change', sync );
	$( 'accfh-payload' ).addEventListener( 'input', keep );
	$( 'accfh-create-lang' ).addEventListener( 'change', keep );

	$( 'accfh-create-lang' ).value = $( 'accfh-lang' ).value;
	restore();
	syncCount();
	syncSource();
	syncFidelity();
}() );
