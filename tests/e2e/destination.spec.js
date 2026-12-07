const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T5: Destinations page tabs, accessibility, assets, and French translation', () => {
	test( 'EN Destinations page renders tabs with keyboard navigation, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/destinations/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Destination' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/destination.js' ) ) ).toBe( true );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/yacht-details.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );

		const tabs = page.locator( '.destination-section [role="tab"]' );
		const panels = page.locator( '.destination-section [role="tabpanel"]' );
		await expect( tabs ).toHaveCount( 4 );
		await expect( panels ).toHaveCount( 4 );

		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'tabindex', '0' );
		await expect( tabs.nth( 1 ) ).toHaveAttribute( 'tabindex', '-1' );
		await expect( panels.nth( 0 ) ).toBeVisible();
		await expect( panels.nth( 0 ) ).toHaveAttribute( 'tabindex', '0' );
		await expect( panels.nth( 0 ) ).toContainText( 'Jamaica' );
		await expect( panels.nth( 1 ) ).toBeHidden();

		await tabs.nth( 1 ).click();
		await expect( tabs.nth( 1 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 1 ) ).toHaveAttribute( 'tabindex', '0' );
		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'aria-selected', 'false' );
		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'tabindex', '-1' );
		await expect( panels.nth( 1 ) ).toBeVisible();
		await expect( panels.nth( 1 ) ).toHaveAttribute( 'tabindex', '0' );
		await expect( panels.nth( 1 ) ).toContainText( 'Dominic' );
		await expect( panels.nth( 0 ) ).toBeHidden();

		await tabs.nth( 1 ).press( 'ArrowRight' );
		await expect( tabs.nth( 2 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 2 ) ).toBeFocused();
		await expect( panels.nth( 2 ) ).toBeVisible();
		await expect( panels.nth( 2 ) ).toContainText( 'Haiti' );

		await tabs.nth( 2 ).press( 'End' );
		await expect( tabs.nth( 3 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 3 ) ).toBeFocused();
		await expect( panels.nth( 3 ) ).toContainText( 'Mexico' );

		await tabs.nth( 3 ).press( 'Home' );
		await expect( tabs.nth( 0 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 0 ) ).toBeFocused();

		await tabs.nth( 0 ).press( 'ArrowLeft' );
		await expect( tabs.nth( 3 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( tabs.nth( 3 ) ).toBeFocused();
		await expect( panels.nth( 3 ) ).toBeVisible();

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Destinations page renders French banner, tabs, and breadcrumb with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/fr/nos-destinations/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Destinations' );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).first() ).toHaveAttribute( 'href', /\/fr\// );
		await expect( page.locator( '.destination-section' ) ).toContainText( 'Explorez les' );
		await expect( page.locator( '.destination-section [role="tab"]' ) ).toHaveCount( 4 );
		await expect( page.locator( '.destination-section [role="tab"]' ).first() ).toContainText( 'Jamaïque' );

		const frTabs = page.locator( '.destination-section [role="tab"]' );
		const frPanels = page.locator( '.destination-section [role="tabpanel"]' );
		await frTabs.nth( 1 ).click();
		await expect( frPanels.nth( 1 ) ).toBeVisible();
		await expect( frPanels.nth( 1 ) ).toContainText( 'Dominique' );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'mobile 375x812 Destinations page has zero horizontal overflow and zero WCAG 2.2 AA violations', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );
		const response = await page.goto( '/destinations/' );
		expect( response.status() ).toBe( 200 );

		const hasOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
		expect( hasOverflow ).toBe( false );

		const mobileTabs = page.locator( '.destination-section [role="tab"]' );
		await mobileTabs.nth( 2 ).click();
		await expect( mobileTabs.nth( 2 ) ).toHaveAttribute( 'aria-selected', 'true' );
		await expect( page.locator( '.destination-section [role="tabpanel"]' ).nth( 2 ) ).toBeVisible();

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
	} );

	test( 'visual regression baseline for Destinations showcase', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/destinations/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( '.destination-section' ) ).toHaveScreenshot( 't5-destination-showcase.png' );
	} );
} );
