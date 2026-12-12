<?php
/**
 * Taxonomy administration notices.
 *
 * @package WordPress
 * @subpackage Administration
 * @since 4.4.0
 */

class WP_Admin_Term_Messages {
	public static function all() {
		$messages = array();
		// 0 = unused. Messages start at index 1.
		$messages['_item'] = array(
			0 => '',
			1 => __( 'Item added.' ),
			2 => __( 'Item deleted.' ),
			3 => __( 'Item updated.' ),
			4 => __( 'Item not added.' ),
			5 => __( 'Item not updated.' ),
			6 => __( 'Items deleted.' ),
		);

		$messages['category'] = array(
			0 => '',
			1 => __( 'Category added.' ),
			2 => __( 'Category deleted.' ),
			3 => __( 'Category updated.' ),
			4 => __( 'Category not added.' ),
			5 => __( 'Category not updated.' ),
			6 => __( 'Categories deleted.' ),
		);

		$messages['post_tag'] = array(
			0 => '',
			1 => __( 'Tag added.' ),
			2 => __( 'Tag deleted.' ),
			3 => __( 'Tag updated.' ),
			4 => __( 'Tag not added.' ),
			5 => __( 'Tag not updated.' ),
			6 => __( 'Tags deleted.' ),
		);

		/**
		 * Filters the messages displayed when a tag is updated.
		 *
		 * @since 3.7.0
		 *
		 * @param array[] $messages Array of arrays of messages to be displayed, keyed by taxonomy name.
		 */
		return apply_filters( 'term_updated_messages', $messages );
	}

	public static function for_request( $taxonomy, $requested_message ) {
		$messages = self::all();
		$message = false;
		if ( (int) $requested_message ) {
			$msg = (int) $requested_message;
			if ( isset( $messages[ $taxonomy ][ $msg ] ) ) {
				$message = $messages[ $taxonomy ][ $msg ];
			} elseif ( ! isset( $messages[ $taxonomy ] ) && isset( $messages['_item'][ $msg ] ) ) {
				$message = $messages['_item'][ $msg ];
			}
		}

		return $message;
	}
}
