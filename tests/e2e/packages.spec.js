const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T6: Packages page interactions, accessibility, assets, and French translation', () => {
	test( 'EN Packages page renders package rows with hover/focus states, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/packages/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Packages' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/packages.js' ) ) ).toBe( true );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/yacht-details.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/destination.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );

		const rows = page.locator( '.package-section .package-block-one .inner-box' );
		await expect( rows ).toHaveCount( 4 );
		await expect( rows.nth( 0 ) ).toHaveClass( /\bactive\b/ );
		await expect( rows.nth( 1 ) ).not.toHaveClass( /\bactive\b/ );

		await expect( page.locator( '.package-section .btn-style-two' ) ).toBeVisible();

		// Keyboard focus inside the second package row activates it cleanly.
		await rows.nth( 1 ).locator( 'a.arrow-icon' ).focus();
		await expect( rows.nth( 1 ) ).toHaveClass( /\bactive\b/ );
		await expect( rows.nth( 0 ) ).not.toHaveClass( /\bactive\b/ );

		// Pointer hover on the third row activates it cleanly and Escape dismisses its hover preview (SC 1.4.13).
		await rows.nth( 2 ).hover();
		await expect( rows.nth( 2 ) ).toHaveClass( /\bactive\b/ );
		await expect( rows.nth( 1 ) ).not.toHaveClass( /\bactive\b/ );
		await page.keyboard.press( 'Escape' );
		await expect( rows.nth( 2 ) ).toHaveClass( /\bis-preview-dismissed\b/ );

		// Hovering CTA button switches to dark navy background with white text (WCAG 1.4.3).
		const ctaButton = page.locator( '.package-section .btn-style-two' );
		await ctaButton.hover();
		await expect( ctaButton ).toHaveCSS( 'background-color', 'rgb(0, 20, 43)' );
		await expect( ctaButton ).toHaveCSS( 'color', 'rgb(255, 255, 255)' );

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Packages page renders French banner, breadcrumb, and packages with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/fr/forfaits/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Forfaits' );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).first() ).toHaveAttribute( 'href', /\/fr\// );
		await expect( page.locator( '.package-section' ) ).toContainText( 'Choisissez votre' );
		await expect( page.locator( '.package-section .package-block-one' ) ).toHaveCount( 4 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'mobile 375x812 Packages page (EN and FR) has zero horizontal overflow and zero WCAG 2.2 AA violations', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );
		for ( const url of [ '/packages/', '/fr/forfaits/' ] ) {
			const response = await page.goto( url );
			expect( response.status() ).toBe( 200 );

			const hasOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
			expect( hasOverflow ).toBe( false );

			const rows = page.locator( '.package-section .package-block-one .inner-box' );
			await expect( rows ).toHaveCount( 4 );
			await expect( rows.first().locator( 'a.arrow-icon' ) ).toBeVisible();

			const accessibilityScan = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			expect( accessibilityScan.violations ).toEqual( [] );
		}
	} );

	test( 'visual regression baseline for Packages showcase', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/packages/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( '.package-section' ) ).toHaveScreenshot( 't6-packages-showcase.png' );
	} );
} );
