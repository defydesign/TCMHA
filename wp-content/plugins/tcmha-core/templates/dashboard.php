<?php
/**
 * Organizer dashboard page (no theme header or footer): white top bar with the dashboard menu,
 * page title, the tool's content, and a small footer with help.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

$tcmha_page  = $GLOBALS['tcmha_dashboard_page'];
$tcmha_user  = wp_get_current_user();
$tcmha_help  = function_exists( 'tcmha_admin_support_email' ) ? tcmha_admin_support_email() : get_option( 'admin_email' );
$tcmha_crumb = (array) $tcmha_page['crumbs'];
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
		<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php endif; ?>
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'tcmha-dash-page' ); ?>>
<?php wp_body_open(); ?>
<a class="tcmha-dash-skip" href="#tcmha-dash-main"><?php esc_html_e( 'Skip to main content', 'tcmha' ); ?></a>

<header class="tcmha-dash-top">
	<div class="tcmha-dash-wrap tcmha-dash-top__inner">
		<a class="tcmha-dash-brand" href="<?php echo esc_url( tcmha_dashboard_url() ); ?>">
			<strong>TCMHA</strong>
			<span><?php esc_html_e( 'Dashboard', 'tcmha' ); ?></span>
		</a>
		<?php if ( current_user_can( TCMHA_DASHBOARD_CAP ) ) : ?>
			<nav class="tcmha-dash-nav" aria-label="<?php esc_attr_e( 'Dashboard', 'tcmha' ); ?>">
				<ul>
					<li><a href="<?php echo esc_url( tcmha_dashboard_url() ); ?>" <?php echo 'home' === $tcmha_page['tool'] ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Home', 'tcmha' ); ?></a></li>
					<?php foreach ( $tcmha_page['tools'] as $tcmha_slug => $tcmha_tool ) : ?>
						<li><a href="<?php echo esc_url( tcmha_dashboard_url( $tcmha_slug ) ); ?>" <?php echo $tcmha_slug === $tcmha_page['tool'] ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $tcmha_tool['label'] ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>
		<div class="tcmha-dash-account">
			<span class="tcmha-dash-account__name">
				<?php
				/* translators: %s: the person's name */
				echo esc_html( sprintf( __( 'Signed in as %s', 'tcmha' ), $tcmha_user->display_name ) );
				?>
			</span>
			<a href="<?php echo esc_url( admin_url( 'profile.php' ) ); ?>"><?php esc_html_e( 'Your account', 'tcmha' ); ?></a>
			<a href="<?php echo esc_url( wp_logout_url() ); ?>"><?php esc_html_e( 'Log out', 'tcmha' ); ?></a>
		</div>
	</div>
</header>

<main id="tcmha-dash-main" class="tcmha-dash-main" tabindex="-1">
	<div class="tcmha-dash-wrap">
		<?php if ( $tcmha_crumb ) : ?>
			<nav class="tcmha-dash-crumbs" aria-label="<?php esc_attr_e( 'You are here', 'tcmha' ); ?>">
				<ol>
					<?php foreach ( $tcmha_crumb as $tcmha_link ) : ?>
						<li><a href="<?php echo esc_url( $tcmha_link['url'] ); ?>"><?php echo esc_html( $tcmha_link['label'] ); ?></a></li>
					<?php endforeach; ?>
					<li><span aria-current="page"><?php echo esc_html( $tcmha_page['title'] ); ?></span></li>
				</ol>
			</nav>
		<?php endif; ?>
		<h1 class="tcmha-dash-title"><?php echo esc_html( $tcmha_page['title'] ); ?></h1>
		<?php echo $tcmha_page['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built and escaped by the tool. ?>
	</div>
</main>

<footer class="tcmha-dash-footer">
	<div class="tcmha-dash-wrap">
		<p>
			<?php if ( $tcmha_help ) : ?>
				<?php esc_html_e( 'Stuck?', 'tcmha' ); ?>
				<a href="<?php echo esc_url( 'mailto:' . $tcmha_help ); ?>"><?php esc_html_e( 'Email for website help', 'tcmha' ); ?></a>
				&middot;
			<?php endif; ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'See the website', 'tcmha' ); ?></a>
			<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
				&middot; <a href="<?php echo esc_url( admin_url() ); ?>"><?php esc_html_e( 'WP admin', 'tcmha' ); ?></a>
			<?php endif; ?>
		</p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
