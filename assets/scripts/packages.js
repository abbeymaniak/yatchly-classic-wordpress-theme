( function () {
	'use strict';

	/**
	 * Highlight active package row on pointer hover or keyboard focus,
	 * and dismiss hover previews on Escape (WCAG 2.2 SC 1.4.13).
	 */
	function initPackageHover() {
		const packageBoxes = Array.from( document.querySelectorAll( '.package-block-one .inner-box' ) );
		if ( packageBoxes.length === 0 ) {
			return;
		}

		function setActiveBox( activeBox ) {
			packageBoxes.forEach( ( box ) => {
				box.classList.toggle( 'active', box === activeBox );
			} );
		}

		packageBoxes.forEach( ( box ) => {
			if ( packageBoxes.length > 1 ) {
				box.addEventListener( 'mouseenter', () => setActiveBox( box ) );
				box.addEventListener( 'focusin', () => setActiveBox( box ) );
			}
			box.addEventListener( 'mouseleave', () => {
				box.classList.remove( 'is-preview-dismissed' );
			} );
		} );

		document.addEventListener( 'keydown', ( event ) => {
			if ( event.key !== 'Escape' ) {
				return;
			}
			packageBoxes.forEach( ( box ) => {
				if ( box.matches( ':hover' ) ) {
					box.classList.add( 'is-preview-dismissed' );
				}
			} );
		} );
	}

	document.addEventListener( 'DOMContentLoaded', initPackageHover );
}() );
