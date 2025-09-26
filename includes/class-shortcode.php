<?php
/**
 * Handles shortcode functionality for WFPFrontendPosting.
 *
 * This class is responsible for defining and handling shortcodes
 * within the plugin, ensuring they display correctly and perform
 * their intended functions.
 *
 * @package WFPFrontendPosting
 * @subpackage WFPFrontendPosting\Includes
 * @since 1.0
 */

namespace WFPFrontendPosting\Includes;

/**
 * Class Shortcode.
 *
 * Holds the entire shortcode functionality and its frontend outlook.
 *
 * @since 1.0
 */
class Shortcode {


	/**
	 * Constructor.
	 *
	 * Initializes the shortcode functionality by registering the shortcodes
	 * and setting up the necessary hooks.
	 */
	public function __construct() {
		add_shortcode( 'wfp_frontend_posting', array( $this, 'render_frontend_posting_shortcode' ) );
	}

	/**
	 * Renders the frontend posting shortcode.
	 *
	 * This function processes the shortcode attributes, generates the
	 * necessary HTML output, and returns it for display on the frontend.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string The HTML output of the shortcode.
	 */
	public function render_frontend_posting_shortcode( $atts ) {
		$pairs = array(
			'title' => esc_html__( 'Publish your post', 'wfp-frontend-posting' ),
		);

		$shortcode_atts = shortcode_atts( $pairs, $atts );

		// load css.
		wp_enqueue_style( 'wfp-frontend-posting' );

		// load js.
		wp_enqueue_script( 'wfp-frontend-posting' );

		// media enqueue.
		wp_enqueue_media();

		// if current user info.
		$current_user   = wp_get_current_user();
		$logged_in_user = is_user_logged_in();

		ob_start();
		if ( $logged_in_user ) {
			?>
			<div class="wfp-post-section">
				<h3 class="wfp-mt-5"><?php echo esc_html( $shortcode_atts['title'] ); ?></h3>

				<!-- loader -->
				<div class="spinner-border" role="status" style="display:none"></div>

				<!-- notice -->
				<div class="wfp-notice"></div>

				<div class="wfp-row wfp-p-3">
					<div class="wfp-col-md-6">
						
						<div class="wfp-posting-area">
							<form action="" class="wfp-posting-form" method="POST">
								<div class="wfp-mb-4">
									<label for="wfp-post-title"><?php esc_html_e( 'Title', 'wfp-frontend-posting' ); ?></label>
									<input name="wfp_title" type="text" class="wfp-post-title wfp-mt-2" placeholder="<?php esc_attr_e( 'Title', 'wfp-frontend-posting' ); ?>" value="" required>
									<div class="alert-msg text-danger"></div>
								</div>

								<div class="wfp-mb-4">
									<label for="wfp-post-content"><?php esc_html_e( 'Content', 'wfp-frontend-posting' ); ?></label>
									<textarea name="wfp_content" class="wfp-post-content wfp-mt-2" placeholder="<?php esc_attr_e( 'Content', 'wfp-frontend-posting' ); ?>" required></textarea>
									<div class="alert-msg text-danger"></div>
								</div>

								<div class="wfp-mb-4 position-relative">
									<label for="wfp-post-featured-image"><?php esc_html_e( 'Featured image', 'wfp-frontend-posting' ); ?></label>
									<div class="d-flex wfp-mt-2">
										<input type="text" name="wfp_featured_image" class="wfp-post-featured-image-field" readonly>
										<button class="wfp-post-featured-image"><?php esc_html_e( 'File Upload', 'wfp-frontend-posting' ); ?></button>
									</div>
									<div class="alert-msg text-danger"></div>
								</div>
								<input type="hidden" class="wfp-edit-post-id" name="wfp_edit_post_id" value="">
								<button type="button" class="wfp-action-btn text-white mt-4"><?php esc_html_e( 'Submit', 'wfp-frontend-posting' ); ?></button>
							</form>
						</div>
					</div>

					
					<?php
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

					if ( $draft_lists->have_posts() ) {
						?>
					<div class="wfp-col-md-6 wfp-mt-5">
						<div class="wfp-draft-lists wfp-mt-5">
							<ul>
								<?php
								foreach ( $draft_lists->posts as $post_id ) {
									$post_title = get_the_title( $post_id );
									?>
									<li class="wfp-edit-draft">
										<a href="#" data-post_id="<?php echo esc_attr( $post_id ); ?>"><?php echo esc_html( $post_title ); ?></a>
									</li>
								<?php } ?>
							</ul>
						</div>
						<!-- /.wfp-draft-lists -->
					</div>
						<?php
					}
					wp_reset_postdata();
					?>
				</div>
			</div>
			<!-- /.wfp-post-section -->
			<?php
		}

		return ob_get_clean();
	}
}
