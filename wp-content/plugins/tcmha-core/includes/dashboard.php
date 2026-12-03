<?php
/**
 * Organizer dashboard: a simple front-end home at /dashboard/ for the tools we build, so staff and
 * volunteers can do their work without the rest of WP admin.
 *
 * - Who can use it: anyone with the tcmha_use_dashboard capability. Administrators and editors
 *   have it. The "Organizer (dashboard only)" role is for people who only need the dashboard:
 *   they log in, land here, and are sent back here if they open WP admin.
 * - Adding a tool: hook the tcmha_dashboard_tools filter and add an entry (see
 *   tcmha_dashboard_tools() for the keys). The tool gets its own address, /dashboard/<slug>/...,
 *   a card on the dashboard home, and a link in the dashboard menu.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

const TCMHA_DASHBOARD_SLUG = 'dashboard';
const TCMHA_DASHBOARD_CAP  = 'tcmha_use_dashboard';
// Bump when roles, capabilities, or dashboard addresses change, so they are set up again once.
const TCMHA_DASHBOARD_SETUP_VERSION = '1';

/* ---------------------------------------------------------------------------------------------
 * Roles and capabilities
 * ------------------------------------------------------------------------------------------- */

/**
 * Capabilities for both poll types (meeting polls and polls share one set).
 *
 * @return string[]
 */
function tcmha_poll_caps() {
	return array(
		'edit_tcmha_polls',
		'edit_others_tcmha_polls',
		'edit_published_tcmha_polls',
		'edit_private_tcmha_polls',
		'publish_tcmha_polls',
		'read_private_tcmha_polls',
		'delete_tcmha_polls',
		'delete_others_tcmha_polls',
		'delete_published_tcmha_polls',
		'delete_private_tcmha_polls',
	);
}

/**
 * Give administrators and editors the dashboard and poll capabilities, and create or refresh the
 * Organizer role.
 */
function tcmha_dashboard_setup_roles() {
	$caps = array_merge( array( TCMHA_DASHBOARD_CAP ), tcmha_poll_caps() );

	foreach ( array( 'administrator', 'editor' ) as $name ) {
		$role = get_role( $name );
		if ( $role ) {
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	// Organizers: the dashboard, all polls, and uploading pictures and files for them. Nothing else.
	$organizer = array_merge( array( 'read', 'upload_files' ), $caps );
	$role      = get_role( 'tcmha_organizer' );
	if ( $role ) {
		foreach ( $organizer as $cap ) {
			$role->add_cap( $cap );
		}
	} else {
		add_role( 'tcmha_organizer', __( 'Organizer (dashboard only)', 'tcmha' ), array_fill_keys( $organizer, true ) );
	}
}

/**
 * Whether a user only uses the dashboard (not an editor or administrator).
 *
 * @param WP_User|null $user User, or the current user.
 * @return bool
 */
function tcmha_dashboard_only_user( $user = null ) {
	$user = $user instanceof WP_User ? $user : wp_get_current_user();
	return $user->exists() && user_can( $user, TCMHA_DASHBOARD_CAP ) && ! user_can( $user, 'edit_others_posts' );
}

// People can change the description (alt text) of pictures they uploaded, even without edit_posts.
add_filter(
	'map_meta_cap',
	static function ( $caps, $cap, $user_id, $args ) {
		if ( 'edit_post' !== $cap || empty( $args[0] ) ) {
			return $caps;
		}
		$post = get_post( (int) $args[0] );
		if ( ! $post || 'attachment' !== $post->post_type || (int) $post->post_author !== (int) $user_id ) {
			return $caps;
		}
		return user_can( $user_id, 'upload_files' ) ? array( 'upload_files' ) : $caps;
	},
	10,
	4
);

/* ---------------------------------------------------------------------------------------------
 * Addresses
 * ------------------------------------------------------------------------------------------- */

/**
 * Register /dashboard/ and /dashboard/<tool>/<anything>/.
 */
function tcmha_dashboard_rewrite_rules() {
	add_rewrite_rule( '^' . TCMHA_DASHBOARD_SLUG . '/?$', 'index.php?tcmha_dash=home', 'top' );
	add_rewrite_rule( '^' . TCMHA_DASHBOARD_SLUG . '/([a-z0-9-]+)(?:/(.*?))?/?$', 'index.php?tcmha_dash=$matches[1]&tcmha_dash_path=$matches[2]', 'top' );
}

add_action(
	'init',
	static function () {
		tcmha_dashboard_rewrite_rules();
		if ( get_option( 'tcmha_dashboard_setup' ) !== TCMHA_DASHBOARD_SETUP_VERSION ) {
			tcmha_dashboard_setup_roles();
			flush_rewrite_rules( false );
			update_option( 'tcmha_dashboard_setup', TCMHA_DASHBOARD_SETUP_VERSION, true );
		}
	},
	20 // After the post types register, so the flush keeps their addresses.
);

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'tcmha_dash';
		$vars[] = 'tcmha_dash_path';
		return $vars;
	}
);

/**
 * Dashboard address.
 *
 * @param string $path Path inside the dashboard, e.g. "polls/edit/12".
 * @param array  $args Query args.
 * @return string
 */
function tcmha_dashboard_url( $path = '', $args = array() ) {
	$path = trim( (string) $path, '/' );
	$url  = home_url( '/' . TCMHA_DASHBOARD_SLUG . '/' . ( '' === $path ? '' : $path . '/' ) );
	return $args ? add_query_arg( $args, $url ) : $url;
}

/**
 * The dashboard page being asked for, or null when this is not a dashboard request.
 *
 * @return array{tool: string, path: string[]}|null
 */
function tcmha_dashboard_request() {
	$tool = (string) get_query_var( 'tcmha_dash' );
	if ( '' === $tool ) {
		return null;
	}
	$path = array_values( array_filter( explode( '/', (string) get_query_var( 'tcmha_dash_path' ) ), 'strlen' ) );
	return array(
		'tool' => sanitize_key( $tool ),
		'path' => array_map( 'sanitize_key', $path ),
	);
}

/**
 * While true, poll action links (close, pick a time, download...) come back to the dashboard
 * instead of the WP admin edit screen.
 *
 * @param bool|null $set Turn on or off; null to read.
 * @return bool
 */
function tcmha_dashboard_rendering( $set = null ) {
	static $on = false;
	if ( null !== $set ) {
		$on = (bool) $set;
	}
	return $on;
}

/**
 * Whether an admin action was started from the dashboard (so it should return there).
 *
 * @return bool
 */
function tcmha_dashboard_returning() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks where to go back to; the action checks its own nonce.
	return isset( $_REQUEST['from'] ) && 'dashboard' === sanitize_key( wp_unslash( $_REQUEST['from'] ) );
}

/* ---------------------------------------------------------------------------------------------
 * Tools
 * ------------------------------------------------------------------------------------------- */

/**
 * Tools the current user can use, in menu order.
 *
 * Each tool, keyed by its address slug:
 * - label:       Menu and card title.
 * - description: One plain sentence for the card.
 * - cap:         Capability needed (defaults to tcmha_use_dashboard).
 * - render:      callable( string[] $path ): array{title: string, html: string, crumbs?: array, status?: int}.
 *                Called before the page is printed, so it may redirect or enqueue assets.
 * - links:       Card buttons: array of array{label: string, url: string, primary?: bool}.
 * - summary:     Optional callable returning one short line for the card, e.g. "2 open polls".
 * - order:       Menu position (lower first).
 *
 * @return array<string, array>
 */
function tcmha_dashboard_tools() {
	$tools = (array) apply_filters( 'tcmha_dashboard_tools', array() );
	$out   = array();
	foreach ( $tools as $slug => $tool ) {
		$tool = wp_parse_args(
			$tool,
			array(
				'label'       => $slug,
				'description' => '',
				'cap'         => TCMHA_DASHBOARD_CAP,
				'render'      => null,
				'links'       => array(),
				'summary'     => null,
				'order'       => 50,
			)
		);
		if ( 'home' !== $slug && is_callable( $tool['render'] ) && current_user_can( TCMHA_DASHBOARD_CAP ) && current_user_can( $tool['cap'] ) ) {
			$out[ sanitize_key( $slug ) ] = $tool;
		}
	}
	uasort(
		$out,
		static function ( $a, $b ) {
			return (int) $a['order'] <=> (int) $b['order'];
		}
	);
	return $out;
}

/**
 * Small notice for the top of a dashboard page. Focused on load so screen readers hear it.
 *
 * @param string $message Text.
 * @param string $type    'ok' or 'error'.
 * @return string HTML.
 */
function tcmha_dashboard_notice( $message, $type = 'ok' ) {
	return sprintf(
		'<div class="tcmha-dash-notice tcmha-dash-notice--%1$s" role="%2$s" tabindex="-1" data-tcmha-focus>%3$s</div>',
		esc_attr( 'error' === $type ? 'error' : 'ok' ),
		'error' === $type ? 'alert' : 'status',
		wp_kses_post( wpautop( $message ) )
	);
}

/**
 * Dashboard home: a card for each tool.
 *
 * @return array
 */
function tcmha_dashboard_home_page() {
	$tools = tcmha_dashboard_tools();
	$user  = wp_get_current_user();
	ob_start();
	?>
	<p class="tcmha-dash-lead">
		<?php
		/* translators: %s: the person's name */
		echo esc_html( sprintf( __( 'Hi, %s. What would you like to do?', 'tcmha' ), $user->display_name ) );
		?>
	</p>
	<?php if ( ! $tools ) : ?>
		<p><?php esc_html_e( 'There are no tools for your account yet.', 'tcmha' ); ?></p>
	<?php else : ?>
		<ul class="tcmha-dash-cards">
			<?php foreach ( $tools as $slug => $tool ) : ?>
				<li class="tcmha-dash-card">
					<h2 class="tcmha-dash-card__title"><a href="<?php echo esc_url( tcmha_dashboard_url( $slug ) ); ?>"><?php echo esc_html( $tool['label'] ); ?></a></h2>
					<?php if ( '' !== $tool['description'] ) : ?>
						<p><?php echo esc_html( $tool['description'] ); ?></p>
					<?php endif; ?>
					<?php
					$summary = is_callable( $tool['summary'] ) ? (string) call_user_func( $tool['summary'] ) : '';
					if ( '' !== $summary ) :
						?>
						<p class="tcmha-dash-card__summary"><?php echo esc_html( $summary ); ?></p>
					<?php endif; ?>
					<?php if ( $tool['links'] ) : ?>
						<p class="tcmha-dash-actions">
							<?php foreach ( $tool['links'] as $link ) : ?>
								<a class="tcmha-dash-button<?php echo empty( $link['primary'] ) ? ' tcmha-dash-button--secondary' : ''; ?>" href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
							<?php endforeach; ?>
						</p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php
	return array(
		'title' => __( 'Dashboard', 'tcmha' ),
		'html'  => (string) ob_get_clean(),
	);
}

/* ---------------------------------------------------------------------------------------------
 * Showing a dashboard page
 * ------------------------------------------------------------------------------------------- */

// The pre-launch visitor gate leaves dashboard addresses to the dashboard, which checks its own access.
add_filter(
	'tcmha_visitor_gate_allows_request',
	static function ( $allowed ) {
		return $allowed || null !== tcmha_dashboard_request();
	}
);

add_action(
	'template_redirect',
	static function () {
		$request = tcmha_dashboard_request();
		if ( ! $request ) {
			return;
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );

		$here = tcmha_dashboard_url( 'home' === $request['tool'] ? '' : $request['tool'] . '/' . implode( '/', $request['path'] ) );
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( $here ) );
			exit;
		}

		$tools  = tcmha_dashboard_tools();
		$status = 200;
		if ( ! current_user_can( TCMHA_DASHBOARD_CAP ) ) {
			$status = 403;
			$page   = array(
				'title' => __( 'No access', 'tcmha' ),
				'html'  => '<p>' . esc_html__( 'Your account cannot use the dashboard. If you think it should, email for website help (the address is at the bottom of this page).', 'tcmha' ) . '</p>',
			);
		} elseif ( 'home' === $request['tool'] ) {
			$page = tcmha_dashboard_home_page();
		} elseif ( isset( $tools[ $request['tool'] ] ) ) {
			$page = call_user_func( $tools[ $request['tool'] ]['render'], $request['path'] );
		} else {
			$page = null;
		}

		if ( ! is_array( $page ) ) {
			$status = 404;
			$page   = array(
				'title' => __( 'Page not found', 'tcmha' ),
				'html'  => '<p>' . esc_html__( 'We could not find that page. It may have been deleted, or you may not have access to it.', 'tcmha' ) . '</p><p><a class="tcmha-dash-button" href="' . esc_url( tcmha_dashboard_url() ) . '">' . esc_html__( 'Go to the dashboard', 'tcmha' ) . '</a></p>',
			);
		}

		$page = wp_parse_args(
			$page,
			array(
				'title'  => '',
				'html'   => '',
				'crumbs' => array(),
				'status' => $status,
			)
		);
		status_header( (int) $page['status'] );

		$GLOBALS['tcmha_dashboard_page'] = array_merge(
			$page,
			array(
				'tool'  => $request['tool'],
				'tools' => $tools,
			)
		);

		add_filter(
			'pre_get_document_title',
			static function () use ( $page ) {
				return wp_strip_all_tags( $page['title'] ) . ' · ' . __( 'TCMHA dashboard', 'tcmha' );
			},
			99
		);

		include TCMHA_CORE_DIR . 'templates/dashboard.php';
		exit;
	},
	0 // Before the visitor gate and other redirects.
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! tcmha_dashboard_request() ) {
			return;
		}
		wp_enqueue_style( 'tcmha-dashboard', TCMHA_CORE_URL . 'assets/css/dashboard.css', array(), TCMHA_CORE_VERSION );
		wp_add_inline_style(
			'tcmha-dashboard',
			'@font-face{font-family:"Lexend";font-style:normal;font-weight:400 700;font-display:swap;src:url("' . esc_url( TCMHA_CORE_URL . 'assets/fonts/lexend-latin-variable.woff2' ) . '") format("woff2");}'
		);
		wp_enqueue_script( 'tcmha-dashboard', TCMHA_CORE_URL . 'assets/js/dashboard.js', array(), TCMHA_CORE_VERSION, true );
		wp_localize_script(
			'tcmha-dashboard',
			'tcmhaDashboard',
			array(
				'copy'    => __( 'Copy', 'tcmha' ),
				'copied'  => __( 'Copied', 'tcmha' ),
				'copyFor' => __( 'Copy: %s', 'tcmha' ), // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment
				'leave'   => __( 'You have changes that are not saved. Leave this page?', 'tcmha' ),
			)
		);
	}
);

/* ---------------------------------------------------------------------------------------------
 * Keeping dashboard-only people in the dashboard
 * ------------------------------------------------------------------------------------------- */

// After logging in, dashboard-only people land on the dashboard.
add_filter(
	'login_redirect',
	static function ( $redirect_to, $requested, $user ) {
		if ( ! $user instanceof WP_User || ! tcmha_dashboard_only_user( $user ) ) {
			return $redirect_to;
		}
		if ( '' === (string) $requested || false !== strpos( (string) $redirect_to, '/wp-admin' ) ) {
			return tcmha_dashboard_url();
		}
		return $redirect_to;
	},
	10,
	3
);

/**
 * WP admin sends dashboard-only people back to the dashboard. Uploads, form actions, and their
 * own profile still work.
 */
function tcmha_dashboard_keep_out_of_admin() {
	if ( wp_doing_ajax() || wp_doing_cron() || ! tcmha_dashboard_only_user() ) {
		return;
	}
	global $pagenow;
	if ( in_array( $pagenow, array( 'admin-post.php', 'async-upload.php', 'media-upload.php', 'profile.php' ), true ) ) {
		return;
	}
	wp_safe_redirect( tcmha_dashboard_url() );
	exit;
}
add_action( 'admin_init', 'tcmha_dashboard_keep_out_of_admin' );
// Screens they cannot open stop before admin_init, so catch those too.
add_action( 'admin_page_access_denied', 'tcmha_dashboard_keep_out_of_admin' );

// No WordPress toolbar for them; the dashboard has its own menu.
add_filter(
	'show_admin_bar',
	static function ( $show ) {
		return tcmha_dashboard_only_user() ? false : $show;
	}
);

// Editors and administrators get a Dashboard link in the toolbar.
add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( ! current_user_can( TCMHA_DASHBOARD_CAP ) ) {
			return;
		}
		$bar->add_node(
			array(
				'id'    => 'tcmha-dashboard',
				'title' => __( 'Organizer dashboard', 'tcmha' ),
				'href'  => tcmha_dashboard_url(),
			)
		);
	},
	80
);

// And on the WP admin welcome box.
add_filter(
	'tcmha_admin_quick_links',
	static function ( $links ) {
		if ( current_user_can( TCMHA_DASHBOARD_CAP ) ) {
			$links[] = array(
				'label' => __( 'Open the organizer dashboard', 'tcmha' ),
				'url'   => tcmha_dashboard_url(),
			);
		}
		return $links;
	}
);
