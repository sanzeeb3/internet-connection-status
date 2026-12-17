/**
 * Internet Connection Status – connection monitor.
 *
 * Vanilla JS, no dependencies. Public API: window.icstatus.
 */
( function () {
	'use strict';

	var cfg = window.icstatusConfig;

	if ( ! cfg || ! document.addEventListener ) {
		return;
	}

	var ICONS = {
		online: '<path d="M2.5 9a14 14 0 0 1 19 0"/><path d="M5.8 12.6a9.2 9.2 0 0 1 12.4 0"/><path d="M9.1 16.1a4.4 4.4 0 0 1 5.8 0"/><circle cx="12" cy="19.4" r="1.3" fill="currentColor" stroke="none"/>',
		offline: '<path d="M2.5 9a14 14 0 0 1 5.2-3.1"/><path d="M11 4.6A14 14 0 0 1 21.5 9"/><path d="M5.8 12.6a9.2 9.2 0 0 1 4-2.1"/><path d="M15 10.9a9.2 9.2 0 0 1 3.2 1.7"/><path d="M9.1 16.1a4.4 4.4 0 0 1 5.8 0"/><circle cx="12" cy="19.4" r="1.3" fill="currentColor" stroke="none"/><path d="M3 3l18 18"/>',
		slow: '<path d="M2.5 9a14 14 0 0 1 19 0" opacity=".3"/><path d="M5.8 12.6a9.2 9.2 0 0 1 12.4 0" opacity=".3"/><path d="M9.1 16.1a4.4 4.4 0 0 1 5.8 0"/><circle cx="12" cy="19.4" r="1.3" fill="currentColor" stroke="none"/>',
		close: '<path d="M6 6l12 12M18 6L6 18"/>'
	};

	var RETRY_STEPS = [ 3, 5, 10, 15, 30 ];
	var PING_TIMEOUT = 8000;
	var SLOW_RTT = 3000;

	var el = {};
	var current = null; // Kind currently on screen: offline | online | slow | null.
	var offline = false;
	var offlineSince = 0;
	var slowShown = false;
	var slowStrikes = 0;
	var failures = 0;
	var attempt = 0;
	var nextCheckAt = 0;
	var checking = false;
	var preview = false;
	var lastCheck = 0;
	var timers = { hide: 0, tick: 0, retry: 0, verify: 0 };
	var audio = null;

	/* ------------------------------------------------------------------ */
	/* Markup                                                              */
	/* ------------------------------------------------------------------ */

	function svg( paths, cls ) {
		return '<svg class="' + cls + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + paths + '</svg>';
	}

	function build() {
		if ( el.root ) {
			return;
		}

		var root = document.createElement( 'div' );
		root.className = 'icstatus';
		root.setAttribute( 'hidden', '' );
		root.innerHTML =
			'<div class="icstatus__card" role="status" aria-live="polite" aria-atomic="true">' +
				'<span class="icstatus__icon"></span>' +
				'<div class="icstatus__body">' +
					'<p class="icstatus__title"></p>' +
					'<p class="icstatus__text"></p>' +
					'<p class="icstatus__meta"></p>' +
				'</div>' +
				'<div class="icstatus__actions">' +
					'<button type="button" class="icstatus__retry"></button>' +
				'</div>' +
				'<button type="button" class="icstatus__close">' + svg( ICONS.close, 'icstatus__close-icon' ) + '</button>' +
				'<span class="icstatus__progress" aria-hidden="true"></span>' +
			'</div>';

		document.body.appendChild( root );

		el.root = root;
		el.card = root.querySelector( '.icstatus__card' );
		el.icon = root.querySelector( '.icstatus__icon' );
		el.title = root.querySelector( '.icstatus__title' );
		el.text = root.querySelector( '.icstatus__text' );
		el.meta = root.querySelector( '.icstatus__meta' );
		el.retry = root.querySelector( '.icstatus__retry' );
		el.close = root.querySelector( '.icstatus__close' );
		el.progress = root.querySelector( '.icstatus__progress' );

		el.close.setAttribute( 'aria-label', cfg.i18n.dismiss );
		el.close.addEventListener( 'click', dismiss );
		el.retry.addEventListener( 'click', function () {
			if ( preview ) {
				show( 'online' );
				return;
			}
			check( true );
		} );
	}

	function applyLayout() {
		var parts = String( cfg.position || 'bottom-center' ).split( '-' );

		el.root.setAttribute( 'data-style', cfg.style );
		el.root.setAttribute( 'data-v', parts[ 0 ] );
		el.root.setAttribute( 'data-h', parts[ 1 ] || 'center' );
		el.root.setAttribute( 'data-theme', cfg.theme );
	}

	/* ------------------------------------------------------------------ */
	/* Rendering                                                           */
	/* ------------------------------------------------------------------ */

	function show( kind, text ) {
		build();
		applyLayout();
		clearTimeout( timers.hide );

		var msg = cfg.messages[ kind ] || {};

		current = kind;
		el.root.setAttribute( 'data-kind', kind );
		el.root.style.setProperty( '--icstatus-accent', cfg.colors[ kind ] || '' );
		el.icon.innerHTML = svg( ICONS[ kind ], 'icstatus__icon-svg' );
		el.title.textContent = msg.title || '';
		el.text.textContent = text || msg.text || '';
		el.text.hidden = ! el.text.textContent;
		el.card.setAttribute( 'role', 'offline' === kind ? 'alert' : 'status' );
		el.card.setAttribute( 'aria-live', 'offline' === kind ? 'assertive' : 'polite' );

		var showRetry = 'offline' === kind && cfg.showRetry;
		el.retry.parentNode.hidden = ! showRetry;
		el.retry.disabled = false;
		el.retry.textContent = cfg.i18n.retry;

		el.progress.style.animation = 'none';

		if ( 'online' === kind ) {
			var seconds = Math.max( 1, parseInt( cfg.onlineDuration, 10 ) || 4 );
			// Restart the countdown bar.
			void el.progress.offsetWidth;
			el.progress.style.animation = 'icstatus-progress ' + seconds + 's linear forwards';
			timers.hide = setTimeout( hide, seconds * 1000 );
		} else if ( 'slow' === kind ) {
			timers.hide = setTimeout( hide, 8000 );
		}

		renderMeta();

		el.root.removeAttribute( 'hidden' );
		// Next frame so the enter transition runs.
		window.requestAnimationFrame( function () {
			el.root.classList.add( 'is-visible' );
		} );

		if ( 'offline' === kind ) {
			startTick();
		}
	}

	function hide() {
		if ( ! el.root ) {
			return;
		}

		clearTimeout( timers.hide );
		stopTick();
		current = null;
		el.root.classList.remove( 'is-visible' );

		setTimeout( function () {
			if ( ! current ) {
				el.root.setAttribute( 'hidden', '' );
			}
		}, 300 );
	}

	function dismiss() {
		hide();
	}

	function shake() {
		if ( ! el.card ) {
			return;
		}
		el.card.classList.remove( 'is-shaking' );
		void el.card.offsetWidth;
		el.card.classList.add( 'is-shaking' );
	}

	function formatDuration( ms ) {
		var total = Math.max( 0, Math.floor( ms / 1000 ) );
		var h = Math.floor( total / 3600 );
		var m = Math.floor( ( total % 3600 ) / 60 );
		var s = total % 60;
		var pad = function ( n ) {
			return ( n < 10 ? '0' : '' ) + n;
		};

		return h ? h + ':' + pad( m ) + ':' + pad( s ) : m + ':' + pad( s );
	}

	function renderMeta() {
		var bits = [];

		if ( preview && nextCheckAt && nextCheckAt < Date.now() ) {
			nextCheckAt = Date.now() + 5000;
		}

		if ( 'offline' === current ) {
			if ( cfg.showTimer ) {
				bits.push( cfg.i18n.offlineFor.replace( '%s', formatDuration( Date.now() - offlineSince ) ) );
			}
			if ( checking ) {
				bits.push( cfg.i18n.checking );
			} else if ( nextCheckAt && ( cfg.verify || preview ) ) {
				bits.push( cfg.i18n.retryIn.replace( '%d', Math.max( 0, Math.ceil( ( nextCheckAt - Date.now() ) / 1000 ) ) ) );
			}
		}

		el.meta.textContent = bits.join( ' · ' );
		el.meta.hidden = ! bits.length;
	}

	function startTick() {
		stopTick();
		timers.tick = setInterval( renderMeta, 1000 );
	}

	function stopTick() {
		clearInterval( timers.tick );
	}

	/* ------------------------------------------------------------------ */
	/* Sound (generated, no files)                                         */
	/* ------------------------------------------------------------------ */

	function chime( kind ) {
		if ( ! cfg.sound ) {
			return;
		}

		try {
			var Ctx = window.AudioContext || window.webkitAudioContext;
			if ( ! Ctx ) {
				return;
			}
			audio = audio || new Ctx();
			if ( 'suspended' === audio.state ) {
				audio.resume();
			}

			var notes = { offline: [ 659, 440 ], online: [ 523, 784 ], slow: [ 494 ] }[ kind ] || [];
			var now = audio.currentTime;

			notes.forEach( function ( freq, i ) {
				var osc = audio.createOscillator();
				var gain = audio.createGain();
				var start = now + i * 0.14;

				osc.type = 'sine';
				osc.frequency.value = freq;
				gain.gain.setValueAtTime( 0.0001, start );
				gain.gain.exponentialRampToValueAtTime( 0.12, start + 0.02 );
				gain.gain.exponentialRampToValueAtTime( 0.0001, start + 0.22 );
				osc.connect( gain ).connect( audio.destination );
				osc.start( start );
				osc.stop( start + 0.25 );
			} );
		} catch ( e ) {
			// Sound is a nicety; ignore browsers that refuse it.
		}
	}

	/* ------------------------------------------------------------------ */
	/* State changes                                                       */
	/* ------------------------------------------------------------------ */

	function emit( name, detail ) {
		var evt;
		try {
			evt = new CustomEvent( 'icstatus:' + name, { detail: detail || {} } );
		} catch ( e ) {
			return;
		}
		document.dispatchEvent( evt );
	}

	function goOffline( reason ) {
		if ( offline ) {
			return;
		}

		offline = true;
		offlineSince = Date.now();
		attempt = 0;
		document.documentElement.classList.add( 'icstatus-is-offline' );

		show( 'offline', 'unreachable' === reason ? cfg.i18n.unreachable : '' );
		chime( 'offline' );
		emit( 'offline', { reason: reason } );
		scheduleRetry();
	}

	function goOnline() {
		if ( ! offline ) {
			return;
		}

		var duration = Date.now() - offlineSince;

		offline = false;
		failures = 0;
		nextCheckAt = 0;
		clearTimeout( timers.retry );
		document.documentElement.classList.remove( 'icstatus-is-offline' );

		if ( cfg.showOnline ) {
			show( 'online' );
		} else {
			hide();
		}
		chime( 'online' );
		emit( 'online', { offlineFor: duration } );
		scheduleVerify();
	}

	function goSlow( reason ) {
		if ( ! cfg.detectSlow || slowShown || offline ) {
			return;
		}

		slowShown = true;
		show( 'slow' );
		chime( 'slow' );
		emit( 'slow', { reason: reason } );
	}

	/* ------------------------------------------------------------------ */
	/* Checking                                                            */
	/* ------------------------------------------------------------------ */

	function ping() {
		return new Promise( function ( resolve ) {
			if ( ! window.fetch ) {
				resolve( { ok: navigator.onLine !== false, rtt: 0 } );
				return;
			}

			var controller = window.AbortController ? new AbortController() : null;
			var started = Date.now();
			var timeout = setTimeout( function () {
				if ( controller ) {
					controller.abort();
				}
				resolve( { ok: false, rtt: PING_TIMEOUT } );
			}, PING_TIMEOUT );
			var url = cfg.pingUrl + ( cfg.pingUrl.indexOf( '?' ) > -1 ? '&' : '?' ) + 'icstatus=' + started;

			window.fetch( url, {
				method: 'HEAD',
				cache: 'no-store',
				credentials: 'omit',
				signal: controller ? controller.signal : undefined
			} ).then( function () {
				// Any HTTP response proves the site can be reached.
				clearTimeout( timeout );
				resolve( { ok: true, rtt: Date.now() - started } );
			}, function () {
				clearTimeout( timeout );
				resolve( { ok: false, rtt: Date.now() - started } );
			} );
		} );
	}

	/**
	 * Check now. While offline this tries to reconnect; while online it confirms the connection.
	 *
	 * @param {boolean} manual Triggered by the visitor.
	 */
	function check( manual ) {
		if ( checking ) {
			return;
		}

		if ( navigator.onLine === false ) {
			goOffline( 'device' );
			if ( manual ) {
				shake();
			}
			return;
		}

		if ( ! cfg.verify && ! manual ) {
			goOnline();
			return;
		}

		checking = true;
		lastCheck = Date.now();
		clearTimeout( timers.retry );

		if ( 'offline' === current ) {
			el.retry.disabled = true;
			el.retry.textContent = cfg.i18n.checking;
			renderMeta();
		}

		ping().then( function ( result ) {
			checking = false;

			if ( el.retry ) {
				el.retry.disabled = false;
				el.retry.textContent = cfg.i18n.retry;
			}

			if ( result.ok ) {
				failures = 0;
				slowStrikes = result.rtt > SLOW_RTT ? slowStrikes + 1 : 0;

				if ( offline ) {
					goOnline();
				} else if ( slowStrikes >= 2 ) {
					goSlow( 'latency' );
				}
				scheduleVerify();
				return;
			}

			failures++;

			if ( offline ) {
				if ( manual ) {
					shake();
				}
				scheduleRetry();
			} else if ( failures >= 2 ) {
				goOffline( 'unreachable' );
			} else {
				// One failure can be a blip: confirm quickly before alarming anyone.
				clearTimeout( timers.verify );
				timers.verify = setTimeout( check, 2000 );
			}
		} );
	}

	function scheduleRetry() {
		clearTimeout( timers.retry );

		if ( ! cfg.verify ) {
			nextCheckAt = 0;
			return;
		}

		var delay = RETRY_STEPS[ Math.min( attempt, RETRY_STEPS.length - 1 ) ];
		attempt++;
		nextCheckAt = Date.now() + delay * 1000;
		timers.retry = setTimeout( check, delay * 1000 );

		if ( 'offline' === current ) {
			renderMeta();
		}
	}

	function scheduleVerify() {
		clearTimeout( timers.verify );

		if ( ! cfg.verify || offline ) {
			return;
		}

		var interval = Math.max( 10, parseInt( cfg.verifyInterval, 10 ) || 30 ) * 1000;

		timers.verify = setTimeout( function () {
			// Don't spend requests on background tabs; visibilitychange picks it up again.
			if ( 'hidden' === document.visibilityState ) {
				return;
			}
			check();
		}, interval );
	}

	function watchNetworkInfo() {
		var conn = navigator.connection;

		if ( ! conn || ! cfg.detectSlow ) {
			return;
		}

		var evaluate = function () {
			if ( 'slow-2g' === conn.effectiveType || '2g' === conn.effectiveType ) {
				goSlow( 'network' );
			}
		};

		evaluate();
		if ( conn.addEventListener ) {
			conn.addEventListener( 'change', evaluate );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Boot                                                                */
	/* ------------------------------------------------------------------ */

	function monitor() {
		window.addEventListener( 'offline', function () {
			goOffline( 'device' );
		} );

		window.addEventListener( 'online', function () {
			check();
		} );

		document.addEventListener( 'visibilitychange', function () {
			if ( 'visible' !== document.visibilityState ) {
				return;
			}
			if ( offline ) {
				check();
			} else if ( cfg.verify && Date.now() - lastCheck > cfg.verifyInterval * 1000 ) {
				check();
			}
		} );

		// Pages restored from the back/forward cache may be stale.
		window.addEventListener( 'pageshow', function ( event ) {
			if ( event.persisted && navigator.onLine === false ) {
				goOffline( 'device' );
			}
		} );

		if ( cfg.protectForms ) {
			document.addEventListener( 'submit', function ( event ) {
				if ( ! offline ) {
					return;
				}
				event.preventDefault();
				event.stopImmediatePropagation();
				show( 'offline', cfg.i18n.formBlocked );
				shake();
			}, true );
		}

		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && 'overlay' === cfg.style && current ) {
				dismiss();
			}
		} );

		if ( navigator.onLine === false ) {
			goOffline( 'device' );
		} else {
			scheduleVerify();
		}

		watchNetworkInfo();
	}

	/* ------------------------------------------------------------------ */
	/* Public API                                                          */
	/* ------------------------------------------------------------------ */

	window.icstatus = {
		/**
		 * Show a notice without changing the real connection state.
		 *
		 * @param {string} kind      offline | online | slow.
		 * @param {Object} overrides Config values to use for this preview.
		 */
		preview: function ( kind, overrides ) {
			if ( overrides ) {
				Object.keys( overrides ).forEach( function ( key ) {
					cfg[ key ] = overrides[ key ];
				} );
			}

			preview = true;
			if ( 'offline' === kind ) {
				offlineSince = Date.now() - 4000;
				nextCheckAt = Date.now() + 5000;
			}
			show( kind );
			chime( kind );
		},
		hide: hide,
		check: function () {
			check( true );
		},
		isOffline: function () {
			return offline;
		}
	};

	if ( cfg.monitor ) {
		if ( document.body ) {
			monitor();
		} else {
			document.addEventListener( 'DOMContentLoaded', monitor );
		}
	}
}() );
