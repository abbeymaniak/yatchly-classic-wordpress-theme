const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T9: Testimonials page native scroll-snap carousel, accessibility, and French translation', () => {
	test( 'EN Testimonials page renders rating, native carousel controls/focus redirection/status, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/testimonials/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'header.main-header' ) ).not.toHaveClass( /\bheader-solid\b/ );
		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Testimonial' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		// testimonials.js loads on Testimonials page without Swiper or unrelated page scripts.
		const scripts = await page.locator( 'script[src]' ).evaluateAll( ( nodes ) => nodes.map( ( node ) => node.src ) );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/testimonials.js' ) ) ).toBe( true );
		expect( scripts.some( ( src ) => src.includes( '/assets/vendor/swiper/swiper.min.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/home.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/about.js' ) ) ).toBe( false );
		expect( scripts.some( ( src ) => src.includes( '/assets/scripts/packages.js' ) ) ).toBe( false );

		// Rating summary and portrait showcase.
		await expect( page.locator( '.yachtly-testimonials-page .ratting-count' ) ).toContainText( '4.8' );
		await expect( page.locator( '.yachtly-testimonials-page .testimonial-image-one img' ) ).toHaveCount( 1 );

		// Native carousel semantics & slides.
		const carousel = page.locator( '[data-yachtly-carousel]' );
		await expect( carousel ).toHaveAttribute( 'aria-roledescription', 'carousel' );

		const slides = carousel.locator( '[data-carousel-slide]' );
		const slideCount = await slides.count();
		expect( slideCount ).toBeGreaterThanOrEqual( 3 );

		const prevBtn = carousel.locator( '[data-carousel-prev]' );
		const nextBtn = carousel.locator( '[data-carousel-next]' );
		const markers = carousel.locator( '[data-carousel-marker]' );
		const statusEl = carousel.locator( '[data-carousel-status]' );

		// Target size checks (WCAG 2.2 SC 2.5.8).
		const nextBox = await nextBtn.boundingBox();
		expect( nextBox ).not.toBeNull();
		expect( nextBox.width ).toBeGreaterThanOrEqual( 44 );
		expect( nextBox.height ).toBeGreaterThanOrEqual( 44 );

		const firstMarkerBox = await markers.first().boundingBox();
		expect( firstMarkerBox ).not.toBeNull();
		expect( firstMarkerBox.width ).toBeGreaterThanOrEqual( 24 );
		expect( firstMarkerBox.height ).toBeGreaterThanOrEqual( 24 );

		// Initial state: Prev disabled, first marker active, status silent on page load.
		await expect( prevBtn ).toBeDisabled();
		await expect( nextBtn ).toBeEnabled();
		await expect( markers.nth( 0 ) ).toHaveAttribute( 'aria-current', 'true' );
		await expect( statusEl ).toHaveText( '' );

		// Hover contrast check on enabled Next button.
		await nextBtn.hover();
		await expect( nextBtn ).toHaveCSS( 'background-color', 'rgb(0, 20, 43)' );
		await expect( nextBtn ).toHaveCSS( 'color', 'rgb(255, 255, 255)' );

		// Exercise real smooth scrolling (default motion) on Next -> Prev, verifying focus redirects to Next when Prev disables.
		await nextBtn.focus();
		await nextBtn.click();
		await expect( markers.nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );
		await expect( prevBtn ).toBeEnabled();
		await expect( statusEl ).toContainText( `2 of ${ slideCount }` );

		await prevBtn.focus();
		await prevBtn.click();
		await expect( prevBtn ).toBeDisabled();
		await expect( nextBtn ).toBeFocused();
		await expect( markers.nth( 0 ) ).toHaveAttribute( 'aria-current', 'true' );

		// Keyboard ArrowRight / End / Home on the focusable carousel track.
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		const track = carousel.locator( '[data-carousel-track]' );
		await track.focus();
		await page.keyboard.press( 'ArrowRight' );
		await expect( markers.nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );
		await page.keyboard.press( 'End' );
		await expect( markers.nth( slideCount - 1 ) ).toHaveAttribute( 'aria-current', 'true' );
		await expect( nextBtn ).toBeDisabled();
		await page.keyboard.press( 'Home' );
		await expect( markers.nth( 0 ) ).toHaveAttribute( 'aria-current', 'true' );

		// Advance via Next button to final slide while focused on Next; Next disables and redirects focus to Prev.
		for ( let step = 1; step < slideCount; step++ ) {
			await nextBtn.focus();
			await nextBtn.click();
		}
		await expect( nextBtn ).toBeDisabled();
		await expect( prevBtn ).toBeFocused();
		await expect( markers.nth( slideCount - 1 ) ).toHaveAttribute( 'aria-current', 'true' );

		// Marker click jumps directly back to slide 1.
		await markers.nth( 0 ).click();
		await expect( markers.nth( 0 ) ).toHaveAttribute( 'aria-current', 'true' );
		await expect( prevBtn ).toBeDisabled();

		// Forced colors mode keeps carousel markers bordered and visible.
		await page.emulateMedia( { forcedColors: 'active' } );
		await expect( markers.first() ).toHaveCSS( 'border-top-style', 'solid' );
		await expect( markers.first() ).toHaveCSS( 'border-top-width', '2px' );
		await expect( prevBtn ).toHaveCSS( 'opacity', '1' );
		await page.emulateMedia( { forcedColors: 'none', reducedMotion: 'no-preference' } );

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR Testimonials page renders French reviews and passes WCAG 2.2 AA with zero console/asset issues', async ( { page } ) => {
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
		const response = await page.goto( '/fr/temoignages/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Témoignages' );

		const slides = page.locator( '[data-carousel-slide]' );
		expect( await slides.count() ).toBeGreaterThanOrEqual( 3 );

		await page.emulateMedia( { reducedMotion: 'reduce' } );
		await page.locator( '[data-carousel-next]' ).click();
		await expect( page.locator( '[data-carousel-marker]' ).nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );

		const axeResults = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( axeResults.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'Mobile 375x812 Testimonials pages (EN & FR) stack cleanly with zero horizontal overflow and zero WCAG 2.2 AA violations', async ( { page } ) => {
		await page.setViewportSize( { width: 375, height: 812 } );

		for ( const url of [ '/testimonials/', '/fr/temoignages/' ] ) {
			const response = await page.goto( url );
			expect( response.status() ).toBe( 200 );

			const hasOverflow = await page.evaluate( () => document.documentElement.scrollWidth > document.documentElement.clientWidth );
			expect( hasOverflow ).toBe( false );

			// Carousel controls work cleanly at 375px mobile width.
			await page.emulateMedia( { reducedMotion: 'reduce' } );
			await page.locator( '[data-carousel-next]' ).click();
			await expect( page.locator( '[data-carousel-marker]' ).nth( 1 ) ).toHaveAttribute( 'aria-current', 'true' );

			const axeResults = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			expect( axeResults.violations ).toEqual( [] );
		}
	} );

	test( 'Testimonials showcase visual regression baseline', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 1100 } );
		await page.goto( '/testimonials/' );
		await page.evaluate( () => document.fonts.ready );

		await expect( page.locator( 'section.testimonial-section.yachtly-testimonials-page' ) ).toHaveScreenshot( 't9-testimonials-showcase.png', {
			animations: 'disabled',
			maxDiffPixelRatio: 0.02,
		} );
	} );
} );
