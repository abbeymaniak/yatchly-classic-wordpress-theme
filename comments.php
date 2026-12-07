<?php
/**
 * Comments template matching frontend/news-details.html with WCAG 2.2 AA form accessibility.
 *
 * @package Yachtly
 */

use Yachtly\Pages\News;

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}

$yachtly_comment_count = (int) get_comments_number();
$yachtly_has_comments  = have_comments();
$yachtly_reply_tag     = $yachtly_has_comments ? 'h3' : 'h2';
$yachtly_commenter     = wp_get_current_commenter();
$yachtly_require_name  = (bool) get_option( 'require_name_email' );
$yachtly_req_attr      = $yachtly_require_name ? ' required aria-required="true"' : '';
$yachtly_req_indicator = $yachtly_require_name ? ' <span class="required" aria-hidden="true">*</span>' : '';
?>
<div id="comments" class="comment-one yachtly-comments-area mt-5">
	<?php if ( $yachtly_has_comments ) : ?>
		<h2 class="comment-one__title">
			<?php
			printf(
				/* translators: %s: number of comments. */
				esc_html( _n( '%s Comment', '%s Comments', $yachtly_comment_count, 'yachtly' ) ),
				esc_html( number_format_i18n( $yachtly_comment_count ) )
			);
			?>
		</h2>

		<ol class="comment-list list-unstyled">
			<?php
			wp_list_comments(
				array(
					'style'      => 'ol',
					'short_ping' => true,
					'max_depth'  => 3,
					'callback'   => array( News::class, 'render_comment' ),
				)
			);
			?>
		</ol>

		<?php
		$yachtly_comments_nav = get_the_comments_pagination(
			array(
				'prev_text'          => esc_html__( 'Older Comments', 'yachtly' ),
				'next_text'          => esc_html__( 'Newer Comments', 'yachtly' ),
				'screen_reader_text' => esc_html__( 'Comments pagination', 'yachtly' ),
				'aria_label'         => esc_html__( 'Comments pagination', 'yachtly' ),
			)
		);
		if ( '' !== $yachtly_comments_nav ) :
			?>
			<div class="yachtly-pagination mt-4 mb-4">
				<?php echo $yachtly_comments_nav; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress comments pagination HTML. ?>
			</div>
		<?php endif; ?>

		<?php if ( ! comments_open() ) : ?>
			<p class="no-comments yachtly-empty-state"><?php esc_html_e( 'Comments are closed.', 'yachtly' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>

	<?php
	if ( comments_open() ) {
		$yachtly_author_field = sprintf(
			'<div class="mb-3 yachtly-comment-field yachtly-comment-field--half"><label for="author">%1$s%2$s</label><input id="author" name="author" class="form-control" type="text" value="%3$s" autocomplete="name" enterkeyhint="next"%4$s></div>',
			esc_html__( 'Your Name', 'yachtly' ),
			$yachtly_req_indicator,
			esc_attr( $yachtly_commenter['comment_author'] ),
			$yachtly_req_attr
		);

		$yachtly_email_field = sprintf(
			'<div class="mb-3 yachtly-comment-field yachtly-comment-field--half"><label for="email">%1$s%2$s</label><input id="email" name="email" class="form-control" type="email" value="%3$s" autocomplete="email" autocorrect="off" autocapitalize="none" spellcheck="false" enterkeyhint="next"%4$s></div>',
			esc_html__( 'Your Email', 'yachtly' ),
			$yachtly_req_indicator,
			esc_attr( $yachtly_commenter['comment_author_email'] ),
			$yachtly_req_attr
		);

		$yachtly_comment_field = sprintf(
			'<div class="mb-3 yachtly-comment-field"><label for="comment">%1$s <span class="required" aria-hidden="true">*</span></label><textarea id="comment" name="comment" class="form-control" rows="5" required aria-required="true"></textarea></div>',
			esc_html__( 'Your Comment', 'yachtly' )
		);

		$yachtly_fields = array(
			'author' => $yachtly_author_field,
			'email'  => $yachtly_email_field,
		);

		if ( has_action( 'set_comment_cookies', 'wp_set_comment_cookies' ) && get_option( 'show_comments_cookies_opt_in' ) ) {
			$yachtly_consent           = empty( $yachtly_commenter['comment_author_email'] ) ? '' : ' checked="checked"';
			$yachtly_fields['cookies'] = sprintf(
				'<div class="mb-3 yachtly-comment-cookies"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"%1$s><label for="wp-comment-cookies-consent">%2$s</label></div>',
				$yachtly_consent,
				esc_html__( 'Save my name and email in this browser for the next time I comment.', 'yachtly' )
			);
		}

		comment_form(
			array(
				'class_container'      => 'comment-respond comment-form yachtly-comment-form',
				'class_form'           => 'comment-form__inner',
				'title_reply'          => esc_html__( 'Leave a Comment', 'yachtly' ),
				'title_reply_before'   => '<' . tag_escape( $yachtly_reply_tag ) . ' id="reply-title" class="comment-reply-title comment-form__title mb-20">',
				'title_reply_after'    => '</' . tag_escape( $yachtly_reply_tag ) . '>',
				'cancel_reply_before'  => ' <small class="yachtly-cancel-reply">',
				'cancel_reply_after'   => '</small>',
				'comment_notes_before' => '<p class="comment-notes yachtly-comment-notes">' . esc_html__( 'Your email address will not be published. Required fields are marked *', 'yachtly' ) . '</p>',
				'fields'               => $yachtly_fields,
				'comment_field'        => $yachtly_comment_field,
				'class_submit'         => 'btn-style-two yachtly-comment-submit',
				'label_submit'         => esc_html__( 'Submit Comment', 'yachtly' ),
				'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s"><span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span><span class="btn-title">%4$s</span><span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span></button>',
				'submit_field'         => '<div class="mb-3 yachtly-comment-submit-wrap">%1$s %2$s</div>',
			)
		);
	}
	?>
</div>
