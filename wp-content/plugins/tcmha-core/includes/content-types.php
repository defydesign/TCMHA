<?php
/**
 * Content types, from the approved content model (Dec 2026).
 *
 * Organization, Service, and Location are linked records: a service belongs to one organization
 * and is offered at any number of locations. An organization is listed in Find Help only when it
 * has a published service, and in the member directory only when "Alliance member" is on.
 *
 * Fields are in fields.php, tags in taxonomies.php.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register custom post types.
 */
function tcmha_register_content_types() {
	$org_menu = 'edit.php?post_type=tcmha_organization';
	$full     = array( 'title', 'editor', 'thumbnail', 'excerpt', 'revisions', 'custom-fields' );

	$types = array(
		'tcmha_organization' => array(
			'singular' => __( 'Organization', 'tcmha' ),
			'plural'   => __( 'Organizations', 'tcmha' ),
			'supports' => $full,
			'args'     => array(
				'menu_icon'   => 'dashicons-groups',
				// No archive: Find Help and Alliance Members are pages that list these.
				'has_archive' => false,
				'rewrite'     => array(
					'slug'       => 'find-help',
					'with_front' => false,
				),
			),
		),
		'tcmha_service'      => array(
			'singular' => __( 'Service', 'tcmha' ),
			'plural'   => __( 'Services', 'tcmha' ),
			'supports' => $full,
			'args'     => array(
				'menu_icon'          => 'dashicons-heart',
				// Shown in lists and on the organization's profile, not on pages of their own.
				'has_archive'        => false,
				'publicly_queryable' => false,
				'show_in_nav_menus'  => true,
				'rewrite'            => false,
			),
		),
		'tcmha_location'     => array(
			'singular' => __( 'Location', 'tcmha' ),
			'plural'   => __( 'Locations', 'tcmha' ),
			'supports' => array( 'title', 'revisions', 'custom-fields' ),
			'args'     => array(
				'show_in_menu'        => $org_menu,
				'has_archive'         => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_in_nav_menus'   => true,
				'rewrite'             => false,
			),
		),
		'tcmha_event'        => array(
			'singular' => __( 'Event', 'tcmha' ),
			'plural'   => __( 'Events', 'tcmha' ),
			'supports' => $full,
			'args'     => array(
				'menu_icon'   => 'dashicons-calendar-alt',
				'has_archive' => false, // The Events page lists these.
				'rewrite'     => array(
					'slug'       => 'events',
					'with_front' => false,
				),
			),
		),
		'tcmha_resource'     => array(
			'singular' => __( 'Learn item', 'tcmha' ),
			'plural'   => __( 'Learn items', 'tcmha' ),
			'supports' => $full,
			'args'     => array(
				'menu_icon' => 'dashicons-book-alt',
				'rewrite'   => array( 'slug' => 'resources' ),
			),
		),
		'tcmha_glossary'     => array(
			'singular' => __( 'Glossary Term', 'tcmha' ),
			'plural'   => __( 'Glossary', 'tcmha' ),
			'supports' => array( 'title', 'editor', 'revisions', 'custom-fields' ),
			'args'     => array(
				'menu_icon' => 'dashicons-editor-help',
				'rewrite'   => array( 'slug' => 'glossary' ),
			),
		),
		// Someone's report that a listing is wrong. Never public, and not in the REST API.
		'tcmha_correction'   => array(
			'singular' => __( 'Correction', 'tcmha' ),
			'plural'   => __( 'Corrections', 'tcmha' ),
			'supports' => array( 'title' ),
			'args'     => array(
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => $org_menu,
				'show_in_rest' => false,
				'has_archive'  => false,
				'rewrite'      => false,
			),
		),
	);

	foreach ( $types as $post_type => $t ) {
		register_post_type(
			$post_type,
			array_merge(
				array(
					'labels'       => array(
						'name'          => $t['plural'],
						'singular_name' => $t['singular'],
						/* translators: %s: content type name. */
						'add_new'       => sprintf( __( 'Add %s', 'tcmha' ), $t['singular'] ),
						/* translators: %s: content type name, plural. */
						'search_items'  => sprintf( __( 'Search %s', 'tcmha' ), $t['plural'] ),
						/* translators: %s: content type name. */
						'add_new_item'  => sprintf( __( 'Add %s', 'tcmha' ), $t['singular'] ),
						/* translators: %s: content type name. */
						'edit_item'     => sprintf( __( 'Edit %s', 'tcmha' ), $t['singular'] ),
					),
					'public'       => true,
					'has_archive'  => true,
					'show_in_rest' => true,
					'map_meta_cap' => true,
					'supports'     => $t['supports'],
				),
				$t['args']
			)
		);
	}
}
add_action( 'init', 'tcmha_register_content_types' );

/*
 * Organizations live at /find-help/<name>/ and events at /events/<name>/, next to real pages such
 * as /find-help/guide/. When a page has that address, show the page.
 */
add_filter(
	'request',
	static function ( $vars ) {
		$bases = array(
			'tcmha_organization' => 'find-help',
			'tcmha_event'        => 'events',
		);
		foreach ( $bases as $post_type => $base ) {
			if ( empty( $vars[ $post_type ] ) || ! is_string( $vars[ $post_type ] ) ) {
				continue;
			}
			$path = $base . '/' . $vars[ $post_type ];
			$page = get_page_by_path( $path );
			if ( $page instanceof WP_Post ) {
				unset( $vars[ $post_type ], $vars['post_type'], $vars['name'] );
				$vars['pagename'] = $path;
			}
		}
		return $vars;
	}
);

/*
 * Services and locations have no page of their own, so their links go to the organization.
 */
add_filter(
	'post_type_link',
	static function ( $link, $post ) {
		if ( ! in_array( $post->post_type, array( 'tcmha_service', 'tcmha_location' ), true ) ) {
			return $link;
		}
		$organization = (int) get_post_meta( $post->ID, 'tcmha_organization', true );
		if ( ! $organization || 'tcmha_organization' !== get_post_type( $organization ) ) {
			return $link;
		}
		return get_permalink( $organization ) . '#' . str_replace( 'tcmha_', '', $post->post_type ) . '-' . $post->ID;
	},
	10,
	2
);

/**
 * Keep only valid YYYY-MM-DD dates.
 *
 * @param mixed $value Raw value.
 * @return string
 */
function tcmha_sanitize_date( $value ) {
	$value = sanitize_text_field( (string) $value );
	return preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
}
