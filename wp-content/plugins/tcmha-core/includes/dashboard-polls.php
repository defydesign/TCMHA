<?php
/**
 * Dashboard tool: Polls. Create, edit, share, and manage both poll types (polls with questions and
 * pictures, and meeting polls) from /dashboard/polls/ without WP admin.
 *
 * The forms reuse the same boxes as the WP admin edit screens, and saving runs the same save code,
 * so both places always match.
 *
 * Addresses:
 * - /dashboard/polls/                 All polls.
 * - /dashboard/polls/new/             Pick a type.
 * - /dashboard/polls/new/poll/        Start a poll (questions, pictures).
 * - /dashboard/polls/new/meeting/     Start a meeting poll (find a time).
 * - /dashboard/polls/edit/<id>/       Set up.
 * - /dashboard/polls/answers/<id>/    Answers, link to share, and actions.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * The two poll types.
 *
 * @return array<string, array{post_type: string, label: string, new: string, about: string}>
 */
function tcmha_dash_poll_types() {
	return array(
		'poll'    => array(
			'post_type' => 'tcmha_survey',
			'label'     => __( 'Poll', 'tcmha' ),
			'new'       => __( 'New poll', 'tcmha' ),
			'about'     => __( 'Ask one or more questions. Choices can have pictures and files, like a vote on logo ideas. Answers can be anonymous.', 'tcmha' ),
		),
		'meeting' => array(
			'post_type' => 'tcmha_poll',
			'label'     => __( 'Meeting poll', 'tcmha' ),
			'new'       => __( 'New meeting poll', 'tcmha' ),
			'about'     => __( 'Offer some dates and times. People say which ones work. You pick the time, and everyone who left an email gets a calendar invite.', 'tcmha' ),
		),
	);
}

/**
 * Which kind of poll a post is.
 *
 * @param WP_Post|int|null $post Post.
 * @return string 'poll', 'meeting', or '' when it is not a poll.
 */
function tcmha_dash_poll_kind( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	foreach ( tcmha_dash_poll_types() as $kind => $type ) {
		if ( $type['post_type'] === $post->post_type ) {
			return $kind;
		}
	}
	return '';
}

/**
 * Status in plain words, plus a short key for styling.
 *
 * @param WP_Post $post Poll post.
 * @return array{key: string, label: string}
 */
function tcmha_dash_poll_status( $post ) {
	if ( 'publish' !== $post->post_status ) {
		return array(
			'key'   => 'draft',
			'label' => __( 'Draft', 'tcmha' ),
		);
	}
	if ( 'meeting' === tcmha_dash_poll_kind( $post ) ) {
		$poll = tcmha_poll_get( $post->ID );
		if ( '' !== $poll['locked'] ) {
			return array(
				'key'   => 'done',
				'label' => __( 'Time picked', 'tcmha' ),
			);
		}
		$closed = tcmha_poll_is_closed( $poll );
	} else {
		$closed = tcmha_survey_is_closed( tcmha_survey_get( $post->ID ) );
	}
	return $closed
		? array(
			'key'   => 'closed',
			'label' => __( 'Closed', 'tcmha' ),
		)
		: array(
			'key'   => 'open',
			'label' => __( 'Open', 'tcmha' ),
		);
}

/**
 * Number of answers.
 *
 * @param WP_Post $post Poll post.
 * @return int
 */
function tcmha_dash_poll_answer_count( $post ) {
	return 'meeting' === tcmha_dash_poll_kind( $post ) ? count( tcmha_poll_responses( $post->ID ) ) : count( tcmha_survey_responses( $post->ID ) );
}

/**
 * Link people use to open the poll (published polls only).
 *
 * @param WP_Post $post Poll post.
 * @return string
 */
function tcmha_dash_poll_share_url( $post ) {
	if ( 'publish' !== $post->post_status ) {
		return '';
	}
	return 'meeting' === tcmha_dash_poll_kind( $post ) ? tcmha_poll_share_url( $post->ID ) : tcmha_survey_share_url( $post->ID );
}

/**
 * Polls the current user can edit, newest change first.
 *
 * @param string $kind 'poll', 'meeting', or '' for both.
 * @return WP_Post[]
 */
function tcmha_dash_poll_list( $kind = '' ) {
	$types = array();
	foreach ( tcmha_dash_poll_types() as $key => $type ) {
		if ( '' === $kind || $kind === $key ) {
			$types[] = $type['post_type'];
		}
	}
	$posts = get_posts(
		array(
			'post_type'        => $types,
			'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page'   => 200,
			'orderby'          => 'modified',
			'order'            => 'DESC',
			'suppress_filters' => false,
		)
	);
	return array_values(
		array_filter(
			$posts,
			static function ( $post ) {
				return current_user_can( 'edit_post', $post->ID );
			}
		)
	);
}

/**
 * "Opens in a new tab" text for screen readers.
 *
 * @return string HTML.
 */
function tcmha_dash_new_tab() {
	return '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'tcmha' ) . '</span>';
}

add_filter(
	'tcmha_dashboard_tools',
	static function ( $tools ) {
		$tools['polls'] = array(
			'label'       => __( 'Polls', 'tcmha' ),
			'description' => __( 'Ask a group to vote or give feedback, or find a meeting time that works for everyone.', 'tcmha' ),
			'cap'         => 'edit_tcmha_polls',
			'render'      => 'tcmha_dash_polls_render',
			'order'       => 10,
			'links'       => array(
				array(
					'label'   => __( 'Start a poll', 'tcmha' ),
					'url'     => tcmha_dashboard_url( 'polls/new/poll' ),
					'primary' => true,
				),
				array(
					'label'   => __( 'Start a meeting poll', 'tcmha' ),
					'url'     => tcmha_dashboard_url( 'polls/new/meeting' ),
					'primary' => true,
				),
				array(
					'label' => __( 'See all polls', 'tcmha' ),
					'url'   => tcmha_dashboard_url( 'polls' ),
				),
			),
			'summary'     => static function () {
				$open   = 0;
				$drafts = 0;
				foreach ( tcmha_dash_poll_list() as $post ) {
					$status = tcmha_dash_poll_status( $post )['key'];
					if ( 'open' === $status ) {
						++$open;
					} elseif ( 'draft' === $status ) {
						++$drafts;
					}
				}
				/* translators: 1: open polls, 2: drafts */
				return sprintf( __( 'Open now: %1$d. Drafts: %2$d.', 'tcmha' ), $open, $drafts );
			},
		);
		return $tools;
	}
);

/**
 * Route a Polls page.
 *
 * @param string[] $path Parts after /dashboard/polls/.
 * @return array|null Page, or null for not found.
 */
function tcmha_dash_polls_render( $path ) {
	$action = $path[0] ?? '';
	$types  = tcmha_dash_poll_types();

	if ( '' === $action ) {
		return tcmha_dash_polls_list_page();
	}
	if ( 'new' === $action ) {
		$kind = $path[1] ?? '';
		if ( '' === $kind ) {
			return tcmha_dash_polls_new_page();
		}
		if ( ! isset( $types[ $kind ] ) ) {
			return null;
		}
		$type = get_post_type_object( $types[ $kind ]['post_type'] );
		if ( ! $type || ! current_user_can( $type->cap->create_posts ) ) {
			return null;
		}
		// Like WP admin's "Add New": start an unsaved draft (WordPress removes unused ones after a week).
		$post_id = wp_insert_post(
			array(
				'post_type'   => $types[ $kind ]['post_type'],
				'post_status' => 'auto-draft',
				'post_title'  => '',
			)
		);
		if ( ! $post_id ) {
			return null;
		}
		wp_safe_redirect( tcmha_dashboard_url( 'polls/edit/' . $post_id ) );
		exit;
	}
	if ( in_array( $action, array( 'edit', 'answers' ), true ) ) {
		$post = get_post( absint( $path[1] ?? 0 ) );
		if ( ! $post || '' === tcmha_dash_poll_kind( $post ) || 'trash' === $post->post_status || ! current_user_can( 'edit_post', $post->ID ) ) {
			return null;
		}
		return 'edit' === $action ? tcmha_dash_polls_edit_page( $post ) : tcmha_dash_polls_answers_page( $post );
	}
	return null;
}

/**
 * Notice from the last action (?done=...).
 *
 * @return string HTML.
 */
function tcmha_dash_polls_done_notice() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only.
	$done     = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	$messages = array(
		'saved'     => __( 'Saved.', 'tcmha' ),
		'draft'     => __( 'Saved as a draft. Nobody can see it yet.', 'tcmha' ),
		'published' => __( 'Published. Copy the link below and send it to the people you are asking. Publishing does not email anyone.', 'tcmha' ),
		'trashed'   => __( 'The poll was deleted. If that was a mistake, ask a website administrator to bring it back from the trash.', 'tcmha' ),
	);
	return isset( $messages[ $done ] ) ? tcmha_dashboard_notice( $messages[ $done ] ) : '';
}

/**
 * All polls.
 *
 * @return array
 */
function tcmha_dash_polls_list_page() {
	$types = tcmha_dash_poll_types();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only filter.
	$kind  = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : '';
	$kind  = isset( $types[ $kind ] ) ? $kind : '';
	$posts = tcmha_dash_poll_list( $kind );
	$tz    = wp_timezone();

	ob_start();
	echo tcmha_dash_polls_done_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	?>
	<p class="tcmha-dash-actions">
		<a class="tcmha-dash-button" href="<?php echo esc_url( tcmha_dashboard_url( 'polls/new/poll' ) ); ?>"><?php esc_html_e( 'Start a poll', 'tcmha' ); ?></a>
		<a class="tcmha-dash-button" href="<?php echo esc_url( tcmha_dashboard_url( 'polls/new/meeting' ) ); ?>"><?php esc_html_e( 'Start a meeting poll', 'tcmha' ); ?></a>
		<a class="tcmha-dash-link" href="<?php echo esc_url( tcmha_dashboard_url( 'polls/new' ) ); ?>"><?php esc_html_e( 'Not sure which? Compare them', 'tcmha' ); ?></a>
	</p>

	<nav class="tcmha-dash-filter" aria-label="<?php esc_attr_e( 'Show', 'tcmha' ); ?>">
		<ul>
			<li><a href="<?php echo esc_url( tcmha_dashboard_url( 'polls' ) ); ?>" <?php echo '' === $kind ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'All', 'tcmha' ); ?></a></li>
			<li><a href="<?php echo esc_url( tcmha_dashboard_url( 'polls', array( 'type' => 'poll' ) ) ); ?>" <?php echo 'poll' === $kind ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Polls', 'tcmha' ); ?></a></li>
			<li><a href="<?php echo esc_url( tcmha_dashboard_url( 'polls', array( 'type' => 'meeting' ) ) ); ?>" <?php echo 'meeting' === $kind ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Meeting polls', 'tcmha' ); ?></a></li>
		</ul>
	</nav>

	<?php if ( ! $posts ) : ?>
		<p class="tcmha-dash-empty"><?php esc_html_e( 'No polls yet. Start one with the buttons above.', 'tcmha' ); ?></p>
	<?php else : ?>
		<table class="tcmha-dash-table">
			<caption class="screen-reader-text"><?php esc_html_e( 'Polls, newest change first', 'tcmha' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Poll', 'tcmha' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Status', 'tcmha' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Answers', 'tcmha' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Last changed', 'tcmha' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Actions', 'tcmha' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $posts as $post ) : ?>
					<?php
					$post_kind = tcmha_dash_poll_kind( $post );
					$status    = tcmha_dash_poll_status( $post );
					$title     = '' !== $post->post_title ? $post->post_title : __( '(no title)', 'tcmha' );
					$share     = tcmha_dash_poll_share_url( $post );
					?>
					<tr>
						<th scope="row" data-label="<?php esc_attr_e( 'Poll', 'tcmha' ); ?>">
							<a class="tcmha-dash-table__title" href="<?php echo esc_url( tcmha_dashboard_url( 'polls/edit/' . $post->ID ) ); ?>"><?php echo esc_html( $title ); ?></a>
							<span class="tcmha-dash-type tcmha-dash-type--<?php echo esc_attr( $post_kind ); ?>"><?php echo esc_html( $types[ $post_kind ]['label'] ); ?></span>
						</th>
						<td data-label="<?php esc_attr_e( 'Status', 'tcmha' ); ?>"><span class="tcmha-dash-status tcmha-dash-status--<?php echo esc_attr( $status['key'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span></td>
						<td data-label="<?php esc_attr_e( 'Answers', 'tcmha' ); ?>"><?php echo (int) tcmha_dash_poll_answer_count( $post ); ?></td>
						<td data-label="<?php esc_attr_e( 'Last changed', 'tcmha' ); ?>"><?php echo esc_html( wp_date( 'M j, Y', strtotime( $post->post_modified_gmt . ' UTC' ), $tz ) ); ?></td>
						<td data-label="<?php esc_attr_e( 'Actions', 'tcmha' ); ?>">
							<ul class="tcmha-dash-row-actions">
								<li><a href="<?php echo esc_url( tcmha_dashboard_url( 'polls/edit/' . $post->ID ) ); ?>"><?php esc_html_e( 'Set up', 'tcmha' ); ?><span class="screen-reader-text">: <?php echo esc_html( $title ); ?></span></a></li>
								<?php if ( 'publish' === $post->post_status ) : ?>
									<li><a href="<?php echo esc_url( tcmha_dashboard_url( 'polls/answers/' . $post->ID ) ); ?>"><?php esc_html_e( 'Answers and link', 'tcmha' ); ?><span class="screen-reader-text">: <?php echo esc_html( $title ); ?></span></a></li>
								<?php endif; ?>
								<?php if ( $share ) : ?>
									<li><a href="<?php echo esc_url( $share ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open', 'tcmha' ); ?><span class="screen-reader-text">: <?php echo esc_html( $title ); ?></span><?php echo tcmha_dash_new_tab(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
								<?php endif; ?>
							</ul>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	<?php
	return array(
		'title'  => __( 'Polls', 'tcmha' ),
		'html'   => (string) ob_get_clean(),
		'crumbs' => array(
			array(
				'label' => __( 'Dashboard', 'tcmha' ),
				'url'   => tcmha_dashboard_url(),
			),
		),
	);
}

/**
 * Pick a poll type.
 *
 * @return array
 */
function tcmha_dash_polls_new_page() {
	ob_start();
	?>
	<p class="tcmha-dash-lead"><?php esc_html_e( 'Which kind of poll do you need?', 'tcmha' ); ?></p>
	<ul class="tcmha-dash-cards">
		<?php foreach ( tcmha_dash_poll_types() as $kind => $type ) : ?>
			<li class="tcmha-dash-card">
				<h2 class="tcmha-dash-card__title"><?php echo esc_html( $type['label'] ); ?></h2>
				<p><?php echo esc_html( $type['about'] ); ?></p>
				<p class="tcmha-dash-actions">
					<a class="tcmha-dash-button" href="<?php echo esc_url( tcmha_dashboard_url( 'polls/new/' . $kind ) ); ?>">
						<?php echo esc_html( 'meeting' === $kind ? __( 'Start a meeting poll', 'tcmha' ) : __( 'Start a poll', 'tcmha' ) ); ?>
					</a>
				</p>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
	return array(
		'title'  => __( 'Start a new poll', 'tcmha' ),
		'html'   => (string) ob_get_clean(),
		'crumbs' => array(
			array(
				'label' => __( 'Dashboard', 'tcmha' ),
				'url'   => tcmha_dashboard_url(),
			),
			array(
				'label' => __( 'Polls', 'tcmha' ),
				'url'   => tcmha_dashboard_url( 'polls' ),
			),
		),
	);
}

/**
 * Title shown for a poll in the dashboard.
 *
 * @param WP_Post $post Poll post.
 * @return string
 */
function tcmha_dash_poll_title( $post ) {
	if ( '' !== $post->post_title ) {
		return $post->post_title;
	}
	$types = tcmha_dash_poll_types();
	return $types[ tcmha_dash_poll_kind( $post ) ]['new'];
}

/**
 * Breadcrumbs and Set up / Answers tabs shared by a poll's pages.
 *
 * @param WP_Post $post    Poll post.
 * @param string  $current 'edit' or 'answers'.
 * @return string HTML.
 */
function tcmha_dash_poll_tabs( $post, $current ) {
	if ( 'publish' !== $post->post_status ) {
		return '';
	}
	$tabs = array(
		'edit'    => __( 'Set up', 'tcmha' ),
		'answers' => __( 'Answers and link to share', 'tcmha' ),
	);
	$html = '<nav class="tcmha-dash-tabs" aria-label="' . esc_attr__( 'This poll', 'tcmha' ) . '"><ul>';
	foreach ( $tabs as $key => $label ) {
		$html .= sprintf(
			'<li><a href="%1$s"%2$s>%3$s</a></li>',
			esc_url( tcmha_dashboard_url( 'polls/' . $key . '/' . $post->ID ) ),
			$key === $current ? ' aria-current="page"' : '',
			esc_html( $label )
		);
	}
	return $html . '</ul></nav>';
}

/**
 * Crumbs for a poll's pages.
 *
 * @return array
 */
function tcmha_dash_poll_crumbs() {
	return array(
		array(
			'label' => __( 'Dashboard', 'tcmha' ),
			'url'   => tcmha_dashboard_url(),
		),
		array(
			'label' => __( 'Polls', 'tcmha' ),
			'url'   => tcmha_dashboard_url( 'polls' ),
		),
	);
}

/**
 * Load what the poll forms need (picture picker, question builder).
 *
 * @param string $kind 'poll' or 'meeting', or '' for the answers page.
 */
function tcmha_dash_poll_enqueue( $kind ) {
	add_action(
		'wp_enqueue_scripts',
		static function () use ( $kind ) {
			wp_enqueue_style( 'tcmha-survey-admin', TCMHA_CORE_URL . 'assets/css/survey-admin.css', array(), TCMHA_CORE_VERSION );
			if ( 'poll' === $kind ) {
				wp_enqueue_media();
				wp_enqueue_script( 'tcmha-survey-admin', TCMHA_CORE_URL . 'assets/js/survey-admin.js', array( 'media-editor' ), TCMHA_CORE_VERSION, true );
				wp_localize_script( 'tcmha-survey-admin', 'tcmhaSurveyAdmin', tcmha_survey_admin_strings() );
			}
		},
		20
	);
}

/**
 * Set up a poll (new or existing).
 *
 * @param WP_Post $post Poll post.
 * @return array
 */
function tcmha_dash_polls_edit_page( $post ) {
	$kind      = tcmha_dash_poll_kind( $post );
	$type      = get_post_type_object( $post->post_type );
	$published = 'publish' === $post->post_status;
	tcmha_dash_poll_enqueue( $kind );

	ob_start();
	echo tcmha_dash_poll_tabs( $post, 'edit' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	echo tcmha_dash_polls_done_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	?>
	<details class="tcmha-dash-help">
		<summary><?php echo esc_html( 'meeting' === $kind ? __( 'How a meeting poll works', 'tcmha' ) : __( 'How a poll works', 'tcmha' ) ); ?></summary>
		<?php 'meeting' === $kind ? tcmha_poll_howto_box() : tcmha_survey_howto_box(); ?>
	</details>

	<form class="tcmha-dash-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-tcmha-dirty-check>
		<input type="hidden" name="action" value="tcmha_dash_poll_save">
		<input type="hidden" name="tcmha_dash_post" value="<?php echo (int) $post->ID; ?>">
		<?php wp_nonce_field( 'tcmha_dash_poll_save_' . $post->ID, 'tcmha_dash_nonce', false ); ?>

		<section class="tcmha-dash-section" aria-labelledby="tcmha-dash-basics">
			<h2 id="tcmha-dash-basics"><?php esc_html_e( 'Title and intro', 'tcmha' ); ?></h2>
			<div class="tcmha-field">
				<label for="tcmha-dash-title"><?php esc_html_e( 'Title', 'tcmha' ); ?> <span class="tcmha-dash-req"><?php esc_html_e( '(required)', 'tcmha' ); ?></span></label>
				<input type="text" id="tcmha-dash-title" name="tcmha_dash_title" class="large-text" required maxlength="200" value="<?php echo esc_attr( $post->post_title ); ?>" aria-describedby="tcmha-dash-title-hint">
				<span class="description" id="tcmha-dash-title-hint">
					<?php echo esc_html( 'meeting' === $kind ? __( 'People see this at the top of the poll. Example: "Website kickoff: when can you meet?"', 'tcmha' ) : __( 'People see this at the top of the poll. Example: "Help us pick a new logo"', 'tcmha' ) ); ?>
				</span>
			</div>
			<div class="tcmha-field">
				<label for="tcmha-dash-intro"><?php esc_html_e( 'Intro text', 'tcmha' ); ?></label>
				<textarea id="tcmha-dash-intro" name="tcmha_dash_intro" class="large-text" rows="5" aria-describedby="tcmha-dash-intro-hint"><?php echo esc_textarea( $post->post_content ); ?></textarea>
				<span class="description" id="tcmha-dash-intro-hint">
					<?php
					echo esc_html(
						'meeting' === $kind
							? __( 'Shown under the title. Two or three short sentences: what the meeting is for, how long it is, and who should answer. Leave a blank line to start a new paragraph.', 'tcmha' )
							: __( 'Shown under the title. Two or three short sentences: what the poll is for, how long it takes, and when it closes. Leave a blank line to start a new paragraph.', 'tcmha' )
					);
					?>
				</span>
			</div>
		</section>

		<?php if ( 'meeting' === $kind ) : ?>
			<section class="tcmha-dash-section" aria-labelledby="tcmha-dash-settings">
				<h2 id="tcmha-dash-settings"><?php esc_html_e( 'Poll settings', 'tcmha' ); ?></h2>
				<?php tcmha_poll_settings_box( $post ); ?>
			</section>
		<?php else : ?>
			<section class="tcmha-dash-section" aria-labelledby="tcmha-dash-questions">
				<h2 id="tcmha-dash-questions"><?php esc_html_e( 'Questions', 'tcmha' ); ?></h2>
				<?php tcmha_survey_questions_box( $post ); ?>
			</section>
			<section class="tcmha-dash-section" aria-labelledby="tcmha-dash-settings">
				<h2 id="tcmha-dash-settings"><?php esc_html_e( 'Poll settings', 'tcmha' ); ?></h2>
				<?php tcmha_survey_settings_box( $post ); ?>
			</section>
		<?php endif; ?>

		<div class="tcmha-dash-savebar">
			<?php if ( $published ) : ?>
				<button type="submit" class="tcmha-dash-button" name="tcmha_dash_do" value="save"><?php esc_html_e( 'Save changes', 'tcmha' ); ?></button>
				<span class="description"><?php esc_html_e( 'The poll is live. Changes show right away.', 'tcmha' ); ?></span>
			<?php else : ?>
				<?php if ( current_user_can( $type->cap->publish_posts ) ) : ?>
					<button type="submit" class="tcmha-dash-button" name="tcmha_dash_do" value="publish"><?php esc_html_e( 'Publish', 'tcmha' ); ?></button>
				<?php endif; ?>
				<button type="submit" class="tcmha-dash-button tcmha-dash-button--secondary" name="tcmha_dash_do" value="draft"><?php esc_html_e( 'Save draft', 'tcmha' ); ?></button>
				<?php if ( 'poll' === $kind && 'draft' === $post->post_status ) : ?>
					<a class="tcmha-dash-link" href="<?php echo esc_url( get_preview_post_link( $post ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview the last saved draft', 'tcmha' ); ?><?php echo tcmha_dash_new_tab(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
				<span class="description"><?php esc_html_e( 'Publishing gives you a link to share. It does not email anyone.', 'tcmha' ); ?></span>
			<?php endif; ?>
		</div>
	</form>

	<?php if ( 'auto-draft' !== $post->post_status && current_user_can( 'delete_post', $post->ID ) ) : ?>
		<form class="tcmha-dash-danger" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-tcmha-confirm="<?php esc_attr_e( 'Delete this poll? People with the link will no longer be able to open it.', 'tcmha' ); ?>">
			<input type="hidden" name="action" value="tcmha_dash_poll_trash">
			<input type="hidden" name="tcmha_dash_post" value="<?php echo (int) $post->ID; ?>">
			<?php wp_nonce_field( 'tcmha_dash_poll_trash_' . $post->ID, 'tcmha_dash_nonce', false ); ?>
			<button type="submit" class="tcmha-dash-button tcmha-dash-button--danger"><?php esc_html_e( 'Delete this poll', 'tcmha' ); ?></button>
		</form>
	<?php endif; ?>
	<?php
	return array(
		'title'  => tcmha_dash_poll_title( $post ),
		'html'   => (string) ob_get_clean(),
		'crumbs' => tcmha_dash_poll_crumbs(),
	);
}

/**
 * Answers, the link to share, and actions (close, pick a time, download...).
 *
 * @param WP_Post $post Poll post.
 * @return array
 */
function tcmha_dash_polls_answers_page( $post ) {
	$kind = tcmha_dash_poll_kind( $post );
	if ( 'publish' !== $post->post_status ) {
		wp_safe_redirect( tcmha_dashboard_url( 'polls/edit/' . $post->ID ) );
		exit;
	}
	tcmha_dash_poll_enqueue( '' );
	ob_start();
	echo tcmha_dash_poll_tabs( $post, 'answers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	echo tcmha_dash_polls_done_notice(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	echo '<div class="tcmha-dash-section tcmha-poll-admin tcmha-dash-answers">';
	tcmha_dashboard_rendering( true );
	if ( 'meeting' === $kind ) {
		tcmha_poll_results_box( $post );
	} else {
		tcmha_survey_results_box( $post );
	}
	tcmha_dashboard_rendering( false );
	echo '</div>';
	return array(
		'title'  => tcmha_dash_poll_title( $post ),
		'html'   => (string) ob_get_clean(),
		'crumbs' => tcmha_dash_poll_crumbs(),
	);
}

/**
 * Check the nonce and access for a dashboard form. Returns the poll post.
 *
 * @param string $action 'save' or 'trash'.
 * @param string $cap    Meta capability to check.
 * @return WP_Post
 */
function tcmha_dash_poll_guard( $action, $cap ) {
	$post_id = isset( $_POST['tcmha_dash_post'] ) ? absint( $_POST['tcmha_dash_post'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked next.
	check_admin_referer( 'tcmha_dash_poll_' . $action . '_' . $post_id, 'tcmha_dash_nonce' );
	$post = get_post( $post_id );
	if ( ! $post || '' === tcmha_dash_poll_kind( $post ) || ! current_user_can( $cap, $post_id ) ) {
		wp_die( esc_html__( 'You cannot change this poll.', 'tcmha' ), 403 );
	}
	return $post;
}

// Save from the dashboard form. The poll boxes' own nonces are in the form, so the same
// save_post handlers as WP admin save the questions and settings.
add_action(
	'admin_post_tcmha_dash_poll_save',
	static function () {
		$post  = tcmha_dash_poll_guard( 'save', 'edit_post' );
		$type  = get_post_type_object( $post->post_type );
		$kind  = tcmha_dash_poll_kind( $post );
		$types = tcmha_dash_poll_types();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in the guard.
		$do    = isset( $_POST['tcmha_dash_do'] ) ? sanitize_key( wp_unslash( $_POST['tcmha_dash_do'] ) ) : 'save';
		$title = isset( $_POST['tcmha_dash_title'] ) ? sanitize_text_field( wp_unslash( $_POST['tcmha_dash_title'] ) ) : '';
		$intro = isset( $_POST['tcmha_dash_intro'] ) ? wp_kses_post( wp_unslash( $_POST['tcmha_dash_intro'] ) ) : '';
		// phpcs:enable

		if ( 'publish' === $do && current_user_can( $type->cap->publish_posts ) ) {
			$status = 'publish';
		} elseif ( 'draft' === $do || 'auto-draft' === $post->post_status ) {
			$status = 'draft';
		} else {
			$status = $post->post_status;
		}

		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_title'   => '' !== $title ? $title : $types[ $kind ]['new'],
					'post_content' => $intro,
					'post_status'  => $status,
				)
			),
			true
		);
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}

		$was_live = 'publish' === $post->post_status;
		if ( 'publish' === $status && ! $was_live ) {
			$to = tcmha_dashboard_url( 'polls/answers/' . $post->ID, array( 'done' => 'published' ) );
		} else {
			$to = tcmha_dashboard_url( 'polls/edit/' . $post->ID, array( 'done' => 'draft' === $status ? 'draft' : 'saved' ) );
		}
		wp_safe_redirect( $to, 303 );
		exit;
	}
);

add_action(
	'admin_post_tcmha_dash_poll_trash',
	static function () {
		$post = tcmha_dash_poll_guard( 'trash', 'delete_post' );
		wp_trash_post( $post->ID );
		wp_safe_redirect( tcmha_dashboard_url( 'polls', array( 'done' => 'trashed' ) ), 303 );
		exit;
	}
);
