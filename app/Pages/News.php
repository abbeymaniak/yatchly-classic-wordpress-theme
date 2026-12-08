<?php
namespace Yachtly\Pages;

use WP_Comment;
use WP_Post;
use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * News / Blog index, archives, and single post data helpers and comment renderer.
 */
final class News {
	use Singleton;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		// Core Assets::enqueue_scripts() handles conditional comment-reply loading.
	}

	/**
	 * Resolve the Posts page ID for the current Polylang language when configured.
	 *
	 * @return int
	 */
	public function get_posts_page_id() {
		$page_id = (int) get_option( 'page_for_posts' );
		if ( $page_id <= 0 ) {
			return 0;
		}

		if ( function_exists( 'pll_get_post' ) ) {
			$translated = (int) pll_get_post( $page_id );
			if ( $translated > 0 && 'publish' === get_post_status( $translated ) ) {
				return $translated;
			}
		}

		return 'publish' === get_post_status( $page_id ) ? $page_id : 0;
	}

	/**
	 * Return the URL of the News listing page in the active language.
	 *
	 * @return string
	 */
	public function get_listing_url() {
		$page_id = $this->get_posts_page_id();
		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return yachtly_home_url();
	}

	/**
	 * Read News page SCF fields with typed, sanitized fallbacks.
	 *
	 * @param int $page_id Optional Posts page ID; resolves active language Posts page if 0.
	 * @return array
	 */
	public function get_contents( $page_id = 0 ) {
		$page_id = absint( $page_id );
		if ( 0 === $page_id ) {
			$page_id = $this->get_posts_page_id();
		}

		$defaults = array(
			'banner_title'      => '',
			'banner_breadcrumb' => '',
			'banner_image'      => 0,
			'subtitle'          => '',
			'title_accent'      => '',
			'title_rest'        => '',
			'empty_text'        => '',
			'sidebar_latest'    => __( 'Latest Posts', 'yachtly' ),
			'sidebar_cats'      => __( 'Categories', 'yachtly' ),
			'sidebar_tags'      => __( 'Tags', 'yachtly' ),
			'sidebar_comments'  => __( 'Recent Comments', 'yachtly' ),
		);

		if ( 0 === $page_id ) {
			return $defaults;
		}

		$sidebar_latest   = $this->to_trimmed_string( yachtly_field( 'news_sidebar_latest_title', $page_id, '' ) );
		$sidebar_cats     = $this->to_trimmed_string( yachtly_field( 'news_sidebar_categories_title', $page_id, '' ) );
		$sidebar_tags     = $this->to_trimmed_string( yachtly_field( 'news_sidebar_tags_title', $page_id, '' ) );
		$sidebar_comments = $this->to_trimmed_string( yachtly_field( 'news_sidebar_comments_title', $page_id, '' ) );

		return array(
			'banner_title'      => $this->to_trimmed_string( yachtly_field( 'news_page_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => $this->to_trimmed_string( yachtly_field( 'news_page_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $this->resolve_image_id( yachtly_field( 'news_page_banner_image', $page_id, 0 ) ),
			'subtitle'          => $this->to_trimmed_string( yachtly_field( 'news_page_subtitle', $page_id, '' ) ),
			'title_accent'      => $this->to_trimmed_string( yachtly_field( 'news_page_title_accent', $page_id, '' ) ),
			'title_rest'        => $this->to_trimmed_string( yachtly_field( 'news_page_title_rest', $page_id, '' ) ),
			'empty_text'        => $this->to_trimmed_string( yachtly_field( 'news_page_empty_text', $page_id, '' ) ),
			'sidebar_latest'    => '' !== $sidebar_latest ? $sidebar_latest : $defaults['sidebar_latest'],
			'sidebar_cats'      => '' !== $sidebar_cats ? $sidebar_cats : $defaults['sidebar_cats'],
			'sidebar_tags'      => '' !== $sidebar_tags ? $sidebar_tags : $defaults['sidebar_tags'],
			'sidebar_comments'  => '' !== $sidebar_comments ? $sidebar_comments : $defaults['sidebar_comments'],
		);
	}

	/**
	 * Format a blog WP_Post into normalized card data for the News grid and archives.
	 *
	 * @param WP_Post|int $post Post object or ID.
	 * @return array
	 */
	public function get_card_data( $post ) {
		$post_obj = get_post( $post );
		if ( ! $post_obj instanceof WP_Post ) {
			return array();
		}

		$post_id       = (int) $post_obj->ID;
		$thumb_id      = (int) get_post_thumbnail_id( $post_id );
		$image_id      = ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0;
		$categories    = get_the_category( $post_id );
		$category_name = '';
		$category_url  = '';

		if ( is_array( $categories ) && ! empty( $categories ) ) {
			$primary       = $categories[0];
			$category_name = trim( (string) $primary->name );
			$cat_link      = get_category_link( $primary->term_id );
			$category_url  = is_string( $cat_link ) ? $cat_link : '';
		}

		$title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $title ) {
			$title = __( 'Untitled article', 'yachtly' );
		}

		return array(
			'id'            => $post_id,
			'title'         => $title,
			'url'           => (string) get_permalink( $post_id ),
			'image_id'      => $image_id,
			'category_name' => $category_name,
			'category_url'  => $category_url,
			'date'          => (string) get_the_date( '', $post_id ),
			'date_iso'      => (string) get_the_date( 'c', $post_id ),
		);
	}

	/**
	 * Gather sidebar widgets data (Latest Posts, Categories, Tags, Recent Comments) safely.
	 *
	 * @param int $current_post_id Current single post ID to exclude from Latest Posts.
	 * @return array
	 */
	public function get_sidebar_data( $current_post_id = 0 ) {
		$current_post_id = absint( $current_post_id );

		// 1. Latest Posts (up to 3 published, non-password-protected posts).
		$latest_query = new WP_Query(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 3,
				'post__not_in'           => $current_post_id > 0 ? array( $current_post_id ) : array(),
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$latest_posts = array();
		foreach ( $latest_query->posts as $item ) {
			if ( ! $item instanceof WP_Post ) {
				continue;
			}
			$item_id  = (int) $item->ID;
			$thumb_id = (int) get_post_thumbnail_id( $item_id );
			$title    = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $item_id ) ), ENT_QUOTES, 'UTF-8' ) );
			if ( '' === $title ) {
				continue;
			}

			$latest_posts[] = array(
				'id'       => $item_id,
				'title'    => $title,
				'url'      => (string) get_permalink( $item_id ),
				'image_id' => ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0,
				'author'   => (string) get_the_author_meta( 'display_name', (int) $item->post_author ),
			);
		}

		// 2. Categories (non-empty, prioritizing non-default categories when available).
		$raw_categories = get_categories(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
				'number'     => 8,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);

		$categories = array();
		if ( is_array( $raw_categories ) ) {
			$default_cat_id  = (int) get_option( 'default_category' );
			$default_cat_ids = array( $default_cat_id );
			if ( $default_cat_id > 0 && function_exists( 'pll_get_term' ) ) {
				$translated_default = (int) pll_get_term( $default_cat_id );
				if ( $translated_default > 0 ) {
					$default_cat_ids[] = $translated_default;
				}
			}
			$ignored_slugs = array( 'uncategorized', 'uncategorized-fr', 'non-classe', 'non-classe-fr' );
			$filtered_cats = array_values(
				array_filter(
					$raw_categories,
					static function ( $term ) use ( $default_cat_ids, $ignored_slugs ) {
						return ! in_array( (int) $term->term_id, $default_cat_ids, true ) && ! in_array( (string) $term->slug, $ignored_slugs, true );
					}
				)
			);
			$source_cats   = ! empty( $filtered_cats ) ? $filtered_cats : $raw_categories;

			foreach ( $source_cats as $cat ) {
				$link = get_category_link( $cat->term_id );
				if ( ! is_string( $link ) || '' === $link ) {
					continue;
				}
				$categories[] = array(
					'id'     => (int) $cat->term_id,
					'name'   => trim( (string) $cat->name ),
					'url'    => $link,
					'active' => ( $current_post_id > 0 && has_category( $cat->term_id, $current_post_id ) ),
				);
			}
		}

		// 3. Tags (non-empty).
		$raw_tags = get_tags(
			array(
				'hide_empty' => true,
				'number'     => 12,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);

		$tags = array();
		if ( is_array( $raw_tags ) ) {
			foreach ( $raw_tags as $tag ) {
				$link = get_tag_link( $tag->term_id );
				if ( ! is_string( $link ) || '' === $link ) {
					continue;
				}
				$tags[] = array(
					'id'   => (int) $tag->term_id,
					'name' => trim( (string) $tag->name ),
					'url'  => $link,
				);
			}
		}

		// 4. Recent approved comments on published, non-password-protected posts.
		$comment_args = array(
			'status'                    => 'approve',
			'type'                      => 'comment',
			'post_type'                 => 'post',
			'post_status'               => 'publish',
			'number'                    => 12,
			'update_comment_post_cache' => true,
		);
		if ( function_exists( 'pll_current_language' ) ) {
			$current_lang = pll_current_language( 'slug' );
			if ( is_string( $current_lang ) && '' !== $current_lang ) {
				$comment_args['lang'] = $current_lang;
			}
		}

		$raw_comments    = get_comments( $comment_args );
		$recent_comments = array();

		if ( is_array( $raw_comments ) ) {
			foreach ( $raw_comments as $comment ) {
				if ( ! $comment instanceof WP_Comment ) {
					continue;
				}
				$comment_post = get_post( (int) $comment->comment_post_ID );
				if ( ! $comment_post instanceof WP_Post || 'publish' !== $comment_post->post_status || '' !== $comment_post->post_password ) {
					continue;
				}
				$post_title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $comment_post->ID ) ), ENT_QUOTES, 'UTF-8' ) );
				if ( '' === $post_title ) {
					continue;
				}

				$author = trim( wp_strip_all_tags( (string) $comment->comment_author ) );
				if ( '' === $author ) {
					$author = __( 'Guest', 'yachtly' );
				}

				$recent_comments[] = array(
					'author'     => $author,
					'post_title' => $post_title,
					'url'        => (string) get_comment_link( $comment ),
				);

				if ( count( $recent_comments ) >= 4 ) {
					break;
				}
			}
		}

		return array(
			'latest_posts'    => $latest_posts,
			'categories'      => $categories,
			'tags'            => $tags,
			'recent_comments' => $recent_comments,
		);
	}

	/**
	 * Build external share links for a single blog post.
	 *
	 * @param int $post_id Post ID.
	 * @return array[]
	 */
	public function get_share_links( $post_id ) {
		$post_id = absint( $post_id );
		if ( 0 === $post_id ) {
			return array();
		}

		$permalink = rawurlencode( (string) get_permalink( $post_id ) );
		$title     = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );

		return array(
			array(
				'label' => __( 'X (Twitter)', 'yachtly' ),
				'icon'  => 'fa-brands fa-x-twitter',
				'url'   => 'https://twitter.com/intent/tweet?url=' . $permalink . '&text=' . $title,
			),
			array(
				'label' => __( 'Facebook', 'yachtly' ),
				'icon'  => 'fa-brands fa-facebook-f',
				'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . $permalink,
			),
			array(
				'label' => __( 'Pinterest', 'yachtly' ),
				'icon'  => 'fa-brands fa-pinterest-p',
				'url'   => 'https://pinterest.com/pin/create/button/?url=' . $permalink . '&description=' . $title,
			),
			array(
				'label' => __( 'LinkedIn', 'yachtly' ),
				'icon'  => 'fa-brands fa-linkedin-in',
				'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $permalink,
			),
		);
	}

	/**
	 * Render a single comment item matching frontend/news-details.html .comment-one__single.
	 *
	 * Used as the `callback` argument to wp_list_comments().
	 *
	 * @param WP_Comment $comment Comment object.
	 * @param array      $args    wp_list_comments() arguments.
	 * @param int        $depth   Nesting depth.
	 */
	public static function render_comment( $comment, $args, $depth ) {
		$tag        = ( 'div' === $args['style'] ) ? 'div' : 'li';
		$comment_id = (int) $comment->comment_ID;
		?>
		<<?php echo tag_escape( $tag ); ?> id="comment-<?php echo esc_attr( (string) $comment_id ); ?>" <?php comment_class( 'yachtly-comment-item', $comment ); ?>>
			<article id="div-comment-<?php echo esc_attr( (string) $comment_id ); ?>" class="comment-one__single">
				<div class="comment-one__image" aria-hidden="true">
					<?php
					echo get_avatar(
						$comment,
						84,
						'',
						'',
						array(
							'class' => 'yachtly-comment-avatar',
						)
					);
					?>
				</div>
				<div class="comment-one__content">
					<div class="yachtly-comment-header">
						<div>
							<h3 class="h3 yachtly-comment-author"><?php echo esc_html( get_comment_author( $comment ) ); ?></h3>
							<time class="yachtly-comment-date" datetime="<?php echo esc_attr( get_comment_date( 'c', $comment ) ); ?>">
								<?php
								printf(
									/* translators: 1: comment date, 2: comment time. */
									esc_html__( '%1$s at %2$s', 'yachtly' ),
									esc_html( get_comment_date( '', $comment ) ),
									esc_html( get_comment_date( (string) get_option( 'time_format' ), $comment ) )
								);
								?>
							</time>
						</div>
						<?php
						comment_reply_link(
							array_merge(
								$args,
								array(
									'depth'     => $depth,
									'max_depth' => isset( $args['max_depth'] ) ? (int) $args['max_depth'] : 3,
									'before'    => '<div class="yachtly-comment-reply">',
									'after'     => '</div>',
								)
							)
						);
						?>
					</div>

					<?php if ( '0' === (string) $comment->comment_approved ) : ?>
						<p class="yachtly-comment-moderation">
							<?php esc_html_e( 'Your comment is awaiting moderation.', 'yachtly' ); ?>
						</p>
					<?php endif; ?>

					<div class="yachtly-comment-body">
						<?php comment_text( $comment ); ?>
					</div>
				</div>
			</article>
		<?php
	}

	/**
	 * Safely convert a scalar value to a trimmed string.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Resolve a scalar or ACF image-array field value into a verified image attachment ID.
	 *
	 * @param mixed $raw_value Raw image field value.
	 * @return int
	 */
	private function resolve_image_id( $raw_value ) {
		$attachment_id = 0;

		if ( ! is_bool( $raw_value ) && is_numeric( $raw_value ) ) {
			$attachment_id = (int) $raw_value;
		} elseif ( is_array( $raw_value ) && isset( $raw_value['ID'] ) && ! is_bool( $raw_value['ID'] ) && is_numeric( $raw_value['ID'] ) ) {
			$attachment_id = (int) $raw_value['ID'];
		}

		return ( $attachment_id > 0 && wp_attachment_is_image( $attachment_id ) ) ? $attachment_id : 0;
	}
}
