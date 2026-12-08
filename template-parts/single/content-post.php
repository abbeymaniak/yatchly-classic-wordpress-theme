<?php
/**
 * Single blog post template part converted from frontend/news-details.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\News;

defined( 'ABSPATH' ) || exit;

$yachtly_post_id   = get_the_ID();
$yachtly_protected = post_password_required( $yachtly_post_id );
$yachtly_news_page = News::get_instance();
$yachtly_posts_id  = $yachtly_news_page->get_posts_page_id();
$yachtly_contents  = $yachtly_news_page->get_contents( $yachtly_posts_id );

$yachtly_post_title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_post_id ) ), ENT_QUOTES, 'UTF-8' ) );
if ( '' === $yachtly_post_title ) {
	$yachtly_post_title = __( 'News Details', 'yachtly' );
}

$yachtly_posts_title = $yachtly_posts_id > 0
	? trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_posts_id ) ), ENT_QUOTES, 'UTF-8' ) )
	: '';

$yachtly_parent_label = '' !== $yachtly_contents['banner_breadcrumb']
	? $yachtly_contents['banner_breadcrumb']
	: ( '' !== $yachtly_contents['banner_title']
		? $yachtly_contents['banner_title']
		: ( '' !== $yachtly_posts_title ? $yachtly_posts_title : __( 'News', 'yachtly' ) ) );

get_template_part(
	YACHTLY_PARTIALS . '/_page-banner',
	null,
	array(
		'title'            => $yachtly_post_title,
		'breadcrumb_label' => $yachtly_post_title,
		'parent_label'     => $yachtly_parent_label,
		'parent_url'       => $yachtly_news_page->get_listing_url(),
		'image_id'         => $yachtly_protected ? 0 : (int) $yachtly_contents['banner_image'],
	)
);

if ( $yachtly_protected ) :
	?>
	<section class="blog-details yachtly-news-details pt-120 pb-120" aria-label="<?php esc_attr_e( 'Protected article', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_thumb_id       = (int) get_post_thumbnail_id( $yachtly_post_id );
$yachtly_has_thumb      = $yachtly_thumb_id > 0 && wp_attachment_is_image( $yachtly_thumb_id );
$yachtly_author_id      = (int) get_post_field( 'post_author', $yachtly_post_id );
$yachtly_author_name    = (string) get_the_author_meta( 'display_name', $yachtly_author_id );
$yachtly_author_url     = (string) get_author_posts_url( $yachtly_author_id );
$yachtly_comments_count = (int) get_comments_number( $yachtly_post_id );
$yachtly_post_cats      = get_the_category( $yachtly_post_id );
$yachtly_primary_cat    = ( is_array( $yachtly_post_cats ) && ! empty( $yachtly_post_cats ) ) ? $yachtly_post_cats[0] : null;
$yachtly_post_tags      = get_the_tags( $yachtly_post_id );
$yachtly_share_links    = $yachtly_news_page->get_share_links( $yachtly_post_id );
$yachtly_prev_post      = get_previous_post();
$yachtly_next_post      = get_next_post();
$yachtly_sidebar        = $yachtly_news_page->get_sidebar_data( $yachtly_post_id );
$yachtly_search_id      = wp_unique_id( 'yachtly-sidebar-search-' );
?>
<section class="blog-details yachtly-news-details pt-120 pb-120">
	<div class="container">
		<div class="row gy-5 gx-lg-5">
			<div class="col-xl-8 col-lg-7">
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'blog-details__left' ); ?>>
					<?php if ( $yachtly_has_thumb ) : ?>
						<div class="blog-details__img">
							<?php
							echo wp_get_attachment_image(
								$yachtly_thumb_id,
								'large',
								false,
								array(
									'class' => 'yachtly-post-featured-img',
								)
							);
							?>
							<time class="blog-details__date" datetime="<?php echo esc_attr( get_the_date( 'c', $yachtly_post_id ) ); ?>">
								<span class="day"><?php echo esc_html( get_the_date( 'd', $yachtly_post_id ) ); ?></span>
								<span class="month"><?php echo esc_html( get_the_date( 'M', $yachtly_post_id ) ); ?></span>
							</time>
						</div>
					<?php endif; ?>

					<div class="blog-details__content">
						<ul class="list-unstyled blog-details__meta">
							<?php if ( '' !== $yachtly_author_name ) : ?>
								<li>
									<a href="<?php echo esc_url( $yachtly_author_url ); ?>">
										<i class="fas fa-user-circle" aria-hidden="true"></i>
										<?php echo esc_html( $yachtly_author_name ); ?>
									</a>
								</li>
							<?php endif; ?>

							<?php if ( comments_open( $yachtly_post_id ) || $yachtly_comments_count > 0 ) : ?>
								<li>
									<a href="#comments">
										<i class="fas fa-comments" aria-hidden="true"></i>
										<?php
										printf(
											/* translators: %s: number of comments. */
											esc_html( _n( '%s Comment', '%s Comments', $yachtly_comments_count, 'yachtly' ) ),
											esc_html( number_format_i18n( $yachtly_comments_count ) )
										);
										?>
									</a>
								</li>
							<?php endif; ?>

							<?php if ( $yachtly_primary_cat instanceof WP_Term ) : ?>
								<?php $yachtly_cat_link = get_category_link( $yachtly_primary_cat->term_id ); ?>
								<?php if ( is_string( $yachtly_cat_link ) && '' !== $yachtly_cat_link ) : ?>
									<li>
										<a href="<?php echo esc_url( $yachtly_cat_link ); ?>">
											<i class="fas fa-folder" aria-hidden="true"></i>
											<?php echo esc_html( $yachtly_primary_cat->name ); ?>
										</a>
									</li>
								<?php endif; ?>
							<?php endif; ?>

							<?php if ( ! $yachtly_has_thumb ) : ?>
								<li>
									<time datetime="<?php echo esc_attr( get_the_date( 'c', $yachtly_post_id ) ); ?>">
										<i class="fas fa-calendar-alt" aria-hidden="true"></i>
										<?php echo esc_html( get_the_date( '', $yachtly_post_id ) ); ?>
									</time>
								</li>
							<?php endif; ?>
						</ul>

						<div class="yachtly-prose yachtly-post-body">
							<?php
							the_content();

							wp_link_pages(
								array(
									'before' => '<nav class="yachtly-page-links" aria-label="' . esc_attr__( 'Article pages', 'yachtly' ) . '"><span>' . esc_html__( 'Pages:', 'yachtly' ) . '</span>',
									'after'  => '</nav>',
								)
							);
							?>
						</div>
					</div>

					<?php if ( ( is_array( $yachtly_post_tags ) && ! empty( $yachtly_post_tags ) ) || ! empty( $yachtly_share_links ) ) : ?>
						<div class="blog-details__bottom">
							<?php if ( is_array( $yachtly_post_tags ) && ! empty( $yachtly_post_tags ) ) : ?>
								<div class="blog-details__tags">
									<span class="yachtly-tags-label"><?php esc_html_e( 'Tags', 'yachtly' ); ?></span>
									<div class="yachtly-tags-items">
										<?php foreach ( $yachtly_post_tags as $yachtly_tag ) : ?>
											<?php $yachtly_tag_url = get_tag_link( $yachtly_tag->term_id ); ?>
											<?php if ( is_string( $yachtly_tag_url ) && '' !== $yachtly_tag_url ) : ?>
												<a href="<?php echo esc_url( $yachtly_tag_url ); ?>">
													<?php echo esc_html( $yachtly_tag->name ); ?>
												</a>
											<?php endif; ?>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $yachtly_share_links ) ) : ?>
								<div class="blog-details__social-list" role="group" aria-label="<?php esc_attr_e( 'Share this article', 'yachtly' ); ?>">
									<?php foreach ( $yachtly_share_links as $yachtly_share ) : ?>
										<a
											href="<?php echo esc_url( $yachtly_share['url'] ); ?>"
											target="_blank"
											rel="noopener noreferrer"
										>
											<i class="<?php echo esc_attr( $yachtly_share['icon'] ); ?>" aria-hidden="true"></i>
											<span class="screen-reader-text">
												<?php
												printf(
													/* translators: %s: social network name. */
													esc_html__( 'Share on %s (opens in a new tab)', 'yachtly' ),
													esc_html( $yachtly_share['label'] )
												);
												?>
											</span>
										</a>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $yachtly_prev_post instanceof WP_Post || $yachtly_next_post instanceof WP_Post ) : ?>
						<nav class="yachtly-post-nav" aria-label="<?php esc_attr_e( 'Adjacent articles', 'yachtly' ); ?>">
							<div class="nav-links">
								<?php if ( $yachtly_prev_post instanceof WP_Post ) : ?>
									<div class="prev">
										<a href="<?php echo esc_url( get_permalink( $yachtly_prev_post ) ); ?>" rel="prev">
											<span class="yachtly-post-nav__label"><?php esc_html_e( 'Previous Article', 'yachtly' ); ?></span>
											<span class="yachtly-post-nav__title"><?php echo esc_html( get_the_title( $yachtly_prev_post ) ); ?></span>
										</a>
									</div>
								<?php endif; ?>

								<?php if ( $yachtly_next_post instanceof WP_Post ) : ?>
									<div class="next">
										<a href="<?php echo esc_url( get_permalink( $yachtly_next_post ) ); ?>" rel="next">
											<span class="yachtly-post-nav__label"><?php esc_html_e( 'Next Article', 'yachtly' ); ?></span>
											<span class="yachtly-post-nav__title"><?php echo esc_html( get_the_title( $yachtly_next_post ) ); ?></span>
										</a>
									</div>
								<?php endif; ?>
							</div>
						</nav>
					<?php endif; ?>

					<?php
					if ( comments_open( $yachtly_post_id ) || $yachtly_comments_count > 0 ) {
						comments_template();
					}
					?>
				</article>
			</div>

			<div class="col-xl-4 col-lg-5">
				<aside class="sidebar yachtly-news-sidebar" aria-label="<?php esc_attr_e( 'Blog sidebar', 'yachtly' ); ?>">
					<div class="sidebar__single sidebar__search">
						<search>
							<form method="get" action="<?php echo esc_url( yachtly_search_url() ); ?>" class="sidebar__search-form">
								<label for="<?php echo esc_attr( $yachtly_search_id ); ?>" class="screen-reader-text">
									<?php esc_html_e( 'Search articles', 'yachtly' ); ?>
								</label>
								<input
									id="<?php echo esc_attr( $yachtly_search_id ); ?>"
									type="search"
									name="s"
									value="<?php echo esc_attr( get_search_query() ); ?>"
									placeholder="<?php esc_attr_e( 'Search here', 'yachtly' ); ?>"
									autocomplete="off"
									autocapitalize="none"
									spellcheck="false"
									required
								>
								<button type="submit" aria-label="<?php esc_attr_e( 'Submit search', 'yachtly' ); ?>">
									<i class="lnr-icon-search" aria-hidden="true"></i>
								</button>
							</form>
						</search>
					</div>

					<?php if ( ! empty( $yachtly_sidebar['latest_posts'] ) ) : ?>
						<div class="sidebar__single sidebar__post">
							<h2 class="sidebar__title"><?php echo esc_html( $yachtly_contents['sidebar_latest'] ); ?></h2>
							<ul class="sidebar__post-list list-unstyled">
								<?php foreach ( $yachtly_sidebar['latest_posts'] as $yachtly_latest ) : ?>
									<li>
										<?php if ( $yachtly_latest['image_id'] ) : ?>
											<div class="sidebar__post-image">
												<?php echo wp_get_attachment_image( $yachtly_latest['image_id'], 'thumbnail', false, array( 'alt' => '' ) ); ?>
											</div>
										<?php endif; ?>
										<div class="sidebar__post-content">
											<h3 class="h3">
												<?php if ( '' !== $yachtly_latest['author'] ) : ?>
													<span class="sidebar__post-content-meta">
														<i class="fas fa-user-circle" aria-hidden="true"></i>
														<?php echo esc_html( $yachtly_latest['author'] ); ?>
													</span>
												<?php endif; ?>
												<a href="<?php echo esc_url( $yachtly_latest['url'] ); ?>">
													<?php echo esc_html( $yachtly_latest['title'] ); ?>
												</a>
											</h3>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $yachtly_sidebar['categories'] ) ) : ?>
						<div class="sidebar__single sidebar__category">
							<h2 class="sidebar__title"><?php echo esc_html( $yachtly_contents['sidebar_cats'] ); ?></h2>
							<ul class="sidebar__category-list list-unstyled">
								<?php foreach ( $yachtly_sidebar['categories'] as $yachtly_cat ) : ?>
									<li<?php echo $yachtly_cat['active'] ? ' class="active"' : ''; ?>>
										<a href="<?php echo esc_url( $yachtly_cat['url'] ); ?>">
											<?php echo esc_html( $yachtly_cat['name'] ); ?>
											<span class="lnr-icon-arrow-right" aria-hidden="true"></span>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $yachtly_sidebar['tags'] ) ) : ?>
						<div class="sidebar__single sidebar__tags">
							<h2 class="sidebar__title"><?php echo esc_html( $yachtly_contents['sidebar_tags'] ); ?></h2>
							<div class="sidebar__tags-list">
								<?php foreach ( $yachtly_sidebar['tags'] as $yachtly_tag ) : ?>
									<a href="<?php echo esc_url( $yachtly_tag['url'] ); ?>">
										<?php echo esc_html( $yachtly_tag['name'] ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endif; ?>

					<?php if ( ! empty( $yachtly_sidebar['recent_comments'] ) ) : ?>
						<div class="sidebar__single sidebar__comments">
							<h2 class="sidebar__title"><?php echo esc_html( $yachtly_contents['sidebar_comments'] ); ?></h2>
							<ul class="sidebar__comments-list list-unstyled">
								<?php foreach ( $yachtly_sidebar['recent_comments'] as $yachtly_recent ) : ?>
									<li>
										<div class="sidebar__comments-icon" aria-hidden="true">
											<i class="fas fa-comments"></i>
										</div>
										<div class="sidebar__comments-text-box">
											<p>
												<span><?php echo esc_html( $yachtly_recent['author'] ); ?></span>
												<?php esc_html_e( 'on', 'yachtly' ); ?>
												<a href="<?php echo esc_url( $yachtly_recent['url'] ); ?>">
													<?php echo esc_html( $yachtly_recent['post_title'] ); ?>
												</a>
											</p>
										</div>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
	</div>
</section>
