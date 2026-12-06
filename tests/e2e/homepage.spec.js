const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T2: Homepage sections, interactions, accessibility, and assets', () => {
	test( 'EN homepage renders all sections with zero console warnings/errors, zero asset 404s, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'h1.hero-title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'h1.hero-title' ) ).toContainText( 'Experience Luxury' );

		const heroBgImage = page.locator( '.hero-section-2 img.yachtly-cover-img' );
		await expect( heroBgImage ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( heroBgImage ).not.toHaveAttribute( 'loading', 'lazy' );

		await expect( page.locator( '.service-section .service-block-one' ).first() ).toBeVisible();
		await expect( page.locator( '.package-section .package-block-one' ) ).toHaveCount( 4 );
		await expect( page.locator( '.destination-section [role="tab"]' ) ).toHaveCount( 4 );
		await expect( page.locator( '.pricing-section .pricing-block-one' ) ).toHaveCount( 3 );
		await expect( page.locator( '.team-section .team-block-one' ) ).toHaveCount( 4 );
		await expect( page.locator( '.testimonial-section .testimonial-block-one' ).first() ).toBeVisible();
		await expect( page.locator( '.news-section .news-block-one' ) ).toHaveCount( 3 );

		const hashLinks = await page.locator( 'main#primary a[href="#"]' ).count();
		expect( hashLinks ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'destination tabs switch panels by click and keyboard arrows', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/' );

		const tabs = page.locator( '.destination-section [role="tab"]' );
		const firstTab = tabs.nth( 0 );
		const secondTab = tabs.nth( 1 );

		await expect( firstTab ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( secondTab ).toHaveAttribute( 'aria-selected', 'false' );

		await firstTab.focus();
		await page.keyboard.press( 'ArrowRight' );

		await expect( secondTab ).toBeFocused();
		await expect( secondTab ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( firstTab ).toHaveAttribute( 'aria-selected', 'false' );

		const secondPanelId = await secondTab.getAttribute( 'aria-controls' );
		await expect( page.locator( `#${ secondPanelId }` ) ).toBeVisible();
	} );

	test( 'booking reservation Contact Form 7 form has labeled controls', async ( { page } ) => {
		await page.goto( '/' );

		await expect( page.locator( 'label[for="yachtly-res-name"]' ) ).toBeVisible();
		await expect( page.locator( '#yachtly-res-name' ) ).toBeVisible();
		await expect( page.locator( 'label[for="yachtly-res-email"]' ) ).toBeVisible();
		await expect( page.locator( '#yachtly-res-email' ) ).toBeVisible();
		await expect( page.locator( 'label[for="yachtly-res-message"]' ) ).toBeVisible();
		await expect( page.locator( '#yachtly-res-message' ) ).toBeVisible();
	} );

	test( 'home.js and swiper.min.js load on homepage only and not on 404 page', async ( { page } ) => {
		await page.goto( '/' );
		const homeScripts = await page.locator( 'script[src]' ).evaluateAll( ( scripts ) => scripts.map( ( scriptNode ) => scriptNode.src ) );
		expect( homeScripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( true );
		expect( homeScripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( true );

		await page.goto( '/non-existent-yachtly-test-page/' );
		const errorScripts = await page.locator( 'script[src]' ).evaluateAll( ( scripts ) => scripts.map( ( scriptNode ) => scriptNode.src ) );
		expect( errorScripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( errorScripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );
	} );

	test( 'French homepage renders French hero content and passes WCAG 2.2 AA', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/fr/' );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'h1.hero-title' ) ).toContainText( 'Vivez le luxe' );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
	} );

	test( 'visual regression baseline for Homepage hero', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( 'section.hero-section-2' ) ).toHaveScreenshot( 't2-home-hero.png' );
	} );
} );
