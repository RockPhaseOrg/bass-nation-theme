<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

/**
 * Resolve the different values WordPress plugins pass to get_avatar().
 */
function bn_minnit_get_avatar_user( $id_or_email ) {
	if ( $id_or_email instanceof WP_User ) {
		return $id_or_email;
	}

	if ( is_numeric( $id_or_email ) ) {
		return get_user_by( 'id', $id_or_email );
	}

	if ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		return get_user_by( 'email', $id_or_email );
	}

	if ( is_object( $id_or_email ) ) {
		if ( $id_or_email instanceof WP_Post ) {
			return get_user_by( 'id', $id_or_email->post_author );
		}

		if ( $id_or_email instanceof WP_Comment ) {
			if ( ! empty( $id_or_email->user_id ) ) {
				return get_user_by( 'id', $id_or_email->user_id );
			}

			return ! empty( $id_or_email->comment_author_email ) ? get_user_by( 'email', $id_or_email->comment_author_email ) : false;
		}

		if ( ! empty( $id_or_email->user_id ) ) {
			return get_user_by( 'id', $id_or_email->user_id );
		}

		if ( ! empty( $id_or_email->comment_ID ) ) {
			$comment = get_comment( $id_or_email );
			return $comment ? bn_minnit_get_avatar_user( $comment ) : false;
		}

		if ( ! empty( $id_or_email->comment_author_email ) && is_email( $id_or_email->comment_author_email ) ) {
			return get_user_by( 'email', $id_or_email->comment_author_email );
		}
	}

	return false;
}

/**
 * Find the site's saved profile image URL for Minnit.
 */
function bn_minnit_get_custom_avatar_url( $id_or_email, $size = 96 ) {
	global $blog_id, $wpdb;

	$user = bn_minnit_get_avatar_user( $id_or_email );

	if ( ! $user ) {
		return '';
	}

	$basic_avatar = get_user_meta( $user->ID, 'basic_user_avatar', true );

	if ( is_array( $basic_avatar ) ) {
		if ( ! empty( $basic_avatar[ $size ] ) ) {
			return esc_url_raw( $basic_avatar[ $size ] );
		}

		if ( ! empty( $basic_avatar['full'] ) ) {
			return esc_url_raw( $basic_avatar['full'] );
		}

		ksort( $basic_avatar, SORT_NUMERIC );

		foreach ( array_reverse( $basic_avatar, true ) as $avatar_url ) {
			if ( ! empty( $avatar_url ) ) {
				return esc_url_raw( $avatar_url );
			}
		}
	}

	$avatar_meta_keys = array(
		$wpdb->get_blog_prefix( $blog_id ) . 'user_avatar',
		'user_avatar',
		'wp_user_avatar',
		'user-photo',
	);

	foreach ( $avatar_meta_keys as $meta_key ) {
		$avatar_id_or_url = get_user_meta( $user->ID, $meta_key, true );

		if ( empty( $avatar_id_or_url ) ) {
			continue;
		}

		if ( filter_var( $avatar_id_or_url, FILTER_VALIDATE_URL ) ) {
			return esc_url_raw( $avatar_id_or_url );
		}

		if ( is_numeric( $avatar_id_or_url ) ) {
			$avatar_url = wp_get_attachment_image_url( (int) $avatar_id_or_url, array( (int) $size, (int) $size ) );

			if ( ! $avatar_url ) {
				$avatar_url = wp_get_attachment_url( (int) $avatar_id_or_url );
			}

			if ( $avatar_url ) {
				return esc_url_raw( $avatar_url );
			}
		}
	}

	if ( function_exists( 'get_wp_user_avatar_src' ) && function_exists( 'has_wp_user_avatar' ) && has_wp_user_avatar( $user->ID ) ) {
		$avatar_url = get_wp_user_avatar_src( $user->ID, $size );

		if ( $avatar_url ) {
			return esc_url_raw( $avatar_url );
		}
	}

	return '';
}

/**
 * Override avatar URLs returned by get_avatar_url().
 */
add_filter( 'get_avatar_url', function ( $url, $id_or_email, $args ) {
	$size       = ! empty( $args['size'] ) ? (int) $args['size'] : 96;
	$avatar_url = bn_minnit_get_custom_avatar_url( $id_or_email, $size );

	return $avatar_url ? $avatar_url : $url;
}, 99, 3 );

/**
 * Override avatar data used internally by get_avatar() and get_avatar_url().
 */
add_filter( 'pre_get_avatar_data', function ( $pre_args, $id_or_email, $args = array() ) {
	if ( empty( $args ) && is_array( $pre_args ) ) {
		$args = $pre_args;
	}

	$size       = ! empty( $args['size'] ) ? (int) $args['size'] : 96;
	$avatar_url = bn_minnit_get_custom_avatar_url( $id_or_email, $size );

	if ( $avatar_url ) {
		$args['url']          = $avatar_url;
		$args['found_avatar'] = true;
		$pre_args             = $args;
	}

	return $pre_args;
}, 99, 3 );

/**
 * Replace avatar <img> output when a plugin uses get_avatar().
 */
add_filter( 'get_avatar', function ( $avatar, $id_or_email, $size, $default, $alt, $args ) {
	$avatar_url = bn_minnit_get_custom_avatar_url( $id_or_email, $size );

	if ( $avatar_url ) {
		$avatar = sprintf(
			'<img alt="%s" src="%s" class="avatar avatar-%d photo minnit-chat-avatar" height="%d" width="%d" />',
			esc_attr( $alt ),
			esc_url( $avatar_url ),
			(int) $size,
			(int) $size,
			(int) $size
		);
	}

	return $avatar;
}, 99, 6 );
