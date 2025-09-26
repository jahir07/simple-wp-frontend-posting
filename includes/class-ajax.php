<?php
/**
 * Handles AJAX functionality for the plugin.
 *
 * This class defines all code necessary to run AJAX-related actions
 * and filters in the plugin.
 *
 * @package WFPFrontendPosting
 * @subpackage WFPFrontendPosting\Includes
 * @since 1.0
 */

namespace WFPFrontendPosting\Includes;

/**
 * Class Ajax.
 *
 * This class handle all ajax functionality of creating posts, get posts
 * by specific id. Load Post lists as well.
 *
 * @since 1.0
 */
class Ajax {


	/**
	 * Constructor.
	 *
	 * Initialize the AJAX functionality by registering the AJAX actions
	 * and hooks required for the plugin.
	 */
	public function __construct() {
		// Ajax hook for logged in user.
		add_action( 'wp_ajax_posting_form_action', array( $this, 'posting_form_action_callback' ) );
		add_action( 'wp_ajax_get_post_data_by_id', array( $this, 'get_post_data_by_id_callback' ) );
	}

	/**
	 * Handles AJAX request for creating a new post with featured image.
	 *
	 * @return void
	 */
	public function posting_form_action_callback() {
		// Verify nonce for security.
		if ( ! check_ajax_referer( 'wfp_nonce', 'nonce', false ) ) {
			wp_send_json_error( esc_html__( 'You are not permitted for posting.', 'wfp-frontend-posting' ) );
			return;
		}

		// Check user is logged in or not.
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( esc_html__( 'You must be logged in to create posts.', 'wfp-frontend-posting' ) );
			return;
		}

		// Validate form data.
		if ( ! isset( $_POST['wfp_title'], $_POST['wfp_content'], $_POST['wfp_featured_image'] ) ) {
			wp_send_json_error( esc_html__( 'Please check form data.', 'wfp-frontend-posting' ) );
			return;
		}

		// Sanitize form inputs.
		$post_id        = isset( $_POST['wfp_edit_post_id'] ) ? absint( $_POST['wfp_edit_post_id'] ) : 0;
		$title          = sanitize_text_field( wp_unslash( $_POST['wfp_title'] ) );
		$content        = sanitize_textarea_field( wp_unslash( $_POST['wfp_content'] ) );
		$featured_image = esc_url_raw( wp_unslash( $_POST['wfp_featured_image'] ) );

		// Prepare form data for validation.
		$form_data = array(
			'wfp_title'          => $title,
			'wfp_content'        => $content,
			'wfp_featured_image' => $featured_image,
		);

		// Validate the form data.
		$validation_errors = $this->validate_post_data( $form_data );
		if ( ! empty( $validation_errors ) ) {
			wp_send_json_error( $validation_errors );
			return;
		}

		// Process the post data.
		if ( $post_id ) {
			// Update the existing post.
			$post_args = array(
				'ID'           => $post_id,
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'draft',
			);
			$updated   = wp_update_post( $post_args );

			if ( is_wp_error( $updated ) ) {
				wp_send_json_error( esc_html__( 'Failed to update post.', 'wfp-frontend-posting' ) );
				return;
			}

			if ( $updated ) {
				$update_msg = esc_html__( 'Post updated successfully.', 'wfp-frontend-posting' );
				$this->set_featured_image( $featured_image, $post_id, $update_msg );
				return;
			}
		} else {
			// Create a new post.
			$post_args = array(
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'draft',
			);

			$post_id = wp_insert_post( $post_args );

			if ( is_wp_error( $post_id ) ) {
				wp_send_json_error( $post_id->get_error_message() );
				return;
			}

			if ( $post_id ) {
				$post_msg = esc_html__( 'The post is created successfully as draft.', 'wfp-frontend-posting' );
				$this->set_featured_image( $featured_image, $post_id, $post_msg );
			}
		}

		wp_die();
	}

	/**
	 * Get Post Data by id by AJAX request.
	 *
	 * @return void
	 */
	public function get_post_data_by_id_callback() {
		// Check nonce.
		$security = check_ajax_referer( 'wfp_nonce', 'nonce' );
		if ( ! $security ) {
			wp_send_json_error( esc_html__( 'Your are not permitted for posting.', 'wfp-frontend-posting' ) );
			return;
		}

		if ( isset( $_POST['post_id'] ) ) {
			$post_id = abs( intval( $_POST['post_id'] ) );
		} else {
			wp_send_json_error( esc_html__( 'Missing post ID.', 'wfp-frontend-posting' ) );
			return;
		}

		$post = get_post( $post_id );

		if ( ! $post ) {
			wp_send_json_error( esc_html__( 'No Post found.', 'wfp-frontend-posting' ) );
			return;
		}

		$title          = $post->post_title;
		$content        = $post->post_content;
		$featured_image = wp_get_attachment_image_src( get_post_thumbnail_id( $post->ID ), 'full' );

		$featured_image = isset( $featured_image ) ? $featured_image[0] : '';

		if ( ! $post || 'post' !== $post->post_type || 'draft' !== $post->post_status ) {
			wp_send_json_error( esc_html__( 'Draft post not found.', 'wfp-frontend-posting' ) );
			return;
		}

		// Prepare data to send back.
		$data = array(
			'title'          => $title,
			'content'        => $content,
			'featured_image' => $featured_image,
		);

		wp_send_json_success( $data );
	}


	/**
	 * Validates form data for creating a new post.
	 *
	 * @param array $data The form data to validate.
	 * @return array An array of error messages if any validation fails, empty array on success.
	 */
	public function validate_post_data( $data ) {
		$errors = array();

		if ( empty( $data['wfp_title'] ) ) {
			$errors['wfp_title'] = esc_html__( 'Please enter title.', 'wfp-frontend-posting' );
		}

		if ( empty( $data['wfp_content'] ) ) {
			$errors['wfp_content'] = esc_html__( 'Please enter content.', 'wfp-frontend-posting' );
		}

		// Featured image validation.
		if ( ! empty( $data['wfp_featured_image'] ) ) {
			$featured_image_url = esc_url( $data['wfp_featured_image'] );
			if ( ! wp_http_validate_url( $featured_image_url ) ) {
				$errors['wfp_featured_image'] = esc_html__( 'Invalid featured image URL provided.', 'wfp-frontend-posting' );
			}
		}

		return $errors;
	}

	/**
	 * Update the list Data.
	 *
	 * @return array
	 */
	public function update_the_list() {
		$current_user_id = get_current_user_id();
		$args            = array(
			'post_type'      => 'post',
			'posts_per_page' => 10,
			'post_status'    => 'draft',
			'no_found_rows'  => true,
			'author'         => $current_user_id,
			'fields'         => 'ids',
		);

		$draft_lists = new \WP_Query( $args );
		$data        = array();

		if ( $draft_lists->have_posts() ) {
			foreach ( $draft_lists->posts as $post_id ) {
				$post_title = get_the_title( $post_id );
				$data[]     = array(
					'id'    => $post_id,
					'title' => $post_title,
				);
			}
		}

		wp_reset_postdata();
		return $data;
	}

	/**
	 * Set Featured Image.
	 *
	 * This function sets the featured image for a given post.
	 *
	 * @param string  $featured_image URL of the featured image.
	 * @param integer $post_id        ID of the post to which the image will be attached.
	 * @param string  $message        Additional message related to the featured image setting.
	 * @return void
	 */
	private function set_featured_image( $featured_image, $post_id, $message ) {
		// Update featured image.
		if ( $featured_image ) {
			$attachment_id = attachment_url_to_postid( $featured_image );

			if ( ! is_wp_error( $attachment_id ) ) {
				set_post_thumbnail( $post_id, $attachment_id );
			} else {
				// Handle potential error retrieving attachment ID.
				wp_send_json_error( esc_html__( 'Check attachment id.', 'wfp-frontend-posting' ) );
				return;
			}
		}

		// Update the draft post list.
		$update_list = $this->update_the_list();

		$data = array(
			'message'     => $message,
			'update_list' => $update_list,
		);

		// Success response.
		wp_send_json_success( $data );
	}
}
