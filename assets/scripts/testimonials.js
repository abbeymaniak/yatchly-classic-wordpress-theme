( function () {
	'use strict';

	const reducedMotionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/**
	 * Initialize native scroll-snap carousels with accessible controls, keyboard track arrows,
	 * markers, focus redirection on disabled boundary buttons, and settled polite status updates.
	 */
	function initCarousels() {
		const carousels = document.querySelectorAll( '[data-yachtly-carousel]' );
		if ( ! carousels.length ) {
			return;
		}

		carousels.forEach( ( root ) => {
			const track = root.querySelector( '[data-carousel-track]' );
			const slides = Array.from( root.querySelectorAll( '[data-carousel-slide]' ) );
			if ( ! track || slides.length < 2 ) {
				return;
			}

			const prevBtn = root.querySelector( '[data-carousel-prev]' );
			const nextBtn = root.querySelector( '[data-carousel-next]' );
			const markers = Array.from( root.querySelectorAll( '[data-carousel-marker]' ) );
			const statusEl = root.querySelector( '[data-carousel-status]' );
			const statusTemplate = root.getAttribute( 'data-status-template' ) || '';

			let settledIndex = 0;
			let pendingIndex = null;
			let rafId = 0;
			let scrollTimer = 0;

			function getNearestIndex() {
				const trackRect = track.getBoundingClientRect();
				const trackCenter = trackRect.left + ( trackRect.width / 2 );
				let closestIdx = 0;
				let closestDist = Infinity;

				slides.forEach( ( slide, idx ) => {
					const rect = slide.getBoundingClientRect();
					const slideCenter = rect.left + ( rect.width / 2 );
					const dist = Math.abs( slideCenter - trackCenter );
					if ( dist < closestDist ) {
						closestDist = dist;
						closestIdx = idx;
					}
				} );

				return closestIdx;
			}

			function syncMarkers( activeIdx ) {
				markers.forEach( ( marker, idx ) => {
					if ( idx === activeIdx ) {
						marker.setAttribute( 'aria-current', 'true' );
					} else {
						marker.removeAttribute( 'aria-current' );
					}
				} );
			}

			function syncButtons( activeIdx ) {
				const atStart = activeIdx <= 0;
				const atEnd = activeIdx >= slides.length - 1;

				if ( prevBtn ) {
					const wasFocused = document.activeElement === prevBtn;
					prevBtn.disabled = atStart;
					if ( atStart && wasFocused && nextBtn && ! nextBtn.disabled ) {
						nextBtn.focus();
					}
				}

				if ( nextBtn ) {
					const wasFocused = document.activeElement === nextBtn;
					nextBtn.disabled = atEnd;
					if ( atEnd && wasFocused && prevBtn && ! prevBtn.disabled ) {
						prevBtn.focus();
					}
				}
			}

			function announceSlide( idx ) {
				if ( ! statusEl || ! statusTemplate ) {
					return;
				}
				const message = statusTemplate
					.replace( '%1$d', String( idx + 1 ) )
					.replace( '%2$d', String( slides.length ) );
				statusEl.textContent = message;
			}

			function onScrollSettled() {
				window.clearTimeout( scrollTimer );
				scrollTimer = 0;

				const nearest = getNearestIndex();
				const changed = nearest !== settledIndex;
				settledIndex = nearest;
				pendingIndex = null;

				syncMarkers( settledIndex );
				syncButtons( settledIndex );

				if ( changed ) {
					announceSlide( settledIndex );
				}
			}

			function scrollToSlide( targetIdx ) {
				const bounded = Math.max( 0, Math.min( slides.length - 1, targetIdx ) );
				if ( pendingIndex === bounded ) {
					return;
				}

				const targetSlide = slides[ bounded ];
				if ( ! targetSlide ) {
					return;
				}

				const trackRect = track.getBoundingClientRect();
				const slideRect = targetSlide.getBoundingClientRect();
				const delta = ( slideRect.left + ( slideRect.width / 2 ) ) - ( trackRect.left + ( trackRect.width / 2 ) );

				pendingIndex = bounded;
				syncMarkers( bounded );

				if ( Math.abs( delta ) < 1 ) {
					onScrollSettled();
					return;
				}

				const behavior = reducedMotionQuery.matches ? 'auto' : 'smooth';
				track.scrollBy( {
					left: delta,
					behavior,
				} );

				// Always arm a safety settle timer (cleared by scrollend or re-armed on scroll) so pendingIndex never stalls.
				window.clearTimeout( scrollTimer );
				const delay = behavior === 'auto' ? 40 : ( 'onscrollend' in window ? 650 : 180 );
				scrollTimer = window.setTimeout( onScrollSettled, delay );
			}

			if ( prevBtn ) {
				prevBtn.addEventListener( 'click', () => {
					const base = pendingIndex !== null ? pendingIndex : settledIndex;
					scrollToSlide( base - 1 );
				} );
			}

			if ( nextBtn ) {
				nextBtn.addEventListener( 'click', () => {
					const base = pendingIndex !== null ? pendingIndex : settledIndex;
					scrollToSlide( base + 1 );
				} );
			}

			markers.forEach( ( marker, idx ) => {
				marker.addEventListener( 'click', () => {
					scrollToSlide( idx );
				} );
			} );

			track.addEventListener( 'keydown', ( event ) => {
				if ( event.target !== track ) {
					return;
				}
				const base = pendingIndex !== null ? pendingIndex : settledIndex;
				if ( event.key === 'ArrowRight' ) {
					event.preventDefault();
					scrollToSlide( base + 1 );
				} else if ( event.key === 'ArrowLeft' ) {
					event.preventDefault();
					scrollToSlide( base - 1 );
				} else if ( event.key === 'Home' ) {
					event.preventDefault();
					scrollToSlide( 0 );
				} else if ( event.key === 'End' ) {
					event.preventDefault();
					scrollToSlide( slides.length - 1 );
				}
			} );

			track.addEventListener(
				'scroll',
				() => {
					if ( pendingIndex === null && ! rafId ) {
						rafId = window.requestAnimationFrame( () => {
							rafId = 0;
							syncMarkers( getNearestIndex() );
						} );
					}

					if ( ! ( 'onscrollend' in window ) ) {
						window.clearTimeout( scrollTimer );
						scrollTimer = window.setTimeout( onScrollSettled, 150 );
					} else if ( scrollTimer ) {
						window.clearTimeout( scrollTimer );
						scrollTimer = window.setTimeout( onScrollSettled, 650 );
					}
				},
				{ passive: true }
			);

			if ( 'onscrollend' in window ) {
				track.addEventListener( 'scrollend', onScrollSettled );
			}

			// Initial sync without announcing to the polite status region on page load.
			syncMarkers( 0 );
			syncButtons( 0 );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', initCarousels );
}() );
