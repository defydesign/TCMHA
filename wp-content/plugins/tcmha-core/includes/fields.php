<?php
/**
 * Fields on each content type, and the boxes staff fill them in with.
 *
 * Public fields have keys that start with tcmha_ and are in the REST API. Private fields have keys
 * that start with _tcmha_: WordPress and Elementor treat those as protected, so they are never in
 * the REST API and are not offered as dynamic content in templates. Never print a private field on
 * the public site.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Field definitions by content type.
 *
 * Types: text, textarea, url, email, date, datetime, bool, number, select, post, posts, user, note.
 * "post" and "posts" hold the id of a linked record of the type in "of"; "posts" is stored as one
 * meta row per id so it can be queried. "note" is shown but can't be edited.
 *
 * @return array<string, array<string, array{label: string, type: string, of?: string, options?: array<string, string>, help?: string}>>
 */
function tcmha_fields() {
	static $fields = null;
	if ( null !== $fields ) {
		return $fields;
	}

	$verified = array(
		'label' => __( 'Last checked', 'tcmha' ),
		'type'  => 'date',
		'help'  => __( 'The day someone last made sure this is right. Visitors see it.', 'tcmha' ),
	);
	$featured = array(
		'label' => __( 'Feature this', 'tcmha' ),
		'type'  => 'bool',
	);
	$staff    = array(
		'_tcmha_owner'     => array(
			'label' => __( 'Who keeps this up to date', 'tcmha' ),
			'type'  => 'user',
		),
		'_tcmha_review_by' => array(
			'label' => __( 'Check again by', 'tcmha' ),
			'type'  => 'date',
		),
	);
	$org      = array(
		'label' => __( 'Organization', 'tcmha' ),
		'type'  => 'post',
		'of'    => 'tcmha_organization',
	);
	$source   = array(
		'tcmha_source' => array(
			'label'   => __( 'Where this record comes from', 'tcmha' ),
			'type'    => 'select',
			'options' => array(
				'tcmha'     => __( 'TCMHA', 'tcmha' ),
				'connector' => __( 'Community Connector', 'tcmha' ),
			),
		),
	);
	$imported = array(
		'_tcmha_connector_id' => array(
			'label' => __( 'Community Connector ID', 'tcmha' ),
			'type'  => 'text',
		),
		'_tcmha_check_notes'  => array(
			'label' => __( 'Needs checking', 'tcmha' ),
			'type'  => 'textarea',
			'help'  => __( 'Clear this when it is done.', 'tcmha' ),
		),
		'_tcmha_live_url'     => array(
			'label' => __( 'Page on the old website', 'tcmha' ),
			'type'  => 'note',
		),
		'_tcmha_live_edited'  => array(
			'label' => __( 'Last edited on the old website', 'tcmha' ),
			'type'  => 'note',
		),
	);

	$fields = array(
		'tcmha_organization' => array(
			'tcmha_alliance_member'    => array(
				'label' => __( 'Alliance member', 'tcmha' ),
				'type'  => 'bool',
				'help'  => __( 'Lists this organization in the member directory.', 'tcmha' ),
			),
			'tcmha_sector'             => array(
				'label' => __( 'Sector', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_website'            => array(
				'label' => __( 'Website', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_phone'              => array(
				'label' => __( 'Phone', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_email'              => array(
				'label' => __( 'Email', 'tcmha' ),
				'type'  => 'email',
				'help'  => __( 'Visitors see this address.', 'tcmha' ),
			),
			'tcmha_facebook'           => array(
				'label' => 'Facebook',
				'type'  => 'url',
			),
			'tcmha_instagram'          => array(
				'label' => 'Instagram',
				'type'  => 'url',
			),
			'tcmha_twitter'            => array(
				'label' => 'X (Twitter)',
				'type'  => 'url',
			),
			'tcmha_linkedin'           => array(
				'label' => 'LinkedIn',
				'type'  => 'url',
			),
			'tcmha_tiktok'             => array(
				'label' => 'TikTok',
				'type'  => 'url',
			),
			'tcmha_youtube'            => array(
				'label' => 'YouTube',
				'type'  => 'url',
			),
			'tcmha_last_verified'      => $verified,
			'tcmha_featured'           => $featured,
			'_tcmha_member_contact'    => array(
				'label' => __( 'Member contact', 'tcmha' ),
				'type'  => 'text',
			),
			'_tcmha_secondary_contact' => array(
				'label' => __( 'Second contact', 'tcmha' ),
				'type'  => 'textarea',
			),
		) + $source + $staff + $imported,

		'tcmha_service'      => array(
			'tcmha_organization'  => $org,
			'tcmha_locations'     => array(
				'label' => __( 'Locations', 'tcmha' ),
				'type'  => 'posts',
				'of'    => 'tcmha_location',
				'help'  => __( 'Save the organization first to see only its locations.', 'tcmha' ),
			),
			'tcmha_how_to_start'  => array(
				'label' => __( 'How to start', 'tcmha' ),
				'type'  => 'textarea',
			),
			'tcmha_eligibility'   => array(
				'label' => __( 'Who can use it', 'tcmha' ),
				'type'  => 'textarea',
			),
			'tcmha_hours'         => array(
				'label' => __( 'Hours', 'tcmha' ),
				'type'  => 'textarea',
			),
			'tcmha_second_phone'  => array(
				'label' => __( 'Other phone or text number', 'tcmha' ),
				'type'  => 'text',
				'help'  => __( 'Can be a number or a short instruction.', 'tcmha' ),
			),
			'tcmha_practitioners' => array(
				'label' => __( 'Practitioners', 'tcmha' ),
				'type'  => 'textarea',
				'help'  => __( 'Visitors see these names. They go out of date quickly.', 'tcmha' ),
			),
			'tcmha_last_verified' => $verified,
			'tcmha_featured'      => $featured,
		) + $source + $staff + $imported,

		'tcmha_location'     => array(
			'tcmha_organization'  => $org,
			'tcmha_address_1'     => array(
				'label' => __( 'Address', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_address_2'     => array(
				'label' => __( 'Suite, unit, or floor', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_city'          => array(
				'label' => __( 'City', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_state'         => array(
				'label' => __( 'State', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_zip'           => array(
				'label' => __( 'ZIP code', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_map_link'      => array(
				'label' => __( 'Map link', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_phone'         => array(
				'label' => __( 'Phone', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_hours'         => array(
				'label' => __( 'Hours', 'tcmha' ),
				'type'  => 'textarea',
			),
			'tcmha_accessibility' => array(
				'label' => __( 'Accessibility notes', 'tcmha' ),
				'type'  => 'textarea',
			),
		) + $source + $imported,

		'tcmha_event'        => array(
			'tcmha_start'             => array(
				'label' => __( 'Starts', 'tcmha' ),
				'type'  => 'datetime',
			),
			'tcmha_end'               => array(
				'label' => __( 'Ends', 'tcmha' ),
				'type'  => 'datetime',
			),
			'tcmha_repeats'           => array(
				'label' => __( 'Repeats', 'tcmha' ),
				'type'  => 'text',
				'help'  => __( 'For example: every Tuesday.', 'tcmha' ),
			),
			'tcmha_location_id'       => array(
				'label' => __( 'Place: a saved location', 'tcmha' ),
				'type'  => 'post',
				'of'    => 'tcmha_location',
			),
			'tcmha_place'             => array(
				'label' => __( 'Place: or type it in', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_online_link'       => array(
				'label' => __( 'Link to join online', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_organization'      => array( 'label' => __( 'Organizer: a saved organization', 'tcmha' ) ) + $org,
			'tcmha_organizer'         => array(
				'label' => __( 'Organizer: or type it in', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_registration_link' => array(
				'label' => __( 'Link to sign up', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_featured'          => $featured,
		) + $staff,

		'tcmha_resource'     => array(
			'tcmha_file_url'       => array(
				'label' => __( 'File', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_video_url'      => array(
				'label' => __( 'Video link', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_link_url'       => array(
				'label' => __( 'Website link', 'tcmha' ),
				'type'  => 'url',
			),
			'tcmha_reading_time'   => array(
				'label' => __( 'Minutes to read or watch', 'tcmha' ),
				'type'  => 'number',
			),
			'tcmha_credit'         => array(
				'label' => __( 'Who made it', 'tcmha' ),
				'type'  => 'text',
			),
			'tcmha_credit_date'    => array(
				'label' => __( 'Date it was made', 'tcmha' ),
				'type'  => 'date',
			),
			'tcmha_funding_credit' => array(
				'label' => __( 'Funding credit', 'tcmha' ),
				'type'  => 'textarea',
			),
			'tcmha_organization'   => array( 'label' => __( 'Made by a saved organization', 'tcmha' ) ) + $org,
			'tcmha_last_verified'  => $verified,
			'tcmha_featured'       => $featured,
		) + $staff + array_intersect_key( $imported, array_flip( array( '_tcmha_check_notes', '_tcmha_live_url' ) ) ),

		'tcmha_glossary'     => array(
			'tcmha_other_names' => array(
				'label' => __( 'Other names for it', 'tcmha' ),
				'type'  => 'text',
			),
		) + $staff,

		'tcmha_correction'   => array(
			'_tcmha_record'        => array(
				'label' => __( 'Which listing', 'tcmha' ),
				'type'  => 'post',
				'of'    => 'tcmha_organization',
			),
			'_tcmha_whats_wrong'   => array(
				'label' => __( 'What is wrong', 'tcmha' ),
				'type'  => 'textarea',
			),
			'_tcmha_contact_email' => array(
				'label' => __( 'Email of the person who told us', 'tcmha' ),
				'type'  => 'email',
			),
		),
	);

	return $fields;
}

/**
 * Whether a field is staff only.
 *
 * @param string $key Meta key.
 * @return bool
 */
function tcmha_field_is_private( $key ) {
	return str_starts_with( $key, '_' );
}

/**
 * Clean a value for a field type.
 *
 * @param mixed $value Raw, unslashed value.
 * @param array $field Field definition.
 * @return mixed
 */
function tcmha_sanitize_field( $value, $field ) {
	if ( 'posts' === $field['type'] ) {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
	}
	$value = is_scalar( $value ) ? $value : '';

	switch ( $field['type'] ) {
		case 'bool':
			return rest_sanitize_boolean( $value );
		case 'number':
		case 'post':
		case 'user':
			return absint( $value );
		case 'url':
			return esc_url_raw( trim( (string) $value ), array( 'http', 'https' ) );
		case 'email':
			return sanitize_email( (string) $value );
		case 'date':
			return tcmha_sanitize_date( $value );
		case 'datetime':
			$value = str_replace( ' ', 'T', sanitize_text_field( (string) $value ) );
			return preg_match( '/^(\d{4}-\d{2}-\d{2})T([01]\d|2[0-3]):[0-5]\d/', $value, $m ) && tcmha_sanitize_date( $m[1] ) ? substr( $value, 0, 16 ) : '';
		case 'select':
			return isset( $field['options'][ $value ] ) ? (string) $value : '';
		case 'textarea':
			return sanitize_textarea_field( (string) $value );
		default:
			return sanitize_text_field( (string) $value );
	}
}

/**
 * Save one field.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key.
 * @param mixed  $value   Raw, unslashed value.
 * @param array  $field   Field definition.
 */
function tcmha_save_field( $post_id, $key, $value, $field ) {
	$value = tcmha_sanitize_field( $value, $field );

	if ( 'posts' === $field['type'] ) {
		$old = array_map( 'intval', get_post_meta( $post_id, $key ) );
		if ( $old !== $value ) {
			delete_post_meta( $post_id, $key );
			foreach ( $value as $id ) {
				add_post_meta( $post_id, $key, $id );
			}
		}
		return;
	}
	if ( '' === $value || 0 === $value ) {
		delete_post_meta( $post_id, $key );
		return;
	}
	update_post_meta( $post_id, $key, is_bool( $value ) ? (int) $value : wp_slash( $value ) );
}

/**
 * Register the public fields so the REST API and templates can read them.
 */
function tcmha_register_fields() {
	foreach ( tcmha_fields() as $post_type => $fields ) {
		foreach ( $fields as $key => $field ) {
			if ( tcmha_field_is_private( $key ) ) {
				continue;
			}
			$type = 'string';
			if ( 'bool' === $field['type'] ) {
				$type = 'boolean';
			} elseif ( in_array( $field['type'], array( 'number', 'post', 'posts' ), true ) ) {
				$type = 'integer';
			}
			$one = 'posts' === $field['type'] ? array( 'type' => 'post' ) : $field; // Each id is its own meta row.
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => $type,
					'description'       => $field['label'],
					'single'            => 'posts' !== $field['type'],
					'show_in_rest'      => true,
					'sanitize_callback' => static fn( $value ) => tcmha_sanitize_field( $value, $one ),
					'auth_callback'     => static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	}
}
add_action( 'init', 'tcmha_register_fields' );

/* ---------------------------------------------------------------------------------------------
 * Boxes on the edit screen
 * ------------------------------------------------------------------------------------------- */

add_action(
	'add_meta_boxes',
	static function ( $post_type ) {
		$all = tcmha_fields();
		if ( ! isset( $all[ $post_type ] ) ) {
			return;
		}
		$private = array_filter( $all[ $post_type ], 'tcmha_field_is_private', ARRAY_FILTER_USE_KEY );
		$public  = array_diff_key( $all[ $post_type ], $private );

		if ( $public ) {
			add_meta_box( 'tcmha_fields', __( 'Details', 'tcmha' ), 'tcmha_render_fields_box', $post_type, 'normal', 'high', array( 'fields' => $public ) );
		}
		if ( $private ) {
			add_meta_box( 'tcmha_private_fields', __( 'Staff only (never shown on the website)', 'tcmha' ), 'tcmha_render_fields_box', $post_type, 'normal', 'high', array( 'fields' => $private ) );
		}
	}
);

/**
 * Print a box of fields.
 *
 * @param WP_Post $post Post.
 * @param array   $box  Meta box, with the fields in args.
 */
function tcmha_render_fields_box( $post, $box ) {
	wp_nonce_field( 'tcmha_fields_' . $post->ID, $box['id'] . '_nonce', false );
	echo '<table class="form-table" role="presentation">';
	foreach ( $box['args']['fields'] as $key => $field ) {
		$group = 'posts' === $field['type'];
		echo '<tr><th scope="row">';
		printf( $group ? '<span id="%1$s-label">%2$s</span>' : '<label for="%1$s">%2$s</label>', esc_attr( $key ), esc_html( $field['label'] ) );
		echo '</th><td>';
		tcmha_render_field( $post, $key, $field );
		if ( ! empty( $field['help'] ) ) {
			printf( '<p class="description" id="%1$s-help">%2$s</p>', esc_attr( $key ), esc_html( $field['help'] ) );
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

/**
 * Print one field's control.
 *
 * @param WP_Post $post  Post.
 * @param string  $key   Meta key.
 * @param array   $field Field definition.
 */
function tcmha_render_field( $post, $key, $field ) {
	$value = get_post_meta( $post->ID, $key, 'posts' !== $field['type'] );
	$name  = 'tcmha_field[' . $key . ']';
	$help  = empty( $field['help'] ) ? '' : ' aria-describedby="' . esc_attr( $key ) . '-help"';
	$attrs = sprintf( 'id="%1$s" name="%2$s"', esc_attr( $key ), esc_attr( $name ) ) . $help;

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $attrs is escaped above.
	switch ( $field['type'] ) {
		case 'note':
			$text = '' === $value ? '—' : $value;
			echo str_starts_with( $text, 'http' )
				? sprintf( '<a id="%1$s" href="%2$s">%3$s</a>', esc_attr( $key ), esc_url( $text ), esc_html( $text ) )
				: sprintf( '<span id="%1$s">%2$s</span>', esc_attr( $key ), esc_html( $text ) );
			break;

		case 'bool':
			printf( '<input type="hidden" name="%1$s" value="0" /><input type="checkbox" %2$s value="1" %3$s />', esc_attr( $name ), $attrs, checked( (bool) $value, true, false ) );
			break;

		case 'textarea':
			printf( '<textarea %1$s rows="3" class="large-text">%2$s</textarea>', $attrs, esc_textarea( $value ) );
			break;

		case 'select':
			echo '<select ' . $attrs . '><option value="">—</option>';
			foreach ( $field['options'] as $option => $label ) {
				printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $option ), selected( $value, $option, false ), esc_html( $label ) );
			}
			echo '</select>';
			break;

		case 'user':
			wp_dropdown_users(
				array(
					'id'               => $key,
					'name'             => $name,
					'selected'         => (int) $value,
					'show_option_none' => '—',
					'option_none_value' => 0,
					'capability'       => 'edit_posts',
				)
			);
			break;

		case 'post':
			echo '<select ' . $attrs . '><option value="0">—</option>';
			foreach ( tcmha_field_choices( $field['of'] ) as $choice ) {
				printf( '<option value="%1$d" %2$s>%3$s</option>', (int) $choice->ID, selected( (int) $value, (int) $choice->ID, false ), esc_html( get_the_title( $choice ) ) );
			}
			echo '</select>';
			break;

		case 'posts':
			$chosen       = array_map( 'intval', (array) $value );
			$organization = (int) get_post_meta( $post->ID, 'tcmha_organization', true );
			printf( '<input type="hidden" name="%s[]" value="0" />', esc_attr( $name ) );
			printf( '<div role="group" aria-labelledby="%1$s-label"%2$s>', esc_attr( $key ), $help );
			foreach ( tcmha_field_choices( $field['of'] ) as $choice ) {
				$on = in_array( (int) $choice->ID, $chosen, true );
				if ( ! $on && $organization && (int) get_post_meta( $choice->ID, 'tcmha_organization', true ) !== $organization ) {
					continue;
				}
				printf( '<label style="display:block;margin:4px 0"><input type="checkbox" name="%1$s[]" value="%2$d" %3$s /> %4$s</label>', esc_attr( $name ), (int) $choice->ID, checked( $on, true, false ), esc_html( get_the_title( $choice ) ) );
			}
			echo '</div>';
			break;

		default:
			$types = array(
				'url'      => 'url',
				'email'    => 'email',
				'date'     => 'date',
				'datetime' => 'datetime-local',
				'number'   => 'number',
			);
			printf( '<input type="%1$s" %2$s value="%3$s" class="%4$s" />', esc_attr( $types[ $field['type'] ] ?? 'text' ), $attrs, esc_attr( $value ), in_array( $field['type'], array( 'date', 'datetime', 'number' ), true ) ? '' : 'large-text' );
	}
	// phpcs:enable
}

/**
 * Records a field can link to, by name.
 *
 * @param string $post_type Content type.
 * @return WP_Post[]
 */
function tcmha_field_choices( $post_type ) {
	return get_posts(
		array(
			'post_type'      => $post_type,
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

add_action(
	'save_post',
	static function ( $post_id, $post ) {
		$all = tcmha_fields();
		if ( ! isset( $all[ $post->post_type ], $_POST['tcmha_field'] ) || ! is_array( $_POST['tcmha_field'] ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// The nonce names this post, so a save of one record never writes its fields to another.
		$nonce = '';
		foreach ( array( 'tcmha_fields_nonce', 'tcmha_private_fields_nonce' ) as $name ) {
			if ( '' === $nonce && isset( $_POST[ $name ] ) ) {
				$nonce = sanitize_key( wp_unslash( $_POST[ $name ] ) );
			}
		}
		if ( ! wp_verify_nonce( $nonce, 'tcmha_fields_' . $post_id ) ) {
			return;
		}

		$posted = wp_unslash( $_POST['tcmha_field'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned per field in tcmha_save_field().
		foreach ( $all[ $post->post_type ] as $key => $field ) {
			if ( 'note' !== $field['type'] && array_key_exists( $key, $posted ) ) {
				tcmha_save_field( $post_id, $key, $posted[ $key ], $field );
			}
		}
	},
	10,
	2
);
