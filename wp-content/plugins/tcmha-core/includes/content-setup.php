<?php
/**
 * One-time setup for the content model: move old Provider records to Organization, add the
 * starter tags, and refresh addresses.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

// Bump when content types or addresses change, so this runs again once. Starter tags are only
// added the first time, so tags staff rename or delete stay that way.
const TCMHA_CONTENT_SETUP_VERSION = '1';

/**
 * Starter tags. A nested list is a parent with its children. A first pass, not final.
 *
 * @return array<string, array>
 */
function tcmha_starter_terms() {
	return array(
		'tcmha_topic'        => array(
			'Mental health'       => array( 'Stress and anxiety', 'Depression and mood', 'Suicide prevention', 'Trauma', 'Grief and loss' ),
			'Alcohol and drugs'   => array( 'Alcohol', 'Drugs and opioids', 'Vaping and tobacco', 'Recovery' ),
			'Food and housing'    => array( 'Food', 'Housing and shelter', 'Money and bills' ),
			'Health and wellness' => array( 'Health care and insurance', 'Healthy habits', 'Sleep' ),
			'Community'           => array( 'Family and parenting', 'School and youth', 'Relationships and safety', 'Groups and social connection' ),
		),
		'tcmha_audience'     => array(
			'Age'         => array( 'Kids', 'Teens', 'Young adults', 'Adults', 'Older adults' ),
			'Who you are' => array( 'Parents and caregivers', 'Veterans and military families', 'Schools and educators', 'Faith and community groups', 'Professionals' ),
		),
		'tcmha_service_type' => array( 'Counseling', 'Medication and psychiatry', 'Crisis help', 'Alcohol and drug treatment', 'Support groups and peer support', 'Help finding services (case management)', 'Hospital or residential care', 'Classes and training', 'Food help', 'Housing help' ),
		'tcmha_area'         => array(
			'Teller County' => array( 'Woodland Park', 'Divide', 'Florissant', 'Cripple Creek', 'Victor', 'Green Mountain Falls' ),
			'Colorado Springs and El Paso County',
			'Park County',
			'Statewide',
			'Online or phone',
		),
		'tcmha_access'       => array( 'In person', 'Video', 'Phone', 'Text or chat', 'Comes to you (home or school)', 'Walk-in', 'Appointment needed' ),
		'tcmha_cost'         => array( 'Free', 'Sliding scale', 'Health First Colorado (Medicaid)', 'Medicare', 'Private insurance', 'TRICARE or VA', 'Pay yourself' ),
		'tcmha_language'     => array( 'English', 'Spanish', 'ASL', 'Interpreter on request' ),
		'tcmha_urgency'      => array( 'Right now', 'In the next few days', 'Planning ahead' ),
		'tcmha_format'       => array( 'Article', 'Video', 'Download', 'Website link', 'Personal story', 'Toolkit' ),
		'tcmha_collection'   => array( 'EPIC deliverable', 'Symposium 2027', 'StoryTeller', 'Back to school' ),
	);
}

/**
 * Add the starter tags that don't exist yet.
 *
 * @return bool Whether every tag is in place.
 */
function tcmha_add_starter_terms() {
	$ok  = true;
	$add = static function ( $name, $taxonomy, $parent_id = 0 ) use ( &$ok ) {
		$term = get_term_by( 'name', $name, $taxonomy );
		if ( $term ) {
			return (int) $term->term_id;
		}
		$new = wp_insert_term( $name, $taxonomy, array( 'parent' => $parent_id ) );
		if ( is_wp_error( $new ) ) {
			$ok = false;
			return 0;
		}
		return (int) $new['term_id'];
	};

	foreach ( tcmha_starter_terms() as $taxonomy => $terms ) {
		foreach ( $terms as $key => $value ) {
			if ( ! is_array( $value ) ) {
				$add( $value, $taxonomy );
				continue;
			}
			$parent_id = $add( $key, $taxonomy );
			foreach ( $value as $child ) {
				$add( $child, $taxonomy, $parent_id );
			}
		}
	}
	return $ok;
}

/**
 * Run the setup once per version.
 */
function tcmha_content_setup() {
	$done = get_option( 'tcmha_content_setup' );
	if ( TCMHA_CONTENT_SETUP_VERSION === $done || wp_installing() ) {
		return;
	}

	// One request at a time. A lock left by a crash expires after five minutes.
	$lock = (int) get_option( 'tcmha_content_setup_lock' );
	if ( $lock && $lock < time() - 5 * MINUTE_IN_SECONDS ) {
		delete_option( 'tcmha_content_setup_lock' );
	}
	if ( ! add_option( 'tcmha_content_setup_lock', time(), '', false ) ) {
		return;
	}

	// Provider was the draft name for Organization.
	$providers = get_posts(
		array(
			'post_type'        => 'tcmha_provider',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	foreach ( $providers as $id ) {
		set_post_type( $id, 'tcmha_organization' );
	}

	$ok = $done || tcmha_add_starter_terms();
	flush_rewrite_rules( false );
	if ( $ok ) {
		update_option( 'tcmha_content_setup', TCMHA_CONTENT_SETUP_VERSION, true );
	}
	delete_option( 'tcmha_content_setup_lock' );
}
add_action( 'init', 'tcmha_content_setup', 30 ); // After types, tags, and dashboard addresses.
