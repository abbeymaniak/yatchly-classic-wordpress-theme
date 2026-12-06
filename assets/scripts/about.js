( function () {
	'use strict';

	const reducedMotionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/**
	 * Initialize Yacht Fleet Swiper slider on About Us page without forced autoplay.
	 */
	function initFleetSlider() {
		if ( typeof window.Swiper !== 'function' ) {
			return;
		}

		const fleetSlider = document.querySelector( '.service-slider-one' );
		if ( ! fleetSlider ) {
			return;
		}

		new window.Swiper( fleetSlider, {
			spaceBetween: 24,
			speed: reducedMotionQuery.matches ? 0 : 700,
			loop: false,
			pagination: {
				el: '.service-section .swiper-dot .dot',
				clickable: true,
			},
			breakpoints: {
				0: { slidesPerView: 1 },
				768: { slidesPerView: 2 },
				1200: { slidesPerView: 3 },
			},
		} );
	}

	/**
	 * Highlight active package row on pointer hover or keyboard focus.
	 */
	function initPackageHover() {
		const packageBoxes = Array.from( document.querySelectorAll( '.package-block-one .inner-box' ) );
		if ( packageBoxes.length < 2 ) {
			return;
		}

		function setActiveBox( activeBox ) {
			packageBoxes.forEach( ( box ) => {
				box.classList.toggle( 'active', box === activeBox );
			} );
		}

		packageBoxes.forEach( ( box ) => {
			box.addEventListener( 'mouseenter', () => setActiveBox( box ) );
			box.addEventListener( 'focusin', () => setActiveBox( box ) );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', () => {
		initFleetSlider();
		initPackageHover();
	} );
}() );
