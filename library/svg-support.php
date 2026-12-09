<?php
/**
 * SVG upload support.
 *
 * @package salient-child
 */

/**
 * 1. Add SVG to the list of allowed mime types.
 *
 * @param array $mimes Allowed mime types.
 * @return array
 */
function pvtl_allow_svg_upload( $mimes ) {
	$mimes['svg']  = 'image/svg+xml';
	$mimes['svgz'] = 'image/svg+xml';
	return $mimes;
}
add_filter( 'upload_mimes', 'pvtl_allow_svg_upload' );

/**
 * 2. Fix WordPress's mime-type sniffing so SVGs pass validation.
 *
 * @param array  $data     File data.
 * @param string $file     Full path to the file.
 * @param string $filename The name of the file.
 * @param array  $mimes    Allowed mime types.
 * @return array
 */
function pvtl_fix_svg_mime_check( $data, $file, $filename, $mimes ) {
	global $wp_version;

	if ( 4.7 <= $wp_version ) {
		$filetype = wp_check_filetype( $filename, $mimes );

		return array(
			'ext'             => $filetype['ext'],
			'type'            => $filetype['type'],
			'proper_filename' => $data['proper_filename'],
		);
	} else {
		return $data;
	}
}
add_filter( 'wp_check_filetype_and_ext', 'pvtl_fix_svg_mime_check', 10, 4 );

/**
 * 3. Make SVG thumbnails display correctly in the Media Library grid view.
 *
 * @param array   $response   Attachment data prepared for JS.
 * @param WP_Post $attachment Attachment object.
 * @param array   $meta       Attachment meta.
 * @return array
 */
function pvtl_svg_media_thumbnails( $response, $attachment, $meta ) {
	if ( 'image/svg+xml' === $response['mime'] && empty( $response['sizes'] ) ) {
		$svg_path = get_attached_file( $attachment->ID );
		if ( file_exists( $svg_path ) ) {
			$dimensions = pvtl_get_svg_dimensions( $svg_path );

			$response['sizes'] = array(
				'full' => array(
					'url'         => $response['url'],
					'width'       => $dimensions['width'],
					'height'      => $dimensions['height'],
					'orientation' => $dimensions['width'] > $dimensions['height'] ? 'landscape' : 'portrait',
				),
			);
		}
	}
	return $response;
}
add_filter( 'wp_prepare_attachment_for_js', 'pvtl_svg_media_thumbnails', 10, 3 );

/**
 * Work out the width and height of an SVG file.
 *
 * @param string $svg_path Full path to the SVG file.
 * @return array Array with 'width' and 'height' keys.
 */
function pvtl_get_svg_dimensions( $svg_path ) {
	$svg = simplexml_load_file( $svg_path );
	if ( false === $svg ) {
		return array(
			'width'  => 100,
			'height' => 100,
		);
	}

	$attributes = $svg->attributes();

	if ( isset( $attributes->width ) && isset( $attributes->height ) ) {
		return array(
			'width'  => (int) $attributes->width,
			'height' => (int) $attributes->height,
		);
	}

	// viewBox is the real SVG attribute name, so it can't be snake_case.
	if ( isset( $attributes->viewBox ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		$viewbox = explode( ' ', (string) $attributes->viewBox ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		if ( count( $viewbox ) === 4 ) {
			return array(
				'width'  => (int) $viewbox[2],
				'height' => (int) $viewbox[3],
			);
		}
	}

	return array(
		'width'  => 100,
		'height' => 100,
	);
}

/**
 * 4. (Recommended) Restrict SVG uploads to Administrators only.
 *
 * @param array $mimes Allowed mime types.
 * @return array
 */
function pvtl_restrict_svg_upload_to_admins( $mimes ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		unset( $mimes['svg'] );
		unset( $mimes['svgz'] );
	}
	return $mimes;
}
add_filter( 'upload_mimes', 'pvtl_restrict_svg_upload_to_admins', 999 );
