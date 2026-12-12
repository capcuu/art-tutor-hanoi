<?php
/**
 * Cloudinary upload widget on comment forms (logged-in users).
 *
 * Used on Learner's artworks posts, Drawing Guide lesson pages,
 * and Kids contest-prep session pages (homework / bài tập submissions).
 *
 * @package Art_Tutor_Hanoi
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current (or given) page is a Drawing Guide lesson
 * (child/descendant of /drawing-guide/, not the index itself).
 *
 * @param WP_Post|int|null $post Post object or ID.
 * @return bool
 */
function ath_is_drawing_guide_lesson( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || 'page' !== $post->post_type ) {
		return false;
	}

	$guide = get_page_by_path( 'drawing-guide' );
	if ( ! $guide ) {
		return false;
	}

	$guide_id = (int) $guide->ID;
	if ( (int) $post->ID === $guide_id ) {
		return false;
	}

	if ( (int) $post->post_parent === $guide_id ) {
		return true;
	}

	$ancestors = get_post_ancestors( $post );
	return in_array( $guide_id, array_map( 'intval', $ancestors ), true );
}

/**
 * Whether Cloudinary comment upload UI should load on this request.
 *
 * @return bool
 */
function ath_comment_cloudinary_upload_enabled() {
	if ( ath_is_learner_artwork_post() ) {
		return true;
	}

	if ( ! is_page() ) {
		return false;
	}

	if ( ath_is_drawing_guide_lesson() ) {
		return true;
	}

	return function_exists( 'ath_is_kids_contest_session_page' ) && ath_is_kids_contest_session_page();
}

/**
 * Body class so Drawing Guide lessons share Students' Artworks comment CSS.
 *
 * @param string[] $classes Body classes.
 * @return string[]
 */
function ath_drawing_guide_lesson_body_class( $classes ) {
	if ( ath_is_drawing_guide_lesson() ) {
		$classes[] = 'ath-drawing-guide-lesson';
	}

	return $classes;
}

add_filter( 'body_class', 'ath_drawing_guide_lesson_body_class' );

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! is_user_logged_in() || ! ath_comment_cloudinary_upload_enabled() ) {
			return;
		}

		wp_enqueue_script(
			'cloudinary-upload-widget',
			'https://widget.cloudinary.com/v2.0/global/all.js',
			array(),
			null,
			true
		);

		$folder = get_post() ? get_post()->post_name : 'comments';

		wp_add_inline_script(
			'cloudinary-upload-widget',
			sprintf(
				'(function(){
					function init(){
						var btn=document.getElementById("ath-cloudinary-upload");
						if(!btn||btn.dataset.bound||typeof cloudinary==="undefined")return;
						btn.dataset.bound="1";
						btn.addEventListener("click",function(){
							cloudinary.createUploadWidget({
								cloudName:"dmmlu0ebu",
								uploadPreset:"ArtTutor_web",
								folder:%s,
								multiple:true,
								maxFiles:10
							},function(err,res){
								if(err||!res||res.event!=="success")return;
								var url=res.info.secure_url;
								var preview=document.getElementById("ath-cloudinary-preview");
								if(preview){
									var img=document.createElement("img");
									img.src=url;
									preview.appendChild(img);
								}
								var box=document.getElementById("comment");
								if(box){
									box.value+=(box.value?"\\n":"")+url+"\\n";
									box.focus();
								}
							}).open();
						});
					}
					if(document.readyState==="loading"){
						document.addEventListener("DOMContentLoaded",init);
					}else{init();}
				})();',
				wp_json_encode( $folder )
			)
		);
	},
	20
);

add_action(
	'comment_form_logged_in_after',
	function () {
		if ( ! ath_comment_cloudinary_upload_enabled() ) {
			return;
		}

		echo '<div class="ath-cloudinary-upload">';
		echo '<button type="button" id="ath-cloudinary-upload">Upload Image</button>';
		echo '<div id="ath-cloudinary-preview"></div>';
		echo '</div>';
	},
	5
);

/**
 * Remove legacy Cloudinary upload markup pasted into post content (broken Gutenberg paragraphs).
 *
 * @param string $content Post content HTML.
 */
function ath_strip_legacy_comment_upload_markup( $content ) {
	if ( ! ath_is_learner_artwork_post() ) {
		return $content;
	}

	// Entire broken block: button + preview + script split into <p> tags.
	$content = preg_replace(
		'/<div[^>]*>\s*<button id="upload_widget"[\s\S]*?<\/script>\s*<\/p>/i',
		'',
		$content
	);

	$content = preg_replace( '/<button id="upload_widget"[\s\S]*?<\/button>/i', '', $content );
	$content = preg_replace( '/<div id="upload_preview"[^>]*>[\s\S]*?<\/div>/i', '', $content );

	// Escaped JS lines WordPress turned into paragraphs.
	$content = preg_replace(
		'/<p(?:\s[^>]*)?>[\s\S]*?(?:createUploadWidget|typeof cloudinary|upload_widget|upload_preview|myWidget\.open)[\s\S]*?<\/p>/i',
		'',
		$content
	);

	return $content;
}

add_filter( 'the_content', 'ath_strip_legacy_comment_upload_markup', 12 );
