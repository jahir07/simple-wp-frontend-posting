/**
 * Main js file.
 *
 * @package WFPFrontendPosting
 */

(function ($) {
	("use strict");

	// Function to validate form data.
	function wfpValidateForm(form)
	{
		let isValid       = true;
		let sanitizedData = {};

		const title         = form.find( ".wfp-post-title" ).val();
		const content       = form.find( ".wfp-post-content" ).val();
		const featuredImage = form.find( ".wfp-post-featured-image-field" ).val();

		if (title === "") {
			form.find( ".wfp-post-title" ).siblings( ".alert-msg" ).html( wfp.form_valid );
			isValid = false;
		} else {
			sanitizedData.title = title;
		}

		if (content === "") {
			form
			.find( ".wfp-post-content" )
			.siblings( ".alert-msg" )
			.html( wfp.form_valid );
			isValid = false;
		} else {
			sanitizedData.content = content;
		}

		if (featuredImage === "") {
			form
			.find( ".wfp-post-featured-image-field" )
			.parent()
			.siblings( ".alert-msg" )
			.html( wfp.form_valid );
			isValid = false;
		} else {
			sanitizedData.featuredImage = featuredImage;
		}

		return { isValid, sanitizedData };
	}

	// Function to load featured image from the WordPress media library.
	function wfpLoadFeaturedImage()
	{
		$( ".wfp-post-featured-image" ).on(
			"click",
			function (e) {
				e.preventDefault();

				var $file_frame;
				var $inputField = $( this ).siblings( ".wfp-post-featured-image-field" );

				// If the media frame already exists, reopen it.
				if ($file_frame) {
					$file_frame.open();
					return;
				}

				// Create a new media frame.
				$file_frame = wp.media(
					{
						title: wfp.media_title,
						button: { text: wfp.media_btn },
						multiple: false,
					}
				);

				// When an image is selected, run a function to display the URL.
				$file_frame.on(
					"select",
					function () {
						var attachment = $file_frame.state().get( "selection" ).first().toJSON();
						$inputField.val( attachment.url );
					}
				);

				// Open the media frame.
				$file_frame.open();
			}
		);
	}

	// Function to handle AJAX action for posting form data.
	function wfpHandleAjaxPost()
	{
		$( document ).on(
			"click",
			'.wfp-posting-form button[type="button"]',
			function (e) {
				e.preventDefault();

				const form                       = $( this ).closest( ".wfp-posting-form" );
				const { isValid, sanitizedData } = wfpValidateForm( form );

				if ( ! isValid) {
					return;
				}

				// Show loading indicator.
				jQuery( ".spinner-border" ).show();

				// Manually create the data object to avoid using form.serialize() directly.
				const formData = {
					wfp_edit_post_id: form.find( ".wfp-edit-post-id" ).val(),
					wfp_title: sanitizedData.title,
					wfp_content: sanitizedData.content,
					wfp_featured_image: sanitizedData.featuredImage,
					nonce: wfp.nonce,
					action: "posting_form_action",
				};

				// Show loading indicator.
				$( ".spinner-border" ).show();
				$.ajax(
					{
						type: "POST",
						url: wfp.ajax_url,
						data: formData,

					}
				).done(
					function (response) {
						if (response.success === false) {
								$( ".wfp-notice" ).html(
									'<span class="text-danger">' + response.data + "</span>"
								);
						} else {
							$( ".wfp-notice" ).html(
								'<span class="text-success">' + response.data.message + "</span>"
							);
							// Hide loading indicator.
							$( ".spinner-border" ).hide();

							var draftListHtml = "<ul>";
							response.data.update_list.forEach(
								function (item) {
									draftListHtml += '<li class="wfp-edit-draft">';
									draftListHtml +=
									'<a href="#" data-post_id="' +
									item.id +
									'">' +
									item.title +
									"</a>";
									draftListHtml += "</li>";
								}
							);
							draftListHtml += "</ul>";

							// Update the list.
							$( ".wfp-draft-lists" ).html( draftListHtml );
							// Form field clear.
							$( ".wfp-posting-form" )[0].reset();

							// Clear the value of the hidden input field with class 'wfp-edit-post-id'.
							$( ".wfp-edit-post-id" ).val( "" );

							// Remove alert message if exists.
							$( ".alert-msg" ).text( "" );
						}
					}
				).fail(
					function () {
						setTimeout(
							function () {
								onErasureFailure(); },
							500
						);
					}
				);
			}
		);
	}

	// Event handler for draft list items.
	function wfpHandleDraftItemClick()
	{
		$( document ).on(
			"click",
			".wfp-draft-lists .wfp-edit-draft a",
			function (e) {
				e.preventDefault();

				var postId = $( this ).data( "post_id" );
				$( ".wfp-edit-post-id" ).val( postId );

				// Use AJAX to fetch draft information.
				$.ajax(
					{
						type: "POST",
						url: wfp.ajax_url,
						data: {
							action: "get_post_data_by_id",
							post_id: postId,
							nonce: wfp.nonce,
						},
						success: function (response) {
							if (response.success) {
								// Populate form fields.
								$( '.wfp-posting-form input[name="wfp_title"]' ).val(
									response.data.title
								);
								$( '.wfp-posting-form textarea[name="wfp_content"]' ).val(
									response.data.content
								);
								$( '.wfp-posting-form input[name="wfp_featured_image"]' ).val(
									response.data.featured_image
								);

								// Show form.
								$( ".wfp-posting-form" ).show();
							} else {
								// Handle error.
								console.error( "Error fetching draft data:", response.data );
							}
						},
						error: function (jqXHR, textStatus, errorThrown) {
							console.error( "AJAX error:", textStatus, errorThrown );
						},
					}
				);
			}
		);
	}

	// Initialize the functionality.
	function init()
	{
		wfpLoadFeaturedImage();
		wfpHandleAjaxPost();
		wfpHandleDraftItemClick();
	}

	// Execute the initialization function when the document is ready.
	$( document ).ready(
		function () {
			init();
		}
	);
})( jQuery );
