<?php
/**
 * REST route for creating a news item from the front-end editor.
 *
 *   POST /kriswebb/v1/news   { title, excerpt, content, categories[], status }
 *
 * The item is an ordinary post. Everything is sanitized here, whatever the client sent.
 *
 * @package Kriswebb
 */

namespace Kriswebb\Editor;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class NewsController {

	public static function register(): void {
		register_rest_route(
			RestController::ROUTE_NAMESPACE,
			'/news',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => static fn () => current_user_can( 'edit_posts' ),
				'callback'            => array( self::class, 'create' ),
			)
		);
	}

	public static function create( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$title = \Kriswebb\Fields\Sanitize::text( $request['title'] ?? '' );
		if ( '' === $title ) {
			return new WP_Error( 'kriswebb_no_title', __( 'The news item needs a heading.', 'kriswebb' ), array( 'status' => 400 ) );
		}

		// Someone who may not publish saves a draft, whatever was asked for.
		$status = 'publish' === ( $request['status'] ?? '' ) && current_user_can( 'publish_posts' ) ? 'publish' : 'draft';

		$categories = array();
		foreach ( (array) ( $request['categories'] ?? array() ) as $id ) {
			if ( is_scalar( $id ) && term_exists( (int) $id, 'category' ) ) {
				$categories[] = (int) $id;
			}
		}

		$id = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => $status,
				'post_title'    => $title,
				'post_excerpt'  => sanitize_textarea_field( wp_specialchars_decode( (string) ( $request['excerpt'] ?? '' ), ENT_QUOTES ) ),
				'post_content'  => PostContent::fromHtml( (string) ( $request['content'] ?? '' ) ),
				'post_category' => $categories,
			),
			true
		);
		if ( $id instanceof WP_Error ) {
			return $id;
		}

		return new WP_REST_Response(
			array(
				'id'      => $id,
				'status'  => $status,
				'url'     => (string) get_permalink( $id ),
				'editUrl' => (string) get_edit_post_link( $id, 'raw' ),
			),
			201
		);
	}
}
