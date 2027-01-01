/**
 * Amr Slider — front-end behaviour (vanilla JS, no dependencies, deferred).
 *
 * Progressive enhancement: markup is fully rendered by PHP; this script only
 * adds navigation, autoplay, keyboard and swipe support.
 */
( function () {
	'use strict';

	var SELECTOR = '[data-amr-slider]';
	var SWIPE_THRESHOLD = 40;

	var l10n = window.amrSliderL10n || {};

	function formatStatus( index, total ) {
		var template = l10n.slideOf || 'Slide %1$d of %2$d';
		return template.replace( '%1$d', index + 1 ).replace( '%2$d', total );
	}

	function init( root ) {
		if ( ! root || root.dataset.amrReady ) {
			return;
		}

		var slides = Array.prototype.slice.call( root.querySelectorAll( '.amr-slide' ) );
		if ( slides.length < 2 ) {
			// Nothing to navigate — leave markup untouched.
			return;
		}

		root.dataset.amrReady = '1';

		var track = root.querySelector( '.amr-slider__track' );
		var viewport = root.querySelector( '.amr-slider__viewport' );
		var prevBtn = root.querySelector( '[data-amr-prev]' );
		var nextBtn = root.querySelector( '[data-amr-next]' );
		var dots = Array.prototype.slice.call( root.querySelectorAll( '[data-amr-dot]' ) );
		var toggle = root.querySelector( '[data-amr-toggle]' );
		var status = root.querySelector( '[data-amr-status]' );

		if ( ! track ) {
			return;
		}

		var count = slides.length;
		var loop = root.dataset.loop === '1';
		var wantsAutoplay = root.dataset.autoplay === '1';
		var interval = Math.max( 1500, parseInt( root.dataset.interval, 10 ) || 5000 );
		var reducedMotion = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		// Autoplay can be started/stopped at runtime by the play/pause button.
		var playing = wantsAutoplay && ! reducedMotion;

		var index = 0;
		var timer = null;
		var hovered = false;
		var dragging = false;
		var explicit = false; // Set when the visitor presses play/pause themselves.

		// RTL pages lay the flex track out right-to-left, so the offset flips.
		var isRtl = window.getComputedStyle( root ).direction === 'rtl';
		var dir = isRtl ? 1 : -1;

		function baseTransform() {
			return 'translate3d(' + ( dir * index * 100 ) + '%, 0, 0)';
		}

		function render() {
			track.style.transform = baseTransform();

			for ( var i = 0; i < count; i++ ) {
				if ( i === index ) {
					slides[ i ].removeAttribute( 'aria-hidden' );
				} else {
					slides[ i ].setAttribute( 'aria-hidden', 'true' );
				}
			}

			for ( var d = 0; d < dots.length; d++ ) {
				if ( d === index ) {
					dots[ d ].setAttribute( 'aria-current', 'true' );
				} else {
					dots[ d ].removeAttribute( 'aria-current' );
				}
			}

			if ( prevBtn ) {
				prevBtn.disabled = ! loop && index === 0;
			}
			if ( nextBtn ) {
				nextBtn.disabled = ! loop && index === count - 1;
			}
			if ( status ) {
				status.textContent = formatStatus( index, count );
			}
		}

		function goTo( target ) {
			if ( loop ) {
				index = ( ( target % count ) + count ) % count;
			} else {
				index = Math.max( 0, Math.min( count - 1, target ) );
			}
			render();
		}

		function next( fromUser ) {
			if ( ! loop && index === count - 1 ) {
				return;
			}
			goTo( index + 1 );
			if ( fromUser ) {
				restart();
			}
		}

		function prev( fromUser ) {
			if ( ! loop && index === 0 ) {
				return;
			}
			goTo( index - 1 );
			if ( fromUser ) {
				restart();
			}
		}

		function stop() {
			if ( timer ) {
				window.clearInterval( timer );
				timer = null;
			}
		}

		function shouldRun() {
			if ( ! playing ) {
				return false;
			}
			// Hovering/focusing pauses autoplay unless the visitor explicitly pressed play.
			if ( hovered && ! explicit ) {
				return false;
			}
			return ! dragging && ! document.hidden;
		}

		function run() {
			stop();
			if ( ! shouldRun() ) {
				return;
			}
			timer = window.setInterval( function () {
				goTo( index + 1 );
			}, interval );
		}

		function restart() {
			run();
		}

		function syncToggle() {
			root.classList.toggle( 'is-paused', ! playing );

			if ( toggle ) {
				toggle.setAttribute( 'aria-pressed', playing ? 'false' : 'true' );
				toggle.setAttribute( 'aria-label', playing ? ( l10n.pause || 'Pause slideshow' ) : ( l10n.play || 'Play slideshow' ) );
			}
		}

		function setPlaying( value, fromUser ) {
			playing = !! value;
			if ( fromUser ) {
				explicit = playing;
			}
			syncToggle();
			run();
		}

		syncToggle();

		// Buttons.
		if ( nextBtn ) {
			nextBtn.addEventListener( 'click', function () {
				next( true );
			} );
		}
		if ( prevBtn ) {
			prevBtn.addEventListener( 'click', function () {
				prev( true );
			} );
		}
		dots.forEach( function ( dot, i ) {
			dot.addEventListener( 'click', function () {
				goTo( i );
				restart();
			} );
		} );

		// Show / hide controls now that JS is active.
		root.classList.add( 'is-ready' );

		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				setPlaying( ! playing, true );
			} );
		}

		// Keyboard (only when the slider itself has focus).
		root.addEventListener( 'keydown', function ( event ) {
			if ( event.key === 'ArrowLeft' ) {
				( isRtl ? next : prev )( true );
				event.preventDefault();
			} else if ( event.key === 'ArrowRight' ) {
				( isRtl ? prev : next )( true );
				event.preventDefault();
			}
		} );

		root.setAttribute( 'tabindex', '0' );
		root.setAttribute( 'aria-roledescription', 'carousel' );

		// Pause on hover / focus, per accessibility guidance.
		root.addEventListener( 'pointerenter', function () {
			hovered = true;
			stop();
		} );
		root.addEventListener( 'pointerleave', function () {
			hovered = false;
			run();
		} );
		root.addEventListener( 'focusin', function () {
			hovered = true;
			stop();
		} );
		root.addEventListener( 'focusout', function ( event ) {
			if ( ! root.contains( event.relatedTarget ) ) {
				hovered = false;
				run();
			}
		} );
		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				stop();
			} else {
				run();
			}
		} );

		// Swipe / drag.
		if ( viewport ) {
			var startX = 0;
			var startY = 0;
			var deltaX = 0;
			var pointerActive = false;
			var suppressClick = false;

			// Do not follow slide links when the pointer was dragged.
			viewport.addEventListener( 'click', function ( event ) {
				if ( suppressClick ) {
					suppressClick = false;
					event.preventDefault();
					event.stopPropagation();
				}
			}, true );

			viewport.addEventListener( 'pointerdown', function ( event ) {
				if ( event.pointerType === 'mouse' && event.button !== 0 ) {
					return;
				}
				pointerActive = true;
				startX = event.clientX;
				startY = event.clientY;
				deltaX = 0;
				dragging = true;
				stop();

				try {
					viewport.setPointerCapture( event.pointerId );
				} catch ( e ) {}
			} );

			viewport.addEventListener( 'pointermove', function ( event ) {
				if ( ! pointerActive ) {
					return;
				}
				var dx = event.clientX - startX;
				var dy = event.clientY - startY;

				if ( Math.abs( dy ) > Math.abs( dx ) && ! root.classList.contains( 'is-dragging' ) ) {
					// Vertical intent: let the page scroll.
					return;
				}

				deltaX = dx;
				root.classList.add( 'is-dragging' );
				track.style.transform = 'translate3d(calc(' + ( dir * index * 100 ) + '% + ' + dx + 'px), 0, 0)';
			} );

			function endDrag( commit ) {
				if ( ! pointerActive ) {
					return;
				}
				pointerActive = false;
				dragging = false;
				root.classList.remove( 'is-dragging' );

				suppressClick = Math.abs( deltaX ) >= 10;
				if ( suppressClick ) {
					// The synthetic click fires right after pointerup; clear it shortly after.
					window.setTimeout( function () {
						suppressClick = false;
					}, 350 );
				}

				if ( commit && Math.abs( deltaX ) >= SWIPE_THRESHOLD ) {
					// Dragging right reveals the previous slide in LTR (and vice versa in RTL).
					var forward = dir < 0 ? deltaX < 0 : deltaX > 0;
					if ( forward ) {
						next( true );
					} else {
						prev( true );
					}
				} else {
					render();
					run();
				}
				deltaX = 0;
			}

			viewport.addEventListener( 'pointerup', function () {
				endDrag( true );
			} );

			viewport.addEventListener( 'pointercancel', function () {
				endDrag( false );
			} );
		}

		render();
		run();
	}

	function initAll( context ) {
		var scope = context || document;
		var nodes = scope.querySelectorAll( SELECTOR );

		for ( var i = 0; i < nodes.length; i++ ) {
			init( nodes[ i ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', function () {
			initAll();
		} );
	} else {
		initAll();
	}

	// Allow re-initialising after dynamically inserted content.
	document.addEventListener( 'amr:slider:refresh', function () {
		initAll();
	} );
} )();
