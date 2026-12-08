/**
 * Yachtly FAQ accessible accordion behavior.
 *
 * Uses native <button aria-expanded aria-controls> inside headings with
 * hidden="until-found" panels and beforematch synchronization so answers stay
 * searchable via browser Find-in-Page and multiple items can stay open for comparison.
 */
( function () {
	'use strict';

	/**
	 * Synchronize visual and ARIA state for a single FAQ item.
	 *
	 * @param {HTMLElement} item    Wrapper .faq-block-one element.
	 * @param {HTMLElement} trigger Controlling button element.
	 * @param {HTMLElement} panel   Answer container element.
	 * @param {boolean}     isOpen  Target expanded state.
	 */
	function setItemOpen( item, trigger, panel, isOpen ) {
		if ( trigger ) {
			trigger.setAttribute( 'aria-expanded', isOpen ? 'true' : 'false' );
		}
		item.classList.toggle( 'active', isOpen );

		if ( isOpen ) {
			panel.removeAttribute( 'hidden' );
		} else {
			panel.setAttribute( 'hidden', 'until-found' );
		}
	}

	/**
	 * Locate the controlling trigger for a panel within its FAQ item without unsafe selector concatenation.
	 *
	 * @param {HTMLElement} item    FAQ item wrapper.
	 * @param {string}      panelId Controlled panel ID.
	 * @return {HTMLElement|null} Matching trigger button, or null.
	 */
	function findTriggerForPanel( item, panelId ) {
		var triggers = item.querySelectorAll( '.yachtly-faq-trigger' );
		for ( var triggerIndex = 0; triggerIndex < triggers.length; triggerIndex++ ) {
			if ( triggers[ triggerIndex ].getAttribute( 'aria-controls' ) === panelId ) {
				return triggers[ triggerIndex ];
			}
		}
		return null;
	}

	/**
	 * Wire click and Find-in-Page beforematch listeners on an accordion container once.
	 *
	 * @param {HTMLElement} container Accordion wrapper element.
	 */
	function initAccordion( container ) {
		if ( container.dataset.yachtlyFaqBound === 'true' ) {
			return;
		}
		container.dataset.yachtlyFaqBound = 'true';

		container.addEventListener( 'click', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}

			var trigger = event.target.closest( '.yachtly-faq-trigger' );
			if ( ! trigger || ! container.contains( trigger ) ) {
				return;
			}

			var panelId = trigger.getAttribute( 'aria-controls' );
			var panel   = panelId ? document.getElementById( panelId ) : null;
			var item    = trigger.closest( '[data-faq-item]' );

			if ( ! panel || ! item || ! container.contains( panel ) ) {
				return;
			}

			var isExpanded = trigger.getAttribute( 'aria-expanded' ) === 'true';
			setItemOpen( item, trigger, panel, ! isExpanded );
		} );

		// Find-in-Page reveals hidden="until-found" panels natively; mirror state into trigger & item.
		container.addEventListener( 'beforematch', function ( event ) {
			if ( ! ( event.target instanceof Element ) ) {
				return;
			}

			var panel = event.target.closest( '.yachtly-faq-panel' );
			if ( ! panel || ! panel.id || ! container.contains( panel ) ) {
				return;
			}

			var item = panel.closest( '[data-faq-item]' );
			if ( ! item ) {
				return;
			}

			var trigger = findTriggerForPanel( item, panel.id );
			setItemOpen( item, trigger, panel, true );
		} );
	}

	function boot() {
		var accordions = document.querySelectorAll( '[data-yachtly-faq-accordion]' );
		for ( var accordionIndex = 0; accordionIndex < accordions.length; accordionIndex++ ) {
			initAccordion( accordions[ accordionIndex ] );
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
}() );
