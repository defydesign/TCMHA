<?php
/**
 * REST access to staff-only tags: only for people who can edit content.
 *
 * @package TCMHA_Core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Terms controller that is closed to the public.
 */
class TCMHA_Staff_Terms_Controller extends WP_REST_Terms_Controller {

	/**
	 * Whether the current user may list terms.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		return $this->staff_only() ?? parent::get_items_permissions_check( $request );
	}

	/**
	 * Whether the current user may read a term.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_item_permissions_check( $request ) {
		return $this->staff_only() ?? parent::get_item_permissions_check( $request );
	}

	/**
	 * Error for people who can't edit content.
	 *
	 * @return WP_Error|null
	 */
	private function staff_only() {
		return current_user_can( 'edit_posts' ) ? null : new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'tcmha' ), array( 'status' => rest_authorization_required_code() ) );
	}
}
