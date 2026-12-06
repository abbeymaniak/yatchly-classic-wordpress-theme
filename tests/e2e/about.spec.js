const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T3: About Us page sections, accessibility, assets, and French translation', () => {
	test( 'EN About Us page renders all sections with zero console warnings/errors, zero asset 404s, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/about/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'About Us' );

		const bannerBgImage = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerBgImage ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerBgImage ).not.toHaveAttribute( 'loading', 'lazy' );

		await expect( page.locator( '.about-section-2' ) ).toBeVisible();
		await expect( page.locator( '.about-section-2 .about-list li' ) ).toHaveCount( 3 );
		await expect( page.locator( '.service-section .service-block-one' ).first() ).toBeVisible();
		await expect( page.locator( '.package-section .package-block-one' ) ).toHaveCount( 4 );

		const videoPlayLink = page.locator( '.video-banner-section a.play-now' );
		await expect( videoPlayLink ).toBeVisible();
		await expect( videoPlayLink ).toHaveAttribute( 'target', '_blank' );
		await expect( videoPlayLink ).toHaveAttribute( 'rel', /noopener/ );
		await expect( videoPlayLink ).toHaveAttribute( 'rel', /noreferrer/ );

		await expect( page.locator( '.choose-us-section .choose-us-block-one' ) ).toHaveCount( 4 );
		await expect( page.locator( '.team-section .team-block-one' ) ).toHaveCount( 4 );

		const hashLinks = await page.locator( 'main#primary a[href="#"]' ).count();
		expect( hashLinks ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'about.js loads on /about/ only and not on homepage or 404', async ( { page } ) => {
		await page.goto( '/about/' );
		const aboutScripts = await page.locator( 'script[src]' ).evaluateAll( ( scripts ) => scripts.map( ( scriptNode ) => scriptNode.src ) );
		expect( aboutScripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( true );
		expect( aboutScripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( true );
		expect( aboutScripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );

		await page.goto( '/' );
		const homeScripts = await page.locator( 'script[src]' ).evaluateAll( ( scripts ) => scripts.map( ( scriptNode ) => scriptNode.src ) );
		expect( homeScripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );

		await page.goto( '/non-existent-yachtly-test-page/' );
		const errorScripts = await page.locator( 'script[src]' ).evaluateAll( ( scripts ) => scripts.map( ( scriptNode ) => scriptNode.src ) );
		expect( errorScripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );
	} );

	test( 'about.js initializes fleet Swiper and toggles package active state on keyboard focus', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/about/' );

		await expect( page.locator( '.service-slider-one.swiper-initialized' ) ).toHaveCount( 1 );

		const packageBoxes = page.locator( '.package-section .package-block-one .inner-box' );
		await expect( packageBoxes.nth( 0 ) ).toHaveClass( /\bactive\b/ );

		await packageBoxes.nth( 1 ).locator( 'a.arrow-icon' ).focus();
		await expect( packageBoxes.nth( 1 ) ).toHaveClass( /\bactive\b/ );
		await expect( packageBoxes.nth( 0 ) ).not.toHaveClass( /\bactive\b/ );
	} );

	test( 'French About page renders French banner, CPT sections, and breadcrumb with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/fr/a-propos/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'À propos' );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).first() ).toHaveAttribute( 'href', /\/fr\// );
		await expect( page.locator( '.about-section-2' ) ).toContainText( 'Expérience Yachting' );
		await expect( page.locator( '.service-section .service-block-one' ).first() ).toBeVisible();
		await expect( page.locator( '.package-section .package-block-one' ) ).toHaveCount( 4 );
		await expect( page.locator( '.choose-us-section .choose-us-block-one' ) ).toHaveCount( 4 );
		await expect( page.locator( '.team-section .team-block-one' ) ).toHaveCount( 4 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'visual regression baseline for About Us banner', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/about/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( 'section.page-title' ) ).toHaveScreenshot( 't3-about-banner.png' );
	} );
} );
