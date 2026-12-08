const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'Custom WordPress Admin Login screen (wp-login.php)', () => {
	test( 'renders Yachtly branded login card, homepage logo link, focus rings, reduced motion, zero console/asset errors, and zero WCAG 2.2 AA violations', async ( { page } ) => {
		const consoleIssues = [];
		const failedAssets = [];

		page.on( 'console', ( message ) => {
			if ( message.type() === 'error' || message.type() === 'warning' ) {
				consoleIssues.push( `[${ message.type() }] ${ message.text() }` );
			}
		} );

		page.on( 'response', ( response ) => {
			const responseUrl = response.url();
			if ( response.status() >= 400 && ( responseUrl.includes( '/wp-content/themes/yachtly/' ) || responseUrl.includes( '/wp-content/uploads/' ) ) ) {
				failedAssets.push( `${ response.status() } ${ responseUrl }` );
			}
		} );

		await page.setViewportSize( { width: 1280, height: 900 } );
		const response = await page.goto( '/wp-login.php' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'body' ) ).toHaveClass( /\byachtly-login\b/ );
		const logoLink = page.locator( '#login h1 a' );
		await expect( logoLink ).toBeVisible();
		const logoHref = await logoLink.getAttribute( 'href' );
		expect( logoHref ).not.toContain( 'wordpress.org' );

		const loginForm = page.locator( '#loginform' );
		await expect( loginForm ).toBeVisible();
		await expect( page.locator( '#user_login' ) ).toBeVisible();
		await expect( page.locator( '#user_pass' ) ).toBeVisible();
		await expect( page.locator( '#wp-submit' ) ).toBeVisible();

		// Keyboard focus ring on username input and primary submit button.
		await page.locator( '#user_login' ).focus();
		await expect( page.locator( '#user_login' ) ).toHaveCSS( 'outline-style', 'solid' );
		await expect( page.locator( '#user_login' ) ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		// Respect prefers-reduced-motion: reduce.
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		const reducedDuration = await page.locator( '#wp-submit' ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).transitionDuration ) );
		expect( reducedDuration ).toBeLessThanOrEqual( 0.001 );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'custom login screen has zero horizontal overflow and passes WCAG 2.2 AA on 375x812 mobile', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );
		const response = await page.goto( '/wp-login.php' );
		expect( response.status() ).toBe( 200 );

		const overflow = await page.evaluate( () => document.documentElement.scrollWidth - document.documentElement.clientWidth );
		expect( overflow ).toBeLessThanOrEqual( 1 );

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );
	} );

	test( 'visual regression: custom login screen baseline', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/wp-login.php' );
		await page.evaluate( () => document.fonts.ready );
		await expect( page ).toHaveScreenshot( 'custom-login-screen.png', {
			animations: 'disabled',
			maxDiffPixelRatio: 0.02,
		} );
	} );
} );
