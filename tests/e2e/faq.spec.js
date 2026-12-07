const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T10: FAQ page accordion, accessibility, find-in-page sync, and French translation', () => {
	test( 'EN FAQ page renders 5 accessible items, non-exclusive toggle, real until-found visibility, keyboard & beforematch sync, Forced Colors, high contrast, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/faq/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'FAQ' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		// Confirm faq.js is loaded and unrelated scripts (Swiper, other page scripts) are not.
		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/faq.js' ) ) ).toBe( true );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/testimonials.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );

		// Heading hierarchy: h2 section heading + 5 h3 FAQ item headings.
		await expect( page.locator( '.yachtly-faq-page h2.title' ) ).toContainText( 'Have Questions in your mind?' );
		const items = page.locator( '.yachtly-faq-page [data-faq-item]' );
		const triggers = page.locator( '.yachtly-faq-page .yachtly-faq-trigger' );
		const panels = page.locator( '.yachtly-faq-page .yachtly-faq-panel' );
		await expect( items ).toHaveCount( 5 );
		await expect( page.locator( '.yachtly-faq-page h3.yachtly-faq-heading' ) ).toHaveCount( 5 );

		// Initial state matches frontend/page-faq.html: item 3 open, others hidden="until-found".
		await expect( triggers.nth( 0 ) ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( panels.nth( 0 ) ).toHaveAttribute( 'hidden', 'until-found' );

		// Verify Bootstrap [hidden]{display:none!important} is properly reverted so hidden="until-found" preserves content-visibility: hidden for browser Find-in-Page.
		const collapsedStyle = await panels.nth( 0 ).evaluate( ( el ) => {
			const cs = getComputedStyle( el );
			return { display: cs.display, contentVisibility: cs.contentVisibility };
		} );
		expect( collapsedStyle.display ).not.toBe( 'none' );
		expect( collapsedStyle.contentVisibility ).toBe( 'hidden' );

		await expect( triggers.nth( 2 ) ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( items.nth( 2 ) ).toHaveClass( /\bactive\b/ );
		await expect( panels.nth( 2 ) ).not.toHaveAttribute( 'hidden' );
		await expect( panels.nth( 2 ) ).toBeVisible();

		// Active header uses high-contrast dark navy text on gold background (6.98:1 WCAG AA/AAA).
		await expect( triggers.nth( 2 ) ).toHaveCSS( 'background-color', 'rgb(200, 150, 75)' );
		await expect( triggers.nth( 2 ).locator( '.title' ) ).toHaveCSS( 'color', 'rgb(0, 20, 43)' );

		// Hover on collapsed trigger provides visible background feedback while keeping navy text.
		await triggers.nth( 0 ).hover();
		await expect( triggers.nth( 0 ) ).toHaveCSS( 'background-color', 'rgba(200, 150, 75, 0.12)' );

		// Clicking item 1 expands it without collapsing item 3 (non-exclusive comparison).
		await triggers.nth( 0 ).click();
		await expect( triggers.nth( 0 ) ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( items.nth( 0 ) ).toHaveClass( /\bactive\b/ );
		await expect( panels.nth( 0 ) ).toBeVisible();
		await expect( triggers.nth( 2 ) ).toHaveAttribute( 'aria-expanded', 'true' );

		// Clicking server-rendered open item 3 collapses it and re-applies hidden="until-found".
		await triggers.nth( 2 ).click();
		await expect( triggers.nth( 2 ) ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( items.nth( 2 ) ).not.toHaveClass( /\bactive\b/ );
		await expect( panels.nth( 2 ) ).toHaveAttribute( 'hidden', 'until-found' );

		// Keyboard activation (Tab -> focus ring + Enter/Space toggle) on collapsed AND expanded triggers.
		await triggers.nth( 0 ).focus();
		await page.keyboard.press( 'Tab' );
		await expect( triggers.nth( 1 ) ).toBeFocused();
		await expect( triggers.nth( 1 ) ).toHaveCSS( 'outline-style', 'solid' );
		await expect( triggers.nth( 1 ) ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		await page.keyboard.press( 'Enter' );
		await expect( triggers.nth( 1 ) ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( panels.nth( 1 ) ).toBeVisible();
		await expect( triggers.nth( 1 ) ).toHaveCSS( 'outline-style', 'solid' );
		await expect( triggers.nth( 1 ) ).toHaveCSS( 'outline-color', 'rgb(0, 20, 43)' );

		await page.keyboard.press( 'Space' );
		await expect( triggers.nth( 1 ) ).toHaveAttribute( 'aria-expanded', 'false' );
		await expect( panels.nth( 1 ) ).toHaveAttribute( 'hidden', 'until-found' );

		// Find-in-page beforematch event reveals the panel and syncs aria-expanded + active class without manually stripping hidden.
		await panels.nth( 3 ).evaluate( ( panel ) => {
			panel.dispatchEvent( new Event( 'beforematch', { bubbles: true } ) );
		} );
		await expect( triggers.nth( 3 ) ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( items.nth( 3 ) ).toHaveClass( /\bactive\b/ );
		await expect( panels.nth( 3 ) ).not.toHaveAttribute( 'hidden' );
		await expect( panels.nth( 3 ) ).toBeVisible();

		// Respect prefers-reduced-motion: reduce.
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		const reducedDuration = await triggers.nth( 0 ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).transitionDuration ) );
		expect( reducedDuration ).toBeLessThanOrEqual( 0.001 );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );

		// Forced Colors mode renders visible card borders, distinct expanded trigger styling, and passes axe.
		await page.emulateMedia( { forcedColors: 'active' } );
		const forcedStyles = await items.nth( 0 ).evaluate( ( item ) => {
			const trigger = item.querySelector( '.yachtly-faq-trigger' );
			return {
				borderTopWidth: parseFloat( getComputedStyle( item ).borderTopWidth ),
				triggerBg: getComputedStyle( trigger ).backgroundColor,
				triggerColor: getComputedStyle( trigger ).color,
			};
		} );
		expect( forcedStyles.borderTopWidth ).toBeGreaterThanOrEqual( 1 );
		expect( forcedStyles.triggerBg ).not.toBe( forcedStyles.triggerColor );

		const forcedAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.disableRules( [ 'color-contrast' ] )
			.analyze();
		expect( forcedAxe.violations ).toEqual( [] );
		await page.emulateMedia( { forcedColors: 'none' } );

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR FAQ page renders French heading and 5 accordion items with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/fr/questions-frequentes/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'FAQ' );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ).first() ).toHaveAttribute( 'href', /\/fr\// );
		await expect( page.locator( '.yachtly-faq-page h2.title' ) ).toContainText( 'Avez-vous des questions' );

		const triggers = page.locator( '.yachtly-faq-page .yachtly-faq-trigger' );
		const panels = page.locator( '.yachtly-faq-page .yachtly-faq-panel' );
		await expect( triggers ).toHaveCount( 5 );
		await expect( triggers.nth( 2 ) ).toHaveAttribute( 'aria-expanded', 'true' );

		await triggers.nth( 0 ).click();
		await expect( triggers.nth( 0 ) ).toHaveAttribute( 'aria-expanded', 'true' );
		await expect( panels.nth( 0 ) ).toContainText( 'séjours romantiques' );

		const accessibilityScan = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( accessibilityScan.violations ).toEqual( [] );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'mobile 375x812 FAQ page (EN and FR) has readable typography, zero horizontal overflow before/after expand, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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

		await page.setViewportSize( { width: 375, height: 812 } );
		for ( const url of [ '/faq/', '/fr/questions-frequentes/' ] ) {
			const response = await page.goto( url );
			expect( response.status() ).toBe( 200 );

			const initialOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
			expect( initialOverflow ).toBe( false );

			const firstTrigger = page.locator( '.yachtly-faq-page .yachtly-faq-trigger' ).first();
			const firstPanel = page.locator( '.yachtly-faq-page .yachtly-faq-panel' ).first();
			await expect( firstTrigger ).toBeVisible();

			// Question heading font size stays >= 16px on 375px screens (matching/above answer body copy).
			const triggerFontSize = await firstTrigger.locator( '.title' ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).fontSize ) );
			expect( triggerFontSize ).toBeGreaterThanOrEqual( 16 );

			await firstTrigger.click();
			await expect( firstTrigger ).toHaveAttribute( 'aria-expanded', 'true' );
			await expect( firstPanel ).toBeVisible();

			const expandedOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
			expect( expandedOverflow ).toBe( false );

			const accessibilityScan = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			expect( accessibilityScan.violations ).toEqual( [] );
		}

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'visual regression: FAQ section baseline', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 1400 } );
		await page.goto( '/faq/' );
		await page.evaluate( () => document.fonts.ready );

		const faqSection = page.locator( 'section.yachtly-faq-page' );
		await expect( faqSection ).toBeVisible();
		await expect( faqSection ).toHaveScreenshot( 't10-faq-showcase.png', {
			maxDiffPixelRatio: 0.03,
			animations: 'disabled',
		} );
	} );
} );
