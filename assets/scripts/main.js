( function () {
	'use strict';

	const reducedMotionQuery = window.matchMedia( '(prefers-reduced-motion: reduce)' );
	const strings = window.yachtlyStrings || {};

	/**
	 * Collect all sibling elements outside a modal dialog/drawer container.
	 *
	 * @param {HTMLElement} container Overlay element.
	 * @return {HTMLElement[]}
	 */
	function collectOutsideElements( container ) {
		const outsideElements = [];
		for ( let currentNode = container; currentNode && currentNode.parentElement && currentNode !== document.body; currentNode = currentNode.parentElement ) {
			const siblings = Array.from( currentNode.parentElement.children );
			siblings.forEach( ( sibling ) => {
				if (
					sibling !== currentNode &&
					sibling.tagName !== 'SCRIPT' &&
					sibling.tagName !== 'STYLE'
				) {
					outsideElements.push( sibling );
				}
			} );
		}
		return outsideElements;
	}

	/**
	 * Sticky header & back-to-top button behavior.
	 */
	function initScrollControls() {
		const mainHeader = document.querySelector( '.main-header' );
		const backToTopButton = document.getElementById( 'back-top' );

		function updateScrollState() {
			const scrollOffset = window.scrollY || window.pageYOffset || 0;
			if ( mainHeader ) {
				mainHeader.classList.toggle( 'fixed-header', scrollOffset > 80 );
			}
			if ( backToTopButton ) {
				backToTopButton.classList.toggle( 'show', scrollOffset > 250 );
			}
		}

		window.addEventListener( 'scroll', updateScrollState, { passive: true } );
		updateScrollState();

		if ( backToTopButton ) {
			backToTopButton.addEventListener( 'click', () => {
				window.scrollTo( {
					top: 0,
					behavior: reducedMotionQuery.matches ? 'auto' : 'smooth',
				} );
			} );
		}
	}

	/**
	 * Accessible keyboard-operated submenu toggles.
	 *
	 * @param {ParentNode} rootScope Container holding navigation items.
	 */
	function initSubmenuToggles( rootScope ) {
		const submenuButtons = rootScope.querySelectorAll( 'button.dropdown-btn[aria-controls]' );

		submenuButtons.forEach( ( toggleButton ) => {
			toggleButton.addEventListener( 'click', () => {
				const parentItem = toggleButton.closest( 'li.dropdown' );
				const isExpanded = toggleButton.getAttribute( 'aria-expanded' ) === 'true';
				const nextExpanded = ! isExpanded;

				toggleButton.setAttribute( 'aria-expanded', String( nextExpanded ) );
				if ( parentItem ) {
					parentItem.classList.toggle( 'is-open', nextExpanded );
				}
			} );
		} );

		rootScope.addEventListener( 'keydown', ( keyboardEvent ) => {
			if ( keyboardEvent.key !== 'Escape' ) {
				return;
			}
			const activeElement = document.activeElement;
			if ( ! activeElement ) {
				return;
			}
			const openDropdown = activeElement.closest( 'li.dropdown.is-open' );
			if ( ! openDropdown ) {
				return;
			}
			const toggleButton = openDropdown.querySelector( ':scope > button.dropdown-btn' );
			if ( toggleButton ) {
				keyboardEvent.preventDefault();
				keyboardEvent.stopPropagation();
				openDropdown.classList.remove( 'is-open' );
				toggleButton.setAttribute( 'aria-expanded', 'false' );
				toggleButton.focus();
			}
		} );
	}

	/**
	 * Accessible mobile navigation drawer with inert background, Escape close, and focus return.
	 */
	function initMobileDrawer() {
		const openButton = document.querySelector( '[data-yachtly-menu-open]' );
		const drawer = document.getElementById( 'yachtly-mobile-menu' );
		if ( ! openButton || ! drawer ) {
			return;
		}

		const closeButton = drawer.querySelector( '[data-yachtly-menu-close]' );
		const backdrop = drawer.querySelector( '.menu-backdrop' );
		const desktopNavList = document.querySelector( '.main-header .main-menu .navigation' );
		const mobileNavList = drawer.querySelector( '.navigation' );

		if ( desktopNavList && mobileNavList && mobileNavList.children.length === 0 ) {
			const clonedItems = desktopNavList.cloneNode( true );
			clonedItems.querySelectorAll( '[id]' ).forEach( ( nodeWithId ) => {
				nodeWithId.id = 'mobile-' + nodeWithId.id;
			} );
			clonedItems.querySelectorAll( '[aria-controls]' ).forEach( ( controllerNode ) => {
				controllerNode.setAttribute( 'aria-controls', 'mobile-' + controllerNode.getAttribute( 'aria-controls' ) );
			} );
			while ( clonedItems.firstChild ) {
				mobileNavList.appendChild( clonedItems.firstChild );
			}
			initSubmenuToggles( drawer );
		}

		let inertElements = [];

		function setDrawerOpen( isOpen ) {
			openButton.setAttribute( 'aria-expanded', String( isOpen ) );
			drawer.hidden = ! isOpen;
			document.body.classList.toggle( 'mobile-menu-visible', isOpen );

			inertElements.forEach( ( element ) => {
				element.inert = false;
			} );
			inertElements = isOpen ? collectOutsideElements( drawer ) : [];
			inertElements.forEach( ( element ) => {
				element.inert = true;
			} );

			if ( isOpen ) {
				const firstFocusable = drawer.querySelector( 'button, a[href], input, [tabindex="0"]' );
				if ( firstFocusable ) {
					firstFocusable.focus();
				}
			} else {
				openButton.focus();
			}
		}

		openButton.addEventListener( 'click', () => {
			const currentlyOpen = openButton.getAttribute( 'aria-expanded' ) === 'true';
			setDrawerOpen( ! currentlyOpen );
		} );

		if ( closeButton ) {
			closeButton.addEventListener( 'click', () => setDrawerOpen( false ) );
		}
		if ( backdrop ) {
			backdrop.addEventListener( 'click', () => setDrawerOpen( false ) );
		}

		document.addEventListener( 'keydown', ( keyboardEvent ) => {
			if ( keyboardEvent.key === 'Escape' && openButton.getAttribute( 'aria-expanded' ) === 'true' ) {
				setDrawerOpen( false );
			}
		} );
	}

	/**
	 * Accessible header search popup with inert background, Escape close, and focus return.
	 */
	function initSearchPopup() {
		const openButton = document.querySelector( '[data-yachtly-search-open]' );
		const searchPopup = document.getElementById( 'yachtly-search-popup' );
		const mainHeader = document.querySelector( '.main-header' );

		if ( ! openButton || ! searchPopup || ! mainHeader ) {
			return;
		}

		const closeButton = searchPopup.querySelector( '[data-yachtly-search-close]' );
		const backdrop = searchPopup.querySelector( '.search-back-drop' );
		const searchInput = searchPopup.querySelector( 'input[type="search"]' );
		let inertElements = [];

		function setSearchOpen( isOpen ) {
			openButton.setAttribute( 'aria-expanded', String( isOpen ) );
			openButton.setAttribute( 'aria-label', isOpen ? ( strings.closeSearch || 'Close search' ) : ( strings.openSearch || 'Open search' ) );
			searchPopup.hidden = ! isOpen;
			searchPopup.classList.toggle( 'is-open', isOpen );
			mainHeader.classList.toggle( 'moblie-search-active', isOpen );

			inertElements.forEach( ( element ) => {
				element.inert = false;
			} );
			inertElements = isOpen ? collectOutsideElements( searchPopup ) : [];
			inertElements.forEach( ( element ) => {
				element.inert = true;
			} );

			if ( isOpen && searchInput ) {
				searchInput.focus();
			} else if ( ! isOpen ) {
				openButton.focus();
			}
		}

		openButton.addEventListener( 'click', () => {
			const currentlyOpen = openButton.getAttribute( 'aria-expanded' ) === 'true';
			setSearchOpen( ! currentlyOpen );
		} );

		if ( closeButton ) {
			closeButton.addEventListener( 'click', () => setSearchOpen( false ) );
		}
		if ( backdrop ) {
			backdrop.addEventListener( 'click', () => setSearchOpen( false ) );
		}

		document.addEventListener( 'keydown', ( keyboardEvent ) => {
			if ( keyboardEvent.key === 'Escape' && openButton.getAttribute( 'aria-expanded' ) === 'true' ) {
				setSearchOpen( false );
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', () => {
		initScrollControls();
		const desktopNav = document.querySelector( '.main-header .main-menu' );
		if ( desktopNav ) {
			initSubmenuToggles( desktopNav );
		}
		initMobileDrawer();
		initSearchPopup();
	} );
}() );
