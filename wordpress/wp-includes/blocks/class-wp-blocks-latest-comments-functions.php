<?php
/**
 * Implements functions declared in latest-comments.php.
 *
 * @package WordPress
 */

class WP_Blocks_Latest_Comments_Functions {
	/** @see wp_latest_comments_draft_or_post_title() */
	public static function wp_latest_comments_draft_or_post_title( $post = 0 ) {
		$title = WP_Post_Template_Functions::get_the_title( $post );
		if ( empty( $title ) ) {
			$title = __( '(no title)' );
		}
		return $title;
	}

	/** @see render_block_core_latest_comments() */
	public static function render_block_core_latest_comments( $attributes ) {
		// Handle backward compatibility: check for old displayExcerpt attribute
		if ( isset( $attributes['displayExcerpt'] ) ) {
			$display_content = $attributes['displayExcerpt'] ? 'excerpt' : 'none';
		} else {
			$display_content = $attributes['displayContent'] ?? 'excerpt';
		}

		$comments = WP_Comment_Functions::get_comments(
			/** This filter is documented in wp-includes/widgets/class-wp-widget-recent-comments.php */
			apply_filters(
				'widget_comments_args',
				array(
					'number'      => $attributes['commentsToShow'],
					'status'      => 'approve',
					'post_status' => 'publish',
				),
				array()
			)
		);

		$list_items_markup = '';
		if ( ! empty( $comments ) ) {
			// Prime the cache for associated posts. This is copied from \WP_Widget_Recent_Comments::widget().
			$post_ids = array_unique( WP_Functions_Functions::wp_list_pluck( $comments, 'comment_post_ID' ) );
			WP_Post_Functions::_prime_post_caches( $post_ids, strpos( WP_Option_Functions::get_option( 'permalink_structure' ), '%category%' ), false );

			foreach ( $comments as $comment ) {
				$list_items_markup .= '<li class="wp-block-latest-comments__comment">';
				if ( $attributes['displayAvatar'] ) {
					$avatar = get_avatar(
						$comment,
						48,
						'',
						'',
						array(
							'class' => 'wp-block-latest-comments__comment-avatar',
						)
					);
					if ( $avatar ) {
						$list_items_markup .= $avatar;
					}
				}

				$list_items_markup .= '<article>';
				$list_items_markup .= '<footer class="wp-block-latest-comments__comment-meta">';
				$author_url         = WP_Comment_Template_Functions::get_comment_author_url( $comment );
				if ( empty( $author_url ) && ! empty( $comment->user_id ) ) {
					$author_url = WP_Author_Template_Functions::get_author_posts_url( $comment->user_id );
				}

				$author_markup = '';
				if ( $author_url ) {
					$author_markup .= '<a class="wp-block-latest-comments__comment-author" href="' . WP_Formatting_Functions::esc_url( $author_url ) . '">' . WP_Comment_Template_Functions::get_comment_author( $comment ) . '</a>';
				} else {
					$author_markup .= '<span class="wp-block-latest-comments__comment-author">' . WP_Comment_Template_Functions::get_comment_author( $comment ) . '</span>';
				}

				// `_draft_or_post_title` calls `esc_html()` so we don't need to wrap that call in
				// `esc_html`.
				$post_title = '<a class="wp-block-latest-comments__comment-link" href="' . WP_Formatting_Functions::esc_url( WP_Comment_Template_Functions::get_comment_link( $comment ) ) . '">' . WP_Blocks_Latest_Comments_Functions::wp_latest_comments_draft_or_post_title( $comment->comment_post_ID ) . '</a>';

				$list_items_markup .= sprintf(
					/* translators: 1: author name (inside <a> or <span> tag, based on if they have a URL), 2: post title related to this comment */
					__( '%1$s on %2$s' ),
					$author_markup,
					$post_title
				);

				if ( $attributes['displayDate'] ) {
					$list_items_markup .= sprintf(
						'<time datetime="%1$s" class="wp-block-latest-comments__comment-date">%2$s</time>',
						WP_Formatting_Functions::esc_attr( WP_Comment_Template_Functions::get_comment_date( 'c', $comment ) ),
						WP_Functions_Functions::date_i18n( WP_Option_Functions::get_option( 'date_format' ), WP_Comment_Template_Functions::get_comment_date( 'U', $comment ) )
					);
				}
				$list_items_markup .= '</footer>';
				if ( 'full' === $display_content ) {
					$comment_text       = WP_Post_Template_Functions::post_password_required( $comment->comment_post_ID )
						? __( 'Password protected' )
						: WP_Comment_Template_Functions::get_comment_text( $comment );
					$list_items_markup .= '<div class="wp-block-latest-comments__comment-excerpt">' . WP_Formatting_Functions::wpautop( $comment_text ) . '</div>';
				} elseif ( 'excerpt' === $display_content ) {
					$list_items_markup .= '<div class="wp-block-latest-comments__comment-excerpt">' . WP_Formatting_Functions::wpautop( WP_Comment_Template_Functions::get_comment_excerpt( $comment ) ) . '</div>';
				}
				$list_items_markup .= '</article></li>';
			}
		}

		$classnames = array();
		if ( $attributes['displayAvatar'] ) {
			$classnames[] = 'has-avatars';
		}
		if ( $attributes['displayDate'] ) {
			$classnames[] = 'has-dates';
		}
		if ( 'none' !== $display_content ) {
			$classnames[] = 'has-excerpts';
		}
		if ( empty( $comments ) ) {
			$classnames[] = 'no-comments';
		}
		$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => implode( ' ', $classnames ) ) );

		return ! empty( $comments ) ? sprintf(
			'<ol %1$s>%2$s</ol>',
			$wrapper_attributes,
			$list_items_markup
		) : sprintf(
			'<div %1$s>%2$s</div>',
			$wrapper_attributes,
			__( 'No comments to show.' )
		);
	}

	/** @see register_block_core_latest_comments() */
	public static function register_block_core_latest_comments() {
		WP_Blocks_Functions::register_block_type_from_metadata(
			__DIR__ . '/latest-comments',
			array(
				'render_callback' => 'render_block_core_latest_comments',
			)
		);
	}
}
