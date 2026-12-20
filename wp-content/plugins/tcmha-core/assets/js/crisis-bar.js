/**
 * Keep the page's scroll padding equal to the sticky crisis bar's real height, so focused
 * or linked-to content is never hidden under it (WCAG 2.4.11), whatever the screen size,
 * zoom level, or text size.
 */
( function () {
	var bar = document.querySelector( '.tcmha-crisis-bar' );
	if ( ! bar ) {
		return;
	}

	function update() {
		var top = parseFloat( window.getComputedStyle( bar ).top ) || 0;
		document.documentElement.style.setProperty( '--tcmha-crisis-bar-offset', ( bar.offsetHeight + top ) + 'px' );
	}

	update();

	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( update ).observe( bar );
	} else {
		window.addEventListener( 'resize', update );
	}
}() );
