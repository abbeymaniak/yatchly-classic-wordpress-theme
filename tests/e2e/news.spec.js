const { test, expect } = require( '@playwright/test' );
const AxeBuilder = require( '@axe-core/playwright' ).default;

test.describe( 'T11: News grid, pagination, archives, single post, sidebar, comments, and French translation', () => {
	test( 'EN News grid renders 6 cards with overlay header, disambiguated links, working page 2 pagination, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/news/' );
		expect( response.status() ).toBe( 200 );

		// Overlay header sits cleanly over the dark inner banner.
		await expect( page.locator( 'header.main-header' ) ).not.toHaveClass( /\bheader-solid\b/ );
		await expect( page.locator( 'section.page-title h1.title' ) ).toHaveCount( 1 );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'News' );

		const bannerImg = page.locator( 'section.page-title img.yachtly-banner-bg' );
		await expect( bannerImg ).toHaveAttribute( 'fetchpriority', 'high' );
		await expect( bannerImg ).not.toHaveAttribute( 'loading', 'lazy' );

		const cards = page.locator( '.yachtly-news-page .news-block-one' );
		await expect( cards ).toHaveCount( 6 );
		await expect( page.locator( '.yachtly-news-page h2.title' ) ).toHaveCount( 6 );
		await expect( cards.first().locator( '.read-more-btn .screen-reader-text' ) ).toContainText( 'about ' );

		// Pagination link navigates to page 2 cleanly.
		const nextLink = page.locator( '.yachtly-pagination a.next' );
		await expect( nextLink ).toBeVisible();

		const page1Axe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( page1Axe.violations ).toEqual( [] );

		await nextLink.click();
		await expect( page ).toHaveURL( /\/news\/page\/2\// );
		expect( await page.locator( '.yachtly-news-page .news-block-one' ).count() ).toBeGreaterThanOrEqual( 1 );

		const page2Axe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( page2Axe.violations ).toEqual( [] );

		expect( await page.locator( 'main#primary a[href="#"]' ).count() ).toBe( 0 );
		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'EN single News post renders hero date badge, tags, share links, sidebar search/widgets, comments, accessible comment form, and category archive with zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const response = await page.goto( '/everything-about-yacht-charters/' );
		expect( response.status() ).toBe( 200 );

		await expect( page.locator( 'header.main-header' ) ).not.toHaveClass( /\bheader-solid\b/ );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Everything there is to know' );
		await expect( page.locator( 'section.page-title .page-breadcrumb a' ) ).toHaveCount( 2 );

		// High-contrast navy-on-gold date badge.
		const dateBadge = page.locator( '.yachtly-news-details .blog-details__date' );
		await expect( dateBadge ).toBeVisible();
		await expect( dateBadge ).toHaveCSS( 'background-color', 'rgb(200, 150, 75)' );
		await expect( dateBadge.locator( '.day' ) ).toHaveCSS( 'color', 'rgb(0, 20, 43)' );

		// Tags, share links, and adjacent post nav.
		expect( await page.locator( '.yachtly-news-details .blog-details__tags a' ).count() ).toBeGreaterThanOrEqual( 1 );
		await expect( page.locator( '.yachtly-news-details .blog-details__social-list a' ) ).toHaveCount( 4 );
		expect( await page.locator( '.yachtly-news-details .yachtly-post-nav a' ).count() ).toBeGreaterThanOrEqual( 1 );

		// Sidebar widgets: <search> form, latest posts, categories, tags, recent comments.
		const sidebar = page.locator( 'aside.yachtly-news-sidebar' );
		await expect( sidebar.locator( 'search form.sidebar__search-form input[type="search"]' ) ).toBeVisible();
		expect( await sidebar.locator( '.sidebar__post-list li' ).count() ).toBeGreaterThanOrEqual( 1 );
		expect( await sidebar.locator( '.sidebar__category-list li' ).count() ).toBeGreaterThanOrEqual( 1 );
		expect( await sidebar.locator( '.sidebar__tags-list a' ).count() ).toBeGreaterThanOrEqual( 1 );
		expect( await sidebar.locator( '.sidebar__comments-list li' ).count() ).toBeGreaterThanOrEqual( 1 );

		// Comments & accessible comment form (including Reply / Cancel Reply toggle).
		await expect( page.locator( '#comments .comment-one__title' ) ).toContainText( '2 Comments' );
		await expect( page.locator( '#comments' ) ).toContainText( 'Kevin Martin' );
		await expect( page.locator( '#comments' ) ).toContainText( 'Sarah Albert' );
		await expect( page.locator( '#commentform label[for="author"]' ) ).toBeVisible();
		await expect( page.locator( '#commentform input#author' ) ).toHaveAttribute( 'autocomplete', 'name' );
		await expect( page.locator( '#commentform label[for="email"]' ) ).toBeVisible();
		await expect( page.locator( '#commentform input#email' ) ).toHaveAttribute( 'autocomplete', 'email' );
		await expect( page.locator( '#commentform label[for="comment"]' ) ).toBeVisible();

		// Reply link moves respond form and exposes Cancel Reply link cleanly.
		await page.locator( '#comments .comment-reply-link' ).first().click();
		const cancelReply = page.locator( '#cancel-comment-reply-link' );
		await expect( cancelReply ).toBeVisible();
		await cancelReply.click();
		await expect( cancelReply ).toBeHidden();

		// Respect prefers-reduced-motion: reduce and Forced Colors mode.
		await page.emulateMedia( { reducedMotion: 'reduce' } );
		const submitTransition = await page.locator( '.yachtly-comment-submit' ).evaluate( ( el ) => parseFloat( getComputedStyle( el ).transitionDuration ) );
		expect( submitTransition ).toBeLessThanOrEqual( 0.001 );
		await page.emulateMedia( { reducedMotion: 'no-preference' } );

		await page.emulateMedia( { forcedColors: 'active' } );
		const forcedAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.disableRules( [ 'color-contrast' ] )
			.analyze();
		expect( forcedAxe.violations ).toEqual( [] );
		await page.emulateMedia( { forcedColors: 'none' } );

		const singleAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( singleAxe.violations ).toEqual( [] );

		// Sidebar search form submits cleanly to /?s=...
		await sidebar.locator( 'search form.sidebar__search-form input[type="search"]' ).fill( 'yacht' );
		await sidebar.locator( 'search form.sidebar__search-form button[type="submit"]' ).click();
		await expect( page ).toHaveURL( /\?s=yacht/ );

		// Category and Tag archives pass WCAG 2.2 AA and show News parent breadcrumb.
		for ( const archivePath of [ '/category/luxury-yacht/', '/tag/tag-luxury-yacht/' ] ) {
			const archResponse = await page.goto( archivePath );
			expect( archResponse.status() ).toBe( 200 );
			await expect( page.locator( 'header.main-header' ) ).not.toHaveClass( /\bheader-solid\b/ );
			await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Luxury Yacht' );
			expect( await page.locator( '.yachtly-news-page .news-block-one' ).count() ).toBeGreaterThanOrEqual( 1 );

			const archAxe = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			expect( archAxe.violations ).toEqual( [] );
		}

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'FR News grid, pagination, and single post render in French with zero console/asset issues and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		const gridResp = await page.goto( '/fr/actualites/' );
		expect( gridResp.status() ).toBe( 200 );

		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Actualités' );
		await expect( page.locator( '.yachtly-news-page .news-block-one' ) ).toHaveCount( 6 );

		const frGridAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( frGridAxe.violations ).toEqual( [] );

		const singleResp = await page.goto( '/fr/tout-savoir-location-yachts-prives/' );
		expect( singleResp.status() ).toBe( 200 );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'section.page-title h1.title' ) ).toContainText( 'Tout savoir sur la location' );
		await expect( page.locator( 'aside.yachtly-news-sidebar' ) ).toContainText( 'Derniers articles' );
		await expect( page.locator( '#comments' ) ).toContainText( 'Kevin Martin' );

		const frSingleAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( frSingleAxe.violations ).toEqual( [] );

		// French sidebar search form targets /fr/ and keeps search results in French with zero WCAG 2.2 AA violations.
		const frSearchForm = page.locator( 'aside.yachtly-news-sidebar search form.sidebar__search-form' );
		await expect( frSearchForm ).toHaveAttribute( 'action', /\/fr\/$/ );
		await frSearchForm.locator( 'input[type="search"]' ).fill( 'croisiere' );
		await frSearchForm.locator( 'button[type="submit"]' ).click();
		await expect( page ).toHaveURL( /\/fr\/\?s=croisiere/ );
		await expect( page.locator( 'html' ) ).toHaveAttribute( 'lang', /^fr/i );
		await expect( page.locator( 'main#primary h1' ) ).toContainText( 'Résultats de recherche' );

		const frSearchAxe = await new AxeBuilder( { page } )
			.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
			.analyze();
		expect( frSearchAxe.violations ).toEqual( [] );

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'mobile 375x812 News grid and single post (EN and FR) have zero horizontal overflow, zero console/asset issues, and zero WCAG 2.2 AA violations', async ( { page } ) => {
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
		for ( const url of [ '/news/', '/everything-about-yacht-charters/', '/category/luxury-yacht/', '/fr/actualites/', '/fr/actualites/page/2/', '/fr/tout-savoir-location-yachts-prives/' ] ) {
			const resp = await page.goto( url );
			expect( resp.status() ).toBe( 200 );

			const hasOverflow = await page.evaluate( () => document.documentElement.scrollWidth > window.innerWidth );
			expect( hasOverflow ).toBe( false );

			const scan = await new AxeBuilder( { page } )
				.withTags( [ 'wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa' ] )
				.analyze();
			expect( scan.violations ).toEqual( [] );
		}

		expect( consoleIssues ).toEqual( [] );
		expect( failedAssets ).toEqual( [] );
	} );

	test( 'visual regression: News grid and single post baselines', async ( { page } ) => {
		await page.setViewportSize( { width: 1280, height: 1600 } );
		await page.goto( '/news/' );
		await page.evaluate( () => document.fonts.ready );

		const newsGrid = page.locator( 'section.yachtly-news-page' );
		await expect( newsGrid ).toBeVisible();
		await expect( newsGrid ).toHaveScreenshot( 't11-news-grid.png', {
			maxDiffPixelRatio: 0.03,
			animations: 'disabled',
		} );

		await page.setViewportSize( { width: 1280, height: 1800 } );
		await page.goto( '/everything-about-yacht-charters/' );
		await page.evaluate( () => document.fonts.ready );

		const postContent = page.locator( 'article.blog-details__left' );
		await expect( postContent ).toBeVisible();
		await expect( postContent ).toHaveScreenshot( 't11-news-details-article.png', {
			maxDiffPixelRatio: 0.03,
			animations: 'disabled',
		} );
	} );
} );
