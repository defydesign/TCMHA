<?php
/**
 * Helpers for the Elementor Theme Builder header, footer, and page templates.
 *
 * - [tcmha_crisis_numbers]: the crisis numbers as a list, read from the same source as the
 *   crisis bar (tcmha_crisis_actions()), so nobody types a crisis number into a page.
 * - A "Skip to main content" link before everything else, and its target right after the
 *   Theme Builder header. Atomic (V4) elements cannot set an HTML id through the MCP, so the
 *   target is printed here instead.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Crisis numbers as an accessible list of links.
 *
 * Attributes:
 * - include_911: "yes" (default) or "no".
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function tcmha_crisis_numbers_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'include_911' => 'yes' ), $atts, 'tcmha_crisis_numbers' );

	$items = '';
	foreach ( tcmha_crisis_actions() as $action ) {
		if ( 'no' === $atts['include_911'] && 'tel:911' === $action['href'] ) {
			continue;
		}
		$items .= sprintf(
			'<li><a href="%1$s">%2$s</a></li>',
			esc_url( $action['href'], array( 'tel', 'sms', 'https' ) ),
			esc_html( $action['label'] )
		);
	}

	return '<ul class="tcmha-crisis-list">' . $items . '</ul>';
}
add_shortcode( 'tcmha_crisis_numbers', 'tcmha_crisis_numbers_shortcode' );

/*
 * Skip link: first focusable thing on the page, before the crisis bar (which prints at 5).
 */
add_action(
	'wp_body_open',
	static function () {
		printf(
			'<a class="tcmha-skip-link" href="#tcmha-main">%s</a>',
			esc_html__( 'Skip to main content', 'tcmha' )
		);
	},
	1
);

/*
 * Skip link target, right after the Theme Builder header.
 */
add_action(
	'elementor/theme/after_do_header',
	static function () {
		echo '<div id="tcmha-main" class="tcmha-skip-target" tabindex="-1"></div>';
	}
);

/*
 * Pages with no Theme Builder header (Elementor Canvas) never print the target, so drop the
 * link there rather than leave a skip link that goes nowhere.
 */
add_action(
	'wp_footer',
	static function () {
		?>
		<script>
		( function () {
			if ( ! document.getElementById( 'tcmha-main' ) ) {
				var link = document.querySelector( '.tcmha-skip-link' );
				if ( link ) { link.remove(); }
			}
		}() );
		</script>
		<?php
	},
	99
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'tcmha-site-parts', TCMHA_CORE_URL . 'assets/css/site-parts.css', array(), TCMHA_CORE_VERSION );
	}
);
