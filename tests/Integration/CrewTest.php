<?php
/**
 * Integration tests for the T8 Our Crew listing and single-crew detail templates and classes.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Crew as CrewPage;
use Yachtly\PostTypes\Crew as CrewPostType;

/**
 * Covers Crew listing & single getters, pagination, rewrite rule, URL/shortcode sanitization,
 * native progress skill normalization, empty states, and password-protected pages.
 */
class CrewTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles, query state, caches, and field stubs between tests.
	 */
	public function tear_down() {
		remove_all_filters( 'yachtly_field_value' );
		remove_shortcode( 'contact-form-7' );
		CrewPage::get_instance()->reset_cache();
		unset( $_GET['crew_page'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Cleanup in test teardown.
		wp_dequeue_script( 'yachtly-packages' );
		wp_dequeue_script( 'yachtly-destination' );
		wp_dequeue_script( 'yachtly-yacht-details' );
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );
		parent::tear_down();
	}

	/**
	 * Route yachtly_field() reads to stored post meta during PHPUnit runs without SCF loaded.
	 */
	private function enable_post_meta_field_stub() {
		add_filter(
			'yachtly_field_value',
			static function ( $value, $selector, $post_id, $fallback ) {
				if ( ! $post_id ) {
					return $value;
				}
				if ( metadata_exists( 'post', (int) $post_id, (string) $selector ) ) {
					return get_post_meta( (int) $post_id, (string) $selector, true );
				}
				return $fallback;
			},
			10,
			4
		);
	}

	/**
	 * CrewPage::get_contents() returns typed fallbacks, clamps per_page, validates image IDs,
	 * and get_listing_page() ignores password-protected listing pages.
	 */
	public function test_crew_page_get_contents_and_listing_page_lookup() {
		$page_service  = CrewPage::get_instance();
		$zero_contents = $page_service->get_contents( 0 );

		$this->assertSame( '', $zero_contents['banner_title'] );
		$this->assertSame( '', $zero_contents['banner_breadcrumb'] );
		$this->assertSame( 0, $zero_contents['banner_image'] );
		$this->assertSame( 8, $zero_contents['per_page'] );
		$this->assertSame( '', $zero_contents['empty_text'] );

		$this->enable_post_meta_field_stub();

		$valid_img = self::factory()->attachment->create(
			array(
				'file'           => 'crew-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Crew Banner',
			)
		);
		$non_img   = self::factory()->attachment->create(
			array(
				'file'           => 'crew-doc.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'Crew PDF',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Our Crew',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', CrewPage::TEMPLATE );
		update_post_meta( $page_id, 'crew_page_banner_image', $non_img );
		update_post_meta( $page_id, 'crew_page_per_page', 99 );
		update_post_meta( $page_id, 'crew_page_banner_title', array( 'bad' ) );

		$clamped = $page_service->get_contents( $page_id );
		$this->assertSame( 0, $clamped['banner_image'] );
		$this->assertSame( 24, $clamped['per_page'] );
		$this->assertSame( '', $clamped['banner_title'] );

		update_post_meta( $page_id, 'crew_page_banner_image', array( 'ID' => $valid_img ) );
		update_post_meta( $page_id, 'crew_page_per_page', 0 );

		$valid = $page_service->get_contents( $page_id );
		$this->assertSame( $valid_img, $valid['banner_image'] );
		$this->assertSame( 8, $valid['per_page'] );

		$page_service->reset_cache();
		$listing = $page_service->get_listing_page();
		$this->assertSame( $page_id, $listing['id'] );
		$this->assertSame( 'Our Crew', $listing['title'] );
		$this->assertSame( $valid_img, $listing['banner_image'] );

		// Password-protected listing page must not be surfaced by get_listing_page().
		wp_update_post(
			array(
				'ID'            => $page_id,
				'post_password' => 'secret123',
			)
		);
		$page_service->reset_cache();
		$protected_listing = $page_service->get_listing_page();
		$this->assertSame( 0, $protected_listing['id'] );
	}

	/**
	 * Crew CPT queries exclude draft/password-protected/untitled posts, paginate cleanly,
	 * and register the top-priority /our-crew/page/{n}/ rewrite rule.
	 */
	public function test_crew_cpt_queries_pagination_and_rewrite_rule() {
		global $wp_rewrite;

		$this->assertTrue( post_type_exists( CrewPostType::POST_TYPE ) );

		$rules = $wp_rewrite->extra_rules_top;
		$this->assertArrayHasKey( '^our-crew/page/([0-9]+)/?$', $rules );
		$this->assertSame( 'index.php?pagename=our-crew&paged=$matches[1]', $rules['^our-crew/page/([0-9]+)/?$'] );

		$c1 = self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Captain Alpha',
				'menu_order'  => 1,
			)
		);
		$c2 = self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Captain Beta',
				'menu_order'  => 2,
			)
		);
		$c3 = self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Captain Gamma',
				'menu_order'  => 3,
			)
		);
		// Draft, password-protected, and empty-title posts must be excluded.
		self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => 'Draft Captain',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'     => CrewPostType::POST_TYPE,
				'post_status'   => 'publish',
				'post_title'    => 'Secret Captain',
				'post_password' => 'hidden',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => '   ',
				'menu_order'  => 10,
			)
		);

		$model = CrewPostType::get_instance();
		$all   = $model->get_crew( 10 );
		$this->assertCount( 3, $all );
		$this->assertSame( array( $c1, $c2, $c3 ), wp_list_pluck( $all, 'id' ) );

		$page_1 = $model->get_paginated_crew( 1, 2 );
		$this->assertCount( 2, $page_1['items'] );
		$this->assertSame( 2, $page_1['max_num_pages'] );
		$this->assertSame( 1, $page_1['current_page'] );

		$page_2 = $model->get_paginated_crew( 2, 2 );
		$this->assertCount( 1, $page_2['items'] );
		$this->assertSame( $c3, $page_2['items'][0]['id'] );
	}

	/**
	 * CrewPostType::get_single_details() sanitizes email, phone, website, social URLs, skills, images, and CF7 shortcode.
	 */
	public function test_crew_single_details_sanitization_and_normalization() {
		$this->enable_post_meta_field_stub();

		$model = CrewPostType::get_instance();
		$zero  = $model->get_single_details( 0 );
		$this->assertSame( '', $zero['email'] );
		$this->assertSame( array(), $zero['skills'] );
		$this->assertSame( 0, $zero['detail_image'] );

		$thumb_img = self::factory()->attachment->create(
			array(
				'file'           => 'crew-thumb.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Crew Thumb',
			)
		);
		$non_img   = self::factory()->attachment->create(
			array(
				'file'           => 'crew-file.txt',
				'post_mime_type' => 'text/plain',
				'post_title'     => 'Crew Text',
			)
		);

		$crew_id = self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Captain James Walker',
			)
		);
		set_post_thumbnail( $crew_id, $thumb_img );

		update_post_meta( $crew_id, 'crew_banner_image', $non_img );
		update_post_meta( $crew_id, 'crew_detail_image', $non_img );
		update_post_meta( $crew_id, 'crew_role', '  Lead Captain  ' );
		update_post_meta( $crew_id, 'crew_email', 'not-an-email' );
		update_post_meta( $crew_id, 'crew_phone', '+1 (305) 555-0144' );
		update_post_meta( $crew_id, 'crew_website', 'javascript:alert(1)' );
		update_post_meta( $crew_id, 'crew_facebook', 'data:text/html,<script>alert(1)</script>' );
		update_post_meta( $crew_id, 'crew_instagram', 'https://instagram.com/yachtly' );
		update_post_meta(
			$crew_id,
			'crew_skills',
			array(
				array(
					'label'   => 'Navigation',
					'percent' => 145,
				),
				array(
					'label'   => 'Safety',
					'percent' => -15,
				),
				array(
					'label'   => '   ',
					'percent' => 50,
				),
				'invalid-row',
			)
		);
		update_post_meta( $crew_id, 'crew_contact_form_shortcode', '[gallery ids="1,2"]' );

		$details = $model->get_single_details( $crew_id );
		$this->assertSame( 0, $details['banner_image'] );
		$this->assertSame( $thumb_img, $details['detail_image'] );
		$this->assertSame( 'Lead Captain', $details['role'] );
		$this->assertSame( '', $details['email'] );
		$this->assertSame( '+1 (305) 555-0144', $details['phone'] );
		$this->assertSame( '+13055550144', $details['phone_href'] );
		$this->assertSame( '', $details['website'] );
		$this->assertSame( '', $details['socials']['facebook'] );
		$this->assertSame( 'https://instagram.com/yachtly', $details['socials']['instagram'] );
		$this->assertSame(
			array(
				array(
					'label'   => 'Navigation',
					'percent' => 100,
				),
				array(
					'label'   => 'Safety',
					'percent' => 0,
				),
			),
			$details['skills']
		);
		$this->assertSame( '', $details['contact_shortcode'] );

		// Valid email, https website, and CF7 shortcode pass cleanly.
		update_post_meta( $crew_id, 'crew_email', 'captain@yachtly.test' );
		update_post_meta( $crew_id, 'crew_website', 'https://yachtly.test/our-crew/' );
		update_post_meta( $crew_id, 'crew_contact_form_shortcode', '[contact-form-7 id="42" title="Crew Contact"]' );

		$valid_details = $model->get_single_details( $crew_id );
		$this->assertSame( 'captain@yachtly.test', $valid_details['email'] );
		$this->assertSame( 'https://yachtly.test/our-crew/', $valid_details['website'] );
		$this->assertSame( 'yachtly.test/our-crew', $valid_details['website_label'] );
		$this->assertSame( '[contact-form-7 id="42" title="Crew Contact"]', $valid_details['contact_shortcode'] );
	}

	/**
	 * Neither Crew listing nor single Crew page enqueues unrelated page scripts.
	 */
	public function test_crew_templates_do_not_enqueue_unrelated_page_scripts() {
		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Our Crew',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', CrewPage::TEMPLATE );

		$this->go_to( get_permalink( $page_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-about', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-yacht-details', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-destination', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-packages', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );

		$crew_id = self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Captain Solo',
			)
		);
		$this->go_to( get_permalink( $crew_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( 'yachtly-yacht-details', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
	}

	/**
	 * Crew listing hides empty section, renders out-of-range fallback, adapts h2/h3 headings,
	 * escapes XSS, and renders inline socials for image-less members.
	 */
	public function test_crew_listing_template_empty_out_of_range_and_dynamic_headings() {
		$this->enable_post_meta_field_stub();

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Our Crew',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', CrewPage::TEMPLATE );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$empty_html = ob_get_clean();

		$this->assertStringContainsString( 'Our Crew', $empty_html );
		$this->assertStringNotContainsString( 'team-section', $empty_html );

		// Adding empty_text reveals empty fallback state with XSS escaped.
		update_post_meta( $page_id, 'crew_page_empty_text', 'No crew <script>alert(1)</script>' );
		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$fallback_html = ob_get_clean();
		$this->assertStringContainsString( 'yachtly-empty-state', $fallback_html );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $fallback_html );

		// Add a crew member without featured image + with Instagram URL and XSS in role.
		$member_id = self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Maria Lopez',
			)
		);
		update_post_meta( $member_id, 'crew_role', 'Chief Stewardess <img src=x onerror=alert(1)>' );
		update_post_meta( $member_id, 'crew_instagram', 'https://instagram.com/marialopez' );

		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$no_intro_html = ob_get_clean();

		$this->assertStringContainsString( '<h2 class="h5 title">', $no_intro_html );
		$this->assertStringContainsString( 'social-icon--inline', $no_intro_html );
		$this->assertStringNotContainsString( '<img src=x onerror=alert(1)>', $no_intro_html );

		// Adding section heading switches card titles to h3.
		update_post_meta( $page_id, 'crew_page_title_accent', 'Meet' );
		update_post_meta( $page_id, 'crew_page_title_rest', 'Our Specialists' );
		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$with_intro_html = ob_get_clean();
		$this->assertStringContainsString( '<h2 id="yachtly-crew-list-heading"', $with_intro_html );
		$this->assertStringContainsString( '<h3 class="h5 title">', $with_intro_html );

		// Adding a second member with per_page = 1 renders paginate_links() nav.
		self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Daniel Carter',
			)
		);
		update_post_meta( $page_id, 'crew_page_per_page', 1 );
		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$paginated_html = ob_get_clean();
		$this->assertStringContainsString( 'yachtly-pagination', $paginated_html );
		$this->assertStringContainsString( 'crew_page=2', $paginated_html );

		// Out-of-range pagination renders helpful back link.
		$_GET['crew_page'] = '9';
		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$oor_html = ob_get_clean();
		$this->assertStringContainsString( 'Back to first page', $oor_html );
	}

	/**
	 * Password-protected Crew listing page hides SCF banner overrides and crew grid.
	 */
	public function test_crew_listing_password_protected_suppresses_fields_and_grid() {
		$this->enable_post_meta_field_stub();

		$banner_img = self::factory()->attachment->create(
			array(
				'file'           => 'secret-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Secret Banner',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => CrewPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Captain Visible',
			)
		);
		$page_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Private Crew List',
				'post_password' => 'secret123',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', CrewPage::TEMPLATE );
		update_post_meta( $page_id, 'crew_page_banner_title', 'Leaked Custom Banner' );
		update_post_meta( $page_id, 'crew_page_banner_image', $banner_img );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'crew' );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'post-password-form', $html );
		$this->assertStringNotContainsString( 'Leaked Custom Banner', $html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $html );
		$this->assertStringNotContainsString( 'Captain Visible', $html );
	}

	/**
	 * Single Crew template renders profile, native <progress> meters, validated CF7 form,
	 * hides empty sections cleanly, and protects passworded crew posts.
	 */
	public function test_crew_single_template_rendering_empty_hiding_and_password_protection() {
		$this->enable_post_meta_field_stub();

		$listing_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Our Crew',
			)
		);
		update_post_meta( $listing_id, '_wp_page_template', CrewPage::TEMPLATE );

		$portrait_img = self::factory()->attachment->create(
			array(
				'file'           => 'captain-portrait.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Captain Portrait',
			)
		);

		$crew_id = self::factory()->post->create(
			array(
				'post_type'    => CrewPostType::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'Captain Elena Vance',
				'post_content' => '<p>Certified transatlantic master mariner.</p>',
			)
		);
		set_post_thumbnail( $crew_id, $portrait_img );
		update_post_meta( $crew_id, 'crew_role', 'Master Mariner' );
		update_post_meta( $crew_id, 'crew_tagline', 'Navigating every coast with precision.' );
		update_post_meta( $crew_id, 'crew_email', 'elena@yachtly.test' );
		update_post_meta( $crew_id, 'crew_phone', '+1 (305) 555-0199' );
		update_post_meta( $crew_id, 'crew_website', 'https://yachtly.test/elena/' );
		update_post_meta( $crew_id, 'crew_experience_heading', 'Personal Experience' );
		update_post_meta( $crew_id, 'crew_experience_text', 'Twenty years commanding ocean vessels.' );
		update_post_meta(
			$crew_id,
			'crew_skills',
			array(
				array(
					'label'   => 'Offshore Navigation',
					'percent' => 94,
				),
			)
		);

		CrewPage::get_instance()->reset_cache();
		$this->go_to( get_permalink( $crew_id ) );
		while ( have_posts() ) {
			the_post();
			ob_start();
			get_template_part( 'template-parts/single/content', 'crew' );
			$html = ob_get_clean();
		}

		$this->assertStringContainsString( 'Our Crew', $html );
		$this->assertStringContainsString( 'Captain Elena Vance', $html );
		$this->assertStringContainsString( 'mailto:elena@yachtly.test', $html );
		$this->assertStringContainsString( 'tel:+13055550199', $html );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
		$this->assertStringContainsString( 'Certified transatlantic master mariner.', $html );
		$this->assertStringContainsString( '<progress', $html );
		$this->assertStringContainsString( 'value="94"', $html );
		$this->assertStringContainsString( 'for="yachtly-crew-skill-' . $crew_id . '-0"', $html );
		$this->assertStringNotContainsString( 'team-contact-form', $html );

		// When CF7 is registered and a valid shortcode is saved, the contact section renders.
		add_shortcode(
			'contact-form-7',
			static function () {
				return '<form class="wpcf7-form"><button type="submit">Send</button></form>';
			}
		);
		update_post_meta( $crew_id, 'crew_contact_subtitle', 'Contact With Us Now' );
		update_post_meta( $crew_id, 'crew_contact_heading', 'Write Our Captain' );
		update_post_meta( $crew_id, 'crew_contact_form_shortcode', '[contact-form-7 id="77" title="Crew Contact"]' );

		$this->go_to( get_permalink( $crew_id ) );
		while ( have_posts() ) {
			the_post();
			ob_start();
			get_template_part( 'template-parts/single/content', 'crew' );
			$with_form_html = ob_get_clean();
		}

		$this->assertStringContainsString( 'team-contact-form', $with_form_html );
		$this->assertStringContainsString( 'Write Our Captain', $with_form_html );
		$this->assertStringContainsString( 'wpcf7-form', $with_form_html );

		// Password-protected single crew suppresses banner image, contact info, skills, and bio.
		wp_update_post(
			array(
				'ID'            => $crew_id,
				'post_password' => 'locked99',
			)
		);
		$this->go_to( get_permalink( $crew_id ) );
		while ( have_posts() ) {
			the_post();
			ob_start();
			get_template_part( 'template-parts/single/content', 'crew' );
			$locked_html = ob_get_clean();
		}

		$this->assertStringContainsString( 'post-password-form', $locked_html );
		$this->assertStringNotContainsString( 'elena@yachtly.test', $locked_html );
		$this->assertStringNotContainsString( 'Offshore Navigation', $locked_html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $locked_html );
		$this->assertStringNotContainsString( 'Twenty years commanding', $locked_html );
	}
}
