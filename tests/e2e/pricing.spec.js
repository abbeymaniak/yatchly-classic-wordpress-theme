const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T7: Pricing page layout, accessibility, assets, and French translation', () => {
	test( 'EN Pricing page renders 3 plans, guarantees, hover/focus contrast, reduced motion, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/pricing/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Pricing' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		// Confirm no unrelated page scripts are loaded on Pricing.
		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/yacht-details.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/destination.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/packages.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );

		const cards = page.locator( '.pricing-section .pricing-block-one' );
		await expect( cards ).toHaveCount( 3 );
		await expect( cards.nth( 1 ) ).toHaveClass( /\bactive\b/ );

		// Heading hierarchy: h2 plan badges directly under banner h1 when optional section heading is absent.
		await expect( page.locator( '.pricing-section h2.plan-badge' ) ).toHaveCount( 3 );

		// Disambiguated accessible names for the 3 "Select Plan" buttons.
		const ctaLinks = page.locator( '.pricing-section .pricing-button a.btn-style-one' );
		await expect( ctaLinks ).toHaveCount( 3 );
		await expect( ctaLinks.nth( 0 ) ).toContainText( 'Premium Package' );
		await expect( ctaLinks.nth( 1 ) ).toContainText( 'VIP Luxury Package' );
		await expect( ctaLinks.nth( 2 ) ).toContainText( 'Ultimate Package' );

		// Verify high-contrast text on both last two feature items (must override main.css nth-last-child(-n+2) #B7C7CB).
		for ( const idx of [ -2, -1 ] ) {
			await expect( cards.nth( 0 ).locator( '.pricing-list li' ).nth( idx ) ).toHaveCSS( 'color', 'rgb(51, 65, 85)' );
			await expect( cards.nth( 1 ).locator( '.pricing-list li' ).nth( idx ) ).toHaveCSS( 'color', 'rgb(248, 250, 252)' );
		}

		// Verify button hover states maintain high contrast (WCAG 1.4.3).
		const lightBtn = ctaLinks.nth( 0 );
		await lightBtn.hover();
		await expect( lightBtn ).toHaveCSS( 'background-color', 'rgb(200, 150, 75)' );
		await expect( lightBtn ).toHaveCSS( 'color', 'rgb(0, 20, 43)' );

		const activeBtn = ctaLinks.nth( 1 );
		await activeBtn.hover();
		await expect( activeBtn ).toHaveCSS( 'background-color', 'rgb(255, 255, 255)' );
		await expect( activeBtn ).toHaveCSS( 'color', 'rgb(0, 20, 43)' );

		// Verify visible keyboard focus rings (:focus-visible) on both light and dark card CTAs (WCAG 2.4.7 / 1.4.11).
		await lightBtn.focus();
		await page.keyboard.press( 'Tab' );
		await expect( activeBtn ).toBeFocused();
		await expect( activeBtn ).toHaveCSS( 'outline-style', 'solid' );
		await expect( activeBtn ).toHaveCSS( 'outline-color', 'rgb(255, 255, 255)' );

		await page.keyboard.press( 'Shift+Tab' );
		await expect( lightBtn ).toBeFocused();
		await expect( lightBtn ).toHaveCSS( 'outline-style', 'solid' );
		await expect( lightBtn ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		// Respect prefers-reduced-motion: reduce (disables hover lift transform and near-zeroes transition duration).
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await cards.nth( 0 ).locator( '.inner-box' ).hover();
		await expect( cards.nth( 0 ).locator( '.inner-box' ) ).toHaveCSS( 'transform', 'none' );
		const reducedDuration = await cards.nth( 0 ).locator( '.inner-box' ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).transitionDuration ) );
		expect( reducedDuration ).toBeLessThanOrEqual( 0.001 );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );

		// Guarantees list rendered cleanly below plans.
		await expect( page.locator( '.pricing-section .pricing-check-list li' ) ).toHaveCount( 3 );

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Pricing page renders French banner, plans, disambiguated CTAs, and guarantees with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/fr/tarifs/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Tarifs' );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).first() ).toHaveAttribute( 'href', /\/fr\// );
		await expect( page.locator( '.pricing-section .pricing-block-one' ) ).toHaveCount( 3 );
		await expect( page.locator( '.pricing-section' ) ).toContainText( 'Forfait VIP Luxe' );
		await expect( page.locator( '.pricing-section .pricing-check-list li' ) ).toHaveCount( 3 );

		const frCtaLinks = page.locator( '.pricing-section .pricing-button a.btn-style-one' );
		await expect( frCtaLinks.nth( 0 ) ).toContainText( 'Forfait Premium' );
		await expect( frCtaLinks.nth( 1 ) ).toContainText( 'Forfait VIP Luxe' );
		await expect( frCtaLinks.nth( 2 ) ).toContainText( 'Forfait Ultime' );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'mobile 375x812 Pricing page (EN and FR) has zero horizontal overflow, no card clipping, and zero WCAG 2.2 AA violations', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );
		for ( const url of [ '/pricing/', '/fr/tarifs/' ] ) {
			const response = await page.goto( url );
			expect( response.status() ).toBe( 200 );

			const hasOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
			expect( hasOverflow ).toBe( false );

			const cards = page.locator( '.pricing-section .pricing-block-one' );
			await expect( cards ).toHaveCount( 3 );
			await expect( page.locator( '.pricing-section .pricing-button a.btn-style-one' ).first() ).toBeVisible();

			// Verify savings badge stays contained inside its card header (no horizontal clipping).
			for ( let i = 0; i < 3; i++ ) {
				const headerBox = await cards.nth( i ).locator( '.price-header' ).boundingBox();
				const badgeBox = await cards.nth( i ).locator( '.save-text' ).boundingBox();
				expect( headerBox ).not.toBeNull();
				expect( badgeBox ).not.toBeNull();
				expect( badgeBox.x + badgeBox.width ).toBeLessThanOrEqual( headerBox.x + headerBox.width + 1 );
			}

			const accessibilityScan = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			expect( accessibilityScan.violations ).toEqual( [] );
		}
	} );

	test( 'visual regression baseline for Pricing showcase', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 900 } );
		await page.goto( '/pricing/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( '.pricing-section' ) ).toHaveScreenshot( 't7-pricing-showcase.png', {
			animations: 'disabled',
		} );
	} );
} );
