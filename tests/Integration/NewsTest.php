<?php
/**
 * Integration tests for the T11 News / Blog grid, archive, single post, sidebar, and comments.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\News;

/**
 * Covers News getters, image validation, sidebar queries, draft/password filtering,
 * template output escaping, dynamic headings, comment rendering, and password protection.
 */
class NewsTest extends WP_UnitTestCase {

	/**
	 * Reset options, enqueued scripts, and field filter callbacks between tests.
	 */
	public function tear_down() {
		remove_all_filters( 'yachtly_field_value' );
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_for_posts', 0 );
		update_option( 'thread_comments', 1 );
		wp_dequeue_script( 'comment-reply' );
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
	 * News::get_contents() returns typed defaults, validates images, and handles non-scalars safely.
	 */
	public function test_news_get_contents_fallbacks_and_image_validation() {
		$service = News::get_instance();
		$zero    = $service->get_contents( 0 );

		$this->assertSame( '', $zero['banner_title'] );
		$this->assertSame( 0, $zero['banner_image'] );
		$this->assertSame( 'Latest Posts', $zero['sidebar_latest'] );
		$this->assertSame( 'Categories', $zero['sidebar_cats'] );
		$this->assertSame( 'Tags', $zero['sidebar_tags'] );
		$this->assertSame( 'Recent Comments', $zero['sidebar_comments'] );

		$this->enable_post_meta_field_stub();

		$valid_img = self::factory()->attachment->create(
			array(
				'file'           => 'news-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'News Banner',
			)
		);
		$non_img   = self::factory()->attachment->create(
			array(
				'file'           => 'news-doc.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'News PDF',
			)
		);

		$posts_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'News',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $posts_page );

		update_post_meta( $posts_page, 'news_page_banner_image', $non_img );
		update_post_meta( $posts_page, 'news_page_subtitle', array( 'bad-array' ) );
		update_post_meta( $posts_page, 'news_sidebar_latest_title', 'Recent Articles' );
		update_post_meta( $posts_page, 'news_sidebar_tags_title', '   ' );

		$data = $service->get_contents();
		$this->assertSame( 0, $data['banner_image'] );
		$this->assertSame( '', $data['subtitle'] );
		$this->assertSame( 'Recent Articles', $data['sidebar_latest'] );
		$this->assertSame( 'Tags', $data['sidebar_tags'] );

		update_post_meta( $posts_page, 'news_page_banner_image', array( 'ID' => $valid_img ) );
		$this->assertSame( $valid_img, $service->get_contents( $posts_page )['banner_image'] );

		update_post_meta( $posts_page, 'news_page_banner_image', $valid_img );
		$this->assertSame( $valid_img, $service->get_contents( $posts_page )['banner_image'] );
	}

	/**
	 * Sidebar and card helpers exclude current, draft, and password-protected posts and comments.
	 */
	public function test_news_card_and_sidebar_data_filter_drafts_passwords_and_current_post() {
		$service = News::get_instance();
		$cat_id  = self::factory()->category->create(
			array(
				'name' => 'Luxury Yacht',
				'slug' => 'luxury-yacht',
			)
		);
		$tag_id  = self::factory()->tag->create(
			array(
				'name' => 'Marine',
				'slug' => 'marine',
			)
		);

		$current_post = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => 'Current Article',
			)
		);
		wp_set_post_categories( $current_post, array( $cat_id ) );
		wp_set_post_tags( $current_post, array( $tag_id ) );

		$other_post = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => 'Other Public Article',
			)
		);
		wp_set_post_categories( $other_post, array( $cat_id ) );

		$draft_post = self::factory()->post->create(
			array(
				'post_status' => 'draft',
				'post_title'  => 'Draft Secret Article',
			)
		);

		$protected_post = self::factory()->post->create(
			array(
				'post_status'   => 'publish',
				'post_title'    => 'Protected Article',
				'post_password' => 'secret-pass',
			)
		);

		$untitled_post = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => '   ',
			)
		);

		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $other_post,
				'comment_author'   => 'Public Reader',
				'comment_content'  => 'Great sailing article!',
				'comment_approved' => 1,
			)
		);
		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $protected_post,
				'comment_author'   => 'Secret Reader',
				'comment_content'  => 'Should never leak into sidebar!',
				'comment_approved' => 1,
			)
		);

		$untitled_card = $service->get_card_data( $untitled_post );
		$this->assertSame( 'Untitled article', $untitled_card['title'] );

		$sidebar = $service->get_sidebar_data( $current_post );

		$latest_ids = wp_list_pluck( $sidebar['latest_posts'], 'id' );
		$this->assertContains( $other_post, $latest_ids );
		$this->assertNotContains( $current_post, $latest_ids );
		$this->assertNotContains( $draft_post, $latest_ids );
		$this->assertNotContains( $protected_post, $latest_ids );

		$comment_authors = wp_list_pluck( $sidebar['recent_comments'], 'author' );
		$this->assertContains( 'Public Reader', $comment_authors );
		$this->assertNotContains( 'Secret Reader', $comment_authors );

		$this->assertNotEmpty( $sidebar['categories'] );
		$this->assertTrue( $sidebar['categories'][0]['active'] );
		$this->assertNotEmpty( $sidebar['tags'] );
	}

	/**
	 * News grid and category archive templates escape output and adapt heading levels dynamically.
	 */
	public function test_news_grid_and_archive_templates_render_escaped_cards_and_dynamic_headings() {
		$this->enable_post_meta_field_stub();

		$posts_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'News',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $posts_page );
		update_post_meta( $posts_page, 'news_page_banner_title', 'News Grid <script>alert(1)</script>' );

		$cat_id  = self::factory()->category->create(
			array(
				'name' => 'Charter Tips',
				'slug' => 'charter-tips',
			)
		);
		$post_id = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => 'Mediterranean Crossing <script>evil()</script>',
			)
		);
		wp_set_post_categories( $post_id, array( $cat_id ) );

		$this->go_to( get_permalink( $posts_page ) );
		ob_start();
		get_template_part( 'template-parts/content', 'news' );
		$grid_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'News Grid', $grid_html );
		$this->assertStringContainsString( '<h2 class="h4 title">', $grid_html );
		$this->assertStringContainsString( 'Mediterranean Crossing', $grid_html );
		$this->assertStringContainsString( 'about Mediterranean Crossing', $grid_html );
		$this->assertStringNotContainsString( '<script>', $grid_html );

		// Adding a section heading demotes card headings to <h3> so hierarchy stays unbroken.
		update_post_meta( $posts_page, 'news_page_title_rest', 'Latest Journal Stories' );
		$this->go_to( get_permalink( $posts_page ) );
		ob_start();
		get_template_part( 'template-parts/content', 'news' );
		$heading_grid_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Latest Journal Stories', $heading_grid_html );
		$this->assertStringContainsString( '<h3 class="h4 title">', $heading_grid_html );

		// Category archive renders parent News breadcrumb and archive banner title.
		$this->go_to( get_category_link( $cat_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'news' );
		$archive_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Charter Tips', $archive_html );
		$this->assertStringContainsString( get_permalink( $posts_page ), $archive_html );
	}

	/**
	 * Single post renders details, sidebar, comments, conditional comment-reply script, and protects passworded posts.
	 */
	public function test_single_post_template_renders_details_sidebar_comments_and_protects_passworded_posts() {
		$this->enable_post_meta_field_stub();

		$banner_img = self::factory()->attachment->create(
			array(
				'file'           => 'single-news-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Single News Banner',
			)
		);
		$posts_page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'News',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $posts_page );
		update_post_meta( $posts_page, 'news_page_banner_image', $banner_img );

		$tag_id = self::factory()->tag->create(
			array(
				'name' => 'Boat',
				'slug' => 'boat',
			)
		);

		$prev_post = self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => 'Earlier Yacht Article',
				'post_date'   => '2026-01-10 10:00:00',
			)
		);
		$post_id   = self::factory()->post->create(
			array(
				'post_status'    => 'publish',
				'post_title'     => 'Main Yacht Article',
				'post_content'   => 'Detailed charter narrative for ocean guests.',
				'post_date'      => '2026-01-12 10:00:00',
				'comment_status' => 'open',
			)
		);
		wp_set_post_tags( $post_id, array( $tag_id ) );

		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_author'   => 'Kevin Martin',
				'comment_content'  => 'Insightful charter tips!',
				'comment_approved' => 1,
			)
		);

		$this->go_to( get_permalink( $post_id ) );
		do_action( 'wp_enqueue_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$this->assertTrue( wp_script_is( 'comment-reply', 'enqueued' ) );

		ob_start();
		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/single/content', 'post' );
		}
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Main Yacht Article', $html );
		$this->assertStringContainsString( 'Detailed charter narrative for ocean guests.', $html );
		$this->assertStringContainsString( 'Earlier Yacht Article', $html );
		$this->assertStringContainsString( 'Boat', $html );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $html );
		$this->assertStringContainsString( '<search>', $html );
		$this->assertStringContainsString( 'Kevin Martin', $html );
		$this->assertStringContainsString( 'Insightful charter tips!', $html );
		$this->assertStringContainsString( 'autocomplete="email"', $html );
		$this->assertGreaterThan( 0, $prev_post );

		// Password-protected single post suppresses banner image, body, sidebar, comments, and comment-reply script.
		wp_dequeue_script( 'comment-reply' );
		wp_update_post(
			array(
				'ID'            => $post_id,
				'post_password' => 'private-article',
			)
		);

		$this->go_to( get_permalink( $post_id ) );
		do_action( 'wp_enqueue_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$this->assertFalse( wp_script_is( 'comment-reply', 'enqueued' ) );

		ob_start();
		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/single/content', 'post' );
		}
		$protected_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'post_password', $protected_html );
		$this->assertStringNotContainsString( 'Detailed charter narrative for ocean guests.', $protected_html );
		$this->assertStringNotContainsString( 'Insightful charter tips!', $protected_html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $protected_html );
		$this->assertStringNotContainsString( 'yachtly-news-sidebar', $protected_html );
	}

	/**
	 * Password-protected News Posts page hides the grid and SCF banner image behind the password form.
	 */
	public function test_password_protected_posts_page_hides_grid_and_banner_image() {
		$this->enable_post_meta_field_stub();

		$banner_img = self::factory()->attachment->create(
			array(
				'file'           => 'locked-news-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Locked News Banner',
			)
		);
		$posts_page = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Private News',
				'post_password' => 'news-secret',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $posts_page );
		update_post_meta( $posts_page, 'news_page_banner_image', $banner_img );

		self::factory()->post->create(
			array(
				'post_status' => 'publish',
				'post_title'  => 'Hidden News Card',
			)
		);

		$this->go_to( get_permalink( $posts_page ) );
		ob_start();
		get_template_part( 'template-parts/content', 'news' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'post_password', $html );
		$this->assertStringNotContainsString( 'Hidden News Card', $html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $html );
	}

	/**
	 * Share links, listing URL fallbacks, tag/author archives, empty state, and comment edge cases work cleanly.
	 */
	public function test_news_share_links_archives_empty_state_and_comment_edge_cases() {
		$this->enable_post_meta_field_stub();
		$service = News::get_instance();

		// Share links return empty for 0 ID and encode special characters for valid posts.
		$this->assertSame( array(), $service->get_share_links( 0 ) );

		// Draft page_for_posts falls back safely to home_url('/').
		$draft_news = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
				'post_title'  => 'Draft News',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_for_posts', $draft_news );
		$this->assertSame( 0, $service->get_posts_page_id() );
		$this->assertSame( home_url( '/' ), $service->get_listing_url() );

		// Create published post without featured image + special title + tag + moderation/threaded comments.
		$tag_id  = self::factory()->tag->create(
			array(
				'name' => 'Voyage',
				'slug' => 'voyage',
			)
		);
		$post_id = self::factory()->post->create(
			array(
				'post_status'    => 'publish',
				'post_title'     => 'Yachts & Sails',
				'post_content'   => 'No featured image body.',
				'comment_status' => 'open',
			)
		);
		wp_set_post_tags( $post_id, array( $tag_id ) );

		$shares = $service->get_share_links( $post_id );
		$this->assertCount( 4, $shares );
		$this->assertStringContainsString( rawurlencode( 'Yachts & Sails' ), $shares[0]['url'] );

		// Tag archive renders tag title and post card.
		$this->go_to( get_tag_link( $tag_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'news' );
		$tag_html = (string) ob_get_clean();
		$this->assertStringContainsString( 'Voyage', $tag_html );
		$this->assertStringContainsString( 'Yachts &amp; Sails', $tag_html );

		// Single post without featured image shows date fallback in meta, plus threaded & moderated comments.
		$parent_comment = self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_author'   => 'Parent Guest',
				'comment_content'  => 'Parent comment text.',
				'comment_approved' => 1,
			)
		);
		self::factory()->comment->create(
			array(
				'comment_post_ID'  => $post_id,
				'comment_parent'   => $parent_comment,
				'comment_author'   => 'Pending Guest',
				'comment_content'  => 'Awaiting review.',
				'comment_approved' => 0,
			)
		);

		$this->go_to( get_permalink( $post_id ) );
		ob_start();
		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/single/content', 'post' );
		}
		$no_thumb_html = (string) ob_get_clean();
		$this->assertStringContainsString( 'fa-calendar-alt', $no_thumb_html );
		$this->assertStringContainsString( 'role="group"', $no_thumb_html );
		$this->assertStringContainsString( 'Parent Guest', $no_thumb_html );

		// Closed comments suppress comment-reply script and show closed notice when comments exist.
		wp_dequeue_script( 'comment-reply' );
		wp_update_post(
			array(
				'ID'             => $post_id,
				'comment_status' => 'closed',
			)
		);
		$this->go_to( get_permalink( $post_id ) );
		do_action( 'wp_enqueue_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook.
		$this->assertFalse( wp_script_is( 'comment-reply', 'enqueued' ) );

		ob_start();
		while ( have_posts() ) {
			the_post();
			get_template_part( 'template-parts/single/content', 'post' );
		}
		$closed_html = (string) ob_get_clean();
		$this->assertStringContainsString( 'Comments are closed.', $closed_html );
	}
}
