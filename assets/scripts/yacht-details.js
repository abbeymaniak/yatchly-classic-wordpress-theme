( function () {
	'use strict';

	/**
	 * Initialize accessible thumbnail switcher and native <dialog> lightbox on single yacht pages.
	 */
	function initYachtGallery() {
		const galleries = Array.from( document.querySelectorAll( '[data-yachtly-gallery]' ) );
		if ( ! galleries.length ) {
			return;
		}

		galleries.forEach( ( gallery ) => {
			const mainImg     = gallery.querySelector( '[data-yachtly-gallery-main]' );
			const openTrigger = gallery.querySelector( '[data-yachtly-gallery-open]' );
			const thumbs      = Array.from( gallery.querySelectorAll( '[data-yachtly-gallery-thumb]' ) );
			const dialog      = gallery.querySelector( '[data-yachtly-lightbox]' );
			const dialogImg   = gallery.querySelector( '[data-yachtly-lightbox-img]' );
			const dialogClose = gallery.querySelector( '[data-yachtly-lightbox-close]' );

			function activateThumb( thumb ) {
				const largeSrc = thumb.getAttribute( 'data-large-src' );
				const fullSrc  = thumb.getAttribute( 'data-full-src' ) || largeSrc;
				const altText  = thumb.getAttribute( 'data-alt' ) || '';

				if ( mainImg && largeSrc ) {
					mainImg.src = largeSrc;
					mainImg.alt = altText;
				}
				if ( openTrigger && fullSrc ) {
					openTrigger.setAttribute( 'data-full-src', fullSrc );
				}
				if ( dialogImg && fullSrc ) {
					dialogImg.src = fullSrc;
					dialogImg.alt = altText;
				}

				thumbs.forEach( ( btn ) => {
					const isActive = btn === thumb;
					btn.classList.toggle( 'active', isActive );
					btn.setAttribute( 'aria-pressed', isActive ? 'true' : 'false' );
				} );
			}

			thumbs.forEach( ( thumb, index ) => {
				thumb.addEventListener( 'click', () => activateThumb( thumb ) );
				thumb.addEventListener( 'keydown', ( event ) => {
					if ( 'ArrowRight' === event.key || 'ArrowDown' === event.key ) {
						event.preventDefault();
						const nextThumb = thumbs[ ( index + 1 ) % thumbs.length ];
						activateThumb( nextThumb );
						nextThumb.focus();
					} else if ( 'ArrowLeft' === event.key || 'ArrowUp' === event.key ) {
						event.preventDefault();
						const prevThumb = thumbs[ ( index - 1 + thumbs.length ) % thumbs.length ];
						activateThumb( prevThumb );
						prevThumb.focus();
					}
				} );
			} );

			if ( openTrigger && dialog && typeof dialog.showModal === 'function' ) {
				openTrigger.addEventListener( 'click', () => {
					const fullSrc = openTrigger.getAttribute( 'data-full-src' );
					if ( dialogImg && fullSrc ) {
						dialogImg.src = fullSrc;
						if ( mainImg ) {
							dialogImg.alt = mainImg.alt;
						}
					}
					dialog.showModal();
					if ( dialogClose ) {
						dialogClose.focus();
					}
				} );

				if ( dialogClose ) {
					dialogClose.addEventListener( 'click', () => dialog.close() );
				}

				dialog.addEventListener( 'click', ( event ) => {
					if ( event.target === dialog ) {
						dialog.close();
					}
				} );

				dialog.addEventListener( 'close', () => {
					openTrigger.focus();
				} );
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', initYachtGallery );
}() );
