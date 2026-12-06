( function () {
	'use strict';

	const reducedMotionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	/**
	 * Initialize accessible Homepage Swiper sliders without forced autoplay.
	 */
	function initSliders() {
		if ( typeof window.Swiper !== 'function' ) {
			return;
		}

		const fleetSlider = document.querySelector( '.service-slider-one' );
		if ( fleetSlider ) {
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

		const brandSlider = document.querySelector( '.brand-slider-2' );
		if ( brandSlider ) {
			new window.Swiper( brandSlider, {
				spaceBetween: 30,
				speed: reducedMotionQuery.matches ? 0 : 600,
				loop: false,
				breakpoints: {
					0: { slidesPerView: 2 },
					576: { slidesPerView: 3 },
					992: { slidesPerView: 4 },
					1200: { slidesPerView: 5 },
				},
			} );
		}

		const testimonialSlider = document.querySelector( '.testimonial-slider' );
		if ( testimonialSlider ) {
			new window.Swiper( testimonialSlider, {
				spaceBetween: 24,
				speed: reducedMotionQuery.matches ? 0 : 700,
				loop: false,
				navigation: {
					prevEl: '.testimonial-area-one .array-prev',
					nextEl: '.testimonial-area-one .array-next',
				},
			} );
		}
	}

	/**
	 * Initialize ARIA APG keyboard-accessible Destination tabs.
	 */
	function initDestinationTabs() {
		const tabList = document.querySelector( '.destination-section [role="tablist"]' );
		if ( ! tabList ) {
			return;
		}

		const tabs = Array.from( tabList.querySelectorAll( '[role="tab"]' ) );

		function activateTab( targetTab, shouldFocus ) {
			tabs.forEach( ( tabButton ) => {
				const isSelected = tabButton === targetTab;
				tabButton.setAttribute( 'aria-selected', String( isSelected ) );
				tabButton.setAttribute( 'tabindex', isSelected ? '0' : '-1' );
				tabButton.classList.toggle( 'active-btn', isSelected );

				const panelId = tabButton.getAttribute( 'aria-controls' );
				const matchingPanel = panelId ? document.getElementById( panelId ) : null;
				if ( matchingPanel ) {
					matchingPanel.hidden = ! isSelected;
					matchingPanel.classList.toggle( 'active-tab', isSelected );
				}
			} );

			if ( shouldFocus ) {
				targetTab.focus();
			}
		}

		tabs.forEach( ( tabButton, index ) => {
			tabButton.addEventListener( 'click', () => activateTab( tabButton, false ) );

			tabButton.addEventListener( 'keydown', ( keyboardEvent ) => {
				let nextIndex = -1;
				if ( keyboardEvent.key === 'ArrowRight' ) {
					nextIndex = ( index + 1 ) % tabs.length;
				} else if ( keyboardEvent.key === 'ArrowLeft' ) {
					nextIndex = ( index - 1 + tabs.length ) % tabs.length;
				} else if ( keyboardEvent.key === 'Home' ) {
					nextIndex = 0;
				} else if ( keyboardEvent.key === 'End' ) {
					nextIndex = tabs.length - 1;
				}

				if ( nextIndex >= 0 ) {
					keyboardEvent.preventDefault();
					activateTab( tabs[ nextIndex ], true );
				}
			} );
		} );
	}

	/**
	 * Update active row highlight in the Packages list on hover or keyboard focus.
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
		initSliders();
		initDestinationTabs();
		initPackageHover();
	} );
}() );
