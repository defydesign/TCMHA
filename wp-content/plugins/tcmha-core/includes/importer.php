<?php
/**
 * Import records converted from the old website, as unpublished drafts.
 *
 * Administrators only, and only before launch (while the visitor gate is on). The records are sent
 * by tools/import-records.py from a file kept outside this public repository.
 *
 * - Each record has a stable key, so running an import again updates instead of duplicating.
 * - Anything staff have edited, published, or put in the trash since the import is left alone.
 * - Everything carries its batch name, pictures and new tags too, so an import can be undone.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

const TCMHA_IMPORT_KEY      = '_tcmha_import_key';
const TCMHA_IMPORT_BATCH    = '_tcmha_import_batch';
const TCMHA_IMPORT_HASH     = '_tcmha_import_hash';
const TCMHA_IMPORT_MODIFIED = '_tcmha_import_modified';
const TCMHA_IMPORT_IMAGE    = '_tcmha_import_image_url';

/**
 * How each kind of record maps to a content type.
 *
 * @return array<string, array>
 */
function tcmha_import_kinds() {
	return array(
		'organizations' => array(
			'post_type' => 'tcmha_organization',
			'title'     => 'name',
			'content'   => 'about',
			'image'     => 'logo_url',
			'fields'    => array(
				'tcmha_alliance_member'    => 'alliance_member',
				'tcmha_sector'             => 'sector',
				'tcmha_website'            => 'website',
				'tcmha_phone'              => 'phone',
				'tcmha_email'              => 'email',
				'tcmha_facebook'           => 'facebook',
				'tcmha_instagram'          => 'instagram',
				'tcmha_twitter'            => 'twitter',
				'tcmha_linkedin'           => 'linkedin',
				'tcmha_tiktok'             => 'tiktok',
				'tcmha_youtube'            => 'youtube',
				'tcmha_last_verified'      => 'last_verified',
				'_tcmha_member_contact'    => 'member_contact_private',
				'_tcmha_secondary_contact' => 'secondary_contact_private',
				'_tcmha_check_notes'       => 'check_notes',
				'_tcmha_live_url'          => 'live_url',
				'_tcmha_live_edited'       => 'last_edited_live',
			),
			'terms'     => array(
				'tcmha_topic'    => 'topic',
				'tcmha_audience' => 'audience',
				'tcmha_area'     => 'area',
			),
		),
		'locations'     => array(
			'post_type' => 'tcmha_location',
			'title'     => 'title',
			'fields'    => array(
				'tcmha_address_1' => 'address_1',
				'tcmha_address_2' => 'address_2',
				'tcmha_city'      => 'city',
				'tcmha_state'     => 'state',
				'tcmha_zip'       => 'zip',
				'tcmha_map_link'  => 'map_link',
			),
			'links'     => array( 'tcmha_organization' => 'organization' ),
			'terms'     => array( 'tcmha_area' => 'area' ),
		),
		'services'      => array(
			'post_type' => 'tcmha_service',
			'title'     => 'name',
			'content'   => 'description',
			'fields'    => array(
				'tcmha_second_phone'  => 'second_phone',
				'tcmha_practitioners' => 'practitioners',
			),
			'links'     => array(
				'tcmha_organization' => 'organization',
				'tcmha_locations'    => 'locations',
			),
			'terms'     => array(
				'tcmha_topic'        => 'topic',
				'tcmha_audience'     => 'audience',
				'tcmha_service_type' => 'service_type',
				'tcmha_area'         => 'area',
				'tcmha_access'       => 'access',
				'tcmha_cost'         => 'cost',
				'tcmha_language'     => 'language',
				'tcmha_urgency'      => 'urgency',
				'tcmha_insurance'    => 'insurance_accepted',
				'tcmha_specialty'    => 'specialties',
			),
		),
		'stories'       => array(
			'post_type' => 'tcmha_resource',
			'title'     => 'title',
			'excerpt'   => 'summary',
			'content'   => 'body',
			'image'     => 'image_url',
			'fields'    => array(
				'tcmha_video_url'   => 'video_url',
				'tcmha_credit_date' => 'date',
				'_tcmha_live_url'   => 'live_url',
			),
			'terms'     => array(
				'tcmha_format'     => 'format',
				'tcmha_collection' => 'collection',
			),
		),
	);
}

/**
 * Administrators, before launch.
 *
 * @return bool
 */
function tcmha_import_allowed() {
	return current_user_can( 'manage_options' ) && tcmha_visitor_gate_enabled();
}

add_action(
	'rest_api_init',
	static function () {
		$batch = array(
			'type'     => 'string',
			'required' => true,
			'pattern'  => '^[a-z0-9-]{3,60}$',
		);
		register_rest_route(
			'tcmha/v1',
			'/import',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => 'tcmha_import_request',
					'permission_callback' => 'tcmha_import_allowed',
					'args'                => array(
						'batch'   => $batch,
						'kind'    => array(
							'type'     => 'string',
							'required' => true,
							'enum'     => array_keys( tcmha_import_kinds() ),
						),
						'records' => array(
							'type'     => 'array',
							'required' => true,
							'maxItems' => 20,
							'items'    => array( 'type' => 'object' ),
						),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => 'tcmha_import_undo',
					'permission_callback' => 'tcmha_import_allowed',
					'args'                => array(
						'batch'   => $batch,
						'dry_run' => array(
							'type'    => 'boolean',
							'default' => true,
						),
					),
				),
			)
		);
	}
);

/**
 * Import up to 20 records of one kind.
 *
 * @param WP_REST_Request $request Request.
 * @return array
 */
function tcmha_import_request( $request ) {
	$kind    = tcmha_import_kinds()[ $request['kind'] ];
	$results = array();
	foreach ( $request['records'] as $record ) {
		$results[] = tcmha_import_record( $kind, $record, $request['batch'] );
	}
	return array( 'results' => $results );
}

/**
 * Find an imported post by its key, in the trash too.
 *
 * @param string $key Record key.
 * @return WP_Post|null
 */
function tcmha_import_find( $key ) {
	$found = get_posts(
		array(
			'post_type'      => array_unique( array_column( tcmha_import_kinds(), 'post_type' ) ),
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'posts_per_page' => 1,
			'meta_key'       => TCMHA_IMPORT_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $key, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $found[0] ?? null;
}

/**
 * Whether an imported post is still exactly as the import left it.
 *
 * @param WP_Post $post Post.
 * @return bool
 */
function tcmha_import_untouched( $post ) {
	return 'draft' === $post->post_status && get_post_meta( $post->ID, TCMHA_IMPORT_MODIFIED, true ) === $post->post_modified;
}

/**
 * Add or update one record.
 *
 * @param array  $kind   Mapping from tcmha_import_kinds().
 * @param array  $record Record.
 * @param string $batch  Batch name.
 * @return array{key: string, id: int, status: string, warnings: string[]}
 */
function tcmha_import_record( $kind, $record, $batch ) {
	$key    = sanitize_key( $record['key'] ?? '' );
	$title  = sanitize_text_field( $record[ $kind['title'] ] ?? '' );
	$result = array(
		'key'      => $key,
		'id'       => 0,
		'status'   => 'error',
		'warnings' => array(),
	);
	if ( '' === $key || '' === $title ) {
		$result['warnings'][] = 'No key or name.';
		return $result;
	}

	// Links first: a record that points at something missing is not saved.
	$links = array();
	foreach ( $kind['links'] ?? array() as $meta_key => $from ) {
		$ids = array();
		foreach ( array_filter( (array) ( $record[ $from ] ?? array() ) ) as $linked_key ) {
			$linked = tcmha_import_find( sanitize_key( $linked_key ) );
			if ( ! $linked ) {
				$result['warnings'][] = 'Not imported yet: ' . sanitize_key( $linked_key );
				return $result;
			}
			$ids[] = $linked->ID;
		}
		$links[ $meta_key ] = $ids;
	}

	$hash = md5( (string) wp_json_encode( array( $kind, $record, $links ) ) );
	$old  = tcmha_import_find( $key );
	if ( $old ) {
		$result['id'] = $old->ID;
		if ( ! tcmha_import_untouched( $old ) ) {
			$result['status'] = 'kept'; // Staff changed it. Theirs wins.
			return $result;
		}
		if ( get_post_meta( $old->ID, TCMHA_IMPORT_HASH, true ) === $hash ) {
			$result['status'] = 'unchanged';
			return $result;
		}
	}

	$post = array(
		'post_type'    => $kind['post_type'],
		'post_status'  => 'draft',
		'post_title'   => $title,
		'post_content' => tcmha_import_blocks( $record[ $kind['content'] ?? '' ] ?? '' ),
		'post_excerpt' => wp_kses_post( $record[ $kind['excerpt'] ?? '' ] ?? '' ),
	);
	if ( $old ) {
		$post['ID'] = $old->ID;
	}
	$id = $old ? wp_update_post( wp_slash( $post ), true ) : wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $id ) ) {
		$result['warnings'][] = $id->get_error_message();
		return $result;
	}
	$result['id'] = $id;
	// Until the end, so a run that stops halfway is picked up again and can be undone.
	update_post_meta( $id, TCMHA_IMPORT_KEY, $key );
	update_post_meta( $id, TCMHA_IMPORT_BATCH, $batch );
	update_post_meta( $id, TCMHA_IMPORT_MODIFIED, get_post( $id )->post_modified );
	delete_post_meta( $id, TCMHA_IMPORT_HASH );

	$fields = tcmha_fields()[ $kind['post_type'] ];
	foreach ( $kind['fields'] as $meta_key => $from ) {
		$value = $record[ $from ] ?? '';
		tcmha_save_field( $id, $meta_key, $value, $fields[ $meta_key ] );
		if ( '' !== $value && 'bool' !== $fields[ $meta_key ]['type'] && '' === (string) get_post_meta( $id, $meta_key, true ) ) {
			$result['warnings'][] = $from . ' is not a valid value and was left out.';
		}
	}
	if ( isset( $fields['tcmha_source'] ) ) {
		tcmha_save_field( $id, 'tcmha_source', 'tcmha', $fields['tcmha_source'] );
	}
	foreach ( $links as $meta_key => $ids ) {
		tcmha_save_field( $id, $meta_key, 'posts' === $fields[ $meta_key ]['type'] ? $ids : ( $ids[0] ?? 0 ), $fields[ $meta_key ] );
	}

	foreach ( $kind['terms'] as $taxonomy => $from ) {
		$term_ids = array();
		foreach ( array_filter( (array) ( $record[ $from ] ?? array() ) ) as $name ) {
			$name = sanitize_text_field( $name );
			$term = get_term_by( 'name', $name, $taxonomy );
			if ( $term ) {
				$term_ids[] = (int) $term->term_id;
				continue;
			}
			// Plans and specialties come from the records. The shared tags are set by people.
			$new = in_array( $taxonomy, array( 'tcmha_insurance', 'tcmha_specialty' ), true ) ? wp_insert_term( $name, $taxonomy ) : null;
			if ( is_array( $new ) ) {
				add_term_meta( $new['term_id'], TCMHA_IMPORT_BATCH, $batch, true );
				$term_ids[] = (int) $new['term_id'];
			} else {
				$result['warnings'][] = 'No tag named "' . $name . '".';
			}
		}
		wp_set_object_terms( $id, $term_ids, $taxonomy );
	}

	$image_ok = true;
	$image    = esc_url_raw( $record[ $kind['image'] ?? '' ] ?? '' );
	if ( $image ) {
		$attachment = tcmha_import_image( $image, $id, $title, $batch );
		if ( is_wp_error( $attachment ) ) {
			$image_ok             = false;
			$result['warnings'][] = 'Picture not added: ' . $attachment->get_error_message();
		} else {
			set_post_thumbnail( $id, $attachment );
		}
	}

	// Without its picture a record is not finished, so the next run tries again.
	if ( $image_ok ) {
		update_post_meta( $id, TCMHA_IMPORT_HASH, $hash );
	}
	$result['status'] = $old ? 'updated' : 'added';
	return $result;
}

/**
 * Plain text, or text with simple HTML, as paragraph blocks.
 *
 * @param string $text Text.
 * @return string
 */
function tcmha_import_blocks( $text ) {
	$html = trim( wpautop( wp_kses_post( trim( (string) $text ) ) ) );
	if ( '' === $html ) {
		return '';
	}
	// Anything other than paragraphs is left as it is, for the editor's Classic block.
	if ( preg_match( '#<(?!/?(?:p|br|strong|em|b|i|a)\b)#i', $html ) ) {
		return $html;
	}
	return preg_replace( '#<p>(.*?)</p>#s', "<!-- wp:paragraph -->\n<p>$1</p>\n<!-- /wp:paragraph -->\n", $html );
}

/**
 * Copy a picture from the old website into the media library, once.
 *
 * @param string $url     Picture address.
 * @param int    $post_id Post it belongs to.
 * @param string $alt     Description.
 * @param string $batch   Batch name.
 * @return int|WP_Error Attachment ID.
 */
function tcmha_import_image( $url, $post_id, $alt, $batch ) {
	if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || 'tcmha.org' !== wp_parse_url( $url, PHP_URL_HOST ) ) {
		return new WP_Error( 'tcmha_import_host', 'Pictures can only come from tcmha.org.' );
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => TCMHA_IMPORT_IMAGE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	if ( $existing ) {
		return $existing[0];
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = download_url( $url, 30 );
	if ( is_wp_error( $tmp ) ) {
		return $tmp;
	}
	$id = media_handle_sideload(
		array(
			'name'     => sanitize_file_name( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ),
			'tmp_name' => $tmp,
		),
		$post_id,
		$alt
	);
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $tmp );
		return $id;
	}
	update_post_meta( $id, TCMHA_IMPORT_IMAGE, $url );
	update_post_meta( $id, TCMHA_IMPORT_BATCH, $batch );
	update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
	return $id;
}

/**
 * Remove an import: drafts nobody has changed, then the pictures and tags only they used.
 * Works in steps of 40. Call it until "remaining" is 0.
 *
 * @param WP_REST_Request $request Request.
 * @return array
 */
function tcmha_import_undo( $request ) {
	$query = array(
		'posts_per_page' => -1,
		'meta_key'       => TCMHA_IMPORT_BATCH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'meta_value'     => $request['batch'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
	);
	$posts = get_posts(
		$query + array(
			'post_type'   => array_unique( array_column( tcmha_import_kinds(), 'post_type' ) ),
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
		)
	);
	$remove = array_filter( $posts, 'tcmha_import_untouched' );
	$kept   = array_diff( wp_list_pluck( $posts, 'ID' ), wp_list_pluck( $remove, 'ID' ) );

	// Don't pull an organization or location out from under something staff kept.
	foreach ( $kept as $id ) {
		$needs  = array_merge( get_post_meta( $id, 'tcmha_organization' ), get_post_meta( $id, 'tcmha_locations' ) );
		$remove = array_filter( $remove, static fn( $post ) => ! in_array( (string) $post->ID, $needs, true ) );
	}
	$used    = array_filter( array_map( 'get_post_thumbnail_id', array_diff( wp_list_pluck( $posts, 'ID' ), wp_list_pluck( $remove, 'ID' ) ) ) );
	$images  = array_diff(
		get_posts(
			$query + array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'fields'      => 'ids',
			)
		),
		$used
	);
	$targets = array_merge( wp_list_pluck( $remove, 'ID' ), $images );
	$summary = array(
		'records' => count( $remove ),
		'images'  => count( $images ),
		'kept'    => count( $posts ) - count( $remove ),
	);
	if ( $request['dry_run'] ) {
		return array( 'dry_run' => true ) + $summary;
	}

	foreach ( array_slice( $targets, 0, 40 ) as $id ) {
		'attachment' === get_post_type( $id ) ? wp_delete_attachment( $id, true ) : wp_delete_post( $id, true );
	}
	$remaining = max( 0, count( $targets ) - 40 );

	if ( 0 === $remaining ) {
		foreach ( array( 'tcmha_insurance', 'tcmha_specialty' ) as $taxonomy ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $taxonomy,
					'hide_empty' => false,
					'fields'     => 'ids',
					'meta_key'   => TCMHA_IMPORT_BATCH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value' => $request['batch'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			foreach ( $terms as $term_id ) {
				if ( ! get_objects_in_term( $term_id, $taxonomy ) ) {
					wp_delete_term( $term_id, $taxonomy );
				}
			}
		}
	}
	return array( 'remaining' => $remaining ) + $summary;
}
