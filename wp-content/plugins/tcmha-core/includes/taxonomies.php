<?php
/**
 * Shared tags: content is tagged once and every page pulls by tag, so related content appears
 * across pages without duplication.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register shared taxonomies.
 */
function tcmha_register_taxonomies() {
	$org      = 'tcmha_organization';
	$service  = 'tcmha_service';
	$location = 'tcmha_location';
	$event    = 'tcmha_event';
	$resource = 'tcmha_resource';
	$glossary = 'tcmha_glossary';

	// Plural, singular, address, has levels, content types.
	$taxonomies = array(
		// Topic's top level is the need areas on Find Help. The names are suggested, not final.
		'tcmha_topic'        => array( __( 'Topics', 'tcmha' ), __( 'Topic', 'tcmha' ), 'topic', true, array( $org, $service, $event, $resource, $glossary, 'post' ) ),
		'tcmha_audience'     => array( __( 'Audiences', 'tcmha' ), __( 'Audience', 'tcmha' ), 'audience', true, array( $org, $service, $event, $resource, 'post' ) ),
		'tcmha_service_type' => array( __( 'Service Types', 'tcmha' ), __( 'Service Type', 'tcmha' ), 'service-type', true, array( $service ) ),
		// "Area", not "Location": Location is a content type.
		'tcmha_area'         => array( __( 'Areas', 'tcmha' ), __( 'Area', 'tcmha' ), 'area', true, array( $org, $service, $location, $event ) ),
		'tcmha_access'       => array( __( 'Access Types', 'tcmha' ), __( 'Access Type', 'tcmha' ), 'access', false, array( $service, $event ) ),
		'tcmha_cost'         => array( __( 'Costs', 'tcmha' ), __( 'Cost', 'tcmha' ), 'cost', false, array( $service, $event ) ),
		'tcmha_language'     => array( __( 'Languages', 'tcmha' ), __( 'Language', 'tcmha' ), 'language', false, array( $service, $event, $resource ) ),
		'tcmha_urgency'      => array( __( 'Urgency', 'tcmha' ), __( 'Urgency', 'tcmha' ), 'urgency', false, array( $service ) ),
		'tcmha_format'       => array( __( 'Formats', 'tcmha' ), __( 'Format', 'tcmha' ), 'format', false, array( $service, $event, $resource ) ),
		// Lists on a service that people can filter by. No address of their own.
		'tcmha_insurance'    => array( __( 'Insurance accepted', 'tcmha' ), __( 'Insurance plan', 'tcmha' ), false, false, array( $service ) ),
		'tcmha_specialty'    => array( __( 'Specialties', 'tcmha' ), __( 'Specialty', 'tcmha' ), false, false, array( $service ) ),
	);

	foreach ( $taxonomies as $taxonomy => list( $plural, $singular, $slug, $hierarchical, $objects ) ) {
		register_taxonomy(
			$taxonomy,
			apply_filters( 'tcmha_taxonomy_objects', $objects, $taxonomy ),
			array(
				'labels'             => array(
					'name'          => $plural,
					'singular_name' => $singular,
				),
				'hierarchical'       => $hierarchical,
				'public'             => true,
				'publicly_queryable' => (bool) $slug,
				'show_in_rest'       => true,
				'show_admin_column'  => in_array( $taxonomy, array( 'tcmha_topic', 'tcmha_audience', 'tcmha_service_type', 'tcmha_area' ), true ),
				'rewrite'            => $slug ? array( 'slug' => $slug ) : false,
			)
		);
	}

	// Staff-only marks, such as "EPIC deliverable", for tracking and grant reports. Never shown.
	register_taxonomy(
		'tcmha_collection',
		array( $org, $service, $event, $resource, $glossary, 'page' ),
		array(
			'labels'                => array(
				'name'          => __( 'Collections (staff only)', 'tcmha' ),
				'singular_name' => __( 'Collection', 'tcmha' ),
			),
			'hierarchical'          => true, // For checkboxes on the edit screen.
			'public'                => false,
			'show_ui'               => true,
			'show_admin_column'     => true,
			'show_in_rest'          => true,
			'rest_controller_class' => 'TCMHA_Staff_Terms_Controller',
			'rewrite'               => false,
		)
	);
}
add_action( 'init', 'tcmha_register_taxonomies' );

/*
 * The edit screen needs collections in the REST API. Keep them from everyone else.
 * The class is declared on demand because WordPress loads its parent class late.
 */
spl_autoload_register(
	static function ( $class_name ) {
		if ( 'TCMHA_Staff_Terms_Controller' === $class_name ) {
			require_once TCMHA_CORE_DIR . 'includes/class-tcmha-staff-terms-controller.php';
		}
	}
);

add_action(
	'rest_api_init',
	static function () {
		foreach ( get_taxonomy( 'tcmha_collection' )->object_type as $post_type ) {
			add_filter(
				'rest_prepare_' . $post_type,
				static function ( $response ) {
					if ( ! current_user_can( 'edit_posts' ) ) {
						$data = $response->get_data();
						unset( $data['tcmha_collection'] );
						$response->set_data( $data );
						// Drop the class names and link that would name the collection.
						if ( isset( $data['class_list'] ) ) {
							$data['class_list'] = array_values( array_filter( $data['class_list'], static fn( $name ) => ! str_starts_with( $name, 'tcmha_collection-' ) ) );
							$response->set_data( $data );
						}
					}
					return $response;
				}
			);
			add_filter(
				'rest_' . $post_type . '_query',
				static function ( $args, $request ) {
					if ( ! current_user_can( 'edit_posts' ) && ( $request['tcmha_collection'] || $request['tcmha_collection_exclude'] ) ) {
						$args['post__in'] = array( 0 );
					}
					return $args;
				},
				10,
				2
			);
		}
	}
);

// WordPress adds a class for every tag to a post's wrapper. Leave collections out.
add_filter(
	'post_class',
	static fn( $classes ) => array_values( array_filter( $classes, static fn( $name ) => ! str_starts_with( $name, 'tcmha_collection-' ) ) )
);
