const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T8: Our Crew listing and single Crew details pages (EN & FR)', () => {
	test( 'EN Crew listing renders 4 cards, keyboard-revealed socials, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/our-crew/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Our Crew' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		// Confirm no unrelated page scripts are loaded on Crew listing.
		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/yacht-details.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/destination.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/packages.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );

		const cards = page.locator( '.yachtly-crew-page .team-block-one' );
		const cardCount = await cards.count();
		expect( cardCount ).toBeGreaterThanOrEqual( 4 );

		// Heading hierarchy: h2 card titles directly under banner h1 when optional intro heading is absent.
		await expect( page.locator( '.yachtly-crew-page h2.title a' ) ).toHaveCount( cardCount );

		// Keyboard focus inside card reveals social links and shows focus-visible ring.
		const firstCardSocial = cards.nth( 0 ).locator( '.social-icon a' ).first();
		await firstCardSocial.focus();
		await expect( firstCardSocial ).toBeFocused();
		await expect( cards.nth( 0 ).locator( '.social-icon' ) ).toHaveCSS( 'opacity', '1' );

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'EN Single Crew page renders parent breadcrumb, profile, native <progress> meters, accessible CF7 form, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		await page.goto( '/our-crew/' );
		const firstCrewHref = await page.locator( '.yachtly-crew-page .team-block-one .title a' ).first().getAttribute( 'href' );
		expect( firstCrewHref ).toBeTruthy();

		const detailResp = await page.goto( firstCrewHref );
		expect( detailResp.status() ).toBe( 200 );

		// Single Crew page uses overlay header (not header-solid) over the dark page banner.
		await expect( page.locator( 'header.main-header' ) ).not.toHaveClass( /\bheader-solid\b/ );

		// Breadcrumb includes Home -> Our Crew -> Member Name.
		const crumbs = page.locator( 'section.page-title ol.page-breadcrumb li' );
		await expect( crumbs ).toHaveCount( 3 );
		await expect( crumbs.nth( 1 ).locator( 'a' ) ).toContainText( 'Our Crew' );
		await expect( crumbs.nth( 1 ).locator( 'a' ) ).toHaveAttribute( 'href', /\/our-crew\/$/ );

		// Profile heading, portrait, and contact links.
		await expect( page.locator( '.yachtly-crew-details h2.team-details__top-name' ) ).toHaveCount( 1 );
		await expect( page.locator( '.yachtly-crew-details .team-details__top-img img' ) ).toHaveCount( 1 );
		await expect( page.locator( '.yachtly-crew-details a[href^="mailto:"]' ) ).toHaveCount( 1 );
		await expect( page.locator( '.yachtly-crew-details a[href^="tel:"]' ) ).toHaveCount( 1 );

		// Social icon hit targets >= 44x44px (WCAG 2.2 SC 2.5.8).
		const socialLink = page.locator( '.yachtly-crew-details .team-details__social a' ).first();
		const socialBox = await socialLink.boundingBox();
		expect( socialBox ).not.toBeNull();
		expect( socialBox.width ).toBeGreaterThanOrEqual( 44 );
		expect( socialBox.height ).toBeGreaterThanOrEqual( 44 );

		// Native <progress> skill meters with associated visible labels.
		const progressBars = page.locator( '.yachtly-crew-details progress.yachtly-skill-meter' );
		const progressCount = await progressBars.count();
		expect( progressCount ).toBeGreaterThanOrEqual( 3 );
		for ( let i = 0; i < progressCount; i++ ) {
			const bar = progressBars.nth( i );
			const barId = await bar.getAttribute( 'id' );
			expect( barId ).toBeTruthy();
			await expect( page.locator( `label[for="${ barId }"]` ) ).toBeVisible();
			const val = Number( await bar.getAttribute( 'value' ) );
			expect( val ).toBeGreaterThan( 0 );
			expect( val ).toBeLessThanOrEqual( 100 );
		}

		// Accessible CF7 contact form with explicit labels, autocomplete hints, and high-contrast buttons.
		const contactSection = page.locator( 'section.team-contact-form' );
		await expect( contactSection ).toBeVisible();
		await expect( contactSection.locator( 'label[for="crew-contact-name-en"]' ) ).toBeVisible();
		await expect( contactSection.locator( 'input#crew-contact-name-en' ) ).toHaveAttribute( 'autocomplete', 'name' );
		await expect( contactSection.locator( 'label[for="crew-contact-email-en"]' ) ).toBeVisible();
		await expect( contactSection.locator( 'input#crew-contact-email-en' ) ).toHaveAttribute( 'autocomplete', 'email' );
		await expect( contactSection.locator( 'label[for="crew-contact-message-en"]' ) ).toBeVisible();
		await expect( contactSection.locator( 'button[type="reset"]' ) ).toBeVisible();

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Crew listing and single Crew detail pages render in French with zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const listResp = await page.goto( '/fr/equipage/' );
		expect( listResp.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Notre Équipage' );

		const listCards = page.locator( '.yachtly-crew-page .team-block-one' );
		expect( await listCards.count() ).toBeGreaterThanOrEqual( 4 );

		const listAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( listAxe.violations ).toEqual( [] );

		const firstFrHref = await listCards.first().locator( '.title a' ).getAttribute( 'href' );
		expect( firstFrHref ).toBeTruthy();

		const detailResp = await page.goto( firstFrHref );
		expect( detailResp.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		const frParentCrumb = page.locator( 'section.page-title ol.page-breadcrumb li' ).nth( 1 ).locator( 'a' );
		await expect( frParentCrumb ).toContainText( 'Notre Équipage' );
		await expect( frParentCrumb ).toHaveAttribute( 'href', /\/fr\/equipage\/$/ );
		await expect( page.locator( 'section.team-contact-form label[for="crew-contact-name-fr"]' ) ).toBeVisible();
		expect( await page.locator( '.yachtly-crew-details progress.yachtly-skill-meter' ).count() ).toBeGreaterThanOrEqual( 3 );

		const detailAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( detailAxe.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'Pagination rewrite /our-crew/page/2/ avoids CPT slug 404 and ?crew_page=2 shows back-to-first-page fallback', async ( { page } ) => {
		const rewriteResp = await page.goto( '/our-crew/page/2/' );
		expect( rewriteResp.status() ).toBe( 200 );
		await expect( page.locator( '.yachtly-empty-state a.btn-style-one' ) ).toHaveAttribute( 'href', /\/our-crew\/$/ );

		const queryResp = await page.goto( '/our-crew/?crew_page=2' );
		expect( queryResp.status() ).toBe( 200 );
		await expect( page.locator( '.yachtly-empty-state a.btn-style-one' ) ).toHaveAttribute( 'href', /\/our-crew\/$/ );
	} );

	test( 'Mobile 375x812 Crew listing and single Crew pages stack cleanly with zero horizontal overflow and zero WCAG 2.2 AA violations', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );

		const listResp = await page.goto( '/our-crew/' );
		expect( listResp.status() ).toBe( 200 );
		const listOverflow = await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth );
		expect( listOverflow ).toBe( false );
		const mobileListAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( mobileListAxe.violations ).toEqual( [] );

		const firstCrewHref = await page.locator( '.yachtly-crew-page .team-block-one .title a' ).first().getAttribute( 'href' );
		const detailResp = await page.goto( firstCrewHref );
		expect( detailResp.status() ).toBe( 200 );
		const detailOverflow = await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth );
		expect( detailOverflow ).toBe( false );
		const mobileDetailAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( mobileDetailAxe.violations ).toEqual( [] );

		const frListResp = await page.goto( '/fr/equipage/' );
		expect( frListResp.status() ).toBe( 200 );
		const firstFrHref = await page.locator( '.yachtly-crew-page .team-block-one .title a' ).first().getAttribute( 'href' );
		const frDetailResp = await page.goto( firstFrHref );
		expect( frDetailResp.status() ).toBe( 200 );
		const frDetailOverflow = await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth );
		expect( frDetailOverflow ).toBe( false );
	} );

	test( 'Crew listing and details visual regression baselines', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 1000 } );
		await page.goto( '/our-crew/' );
		await page.evaluate( () => document.fonts.ready );
		await expect( page.locator( 'section.team-section.yachtly-crew-page' ) ).toHaveScreenshot( 't8-crew-listing.png', {
			animations: 'disabled',
			maxDiffPixelRatio: 0.02,
		} );

		const firstCrewHref = await page.locator( '.yachtly-crew-page .team-block-one .title a' ).first().getAttribute( 'href' );
		await page.setViewportSize( { width: 1280, height: 1600 } );
		await page.goto( firstCrewHref );
		await page.evaluate( () => document.fonts.ready );
		await expect( page.locator( 'section.team-details.yachtly-crew-details' ) ).toHaveScreenshot( 't8-crew-details.png', {
			animations: 'disabled',
			maxDiffPixelRatio: 0.02,
		} );
	} );
} );
