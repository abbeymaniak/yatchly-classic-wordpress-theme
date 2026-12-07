<?php
/**
 * Integration tests for the T10 FAQ page template and OOP page service.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Faq;

/**
 * Covers FAQ getters, image validation, repeater normalization, conditional script enqueueing,
 * dynamic heading hierarchy, unique IDs, hidden="until-found" markup, empty-state hiding,
 * XSS escaping, and password-protected pages.
 */
class FaqTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles and field filter callbacks between tests.
	 */
	public function tear_down() {
		remove_all_filters( 'yachtly_field_value' );
		wp_dequeue_script( 'yachtly-faq' );
		wp_dequeue_script( 'yachtly-testimonials' );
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
	 * Faq::get_contents() returns typed fallbacks, validates images, and normalizes repeater items.
	 */
	public function test_faq_get_contents_fallbacks_image_validation_and_item_normalization() {
		$service = Faq::get_instance();
		$zero    = $service->get_contents( 0 );

		$this->assertSame( '', $zero['banner_title'] );
		$this->assertSame( 0, $zero['banner_image'] );
		$this->assertSame( array(), $zero['items'] );
		$this->assertSame( '', $zero['empty_text'] );

		$this->enable_post_meta_field_stub();

		$valid_img = self::factory()->attachment->create(
			array(
				'file'           => 'faq-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'FAQ Banner',
			)
		);
		$non_img   = self::factory()->attachment->create(
			array(
				'file'           => 'faq-doc.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'FAQ PDF',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'FAQ',
			)
		);

		update_post_meta( $page_id, 'faq_page_banner_image', $non_img );
		update_post_meta( $page_id, 'faq_page_subtitle', array( 'bad-array' ) );
		update_post_meta( $page_id, 'faq_page_items', 'not-an-array-value' );

		$non_array_data = $service->get_contents( $page_id );
		$this->assertSame( 0, $non_array_data['banner_image'] );
		$this->assertSame( '', $non_array_data['subtitle'] );
		$this->assertSame( array(), $non_array_data['items'] );

		update_post_meta( $page_id, 'faq_page_banner_image', 999999 );
		$this->assertSame( 0, $service->get_contents( $page_id )['banner_image'] );

		update_post_meta( $page_id, 'faq_page_banner_image', -1 );
		$this->assertSame( 0, $service->get_contents( $page_id )['banner_image'] );

		update_post_meta( $page_id, 'faq_page_banner_image', $valid_img );
		$this->assertSame( $valid_img, $service->get_contents( $page_id )['banner_image'] );

		update_post_meta(
			$page_id,
			'faq_page_items',
			array(
				'not-an-array',
				array(
					'question'        => array( 'non-scalar' ),
					'answer'          => 'Valid answer',
					'open_by_default' => 0,
				),
				array(
					'question'        => 'Valid question?',
					'answer'          => array( 'non-scalar' ),
					'open_by_default' => 0,
				),
				array(
					'question'        => '   ',
					'answer'          => 'Missing question',
					'open_by_default' => 0,
				),
				array(
					'question'        => 'Missing answer?',
					'answer'          => "\r\n   \n  ",
					'open_by_default' => 0,
				),
				array(
					'question'        => '  First question?  ',
					'answer'          => "Paragraph one.\n\n  Paragraph two.  ",
					'open_by_default' => 0,
				),
				array(
					'question'        => 'Second question?',
					'answer'          => 'Expanded answer.',
					'open_by_default' => 1,
				),
			)
		);

		$data = $service->get_contents( $page_id );
		$this->assertCount( 2, $data['items'] );
		$this->assertSame( 'First question?', $data['items'][0]['question'] );
		$this->assertSame( array( 'Paragraph one.', 'Paragraph two.' ), $data['items'][0]['paragraphs'] );
		$this->assertFalse( $data['items'][0]['open'] );
		$this->assertSame( 'Second question?', $data['items'][1]['question'] );
		$this->assertTrue( $data['items'][1]['open'] );

		update_post_meta( $page_id, 'faq_page_banner_image', array( 'ID' => $valid_img ) );
		$data_array_img = $service->get_contents( $page_id );
		$this->assertSame( $valid_img, $data_array_img['banner_image'] );
	}

	/**
	 * FAQ accordion script enqueues only on unlocked template-faq.php pages and never loads Swiper.
	 */
	public function test_faq_script_enqueues_only_on_unlocked_faq_template() {
		$regular_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Regular Page',
			)
		);

		$this->go_to( get_permalink( $regular_page ) );
		do_action( 'wp_enqueue_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$this->assertFalse( wp_script_is( 'yachtly-faq', 'enqueued' ) );

		$faq_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'FAQ',
			)
		);
		update_post_meta( $faq_page, '_wp_page_template', Faq::TEMPLATE );

		$this->go_to( get_permalink( $faq_page ) );
		do_action( 'wp_enqueue_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$this->assertTrue( wp_script_is( 'yachtly-faq', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-testimonials', 'enqueued' ) );

		wp_dequeue_script( 'yachtly-faq' );
		wp_update_post(
			array(
				'ID'            => $faq_page,
				'post_password' => 'secret123',
			)
		);
		$this->go_to( get_permalink( $faq_page ) );
		do_action( 'wp_enqueue_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$this->assertFalse( wp_script_is( 'yachtly-faq', 'enqueued' ) );
	}

	/**
	 * FAQ template renders escaped accordion items, dynamic heading levels, unique IDs, and hidden="until-found".
	 */
	public function test_faq_template_renders_escaped_accordion_dynamic_headings_and_hidden_until_found() {
		$this->enable_post_meta_field_stub();

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'FAQ',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Faq::TEMPLATE );
		update_post_meta( $page_id, 'faq_page_subtitle', 'faqs <script>alert(1)</script>' );
		update_post_meta( $page_id, 'faq_page_title_rest', 'Have Questions?' );
		update_post_meta(
			$page_id,
			'faq_page_items',
			array(
				array(
					'question'        => 'Check-in time? <script>evil()</script>',
					'answer'          => 'Answer one with <b>escaped</b> text.',
					'open_by_default' => 0,
				),
				array(
					'question'        => 'Honeymoon packages?',
					'answer'          => "Yes, curated stays.\nPrivate dining included.",
					'open_by_default' => 1,
				),
			)
		);

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'faq' );
		$html = (string) ob_get_clean();

		$this->assertMatchesRegularExpression( '/id="(yachtly-faq-\d+)-heading"/', $html );
		$this->assertMatchesRegularExpression( '/aria-labelledby="yachtly-faq-\d+-heading"/', $html );
		$this->assertStringContainsString( '<h3 class="yachtly-faq-heading">', $html );
		$this->assertMatchesRegularExpression( '/aria-controls="yachtly-faq-\d+-panel-1"/', $html );
		$this->assertStringContainsString( 'aria-expanded="false"', $html );
		$this->assertMatchesRegularExpression( '/id="yachtly-faq-\d+-panel-1"/', $html );
		$this->assertStringContainsString( 'hidden="until-found"', $html );
		$this->assertMatchesRegularExpression( '/aria-controls="yachtly-faq-\d+-panel-2"/', $html );
		$this->assertStringContainsString( 'aria-expanded="true"', $html );
		$this->assertStringContainsString( '<span class="number" aria-hidden="true">01</span>', $html );
		$this->assertStringContainsString( '<span class="number" aria-hidden="true">02</span>', $html );
		$this->assertStringContainsString( '<p>Private dining included.</p>', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringNotContainsString( '<b>escaped</b>', $html );
		$this->assertStringContainsString( '&lt;b&gt;escaped&lt;/b&gt;', $html );

		// When only title_accent is set (empty title_rest), section heading still renders as <h2> with <h3> items.
		delete_post_meta( $page_id, 'faq_page_title_rest' );
		update_post_meta( $page_id, 'faq_page_title_accent', 'Common' );
		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'faq' );
		$accent_only_html = (string) ob_get_clean();

		$this->assertMatchesRegularExpression( '/id="yachtly-faq-\d+-heading"/', $accent_only_html );
		$this->assertStringContainsString( '<span>Common</span>', $accent_only_html );
		$this->assertStringContainsString( '<h3 class="yachtly-faq-heading">', $accent_only_html );

		// When both title_accent and title_rest are empty (even with subtitle present), section uses aria-label and items promote to <h2>.
		delete_post_meta( $page_id, 'faq_page_title_accent' );
		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'faq' );
		$no_heading_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'aria-label="Frequently asked questions"', $no_heading_html );
		$this->assertStringContainsString( '<span class="h6 sub-title">', $no_heading_html );
		$this->assertDoesNotMatchRegularExpression( '/id="yachtly-faq-\d+-heading"/', $no_heading_html );
		$this->assertStringContainsString( '<h2 class="yachtly-faq-heading">', $no_heading_html );
		$this->assertStringNotContainsString( '<h3 class="yachtly-faq-heading">', $no_heading_html );
	}

	/**
	 * Empty FAQ items hide the section cleanly unless an empty-state message is configured.
	 */
	public function test_faq_template_empty_state_hides_section_or_shows_message() {
		$this->enable_post_meta_field_stub();

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'FAQ',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Faq::TEMPLATE );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'faq' );
		$empty_html = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'class="faq-section', $empty_html );

		update_post_meta( $page_id, 'faq_page_empty_text', 'No questions yet.' );
		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'faq' );
		$msg_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'yachtly-empty-state', $msg_html );
		$this->assertStringContainsString( 'No questions yet.', $msg_html );
	}

	/**
	 * Password-protected FAQ pages hide all SCF fields, questions, answers, and banner image.
	 */
	public function test_faq_template_hides_content_and_banner_image_when_password_protected() {
		$this->enable_post_meta_field_stub();

		$banner_img = self::factory()->attachment->create(
			array(
				'file'           => 'secret-faq-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Secret FAQ Banner',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Private FAQ',
				'post_password' => 'top-secret',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Faq::TEMPLATE );
		update_post_meta( $page_id, 'faq_page_banner_title', 'Leaked Title' );
		update_post_meta( $page_id, 'faq_page_banner_image', $banner_img );
		update_post_meta(
			$page_id,
			'faq_page_items',
			array(
				array(
					'question'        => 'Confidential Question?',
					'answer'          => 'Confidential Answer Body.',
					'open_by_default' => 1,
				),
			)
		);

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'faq' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'post_password', $html );
		$this->assertStringNotContainsString( 'Leaked Title', $html );
		$this->assertStringNotContainsString( 'Confidential Question?', $html );
		$this->assertStringNotContainsString( 'Confidential Answer Body.', $html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $html );
	}
}
