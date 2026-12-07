( function () {
	'use strict';

	/**
	 * Initialize ARIA APG keyboard-accessible Destination tabs on the Destinations page.
	 */
	function initDestinationTabs() {
		const tabLists = Array.from( document.querySelectorAll( '.destination-section [role="tablist"]' ) );
		if ( ! tabLists.length ) {
			return;
		}

		tabLists.forEach( ( tabList ) => {
			const tabs = Array.from( tabList.querySelectorAll( '[role="tab"]' ) );
			if ( ! tabs.length ) {
				return;
			}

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
						if ( isSelected ) {
							matchingPanel.setAttribute( 'tabindex', '0' );
						} else {
							matchingPanel.removeAttribute( 'tabindex' );
						}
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
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initDestinationTabs );
	} else {
		initDestinationTabs();
	}
}() );
