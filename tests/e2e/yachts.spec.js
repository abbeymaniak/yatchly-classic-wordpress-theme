const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T4: Yachts listing and single yacht details (EN & FR)', () => {
	test( 'EN Yachts listing renders all fleet cards with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/yachts/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Yacht Sell' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		const cards = page.locator( '.service-section article.service-block-one' );
		await expect( cards ).toHaveCount( 4 );
		await expect( cards.first() ).toContainText( 'Ocean Star 42' );

		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/yacht-details.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'EN single yacht renders gallery, specs, requirements, forms, related yachts, interactive gallery/lightbox, and passes WCAG 2.2 AA', async ( { page } ) => {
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
		const response = await page.goto( '/yachts/ocean-star-42/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Ocean Star 42' );
		await expect( page.locator( 'section.page-title .page-breadcrumb li' ) ).toHaveCount( 3 );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).nth( 1 ) ).toHaveAttribute( 'href', /\/yachts\/$/ );

		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/yacht-details.js' ) ) ).toBe( true );

		// Interactive gallery thumbnail click & keyboard arrow navigation.
		const mainImg = page.locator( '[data-yachtly-gallery-main]' );
		const thumbs = page.locator( '[data-yachtly-gallery-thumb]' );
		await expect( thumbs ).toHaveCount( 4 );
		const initialSrc = await mainImg.getAttribute( 'src' );

		await thumbs.nth( 1 ).click();
		await expect( thumbs.nth( 1 ) ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect( thumbs.nth( 0 ) ).toHaveAttribute( 'aria-pressed', 'false' );
		const secondSrc = await mainImg.getAttribute( 'src' );
		expect( secondSrc ).not.toBe( initialSrc );

		await thumbs.nth( 1 ).press( 'ArrowRight' );
		await expect( thumbs.nth( 2 ) ).toHaveAttribute( 'aria-pressed', 'true' );
		await expect( thumbs.nth( 2 ) ).toBeFocused();

		// Native <dialog> lightbox open, close button click, focus return, and Escape close.
		const openTrigger = page.locator( '[data-yachtly-gallery-open]' );
		const lightbox = page.locator( '[data-yachtly-lightbox]' );
		const closeBtn = page.locator( '[data-yachtly-lightbox-close]' );

		await openTrigger.click();
		await expect( lightbox ).toHaveAttribute( 'open', '' );
		await closeBtn.click();
		await expect( lightbox ).not.toHaveAttribute( 'open', '' );
		await expect( openTrigger ).toBeFocused();

		await openTrigger.click();
		await expect( lightbox ).toHaveAttribute( 'open', '' );
		await page.keyboard.press( 'Escape' );
		await expect( lightbox ).not.toHaveAttribute( 'open', '' );
		await expect( openTrigger ).toBeFocused();

		// Specs, requirements, share links, both CF7 forms, and related yachts sidebar.
		await expect( page.locator( '.room-details__details-box dl dt' ) ).toHaveCount( 12 );
		await expect( page.locator( '.room-details__left ul.list-style li' ) ).toHaveCount( 5 );
		await expect( page.locator( '.blog-details__social-list a[rel*="noopener"]' ) ).toHaveCount( 4 );

		await expect( page.locator( '.yachtly-question-card form.wpcf7-form' ) ).toBeVisible();
		await expect( page.locator( '.yachtly-question-card label[for="yachtly-q-name"]' ) ).toBeVisible();
		await expect( page.locator( '.sidebar .reservation-form form.wpcf7-form' ) ).toBeVisible();
		await expect( page.locator( '.sidebar .reservation-form label[for="yachtly-sb-checkin"]' ) ).toBeVisible();

		const relatedItems = page.locator( '.sidebar__single .sidebar__post-list li' );
		await expect( relatedItems ).toHaveCount( 3 );
		await expect( page.locator( '.sidebar__single' ) ).not.toContainText( 'Ocean Star 42' );

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Yachts listing and FR single yacht render in French with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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

		const listResp = await page.goto( '/fr/nos-yachts/' );
		expect( listResp.status() ).toBe( 200 );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Nos Yachts' );
		await expect( page.locator( '.service-section article.service-block-one' ) ).toHaveCount( 4 );

		const listAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( listAxe.violations ).toEqual( [] );

		const singleResp = await page.goto( '/fr/yachts/ocean-star-42-2/' );
		expect( singleResp.status() ).toBe( 200 );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).nth( 1 ) ).toHaveAttribute( 'href', /\/fr\/nos-yachts\/$/ );
		await expect( page.locator( '.room-details__left' ) ).toContainText( 'Présentation de Ocean Star 42' );
		await expect( page.locator( '.sidebar__single .sidebar__title' ) ).toContainText( 'Comparer nos yachts' );
		await expect( page.locator( '.yachtly-question-card form.wpcf7-form' ) ).toBeVisible();
		await expect( page.locator( '.sidebar .reservation-form form.wpcf7-form' ) ).toBeVisible();

		const singleAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( singleAxe.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'EN /yachts/page/2/ avoids 404 rewrite collision and out-of-range ?fleet_page=2 shows a back-to-page-1 link', async ( { page } ) => {
		const rewriteResp = await page.goto( '/yachts/page/2/' );
		expect( rewriteResp.status() ).toBe( 200 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Yacht Sell' );

		const outOfRangeResp = await page.goto( '/yachts/?fleet_page=2' );
		expect( outOfRangeResp.status() ).toBe( 200 );
		await expect( page.locator( '.yachtly-empty-state a' ) ).toHaveAttribute( 'href', /\/yachts\/$/ );
	} );

	test( 'mobile 375x812 single yacht has zero horizontal overflow, in-viewport lightbox close button, and zero WCAG 2.2 AA violations', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );
		const response = await page.goto( '/yachts/ocean-star-42/' );
		expect( response.status() ).toBe( 200 );

		const hasOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
		expect( hasOverflow ).toBe( false );

		await page.locator( '[data-yachtly-gallery-open]' ).click();
		const closeBox = await page.locator( '[data-yachtly-lightbox-close]' ).boundingBox();
		expect( closeBox ).not.toBeNull();
		expect( closeBox.x ).toBeGreaterThanOrEqual( 0 );
		expect( closeBox.x + closeBox.width ).toBeLessThanOrEqual( 375 );
		await page.locator( '[data-yachtly-lightbox-close]' ).click();

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
	} );

	test( 'visual regression baselines for Yachts listing and single yacht details', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );

		await page.goto( '/yachts/' );
		await page.evaluate( () => document.fonts.ready );
		await expect( page.locator( 'section.page-title' ) ).toHaveScreenshot( 't4-yachts-listing-banner.png' );

		await page.goto( '/yachts/ocean-star-42/' );
		await page.evaluate( () => document.fonts.ready );
		await expect( page.locator( '.product-details.rd-page' ) ).toHaveScreenshot( 't4-yacht-details-main.png' );
	} );
} );
