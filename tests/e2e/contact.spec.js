const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T12: Contact Us page, CF7 accessibility & validation, map embed, and French translation', () => {
	test( 'EN Contact page renders accessible CF7 form, info cards, map iframe, Forced Colors, reduced motion, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
		const consoleIssues = [];
		const failedAssets = [];

		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' || message.type() === 'warning' ) {
				const text = message.text();
				if ( ! text.includes( 'maps.google.com' ) && ! text.includes( 'googleapis.com' ) ) {
					consoleIssues.push( `[${ message.type() }] ${ text }` );
				}
			}
		} );

		page.on( 'response', ( response ) => {
			const responseUrl = response.url();
			if ( response.status() >= 400 && ( responseUrl.includes( '/wp-content/themes/yachtly/' ) || responseUrl.includes( '/wp-content/uploads/' ) ) ) {
				failedAssets.push( `${ response.status() } ${ responseUrl }` );
			}
		} );

		await page.setViewportSize( { width: 1280, height: 900 } );
		const response = await page.goto( '/contact/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Contact Us' );
		await expect( page.locator( 'section.page-title .page-breadcrumb' ) ).toContainText( 'Contact Us' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		// Confirm unrelated page scripts (Swiper, home, faq, testimonials) are not loaded on Contact.
		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/faq.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/testimonials.js' ) ) ).toBe( false );

		// Contact form headings and labeled CF7 controls.
		await expect( page.locator( '.yachtly-contact-page h2' ).first() ).toContainText( 'Feel free to write' );
		const form = page.locator( '.yachtly-contact-form form.wpcf7-form' );
		await expect( form ).toBeVisible();

		await expect( form.locator( 'label[for="contact-page-name-en"]' ) ).toBeVisible();
		await expect( form.locator( 'label[for="contact-page-email-en"]' ) ).toBeVisible();
		await expect( form.locator( 'label[for="contact-page-subject-en"]' ) ).toBeVisible();
		await expect( form.locator( 'label[for="contact-page-phone-en"]' ) ).toBeVisible();
		await expect( form.locator( 'label[for="contact-page-message-en"]' ) ).toBeVisible();

		await expect( form.locator( '#contact-page-name-en' ) ).toHaveAttribute( 'autocomplete', 'name' );
		await expect( form.locator( '#contact-page-email-en' ) ).toHaveAttribute( 'autocomplete', 'email' );
		await expect( form.locator( '#contact-page-phone-en' ) ).toHaveAttribute( 'autocomplete', 'tel' );

		// Reset button clears filled inputs cleanly.
		await form.locator( '#contact-page-name-en' ).fill( 'Jane Doe' );
		await form.locator( 'button[type="reset"]' ).click();
		await expect( form.locator( '#contact-page-name-en' ) ).toHaveValue( '' );

		// Contact info cards (phone tel:, email mailto:, address).
		const infoList = page.locator( '.yachtly-contact-page .contact-details__info' );
		await expect( infoList.locator( 'li' ) ).toHaveCount( 3 );
		const phoneLink = infoList.locator( 'a[href^="tel:"]' );
		const emailLink = infoList.locator( 'a[href^="mailto:"]' );
		await expect( phoneLink ).toHaveAttribute( 'href', 'tel:+920209850' );
		await expect( phoneLink ).toContainText( '+92 (020)-9850' );
		await expect( emailLink ).toHaveAttribute( 'href', 'mailto:needhelp@company.com' );
		await expect( infoList ).toContainText( '66 broklyn golden street. New York' );

		// Map iframe has accessible title, lazy loading, referrer policy, and HTTPS Google Maps src.
		const mapIframe = page.locator( 'iframe.yachtly-contact-map-iframe' );
		await expect( mapIframe ).toHaveAttribute( 'title', 'Yachtly office location map' );
		await expect( mapIframe ).toHaveAttribute( 'loading', 'lazy' );
		await expect( mapIframe ).toHaveAttribute( 'referrerpolicy', 'no-referrer-when-downgrade' );
		const mapSrc = await mapIframe.getAttribute( 'src' );
		expect( mapSrc ).toMatch( /^https:\/\/(www\.|maps\.)?google\.com\/maps/ );

		// Keyboard focus rings on form control, submit button, and info link.
		await form.locator( '#contact-page-name-en' ).focus();
		await expect( form.locator( '#contact-page-name-en' ) ).toHaveCSS( 'outline-style', 'solid' );
		await expect( form.locator( '#contact-page-name-en' ) ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		const submitBtn = form.locator( 'input[type="submit"], button[type="submit"]' ).first();
		await form.locator( '#contact-page-message-en' ).focus();
		await page.keyboard.press( 'Tab' );
		await expect( submitBtn ).toBeFocused();
		await expect( submitBtn ).toHaveCSS( 'outline-style', 'solid' );
		await expect( submitBtn ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		await phoneLink.focus();
		await page.keyboard.press( 'Tab' );
		await expect( emailLink ).toBeFocused();
		await expect( emailLink ).toHaveCSS( 'outline-style', 'solid' );
		await expect( emailLink ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		// Blur focus before taking visual baseline screenshot.
		await page.evaluate( () => {
			if ( document.activeElement instanceof HTMLElement ) {
				document.activeElement.blur();
			}
		} );

		// Respect prefers-reduced-motion: reduce.
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		const reducedDuration = await form.locator( '#contact-page-name-en' ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).transitionDuration ) );
		expect( reducedDuration ).toBeLessThanOrEqual( 0.001 );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );

		// Forced Colors mode keeps visible borders on controls and passes non-palette WCAG checks.
		await page.emulateMedia( { forcedColors: 'active' } );
		const forcedBorderWidth = await form.locator( '#contact-page-name-en' ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).borderTopWidth ) );
		expect( forcedBorderWidth ).toBeGreaterThanOrEqual( 1 );
		const forcedAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.disableRules( [ 'color-contrast' ] )
			.exclude( '.yachtly-contact-map-iframe' )
			.analyze();
		expect( forcedAxe.violations ).toEqual( [] );
		await page.emulateMedia( { forcedColors: 'none' } );

		// Submitting empty form surfaces accessible CF7 validation feedback without console errors.
		await submitBtn.click();
		await expect( form.locator( '.wpcf7-not-valid-tip' ).first() ).toBeVisible( { timeout: 10000 } );
		await expect( form.locator( '.wpcf7-response-output' ) ).toBeVisible( { timeout: 10000 } );

		// Axe WCAG 2.2 AA scan including validation error state.
		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.exclude( '.yachtly-contact-map-iframe' )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Contact page renders translated copy, French CF7 form/validation/reset, zero console/asset issues, and passes WCAG 2.2 AA', async ( { page } ) => {
		const consoleIssues = [];
		const failedAssets = [];

		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' || message.type() === 'warning' ) {
				const text = message.text();
				if ( ! text.includes( 'maps.google.com' ) && ! text.includes( 'googleapis.com' ) ) {
					consoleIssues.push( `[${ message.type() }] ${ text }` );
				}
			}
		} );

		page.on( 'response', ( response ) => {
			const responseUrl = response.url();
			if ( response.status() >= 400 && ( responseUrl.includes( '/wp-content/themes/yachtly/' ) || responseUrl.includes( '/wp-content/uploads/' ) ) ) {
				failedAssets.push( `${ response.status() } ${ responseUrl }` );
			}
		} );

		await page.setViewportSize( { width: 1280, height: 900 } );
		const response = await page.goto( '/fr/contactez-nous/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Contactez-nous' );
		await expect( page.locator( 'section.page-title .page-breadcrumb' ) ).toContainText( 'Contactez-nous' );
		await expect( page.locator( '.yachtly-contact-page' ) ).toContainText( 'Prenez contact avec nous' );
		await expect( page.locator( '.yachtly-contact-page .contact-details__info li' ) ).toHaveCount( 3 );
		await expect( page.locator( '.yachtly-contact-form label[for="contact-page-name-fr"]' ) ).toContainText( 'Votre nom' );
		await expect( page.locator( 'iframe.yachtly-contact-map-iframe' ) ).toHaveAttribute( 'title', 'Carte de localisation de Yachtly' );

		const frForm = page.locator( '.yachtly-contact-form form.wpcf7-form' );
		await frForm.locator( '#contact-page-name-fr' ).fill( 'Claire Moreau' );
		await frForm.locator( 'button[type="reset"]' ).click();
		await expect( frForm.locator( '#contact-page-name-fr' ) ).toHaveValue( '' );

		await frForm.locator( 'input[type="submit"], button[type="submit"]' ).first().click();
		await expect( frForm.locator( '.wpcf7-not-valid-tip' ).first() ).toBeVisible( { timeout: 10000 } );

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.exclude( '.yachtly-contact-map-iframe' )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'Contact page has no horizontal overflow, zero console/asset issues, and passes WCAG 2.2 AA on 375x812 mobile in EN and FR', async ( { page } ) => {
		const consoleIssues = [];
		const failedAssets = [];

		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' || message.type() === 'warning' ) {
				const text = message.text();
				if ( ! text.includes( 'maps.google.com' ) && ! text.includes( 'googleapis.com' ) ) {
					consoleIssues.push( `[${ message.type() }] ${ text }` );
				}
			}
		} );

		page.on( 'response', ( response ) => {
			const responseUrl = response.url();
			if ( response.status() >= 400 && ( responseUrl.includes( '/wp-content/themes/yachtly/' ) || responseUrl.includes( '/wp-content/uploads/' ) ) ) {
				failedAssets.push( `${ response.status() } ${ responseUrl }` );
			}
		} );

		await page.setViewportSize( { width: 375, height: 812 } );

		for ( const urlPath of [ '/contact/', '/fr/contactez-nous/' ] ) {
			const response = await page.goto( urlPath );
			expect( response.status() ).toBe( 200 );

			const overflow = await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
			expect( overflow ).toBeLessThanOrEqual( 1 );

			await expect( page.locator( '.yachtly-contact-form form.wpcf7-form' ) ).toBeVisible();
			await expect( page.locator( '.yachtly-contact-page .contact-details__info li' ) ).toHaveCount( 3 );

			const axeResults = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.exclude( '.yachtly-contact-map-iframe' )
				.analyze();
			expect( axeResults.violations ).toEqual( [] );
		}

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'visual regression: Contact details baseline', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/contact/' );
		await page.evaluate( () => document.fonts.ready );
		const contactSection = page.locator( 'section.yachtly-contact-page' );
		await contactSection.scrollIntoViewIfNeeded();
		await expect( contactSection ).toHaveScreenshot( 't12-contact-details.png', {
			animations: 'disabled',
			maxDiffPixelRatio: 0.02,
		} );
	} );
} );
