const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T1: Header, footer, multilingual navigation, and 404 page', () => {
	test( 'skip link is the first focus stop and EN homepage passes WCAG 2.2 AA with zero console/asset errors', async ( { page } ) => {
		const consoleErrors = [];
		const failedAssets = [];
		const thirdPartyFontRequests = [];

		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' || message.type() === 'warning' ) {
				consoleErrors.push( `[${ message.type() }] ${ message.text() }` );
			}
		} );

		page.on( 'response', ( response ) => {
			const responseUrl = response.url();
			if ( responseUrl.includes( 'fonts.googleapis.com' ) || responseUrl.includes( 'fonts.gstatic.com' ) ) {
				thirdPartyFontRequests.push( responseUrl );
			}
			if ( response.status() >= 400 && responseUrl.includes( '/wp-content/themes/yachtly/' ) ) {
				failedAssets.push( `${ response.status() } ${ responseUrl }` );
			}
		} );

		const response = await page.goto( '/' );
		expect( response.status() ).toBe( 200 );

		await page.keyboard.press( 'Tab' );
		const skipLink = page.getByRole( 'link', { name: 'Skip to content' } );
		await expect( skipLink ).toBeFocused();
		await expect( skipLink ).toHaveAttribute( 'href', '#primary' );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );

		expect( consoleErrors ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
		expect( thirdPartyFontRequests ).toEqual( [] );
	} );

	test( 'keyboard submenu toggle opens and closes with Escape returning focus', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( '/' );

		const submenuToggle = page.locator( '.main-header .main-menu button.dropdown-btn' ).first();
		await expect( submenuToggle ).toBeVisible();
		await expect( submenuToggle ).toHaveAttribute( 'aria-expanded', 'false' );

		await submenuToggle.click();
		await expect( submenuToggle ).toHaveAttribute( 'aria-expanded', 'true' );

		await page.keyboard.press( 'Escape' );
		await expect( submenuToggle ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( submenuToggle ).toBeFocused();
	} );

	test( 'search popup opens, marks main inert, and closes on Escape returning focus', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( '/' );

		const openSearchButton = page.locator( '[data-yachtly-search-open]' );
		const searchPopup = page.locator( '#yachtly-search-popup' );
		const searchInput = page.locator( '#yachtly-header-search' );

		await expect( searchPopup ).toBeHidden();
		await openSearchButton.click();

		await expect( searchPopup ).toBeVisible();
		await expect( openSearchButton ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( searchInput ).toBeFocused();
		await expect( page.locator( 'main#primary' ) ).toHaveAttribute( 'inert', '' );

		await page.keyboard.press( 'Escape' );
		await expect( searchPopup ).toBeHidden();
		await expect( openSearchButton ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( openSearchButton ).toBeFocused();
		await expect( page.locator( 'main#primary' ) ).not.toHaveAttribute( 'inert', '' );
	} );

	test( 'mobile menu drawer opens at mobile width, marks main inert, and closes on Escape', async ( { page } ) => {
		await page.setViewportSize( { width: 390, height: 844 } );
		await page.goto( '/' );

		const mobileToggle = page.locator( '[data-yachtly-menu-open]' );
		const mobileDrawer = page.locator( '#yachtly-mobile-menu' );

		await expect( mobileToggle ).toBeVisible();
		await expect( mobileDrawer ).toBeHidden();

		await mobileToggle.click();
		await expect( mobileDrawer ).toBeVisible();
		await expect( mobileToggle ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( page.locator( 'main#primary' ) ).toHaveAttribute( 'inert', '' );

		await page.keyboard.press( 'Escape' );
		await expect( mobileDrawer ).toBeHidden();
		await expect( mobileToggle ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( mobileToggle ).toBeFocused();
	} );

	test( 'Polylang language switcher navigates to French and passes WCAG 2.2 AA', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 800 } );
		await page.goto( '/' );

		const frenchLink = page.locator( '.main-header .yachtly-lang-switcher a[lang="fr"]' );
		await expect( frenchLink ).toBeVisible();
		await frenchLink.click();

		await page.waitForURL( /\/fr\/?/ );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( '.main-header .main-menu' ) ).toContainText( 'Accueil' );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
	} );

	test( 'footer Contact Form 7 newsletter form has an accessible email field and submit button', async ( { page } ) => {
		await page.goto( '/' );

		const emailInput = page.locator( '#yachtly-footer-email' );
		await expect( emailInput ).toBeVisible();
		await expect( page.locator( 'label[for="yachtly-footer-email"]' ) ).toHaveText( 'Email address' );
		await expect( page.locator( 'footer button.email-btn[type="submit"]' ) ).toHaveAttribute( 'aria-label', 'Subscribe' );
	} );

	test( '404 page renders with status 404, search form, home link, and passes WCAG 2.2 AA', async ( { page } ) => {
		const response = await page.goto( '/non-existent-yachtly-test-page/' );
		expect( response.status() ).toBe( 404 );

		await expect( page.locator( '#yachtly-404-heading' ) ).toBeVisible();
		await expect( page.locator( '#yachtly-404-search' ) ).toBeVisible();
		await expect( page.locator( '.error-page__inner a.btn-style-two' ) ).toBeVisible();

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
	} );

	test( 'visual regression baselines for header, footer, and 404 page', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( 'header.main-header' ) ).toHaveScreenshot( 't1-header.png' );
		await expect( page.locator( 'footer.footer-section-2' ) ).toHaveScreenshot( 't1-footer.png' );

		await page.goto( '/non-existent-yachtly-test-page/' );
		await page.evaluate( () => document.fonts.ready );
		await expect( page.locator( 'main#primary' ) ).toHaveScreenshot( 't1-404-main.png' );
	} );
} );
