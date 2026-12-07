<?php
/**
 * Blog index (home.php) and archive (archive.php) grid body converted from frontend/news-grid.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\News;

defined( 'ABSPATH' ) || exit;

$yachtly_news_page = News::get_instance();
$yachtly_posts_id  = $yachtly_news_page->get_posts_page_id();
$yachtly_is_arch   = is_archive();
$yachtly_protected = ( ! $yachtly_is_arch && $yachtly_posts_id > 0 ) ? post_password_required( $yachtly_posts_id ) : false;
$yachtly_contents  = $yachtly_protected ? array() : $yachtly_news_page->get_contents( $yachtly_posts_id );

$yachtly_posts_title = $yachtly_posts_id > 0
	? trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_posts_id ) ), ENT_QUOTES, 'UTF-8' ) )
	: '';

$yachtly_index_label = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_breadcrumb'] ) )
	? $yachtly_contents['banner_breadcrumb']
	: ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] )
		? $yachtly_contents['banner_title']
		: ( '' !== $yachtly_posts_title ? $yachtly_posts_title : __( 'News Grid', 'yachtly' ) ) );

if ( $yachtly_is_arch ) {
	$yachtly_banner_title = trim( html_entity_decode( wp_strip_all_tags( get_the_archive_title() ), ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $yachtly_banner_title ) {
		$yachtly_banner_title = __( 'News Archive', 'yachtly' );
	}
	$yachtly_banner_crumb = $yachtly_banner_title;
	$yachtly_parent_label = $yachtly_index_label;
	$yachtly_parent_url   = $yachtly_news_page->get_listing_url();
} else {
	$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
		? $yachtly_contents['banner_title']
		: ( '' !== $yachtly_posts_title ? $yachtly_posts_title : __( 'News Grid', 'yachtly' ) );
	$yachtly_banner_crumb = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_breadcrumb'] ) )
		? $yachtly_contents['banner_breadcrumb']
		: $yachtly_banner_title;
	$yachtly_parent_label = '';
	$yachtly_parent_url   = '';
}

get_template_part(
	YACHTLY_PARTIALS . '/_page-banner',
	null,
	array(
		'title'            => $yachtly_banner_title,
		'breadcrumb_label' => $yachtly_banner_crumb,
		'parent_label'     => $yachtly_parent_label,
		'parent_url'       => $yachtly_parent_url,
		'image_id'         => $yachtly_protected ? 0 : ( isset( $yachtly_contents['banner_image'] ) ? (int) $yachtly_contents['banner_image'] : 0 ),
	)
);

if ( $yachtly_protected ) :
	?>
	<section class="news-section yachtly-news-page fix section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_posts_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_has_heading = ! $yachtly_is_arch && ( '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'] );
$yachtly_has_intro   = ! $yachtly_is_arch && ( '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading );
$yachtly_arch_desc   = $yachtly_is_arch ? trim( wp_strip_all_tags( get_the_archive_description() ) ) : '';
$yachtly_card_tag    = $yachtly_has_heading ? 'h3' : 'h2';
$yachtly_heading_id  = $yachtly_has_heading ? wp_unique_id( 'yachtly-news-heading-' ) : '';
?>
<section
	class="news-section yachtly-news-page fix section-padding"
	<?php echo $yachtly_has_heading ? 'aria-labelledby="' . esc_attr( $yachtly_heading_id ) . '"' : 'aria-label="' . esc_attr__( 'Latest news articles', 'yachtly' ) . '"'; ?>
>
	<div class="container">
		<?php if ( $yachtly_has_intro ) : ?>
			<div class="sec-title text-center mb-60">
				<?php if ( '' !== $yachtly_contents['subtitle'] ) : ?>
					<span class="sub-title"><?php echo esc_html( $yachtly_contents['subtitle'] ); ?></span>
				<?php endif; ?>
				<?php if ( $yachtly_has_heading ) : ?>
					<h2 id="<?php echo esc_attr( $yachtly_heading_id ); ?>" class="title split-title">
						<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
							<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
						<?php endif; ?>
						<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
					</h2>
				<?php endif; ?>
			</div>
		<?php elseif ( '' !== $yachtly_arch_desc ) : ?>
			<div class="text-center mb-5 yachtly-archive-description">
				<p><?php echo esc_html( $yachtly_arch_desc ); ?></p>
			</div>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="row g-4">
				<?php
				while ( have_posts() ) :
					the_post();
					$yachtly_article = $yachtly_news_page->get_card_data( get_post() );
					if ( empty( $yachtly_article ) ) {
						continue;
					}
					?>
					<div class="col-xl-4 col-lg-6 col-md-6">
						<article <?php post_class( 'news-block-one' ); ?>>
							<div class="inner-block mt-0">
								<?php if ( $yachtly_article['image_id'] ) : ?>
									<div class="image-block">
										<?php echo wp_get_attachment_image( $yachtly_article['image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
									</div>
								<?php endif; ?>

								<div class="content-block">
									<ul class="news-tag">
										<?php if ( '' !== $yachtly_article['category_name'] && '' !== $yachtly_article['category_url'] ) : ?>
											<li>
												<a href="<?php echo esc_url( $yachtly_article['category_url'] ); ?>">
													<?php echo esc_html( $yachtly_article['category_name'] ); ?>
												</a>
											</li>
											<li aria-hidden="true">
												<div class="square-box"></div>
											</li>
										<?php endif; ?>
										<li>
											<time datetime="<?php echo esc_attr( $yachtly_article['date_iso'] ); ?>">
												<?php echo esc_html( $yachtly_article['date'] ); ?>
											</time>
										</li>
									</ul>

									<<?php echo tag_escape( $yachtly_card_tag ); ?> class="h4 title">
										<a href="<?php echo esc_url( $yachtly_article['url'] ); ?>">
											<?php echo esc_html( $yachtly_article['title'] ); ?>
										</a>
									</<?php echo tag_escape( $yachtly_card_tag ); ?>>

									<a href="<?php echo esc_url( $yachtly_article['url'] ); ?>" class="read-more-btn">
										<span class="arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
										<span class="btn-title">
											<?php esc_html_e( 'Read More', 'yachtly' ); ?>
											<span class="screen-reader-text">
												<?php
												printf(
													/* translators: %s: blog post title. */
													esc_html_x( 'about %s', 'article link suffix', 'yachtly' ),
													esc_html( $yachtly_article['title'] )
												);
												?>
											</span>
										</span>
										<span class="arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
									</a>
								</div>
							</div>
						</article>
					</div>
				<?php endwhile; ?>
			</div>

			<?php
			$yachtly_pagination = get_the_posts_pagination(
				array(
					'mid_size'           => 2,
					'prev_text'          => esc_html__( 'Previous', 'yachtly' ),
					'next_text'          => esc_html__( 'Next', 'yachtly' ),
					'screen_reader_text' => esc_html__( 'News articles pagination', 'yachtly' ),
					'aria_label'         => esc_html__( 'News articles pagination', 'yachtly' ),
				)
			);
			if ( '' !== $yachtly_pagination ) :
				?>
				<div class="yachtly-pagination mt-5">
					<?php echo $yachtly_pagination; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress pagination HTML. ?>
				</div>
			<?php endif; ?>
		<?php elseif ( '' !== $yachtly_contents['empty_text'] ) : ?>
			<p class="text-center yachtly-empty-state">
				<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
			</p>
		<?php else : ?>
			<p class="text-center yachtly-empty-state">
				<?php esc_html_e( 'No articles have been published yet.', 'yachtly' ); ?>
			</p>
		<?php endif; ?>
	</div>
</section>
