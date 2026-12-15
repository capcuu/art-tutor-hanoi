<?php
/**
 * Plugin Name: ATH Art Feedback V2 Ingest
 * Description: Fluent Form #41 → Cloudinary → Feedback_Automator_v2 Sheet (replaces Make for V2). No theme changes.
 * Version: 1.0.0
 *
 * wp-config.php:
 *   define( 'ATH_AF_V2_CLOUDINARY_URL', 'cloudinary://API_KEY:API_SECRET@dftadlujq' );
 *   define( 'ATH_AF_V2_SHEET_WEBAPP_URL', 'https://script.google.com/macros/s/.../exec' );
 *   define( 'ATH_AF_V2_SHEET_SECRET', 'same-as-Apps-Script-CONFIG.SECRET' );
 *   // optional:
 *   define( 'ATH_AF_V2_FORM_ID', 41 );
 *   define( 'ATH_AF_V2_CLOUDINARY_FOLDER', 'Free Art Feedback' );
 *   define( 'ATH_AF_V2_INGEST', true ); // default true when webapp URL set
 *
 * Spreadsheet: 1xosQ7qsTyCZMTNvPr4Q3yIp79vKEZghZHScs10OPvdA
 * Apps Script: scripts/google-apps-script/art-feedback-v2-sheet.gs
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return int
 */
function ath_af_v2_form_id() {
	if ( defined( 'ATH_AF_V2_FORM_ID' ) ) {
		return (int) ATH_AF_V2_FORM_ID;
	}
	return 41;
}

/**
 * @return bool
 */
function ath_af_v2_ingest_enabled() {
	if ( defined( 'ATH_AF_V2_INGEST' ) ) {
		return (bool) ATH_AF_V2_INGEST;
	}
	return ath_af_v2_sheet_webapp_url() !== '' && ath_af_v2_cloudinary_credentials() !== null;
}

/**
 * @return string
 */
function ath_af_v2_sheet_webapp_url() {
	if ( defined( 'ATH_AF_V2_SHEET_WEBAPP_URL' ) && ATH_AF_V2_SHEET_WEBAPP_URL !== '' ) {
		return (string) ATH_AF_V2_SHEET_WEBAPP_URL;
	}
	return (string) get_option( 'ath_af_v2_sheet_webapp_url', '' );
}

/**
 * @return string
 */
function ath_af_v2_sheet_secret() {
	if ( defined( 'ATH_AF_V2_SHEET_SECRET' ) && ATH_AF_V2_SHEET_SECRET !== '' ) {
		return (string) ATH_AF_V2_SHEET_SECRET;
	}
	return (string) get_option( 'ath_af_v2_sheet_secret', '' );
}

/**
 * @return string
 */
function ath_af_v2_cloudinary_folder() {
	if ( defined( 'ATH_AF_V2_CLOUDINARY_FOLDER' ) && ATH_AF_V2_CLOUDINARY_FOLDER !== '' ) {
		return (string) ATH_AF_V2_CLOUDINARY_FOLDER;
	}
	$opt = (string) get_option( 'ath_af_v2_cloudinary_folder', '' );
	if ( $opt !== '' ) {
		return $opt;
	}
	return 'Free Art Feedback';
}

/**
 * Prefer dftadlujq (feedback cloud). Do not use artist_portfolio dwy4wtjtc by default.
 *
 * @return array{api_key:string,api_secret:string,cloud_name:string}|null
 */
function ath_af_v2_cloudinary_credentials() {
	static $creds = null;
	static $done  = false;
	if ( $done ) {
		return $creds;
	}
	$done = true;

	$urls = array();
	if ( defined( 'ATH_AF_V2_CLOUDINARY_URL' ) && ATH_AF_V2_CLOUDINARY_URL !== '' ) {
		$urls[] = (string) ATH_AF_V2_CLOUDINARY_URL;
	}
	$opt = get_option( 'ath_af_v2_cloudinary_url', '' );
	if ( is_string( $opt ) && $opt !== '' ) {
		$urls[] = $opt;
	}
	if ( defined( 'CLOUDINARY_URL' ) && CLOUDINARY_URL !== '' ) {
		$urls[] = (string) CLOUDINARY_URL;
	}
	if ( defined( 'CLOUDINARY_CONNECTION_STRING' ) && CLOUDINARY_CONNECTION_STRING !== '' ) {
		$urls[] = (string) CLOUDINARY_CONNECTION_STRING;
	}
	$connect = get_option( 'cloudinary_connect', array() );
	if ( is_array( $connect ) && ! empty( $connect['cloudinary_url'] ) ) {
		$urls[] = (string) $connect['cloudinary_url'];
	}

	foreach ( $urls as $url ) {
		$parsed = ath_af_v2_parse_cloudinary_url( $url );
		if ( $parsed ) {
			$creds = $parsed;
			return $creds;
		}
	}

	return null;
}

/**
 * @param string $url
 * @return array{api_key:string,api_secret:string,cloud_name:string}|null
 */
function ath_af_v2_parse_cloudinary_url( $url ) {
	$url = trim( (string) $url );
	$url = preg_replace( '/^CLOUDINARY_URL=/', '', $url );
	if ( ! preg_match( '#^cloudinary://([^:]+):([^@]+)@([^/\s]+)#', $url, $m ) ) {
		return null;
	}
	return array(
		'api_key'    => $m[1],
		'api_secret' => $m[2],
		'cloud_name' => $m[3],
	);
}

/**
 * @param string $message
 * @param array<string,mixed> $context
 */
function ath_af_v2_log( $message, array $context = array() ) {
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( '[ath-af-v2] ' . $message . ( $context ? ' ' . wp_json_encode( $context ) : '' ) );
	}
}

/**
 * Reuse gallery helper if loaded; else local copy (Unicode-safe URLs).
 *
 * @param mixed $value
 * @return string
 */
function ath_af_v2_ingest_extract_image_url( $value ) {
	if ( function_exists( 'ath_af_v2_extract_image_url' ) ) {
		return ath_af_v2_extract_image_url( $value );
	}
	if ( function_exists( 'ath_af_v2_normalize_http_url' ) && is_string( $value ) ) {
		$normalized = ath_af_v2_normalize_http_url( trim( $value ) );
		if ( $normalized !== '' ) {
			return $normalized;
		}
	}
	if ( is_string( $value ) ) {
		$value = trim( $value );
		if ( $value !== '' && filter_var( $value, FILTER_VALIDATE_URL ) ) {
			return $value;
		}
		// Fallback: http(s) with non-ASCII path (Arabic filenames, etc.).
		if ( $value !== '' && preg_match( '#^https?://[^\s]+#iu', $value ) ) {
			return $value;
		}
		return '';
	}
	if ( ! is_array( $value ) ) {
		return '';
	}
	if ( ! empty( $value['url'] ) && is_string( $value['url'] ) ) {
		return ath_af_v2_ingest_extract_image_url( $value['url'] );
	}
	if ( isset( $value[0] ) ) {
		return ath_af_v2_ingest_extract_image_url( $value[0] );
	}
	foreach ( $value as $item ) {
		$url = ath_af_v2_ingest_extract_image_url( $item );
		if ( $url !== '' ) {
			return $url;
		}
	}
	return '';
}

/**
 * @param array<string,mixed> $form_data
 * @return array<string,mixed>
 */
function ath_af_v2_parse_form_data( array $form_data ) {
	$email = '';
	foreach ( array( 'email', 'input_email', 'Email' ) as $key ) {
		if ( ! empty( $form_data[ $key ] ) && is_string( $form_data[ $key ] ) ) {
			$email = strtolower( trim( $form_data[ $key ] ) );
			break;
		}
	}

	$name = '';
	foreach ( array( 'input_text', 'names', 'name', 'Name' ) as $key ) {
		if ( empty( $form_data[ $key ] ) ) {
			continue;
		}
		$raw = $form_data[ $key ];
		$name = is_array( $raw )
			? trim( implode( ' ', array_filter( array_map( 'strval', $raw ) ) ) )
			: trim( (string) $raw );
		if ( $name !== '' ) {
			break;
		}
	}

	$description = '';
	foreach ( array( 'description', 'textarea', 'message', 'input_textarea' ) as $key ) {
		if ( ! empty( $form_data[ $key ] ) && is_scalar( $form_data[ $key ] ) ) {
			$description = trim( (string) $form_data[ $key ] );
			break;
		}
	}

	$display_raw = '';
	foreach ( array( 'display_name', 'input_radio', 'Display Your Name on Gallery?' ) as $key ) {
		if ( ! empty( $form_data[ $key ] ) && is_scalar( $form_data[ $key ] ) ) {
			$display_raw = trim( (string) $form_data[ $key ] );
			break;
		}
	}
	if ( $display_raw === '' ) {
		$display_raw = 'Yes, display my name';
	}

	// Optional/required consent checkbox on Form #41: value "yes" when ticked, else empty.
	$consent_social = '';
	if ( isset( $form_data['consent_social'] ) ) {
		$raw_consent = $form_data['consent_social'];
		if ( is_array( $raw_consent ) ) {
			$vals = array_map( 'strval', $raw_consent );
			$consent_social = in_array( 'yes', $vals, true ) ? 'yes' : '';
		} elseif ( is_scalar( $raw_consent ) ) {
			$v = strtolower( trim( (string) $raw_consent ) );
			if ( in_array( $v, array( 'yes', '1', 'true', 'on' ), true ) ) {
				$consent_social = 'yes';
			}
		}
	}

	$image_url = '';
	foreach ( array( 'image-upload', 'image', 'file-upload', 'file_upload', 'Image Upload', 'input_file' ) as $key ) {
		if ( ! isset( $form_data[ $key ] ) ) {
			continue;
		}
		$image_url = ath_af_v2_ingest_extract_image_url( $form_data[ $key ] );
		if ( $image_url !== '' ) {
			break;
		}
	}
	if ( $image_url === '' ) {
		foreach ( $form_data as $value ) {
			$url = ath_af_v2_ingest_extract_image_url( $value );
			if ( $url === '' ) {
				continue;
			}
			if ( preg_match( '#\.(jpe?g|png|webp)(\?|$)#i', $url )
				|| strpos( $url, 'fluentform' ) !== false
				|| strpos( $url, '/uploads/' ) !== false
				|| strpos( $url, 'cloudinary.com' ) !== false
			) {
				$image_url = $url;
				break;
			}
		}
	}

	return array(
		'email'          => $email,
		'name'           => $name,
		'description'    => $description,
		'display_name'   => $display_raw,
		'consent_social' => $consent_social,
		'image_url'      => $image_url,
	);
}

/**
 * Map a public uploads URL to a local filesystem path (if under wp-content/uploads).
 *
 * @param string $url
 * @return string Absolute path or empty.
 */
function ath_af_v2_uploads_url_to_path( $url ) {
	$url = trim( (string) $url );
	if ( $url === '' ) {
		return '';
	}

	$uploads = wp_upload_dir();
	if ( empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) ) {
		return '';
	}

	$baseurl = trailingslashit( (string) $uploads['baseurl'] );
	$basedir = trailingslashit( (string) $uploads['basedir'] );

	if ( strpos( $url, $baseurl ) === 0 ) {
		$rel = substr( $url, strlen( $baseurl ) );
		$rel = rawurldecode( (string) $rel );
		return $basedir . ltrim( str_replace( '\\', '/', $rel ), '/' );
	}

	$parts = wp_parse_url( $url );
	$path  = isset( $parts['path'] ) ? (string) $parts['path'] : '';
	$marker = '/wp-content/uploads/';
	$pos    = strpos( $path, $marker );
	if ( false === $pos ) {
		return '';
	}
	$rel = substr( $path, $pos + strlen( $marker ) );
	$rel = rawurldecode( (string) $rel );
	return $basedir . ltrim( str_replace( '\\', '/', $rel ), '/' );
}

/**
 * Wait briefly for Fluent to finish writing the upload (race on slow disks).
 *
 * @param string $path Absolute path.
 * @param int    $attempts
 * @param int    $sleep_us Microseconds between attempts.
 * @return bool
 */
function ath_af_v2_wait_for_local_file( $path, $attempts = 5, $sleep_us = 400000 ) {
	$path = (string) $path;
	if ( $path === '' ) {
		return false;
	}
	for ( $i = 0; $i < $attempts; $i++ ) {
		if ( is_file( $path ) && is_readable( $path ) && filesize( $path ) > 0 ) {
			return true;
		}
		if ( $i + 1 < $attempts ) {
			usleep( $sleep_us );
		}
	}
	return is_file( $path ) && is_readable( $path ) && filesize( $path ) > 0;
}


/**
 * Max bytes allowed before Cloudinary / n8n (Cloudinary hard max is 10 MiB).
 */
function ath_af_v2_image_max_bytes() {
	return (int) apply_filters( 'ath_af_v2_image_max_bytes', (int) ( 9.5 * 1024 * 1024 ) );
}

/**
 * Compress an oversized local upload in place (same path / URL).
 * Quality steps from 90 downward; only then resize long edge to 4000px.
 * Leaves files <= threshold untouched. On failure, leaves the original file.
 *
 * @param string $path Absolute filesystem path.
 * @return array{changed:bool,bytes_before:int,bytes_after:int,quality:?int,resized:bool,error?:string}
 */
function ath_af_v2_maybe_compress_local_image( $path ) {
	$path = (string) $path;
	$result = array(
		'changed'      => false,
		'bytes_before' => 0,
		'bytes_after'  => 0,
		'quality'      => null,
		'resized'      => false,
	);

	if ( $path === '' || ! is_file( $path ) || ! is_readable( $path ) ) {
		$result['error'] = 'missing_file';
		return $result;
	}

	$before = (int) filesize( $path );
	$result['bytes_before'] = $before;
	$result['bytes_after']  = $before;
	$max = ath_af_v2_image_max_bytes();
	if ( $before <= $max ) {
		return $result;
	}

	if ( ! function_exists( 'wp_get_image_editor' ) ) {
		require_once ABSPATH . 'wp-includes/media.php';
	}

	$editor = wp_get_image_editor( $path );
	if ( is_wp_error( $editor ) ) {
		$result['error'] = $editor->get_error_message();
		ath_af_v2_log( 'image compress skipped (editor)', array( 'path' => basename( $path ), 'error' => $result['error'] ) );
		return $result;
	}

	if ( method_exists( $editor, 'maybe_exif_rotate' ) ) {
		$editor->maybe_exif_rotate();
	}

	$ext = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
	if ( $ext === 'jpeg' ) {
		$ext = 'jpg';
	}
	$mime_map = array(
		'jpg'  => 'image/jpeg',
		'png'  => 'image/png',
		'webp' => 'image/webp',
		'gif'  => 'image/gif',
	);
	$mime = $mime_map[ $ext ] ?? '';

	$dir = dirname( $path );
	$tmp = trailingslashit( $dir ) . '.ath-af-v2-compress-' . wp_generate_password( 8, false ) . ( $ext !== '' ? '.' . $ext : '' );

	$try_save = static function ( $quality ) use ( $editor, $tmp, $mime ) {
		$editor->set_quality( (int) $quality );
		$args = array( 'path' => $tmp );
		if ( $mime !== '' ) {
			$args['mime_type'] = $mime;
		}
		$saved = $editor->save( $tmp, $mime !== '' ? $mime : null );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		// Some editors ignore path in args and return their own path.
		$out = is_array( $saved ) && ! empty( $saved['path'] ) ? (string) $saved['path'] : $tmp;
		if ( ! is_file( $out ) ) {
			return new WP_Error( 'compress_save', 'Editor save produced no file.' );
		}
		return $out;
	};

	$qualities = array( 90, 85, 80, 75, 70, 65, 60, 55, 50, 45, 40 );
	$best_path = '';
	$best_size = $before;
	$best_q    = null;

	foreach ( $qualities as $q ) {
		$out = $try_save( $q );
		if ( is_wp_error( $out ) ) {
			$result['error'] = $out->get_error_message();
			continue;
		}
		$size = (int) filesize( $out );
		if ( $size > 0 && $size < $best_size ) {
			if ( $best_path && $best_path !== $out && is_file( $best_path ) ) {
				@unlink( $best_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			}
			$best_path = $out;
			$best_size = $size;
			$best_q    = $q;
		} elseif ( $out !== $best_path && is_file( $out ) ) {
			@unlink( $out ); // phpcs:ignore
		}
		if ( $best_size > 0 && $best_size <= $max ) {
			break;
		}
	}

	// Still too large: resize long edge to 4000px, then quality again.
	if ( $best_size > $max ) {
		$size_meta = $editor->get_size();
		$w = (int) ( $size_meta['width'] ?? 0 );
		$h = (int) ( $size_meta['height'] ?? 0 );
		$long = max( $w, $h );
		if ( $long > 4000 ) {
			$resized = $editor->resize( 4000, 4000, false );
			if ( ! is_wp_error( $resized ) ) {
				$result['resized'] = true;
				foreach ( $qualities as $q ) {
					$out = $try_save( $q );
					if ( is_wp_error( $out ) ) {
						$result['error'] = $out->get_error_message();
						continue;
					}
					$size = (int) filesize( $out );
					if ( $size > 0 && $size < $best_size ) {
						if ( $best_path && $best_path !== $out && is_file( $best_path ) ) {
							@unlink( $best_path ); // phpcs:ignore
						}
						$best_path = $out;
						$best_size = $size;
						$best_q    = $q;
					} elseif ( $out !== $best_path && is_file( $out ) ) {
						@unlink( $out ); // phpcs:ignore
					}
					if ( $best_size > 0 && $best_size <= $max ) {
						break;
					}
				}
			}
		}
	}

	if ( $best_path === '' || $best_size >= $before || $best_size > $max ) {
		if ( $best_path && is_file( $best_path ) ) {
			@unlink( $best_path ); // phpcs:ignore
		}
		// Keep original so existing failure email / retry path still apply.
		if ( empty( $result['error'] ) ) {
			$result['error'] = 'compress_insufficient';
		}
		ath_af_v2_log(
			'image compress failed; keeping original',
			array(
				'path'         => basename( $path ),
				'bytes_before' => $before,
				'best_bytes'   => $best_size,
				'error'        => $result['error'],
			)
		);
		return $result;
	}

	// Atomic replace of the original path.
	$bak = $path . '.ath-precompress.bak';
	if ( ! @rename( $path, $bak ) ) { // phpcs:ignore
		@unlink( $best_path ); // phpcs:ignore
		$result['error'] = 'rename_original_failed';
		return $result;
	}
	if ( ! @rename( $best_path, $path ) ) { // phpcs:ignore
		@rename( $bak, $path ); // phpcs:ignore restore
		if ( is_file( $best_path ) ) {
			@unlink( $best_path ); // phpcs:ignore
		}
		$result['error'] = 'rename_compressed_failed';
		return $result;
	}
	@unlink( $bak ); // phpcs:ignore

	clearstatcache( true, $path );
	$after = (int) filesize( $path );
	$result['changed']     = true;
	$result['bytes_after'] = $after;
	$result['quality']     = $best_q;
	ath_af_v2_log(
		'image compressed',
		array(
			'path'         => basename( $path ),
			'bytes_before' => $before,
			'bytes_after'  => $after,
			'quality'      => $best_q,
			'resized'      => ! empty( $result['resized'] ),
		)
	);
	return $result;
}

/**
 * Build a data-URI for Cloudinary unsigned upload from a local image file.
 *
 * @param string $path
 * @return string|\WP_Error
 */
function ath_af_v2_local_file_data_uri( $path ) {
	$path = (string) $path;
	if ( $path === '' || ! is_file( $path ) || ! is_readable( $path ) ) {
		return new WP_Error( 'missing_local', 'Local upload file missing: ' . $path );
	}

	$size = (int) filesize( $path );
	if ( $size < 1 ) {
		return new WP_Error( 'empty_local', 'Local upload file is empty: ' . $path );
	}
	// Cloudinary data URI practical limit — keep under ~15MB raw.
	if ( $size > 15 * 1024 * 1024 ) {
		return new WP_Error( 'too_large_local', 'Local upload file too large for inline upload (' . $size . ' bytes).' );
	}

	$bin = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_string( $bin ) || $bin === '' ) {
		return new WP_Error( 'read_failed', 'Could not read local upload file.' );
	}

	$ftype = wp_check_filetype( $path );
	$mime  = ! empty( $ftype['type'] ) ? (string) $ftype['type'] : '';
	if ( $mime === '' ) {
		$ext = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		$map = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'webp' => 'image/webp',
			'gif'  => 'image/gif',
		);
		$mime = $map[ $ext ] ?? 'application/octet-stream';
	}

	return 'data:' . $mime . ';base64,' . base64_encode( $bin );
}

/**
 * @param string $source_url
 * @param string $public_id_hint
 * @return array{url:string}|\WP_Error
 */
function ath_af_v2_cloudinary_upload( $source_url, $public_id_hint = '' ) {
	$source_url = trim( (string) $source_url );
	if ( $source_url === '' ) {
		return new WP_Error( 'no_source', 'Missing image URL.' );
	}

	if ( function_exists( 'ath_af_v2_normalize_http_url' ) ) {
		$normalized = ath_af_v2_normalize_http_url( $source_url );
		if ( $normalized !== '' ) {
			$source_url = $normalized;
		}
	}

	if ( strpos( $source_url, 'res.cloudinary.com' ) !== false ) {
		return array( 'url' => $source_url );
	}

	$creds = ath_af_v2_cloudinary_credentials();
	if ( ! $creds ) {
		return new WP_Error( 'no_credentials', 'Set ATH_AF_V2_CLOUDINARY_URL in wp-config.' );
	}

	// Prefer local file → data URI (avoids Cloudinary fetch 404 when public URL is broken / not yet public).
	$file_param = $source_url;
	$local_path = ath_af_v2_uploads_url_to_path( $source_url );
	if ( $local_path !== '' ) {
		if ( ! ath_af_v2_wait_for_local_file( $local_path ) ) {
			return new WP_Error(
				'missing_local_upload',
				'Fluent recorded an image URL but the file is not on disk (404). Path: ' . $local_path,
				array(
					'source_url' => $source_url,
					'local_path' => $local_path,
				)
			);
		}
		// Shrink oversized uploads before Cloudinary / downstream n8n (same path keeps URL).
		ath_af_v2_maybe_compress_local_image( $local_path );
		$data_uri = ath_af_v2_local_file_data_uri( $local_path );
		if ( is_wp_error( $data_uri ) ) {
			return $data_uri;
		}
		$file_param = $data_uri;
	}

	$timestamp = time();
	$folder    = ath_af_v2_cloudinary_folder();
	$params    = array(
		'folder'    => $folder,
		'timestamp' => $timestamp,
	);
	if ( $public_id_hint !== '' ) {
		$params['public_id'] = sanitize_file_name( $public_id_hint );
	}

	ksort( $params );
	$to_sign = array();
	foreach ( $params as $k => $v ) {
		$to_sign[] = $k . '=' . $v;
	}
	$signature = sha1( implode( '&', $to_sign ) . $creds['api_secret'] );

	$body = array_merge(
		$params,
		array(
			'file'      => $file_param,
			'api_key'   => $creds['api_key'],
			'signature' => $signature,
		)
	);

	$endpoint = sprintf(
		'https://api.cloudinary.com/v1_1/%s/image/upload',
		rawurlencode( $creds['cloud_name'] )
	);

	$response = wp_remote_post(
		$endpoint,
		array(
			'timeout' => 60,
			'body'    => $body,
		)
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
	if ( $code < 200 || $code >= 300 || ! is_array( $data ) || empty( $data['secure_url'] ) ) {
		$msg = is_array( $data ) && ! empty( $data['error']['message'] )
			? (string) $data['error']['message']
			: 'Cloudinary upload failed HTTP ' . $code;
		return new WP_Error( 'cloudinary_failed', $msg, array( 'body' => $data ) );
	}

	return array( 'url' => (string) $data['secure_url'] );
}

/**
 * Insert a Cloudinary transformation segment after /upload/ (or replace an existing one).
 * Used for email + AI so large originals are not linked/sent.
 *
 * @param string $url       Cloudinary delivery URL.
 * @param string $transform e.g. c_limit,w_1600,q_auto,f_jpg
 * @return string
 */
function ath_af_v2_cloudinary_transform_url( $url, $transform = 'c_limit,w_1600,q_auto,f_jpg' ) {
	$url       = trim( (string) $url );
	$transform = trim( (string) $transform );
	if ( $url === '' || $transform === '' || strpos( $url, 'res.cloudinary.com' ) === false ) {
		return $url;
	}
	if ( ! preg_match( '#^(https?://res\.cloudinary\.com/[^/]+/image/upload/)(.+)$#', $url, $m ) ) {
		return $url;
	}
	$rest = $m[2];
	// Drop an existing transformation segment (no slash-only version token at start).
	if ( preg_match( '#^(?:[^/]+/)?v\d+/#', $rest ) ) {
		// Already starts with optional transform + version — strip leading transform if present.
		if ( preg_match( '#^((?:[^/]+/)+)(v\d+/.+)$#', $rest, $mm ) ) {
			// If the part before version looks like a transform (contains , or _), replace it.
			$before = rtrim( $mm[1], '/' );
			if ( strpos( $before, ',' ) !== false || preg_match( '#(?:^|_)(?:c_|w_|h_|q_|f_)#', $before ) ) {
				$rest = $mm[2];
			}
		}
	} elseif ( preg_match( '#^[^/]+/.+#', $rest ) && preg_match( '#(?:c_|w_|h_|q_|f_|,)#', explode( '/', $rest, 2 )[0] ) ) {
		$rest = substr( $rest, strpos( $rest, '/' ) + 1 );
	}
	return $m[1] . $transform . '/' . $rest;
}

/**
 * Compact JPEG/auto URL for email + AI critique.
 *
 * @param string $url
 * @return string
 */
function ath_af_v2_cloudinary_compact_url( $url ) {
	return ath_af_v2_cloudinary_transform_url( $url, 'c_limit,w_1600,q_auto,f_jpg' );
}

/**
 * Replace image-upload (and aliases) values in form_data.
 *
 * @param array<string,mixed> $form_data
 * @param string              $local_url
 * @param string              $new_url
 * @return array<string,mixed>
 */
function ath_af_v2_replace_image_in_form_data( array $form_data, $local_url, $new_url ) {
	$local_url = trim( (string) $local_url );
	$new_url   = trim( (string) $new_url );
	if ( $local_url === '' || $new_url === '' ) {
		return $form_data;
	}
	$keys = array( 'image-upload', 'image', 'file-upload', 'file_upload', 'Image Upload', 'input_file' );
	foreach ( $keys as $key ) {
		if ( ! array_key_exists( $key, $form_data ) ) {
			continue;
		}
		$val = $form_data[ $key ];
		if ( is_string( $val ) && $val === $local_url ) {
			$form_data[ $key ] = $new_url;
		} elseif ( is_array( $val ) ) {
			foreach ( $val as $i => $item ) {
				if ( is_string( $item ) && $item === $local_url ) {
					$form_data[ $key ][ $i ] = $new_url;
				}
			}
		}
	}
	return $form_data;
}

/**
 * Early Cloudinary upload so Fluent Form notifications (priority 10) parse Cloudinary URLs.
 * Emails use a compact transform; sheet ingest still stores the original secure_url.
 *
 * @param array<string,mixed> $form_data
 * @param int                 $insert_id
 * @param object|null         $form
 * @return array<string,mixed>
 */
function ath_af_v2_early_cloudinary_form_data( $form_data, $insert_id = 0, $form = null ) {
	$form_data = is_array( $form_data ) ? $form_data : array();
	$insert_id = (int) $insert_id;
	$form_id   = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	if ( $insert_id < 1 || $form_id !== ath_af_v2_form_id() || ! ath_af_v2_ingest_enabled() ) {
		return $form_data;
	}

	if ( ! isset( $GLOBALS['ath_af_v2_early_cloudinary'] ) || ! is_array( $GLOBALS['ath_af_v2_early_cloudinary'] ) ) {
		$GLOBALS['ath_af_v2_early_cloudinary'] = array();
	}
	if ( isset( $GLOBALS['ath_af_v2_early_cloudinary'][ $insert_id ] ) ) {
		$cached = $GLOBALS['ath_af_v2_early_cloudinary'][ $insert_id ];
		return ath_af_v2_replace_image_in_form_data(
			$form_data,
			(string) ( $cached['local_url'] ?? '' ),
			(string) ( $cached['email_url'] ?? $cached['secure_url'] ?? '' )
		);
	}

	$parsed    = ath_af_v2_parse_form_data( $form_data );
	$local_url = (string) ( $parsed['image_url'] ?? '' );
	if ( $local_url === '' ) {
		return $form_data;
	}

	// Already Cloudinary (e.g. retry) — still compact for email.
	if ( strpos( $local_url, 'res.cloudinary.com' ) !== false ) {
		$email_url = ath_af_v2_cloudinary_compact_url( $local_url );
		$GLOBALS['ath_af_v2_early_cloudinary'][ $insert_id ] = array(
			'local_url'  => $local_url,
			'secure_url' => $local_url,
			'email_url'  => $email_url,
		);
		return ath_af_v2_replace_image_in_form_data( $form_data, $local_url, $email_url );
	}

	$local_path = ath_af_v2_uploads_url_to_path( $local_url );
	if ( $local_path !== '' && ath_af_v2_wait_for_local_file( $local_path ) ) {
		ath_af_v2_maybe_compress_local_image( $local_path );
	}

	$uploaded = ath_af_v2_cloudinary_upload( $local_url, 'ff41-' . $insert_id );
	if ( is_wp_error( $uploaded ) ) {
		ath_af_v2_log(
			'early cloudinary failed',
			array(
				'entry_id' => $insert_id,
				'error'    => $uploaded->get_error_message(),
			)
		);
		return $form_data;
	}

	$secure_url = (string) $uploaded['url'];
	$email_url  = ath_af_v2_cloudinary_compact_url( $secure_url );
	$GLOBALS['ath_af_v2_early_cloudinary'][ $insert_id ] = array(
		'local_url'  => $local_url,
		'secure_url' => $secure_url,
		'email_url'  => $email_url,
	);

	ath_af_v2_log(
		'early cloudinary ok',
		array(
			'entry_id' => $insert_id,
		)
	);

	return ath_af_v2_replace_image_in_form_data( $form_data, $local_url, $email_url );
}

/**
 * Follow Apps Script 302 Location (GET) when needed.
 *
 * @param array|WP_Error $response
 * @return array{code:int,body:?array,raw:string,error?:string}
 */
function ath_af_v2_parse_apps_script_response( $response ) {
	if ( is_wp_error( $response ) ) {
		return array(
			'code'  => 0,
			'body'  => null,
			'raw'   => '',
			'error' => $response->get_error_message(),
		);
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$raw  = (string) wp_remote_retrieve_body( $response );

	if ( $code >= 300 && $code < 400 ) {
		$location = (string) wp_remote_retrieve_header( $response, 'location' );
		if ( $location !== '' ) {
			$follow = wp_remote_get(
				$location,
				array(
					'timeout'     => 25,
					'redirection' => 3,
				)
			);
			if ( is_wp_error( $follow ) ) {
				return array(
					'code'  => 0,
					'body'  => null,
					'raw'   => '',
					'error' => $follow->get_error_message(),
				);
			}
			$code = (int) wp_remote_retrieve_response_code( $follow );
			$raw  = (string) wp_remote_retrieve_body( $follow );
		}
	}

	$body = json_decode( $raw, true );

	return array(
		'code' => $code,
		'body' => is_array( $body ) ? $body : null,
		'raw'  => $raw,
	);
}

/**
 * TEST emails (e.g. arthnbk03+aitest) bypass the free monthly cap.
 *
 * @param string $email
 * @return bool
 */
function ath_af_v2_email_is_test( $email ) {
	$email = strtolower( sanitize_email( (string) $email ) );
	if ( $email === '' ) {
		return false;
	}
	if ( function_exists( 'ath_art_feedback_email_is_test' ) ) {
		return ath_art_feedback_email_is_test( $email );
	}
	if ( function_exists( 'ath_aic_is_test_submission' ) ) {
		return ath_aic_is_test_submission( '', $email, '' );
	}
	return (bool) preg_match( '/\+aitest[0-9]*@/i', $email );
}

/**
 * Quota from Email_Submissions (Count vs Quota column D).
 * Free cap is 3 per email per calendar month (Asia/Saigon); Apps Script is the primary counter.
 *
 * @param string $email
 * @return array{allowed:bool,count:int,quota:int,remaining:int,redirect:string,source:string}
 */
function ath_af_v2_quota_status( $email ) {
	$email    = strtolower( sanitize_email( (string) $email ) );
	$redirect = function_exists( 'ath_art_feedback_limit_thank_you_url' )
		? ath_art_feedback_limit_thank_you_url()
		: home_url( '/thank-you/?from=art-feedback-limit' );
	$default  = array(
		'allowed'   => true,
		'count'     => 0,
		'quota'     => 3,
		'remaining' => 3,
		'redirect'  => $redirect,
		'source'    => 'default',
	);

	if ( $email === '' || ! is_email( $email ) ) {
		return $default;
	}

	if ( ath_af_v2_email_is_test( $email ) ) {
		$default['source']    = 'test_bypass';
		$default['period']    = 'calendar_month';
		$default['allowed']   = true;
		$default['remaining'] = (int) $default['quota'];
		return $default;
	}

	$cache_key = 'ath_af_v2_quota_m_' . gmdate( 'Y-m', time() + 7 * HOUR_IN_SECONDS ) . '_' . md5( $email );
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) && isset( $cached['allowed'] ) ) {
		return $cached;
	}

	$base = ath_af_v2_sheet_webapp_url();
	if ( $base === '' ) {
		return $default;
	}

	$request_url = add_query_arg(
		array(
			'action' => 'quota',
			'email'  => $email,
		),
		$base
	);

	$response = wp_remote_get(
		$request_url,
		array(
			'timeout'     => 12,
			'redirection' => 0,
		)
	);
	$parsed = ath_af_v2_parse_apps_script_response( $response );
	$body   = $parsed['body'];

	if ( ( $parsed['code'] < 200 || $parsed['code'] >= 300 ) || ! is_array( $body ) || ! isset( $body['count'] ) ) {
		return $default;
	}

	$quota = isset( $body['quota'] ) ? (int) $body['quota'] : (int) ( $body['limit'] ?? 3 );
	if ( $quota < 1 ) {
		$quota = 3;
	}
	$count = max( 0, (int) $body['count'] );
	$out   = array(
		'allowed'   => ! empty( $body['allowed'] ) || $count < $quota,
		'count'     => $count,
		'quota'     => $quota,
		'remaining' => max( 0, $quota - $count ),
		'redirect'  => ! empty( $body['redirect'] ) ? (string) $body['redirect'] : $redirect,
		'source'    => 'sheet_v2',
		'period'    => 'calendar_month',
	);

	// Force allowed from count/quota (ignore stale allowed flag).
	$out['allowed'] = $count < $quota;

	set_transient( $cache_key, $out, 30 );

	return $out;
}

/**
 * @param string $email
 * @return bool
 */
function ath_af_v2_quota_allows( $email ) {
	$status = ath_af_v2_quota_status( $email );
	return ! empty( $status['allowed'] );
}

/**
 * Guest email when free quota is used up (V2 Sheet counts).
 *
 * @param string $email
 * @param string $name
 * @param int    $count
 * @param int    $quota
 */
/**
 * Bust short-lived Sheet quota cache for one email.
 *
 * @param string $email
 */
function ath_af_v2_bust_quota_cache( $email ) {
	$email = strtolower( sanitize_email( (string) $email ) );
	if ( $email === '' ) {
		return;
	}
	delete_transient( 'ath_af_v2_quota_' . md5( $email ) );
	delete_transient( 'ath_af_v2_quota_m_' . gmdate( 'Y-m', time() + 7 * HOUR_IN_SECONDS ) . '_' . md5( $email ) );
}

/**
 * Admin inboxes for V2 limit alerts (config + WP admin_email).
 *
 * @return string[]
 */
function ath_af_v2_limit_admin_emails() {
	// All admin/internal mail for this art-feedback project goes here (not the site-wide WP admin_email).
	$emails = array( 'arthnbk03@gmail.com' );
	if ( function_exists( 'ath_aic_admin_emails' ) ) {
		$emails = array_merge( $emails, ath_aic_admin_emails() );
	}

	$out = array();
	foreach ( $emails as $e ) {
		$e = strtolower( trim( (string) $e ) );
		if ( $e !== '' && is_email( $e ) && ! in_array( $e, $out, true ) ) {
			$out[] = $e;
		}
	}
	return $out;
}

/**
 * Notify studio admin that a guest hit Sheet V2 quota.
 *
 * @param string $email Guest email.
 * @param string $name  Guest name.
 * @param int    $count Used count.
 * @param int    $quota Quota.
 * @return array{sent:bool,to:string[]}
 */
function ath_af_v2_send_limit_admin_email( $email, $name = '', $count = 0, $quota = 0 ) {
	$admins = ath_af_v2_limit_admin_emails();
	if ( ! $admins ) {
		return array( 'sent' => false, 'to' => array() );
	}

	$email      = strtolower( sanitize_email( (string) $email ) );
	$name       = sanitize_text_field( (string) $name );
	$guest_line = $name !== '' ? $name . ' <' . $email . '>' : $email;
	$count      = (int) $count;
	$quota      = max( 1, (int) $quota );

	$subject = sprintf( '[Art Feedback V2] Free limit reached — %s (%d/%d)', $email, $count, $quota );
	$body    = implode(
		"\n",
		array(
			'A guest hit the free art feedback limit (3 critiques this calendar month, Asia/Saigon; Sheet V2 Quota).',
			'',
			'Guest: ' . $guest_line,
			'Submissions used this month: ' . $count . ' / ' . $quota,
			'Form ID: ' . ath_af_v2_form_id(),
			'Time (UTC): ' . gmdate( 'Y-m-d H:i:s' ),
			'',
			'Guest was emailed the Express / Priority Pack offer.',
			'Page: ' . home_url( '/thank-you/?from=art-feedback-limit' ),
		)
	);

	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	$ok_to   = array();
	foreach ( $admins as $admin ) {
		if ( wp_mail( $admin, $subject, $body, $headers ) ) {
			$ok_to[] = $admin;
		}
	}

	return array(
		'sent' => ! empty( $ok_to ),
		'to'   => $ok_to,
	);
}

/**
 * @param string $email
 * @param string $name
 * @param int    $count
 * @param int    $quota
 * @param bool   $force Bypass hourly dedupe.
 * @return array{sent:bool,guest:bool,admin:bool,count:int,quota:int,admin_to:string[]}
 */
function ath_af_v2_notify_quota_exceeded( $email, $name = '', $count = 0, $quota = 3, $force = false ) {
	$email = strtolower( sanitize_email( (string) $email ) );
	$empty = array(
		'sent'     => false,
		'guest'    => false,
		'admin'    => false,
		'count'    => (int) $count,
		'quota'    => (int) $quota,
		'admin_to' => array(),
	);
	if ( $email === '' || ! is_email( $email ) ) {
		return $empty;
	}

	// Always refresh Sheet numbers for email body (avoid stale 5/5 after Quota edit).
	ath_af_v2_bust_quota_cache( $email );
	$fresh = ath_af_v2_quota_status( $email );
	if ( ( $fresh['source'] ?? '' ) === 'sheet_v2' ) {
		$count = (int) $fresh['count'];
		$quota = (int) $fresh['quota'];
	} else {
		if ( $count < 1 ) {
			$count = (int) $fresh['count'];
		}
		if ( $quota < 1 ) {
			$quota = (int) $fresh['quota'];
		}
	}
	if ( $quota < 1 ) {
		$quota = 3;
	}
	$empty['count'] = $count;
	$empty['quota'] = $quota;

	// Dedupe per email+ratio, 10 minutes (was 1 hour — looked like "no Brevo send").
	$ratio     = $count . 'x' . $quota;
	$guest_key = 'ath_af_v2_limit_guest_v6_' . md5( $email . '|' . $ratio );
	$admin_key = 'ath_af_v2_limit_admin_v6_' . md5( $email . '|' . $ratio );
	$ttl       = 10 * MINUTE_IN_SECONDS;

	$guest_sent    = false;
	$guest_deduped = false;
	if ( ! $force && get_transient( $guest_key ) ) {
		$guest_deduped = true;
	} else {
		if ( function_exists( 'ath_art_feedback_send_limit_guest_email' ) ) {
			$guest_sent = (bool) ath_art_feedback_send_limit_guest_email( $email, $name, $count, $quota );
		} else {
			$hi   = $name !== '' ? $name : 'there';
			$subj = 'Your free art feedback limit - Art Tutor Hanoi';
			$body = "Hi {$hi},\n\n"
				. "You've used your 3 free critiques this month. Want a guaranteed artist review? $29 within 24h.\n\n"
				. "1) Express Critique - 10 USD: 1 additional artwork upload\n"
				. "2) Priority Critique Pack - 30 USD: 4 artwork uploads in one month\n\n"
				. "Open: " . home_url( '/thank-you/?from=art-feedback-limit' ) . "\n\n"
				. "- Art Tutor Hanoi\n";
			$guest_sent = (bool) wp_mail( $email, $subj, $body, array( 'Content-Type: text/plain; charset=UTF-8' ) );
		}
		if ( $guest_sent ) {
			set_transient( $guest_key, 1, $ttl );
		}
	}

	$admin_to      = array();
	$admin_sent    = false;
	$admin_deduped = false;
	if ( ! $force && get_transient( $admin_key ) ) {
		$admin_deduped = true;
	} else {
		$admin_res  = ath_af_v2_send_limit_admin_email( $email, $name, $count, $quota );
		$admin_sent = ! empty( $admin_res['sent'] );
		$admin_to   = isset( $admin_res['to'] ) && is_array( $admin_res['to'] ) ? $admin_res['to'] : array();
		if ( $admin_sent ) {
			set_transient( $admin_key, 1, $ttl );
		}
	}

	$why = 'ok';
	if ( ! $guest_sent && ! $admin_sent ) {
		$why = ( $guest_deduped || $admin_deduped ) ? 'deduped' : 'mail_failed';
	} elseif ( $guest_deduped || $admin_deduped ) {
		$why = 'partial_deduped';
	}

	update_option(
		'ath_af_v2_last_limit_notify',
		array(
			'email'  => $email,
			'name'   => $name,
			'count'  => $count,
			'quota'  => $quota,
			'guest'  => $guest_sent,
			'admin'  => $admin_sent,
			'to'     => $admin_to,
			'why'    => $why,
			'at'     => current_time( 'mysql' ),
		),
		false
	);

	return array(
		'sent'     => $guest_sent || $admin_sent,
		'guest'    => $guest_sent,
		'admin'    => $admin_sent,
		'count'    => $count,
		'quota'    => $quota,
		'admin_to' => $admin_to,
		'why'      => $why,
	);
}

/**
 * Block Fluent Form #41 before entry is saved when over Sheet Quota.
 *
 * @param array<string,mixed> $errors
 * @param array<string,mixed> $form_data
 * @param object              $form
 * @param array<string,mixed> $fields
 * @return array<string,mixed>
 */
function ath_af_v2_validate_quota( $errors, $form_data, $form, $fields ) {
	$form_id = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	if ( $form_id !== ath_af_v2_form_id() ) {
		return $errors;
	}
	if ( ! is_array( $errors ) ) {
		$errors = array();
	}
	if ( ! ath_af_v2_ingest_enabled() || ! is_array( $form_data ) ) {
		return $errors;
	}

	$parsed = ath_af_v2_parse_form_data( $form_data );
	$email  = $parsed['email'];
	if ( $email === '' ) {
		return $errors;
	}

	if ( function_exists( 'ath_aic_is_test_submission' ) && ath_aic_is_test_submission( (string) ( $parsed['name'] ?? '' ), $email, (string) ( $parsed['description'] ?? '' ) ) ) {
		return $errors;
	}

	$status = ath_af_v2_quota_status( $email );
	if ( ! empty( $status['allowed'] ) ) {
		return $errors;
	}

	ath_af_v2_notify_quota_exceeded( $email, $parsed['name'], (int) $status['count'], (int) $status['quota'] );

	$errors['ath_af_v2_quota'] = array(
		sprintf(
			"You've used your 3 free critiques this month. Want a guaranteed artist review? $29 within 24h.",
			(int) $status['count'],
			(int) $status['quota']
		),
	);

	return $errors;
}

/**
 * Reject form #41 when the uploaded image no longer exists on disk.
 *
 * Fluent Pro uploads to uploads/fluentform/temp/ first and copies to the final dir on submit,
 * but ignores copy failures and still saves the URL. The temp file disappears when it is older
 * than fluentform/temp_file_delete_time, or when any entry is deleted in admin (deleteFiles()
 * empties the whole temp dir) — the guest then gets a "successful" entry with no image.
 *
 * @param array<string,mixed> $errors
 * @param array<string,mixed> $form_data
 * @param object              $form
 * @param array<string,mixed> $fields
 * @return array<string,mixed>
 */
function ath_af_v2_validate_image_on_disk( $errors, $form_data, $form, $fields ) {
	$form_id = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	if ( $form_id !== ath_af_v2_form_id() || ! is_array( $form_data ) ) {
		return $errors;
	}
	if ( ! is_array( $errors ) ) {
		$errors = array();
	}

	$value = $form_data['image-upload'] ?? null;
	$urls  = is_array( $value ) ? $value : ( is_string( $value ) && $value !== '' ? array( $value ) : array() );
	if ( ! $urls ) {
		return $errors;
	}

	if ( ! defined( 'FLUENTFORM_UPLOAD_DIR' ) ) {
		return $errors;
	}

	$base = trailingslashit( wp_upload_dir()['basedir'] ) . ltrim( FLUENTFORM_UPLOAD_DIR, '/' ) . '/';
	foreach ( $urls as $url ) {
		$url = (string) $url;
		// Submitted values are encrypted by Fluent Pro until fluentform/input_data_* decrypts them.
		if ( strpos( $url, 'ff-' ) === false && class_exists( '\FluentForm\App\Helpers\Protector' ) ) {
			$decrypted = \FluentForm\App\Helpers\Protector::decrypt( $url );
			if ( is_string( $decrypted ) && $decrypted !== '' ) {
				$url = $decrypted;
			}
		}
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		$name = rawurldecode( basename( $path !== '' ? $path : $url ) );
		// Fail open unless this is clearly a Fluent upload filename.
		if ( strpos( $name, 'ff-' ) !== 0 ) {
			continue;
		}
		if ( is_file( $base . 'temp/' . $name ) || is_file( $base . $name ) ) {
			continue;
		}

		ath_af_v2_log( 'image missing on disk at submit', array( 'url' => $url ) );
		$errors['image-upload'] = array(
			'Your image upload expired. Please choose your image again, then submit.',
		);
		break;
	}

	return $errors;
}

/**
 * REST + front-end guard for form #41 (redirect to limit thank-you before submit).
 */
function ath_af_v2_register_quota_route() {
	register_rest_route(
		'ath/v1',
		'/art-feedback-v2-quota',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => static function ( $request ) {
				$email = sanitize_email( (string) $request->get_param( 'email' ) );
				return new WP_REST_Response( ath_af_v2_quota_status( $email ), 200 );
			},
		)
	);

	register_rest_route(
		'ath/v1',
		'/art-feedback-v2-limit-notify',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => static function ( $request ) {
				$json = $request->get_json_params();
				if ( ! is_array( $json ) ) {
					$json = array();
				}
				$email = sanitize_email( (string) ( $request->get_param( 'email' ) ?: ( $json['email'] ?? '' ) ) );
				$name  = sanitize_text_field( (string) ( $request->get_param( 'name' ) ?: ( $json['name'] ?? '' ) ) );
				if ( $name === '' ) {
					$name = sanitize_text_field( (string) ( $request->get_param( 'input_text' ) ?: ( $json['input_text'] ?? '' ) ) );
				}
				$force = (bool) ( $request->get_param( 'force' ) ?: ( $json['force'] ?? false ) );

				if ( $email === '' ) {
					return new WP_REST_Response( array( 'sent' => false, 'why' => 'missing_email' ), 400 );
				}

				ath_af_v2_bust_quota_cache( $email );
				$status = ath_af_v2_quota_status( $email );
				if ( ! empty( $status['allowed'] ) && ! $force ) {
					return new WP_REST_Response( array( 'sent' => false, 'why' => 'under_limit', 'status' => $status ), 200 );
				}

				$result = ath_af_v2_notify_quota_exceeded(
					$email,
					$name,
					(int) $status['count'],
					(int) $status['quota'],
					$force
				);
				$sent = ! empty( $result['sent'] );

				return new WP_REST_Response(
					array(
						'sent'     => $sent,
						'guest'    => ! empty( $result['guest'] ),
						'admin'    => ! empty( $result['admin'] ),
						'admin_to' => isset( $result['admin_to'] ) ? $result['admin_to'] : array(),
						'count'    => (int) ( $result['count'] ?? $status['count'] ),
						'quota'    => (int) ( $result['quota'] ?? $status['quota'] ),
						'why'      => isset( $result['why'] ) ? (string) $result['why'] : ( $sent ? 'ok' : 'mail_failed' ),
						'status'   => $status,
					),
					200
				);
			},
		)
	);
}

/**
 * Pick max / compress target for form #41 artwork uploads.
 *
 * @return int Bytes.
 */
function ath_af_v2_max_pick_bytes() {
	return 13 * 1024 * 1024;
}

/**
 * @return int Bytes — client compresses to at or under this before Fluent upload.
 */
function ath_af_v2_compress_target_bytes() {
	return 2 * 1024 * 1024;
}

/**
 * Fluent Forms max_file_size rule unit is KB.
 *
 * @param array<int,mixed> $validations
 * @param object           $form
 * @return array<int,mixed>
 */
function ath_af_v2_file_upload_validations( $validations, $form ) {
	$form_id = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	if ( $form_id !== ath_af_v2_form_id() || ! is_array( $validations ) ) {
		return $validations;
	}

	$rules    = isset( $validations[0] ) && is_array( $validations[0] ) ? $validations[0] : array();
	$messages = isset( $validations[1] ) && is_array( $validations[1] ) ? $validations[1] : array();

	$rules['max_file_size']          = (int) ceil( ath_af_v2_max_pick_bytes() / 1024 );
	$rules['allowed_image_types']    = array( 'jpg', 'jpeg', 'png' );
	$messages['max_file_size']       = 'File must be 13 MB or smaller. Large photos are compressed automatically before upload.';
	$messages['allowed_image_types'] = 'Please upload a JPG or PNG image only.';

	return array( $rules, $messages );
}

/**
 * Enqueue quota + client image compress for form #41.
 */
function ath_af_v2_enqueue_quota_assets() {
	if ( is_admin() || ! ath_af_v2_ingest_enabled() ) {
		return;
	}

	$form_id = ath_af_v2_form_id();
	$handle  = 'ath-af-v2-quota';
	wp_register_script( $handle, false, array( 'jquery' ), '1.1.8', true );
	wp_enqueue_script( $handle );
	wp_add_inline_script(
		$handle,
		'window.athAfV2Quota=' . wp_json_encode(
			array(
				'formId'         => $form_id,
				'quotaUrl'       => esc_url_raw( rest_url( 'ath/v1/art-feedback-v2-quota' ) ),
				'limitNotifyUrl' => esc_url_raw( rest_url( 'ath/v1/art-feedback-v2-limit-notify' ) ),
				'maxPickBytes'   => ath_af_v2_max_pick_bytes(),
				'targetBytes'    => ath_af_v2_compress_target_bytes(),
				'preferMinBytes' => (int) ( 1.5 * 1024 * 1024 ),
				'maxEdge'        => 3600,
				'boostEdge'      => 4500,
			)
		) . ';'
		. <<<'JS'
(function ($) {
  if (!window.athAfV2Quota || !window.jQuery) return;
  var cfg = window.athAfV2Quota;
  var formId = cfg.formId;
  var maxPick = Number(cfg.maxPickBytes) || (13 * 1024 * 1024);
  var targetBytes = Number(cfg.targetBytes) || (2 * 1024 * 1024);
  var preferMin = Number(cfg.preferMinBytes) || (1.5 * 1024 * 1024);
  var maxEdge = Number(cfg.maxEdge) || 3600;
  var boostEdge = Number(cfg.boostEdge) || 4500;

  function formRoot() {
    return document.getElementById('fluentform_' + formId);
  }
  function findEmail(form) {
    return form.querySelector('input[type="email"], [name="email"], [name="input_email"]');
  }
  function findName(form) {
    var el = form.querySelector('[name="input_text"], [name="names[first_name]"], [name="name"], [name="first_name"], [name="your_name"]');
    if (el) return el;
    var inputs = form.querySelectorAll('input[type="text"], input:not([type])');
    for (var i = 0; i < inputs.length; i++) {
      var n = String(inputs[i].getAttribute('name') || '').toLowerCase();
      var t = String(inputs[i].getAttribute('type') || 'text').toLowerCase();
      if (t === 'hidden' || t === 'email' || t === 'tel' || t === 'file') continue;
      if (n.indexOf('email') !== -1 || n.indexOf('phone') !== -1 || n.indexOf('whatsapp') !== -1) continue;
      return inputs[i];
    }
    return null;
  }
  function fetchQuota(email) {
    return fetch(String(cfg.quotaUrl) + '?email=' + encodeURIComponent(email), {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' }
    }).then(function (r) { return r.ok ? r.json() : { allowed: true }; })
      .catch(function () { return { allowed: true }; });
  }
  function notifyLimit(email, name) {
    // Prefer thank-you server notify (afv2=1). Client call is best-effort only —
    // redirect often aborts fetch even with keepalive.
    if (!cfg.limitNotifyUrl || !email) return Promise.resolve();
    var payload = JSON.stringify({ email: email, name: name || '', input_text: name || '' });
    try {
      if (navigator.sendBeacon) {
        var blob = new Blob([payload], { type: 'application/json' });
        navigator.sendBeacon(String(cfg.limitNotifyUrl), blob);
        return Promise.resolve();
      }
    } catch (err) { /* fall through */ }
    return fetch(String(cfg.limitNotifyUrl), {
      method: 'POST',
      credentials: 'same-origin',
      keepalive: true,
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: payload
    }).catch(function () { return null; });
  }
  function limitUrl(quota, email, name) {
    var url = (quota && quota.redirect) || '/thank-you/?from=art-feedback-limit';
    // afv2=1: skip theme/Make-era thank-you notify that hardcodes free_limit=3.
    url += (url.indexOf('?') === -1 ? '?' : '&') + 'afv2=1';
    if (email) url += '&email=' + encodeURIComponent(email);
    if (name) url += '&guest_name=' + encodeURIComponent(name);
    var c = quota && quota.count != null ? parseInt(quota.count, 10) : NaN;
    var q = quota && (quota.quota != null ? quota.quota : quota.limit);
    q = q != null ? parseInt(q, 10) : NaN;
    if (!isNaN(c) && c >= 0) url += '&af_count=' + encodeURIComponent(String(c));
    if (!isNaN(q) && q > 0) url += '&af_quota=' + encodeURIComponent(String(q));
    return url;
  }
  function goLimit(quota, email, name) {
    notifyLimit(email, name).finally(function () {
      window.location.assign(limitUrl(quota, email, name));
    });
  }

  function fileExt(name) {
    var parts = String(name || '').split('.');
    return parts.length < 2 ? '' : parts.pop().toLowerCase();
  }
  function baseName(name) {
    return String(name || 'artwork').replace(/\.[^.]+$/, '') || 'artwork';
  }
  function isAllowedImage(file) {
    if (!file) return false;
    var ext = fileExt(file.name);
    var mime = String(file.type || '').toLowerCase();
    var mimeOk = !mime || mime === 'image/jpeg' || mime === 'image/png' || mime === 'image/jpg';
    var extOk = ext === 'jpg' || ext === 'jpeg' || ext === 'png';
    return mimeOk && extOk;
  }
  function findFieldGroup(input) {
    return input.closest('.ff-el-group') || input.parentElement;
  }
  function showFileError(input, message) {
    var group = findFieldGroup(input);
    var content = input.closest('.ff-el-input--content') || group;
    if (group) group.classList.add('ff-el-is-error');
    var error = content ? content.querySelector('div.ath-af-v2-file-error') : null;
    if (!error && content) {
      error = document.createElement('div');
      error.className = 'error text-danger ath-af-v2-file-error';
      content.appendChild(error);
    }
    if (error) {
      error.textContent = message;
      error.setAttribute('role', 'alert');
    }
  }
  function clearFileError(input) {
    var group = findFieldGroup(input);
    var content = input.closest('.ff-el-input--content') || group;
    if (group) group.classList.remove('ff-el-is-error');
    if (content) {
      content.querySelectorAll('div.ath-af-v2-file-error').forEach(function (n) { n.remove(); });
    }
  }
  function setFileStatus(input, message) {
    var content = input.closest('.ff-el-input--content') || findFieldGroup(input);
    if (!content) return;
    var el = content.querySelector('div.ath-af-v2-file-status');
    if (!message) {
      if (el) el.remove();
      return;
    }
    if (!el) {
      el = document.createElement('div');
      el.className = 'ath-af-v2-file-status';
      el.style.cssText = 'margin-top:6px;font-size:13px;opacity:.85;';
      content.appendChild(el);
    }
    el.textContent = message;
  }
  function assignFile(input, file) {
    try {
      var dt = new DataTransfer();
      dt.items.add(file);
      input.files = dt.files;
      return true;
    } catch (err) {
      return false;
    }
  }
  function canvasToBlob(canvas, quality) {
    return new Promise(function (resolve) {
      if (canvas.toBlob) {
        canvas.toBlob(function (blob) { resolve(blob); }, 'image/jpeg', quality);
        return;
      }
      try {
        var dataUrl = canvas.toDataURL('image/jpeg', quality);
        var bin = atob(dataUrl.split(',')[1] || '');
        var arr = new Uint8Array(bin.length);
        for (var i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
        resolve(new Blob([arr], { type: 'image/jpeg' }));
      } catch (e) {
        resolve(null);
      }
    });
  }
  function loadImage(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file);
      var img = new Image();
      img.onload = function () {
        URL.revokeObjectURL(url);
        resolve(img);
      };
      img.onerror = function () {
        URL.revokeObjectURL(url);
        reject(new Error('decode'));
      };
      img.src = url;
    });
  }
  function compressToTarget(file) {
    return loadImage(file).then(function (img) {
      var w = img.naturalWidth || img.width;
      var h = img.naturalHeight || img.height;
      if (!w || !h) return Promise.reject(new Error('decode'));
      var canvas = document.createElement('canvas');
      var ctx = canvas.getContext('2d');
      if (!ctx) return Promise.reject(new Error('canvas'));

      function toFile(blob) {
        return new File([blob], baseName(file.name) + '.jpg', {
          type: 'image/jpeg',
          lastModified: Date.now()
        });
      }
      function dimsForEdge(maxE) {
        var e = Math.max(w, h);
        var s = e > maxE ? (maxE / e) : 1;
        return {
          cw: Math.max(1, Math.round(w * s)),
          ch: Math.max(1, Math.round(h * s))
        };
      }
      function yieldTick() {
        return new Promise(function (resolve) {
          window.setTimeout(resolve, 0);
        });
      }
      function encode(cw, ch, quality) {
        // Yield first so UI (Uploading… / Compressing…) can paint and the main thread stays responsive.
        return yieldTick().then(function () {
          canvas.width = cw;
          canvas.height = ch;
          ctx.fillStyle = '#fff';
          ctx.fillRect(0, 0, cw, ch);
          ctx.drawImage(img, 0, 0, cw, ch);
          return canvasToBlob(canvas, quality);
        });
      }
      // High quality first; only lower quality/size when over 2MB.
      function fitUnderCap(cw, ch, quality, attempt) {
        return encode(cw, ch, quality).then(function (blob) {
          if (!blob) return Promise.reject(new Error('encode'));
          if (blob.size <= targetBytes) {
            return { blob: blob, cw: cw, ch: ch, q: quality };
          }
          if (attempt >= 16) return Promise.reject(new Error('too_big'));
          if (quality > 0.62) {
            return yieldTick().then(function () {
              return fitUnderCap(cw, ch, Math.max(0.55, quality - 0.04), attempt + 1);
            });
          }
          var nw = Math.max(1000, Math.round(cw * 0.9));
          var nh = Math.max(1000, Math.round(ch * 0.9));
          if (nw === cw && nh === ch) return Promise.reject(new Error('too_big'));
          return yieldTick().then(function () {
            return fitUnderCap(nw, nh, 0.88, attempt + 1);
          });
        });
      }
      function pickLargerUnderCap(a, b) {
        if (!b || !b.blob) return a;
        if (!a || !a.blob) return b;
        return b.blob.size > a.blob.size ? b : a;
      }

      var edge = Math.max(w, h);
      if (file.size <= targetBytes && edge <= maxEdge && (file.type === 'image/jpeg' || file.type === 'image/jpg')) {
        return file;
      }

      var d0 = dimsForEdge(maxEdge);
      return fitUnderCap(d0.cw, d0.ch, 0.92, 0).then(function (best) {
        // Large source but first pass landed too small → boost edge/quality toward 1.5–2MB.
        if (file.size > targetBytes && best.blob.size < preferMin) {
          var d1 = dimsForEdge(boostEdge);
          return fitUnderCap(d1.cw, d1.ch, 0.96, 0).then(function (boosted) {
            var pick = pickLargerUnderCap(best, boosted);
            if (pick.blob.size >= preferMin || pick.blob.size >= targetBytes * 0.9) {
              return toFile(pick.blob);
            }
            var d2 = dimsForEdge(Math.max(boostEdge, edge));
            return encode(d2.cw, d2.ch, 0.97).then(function (blob) {
              if (blob && blob.size <= targetBytes && blob.size > pick.blob.size) {
                return toFile(blob);
              }
              return toFile(pick.blob);
            });
          }).catch(function () {
            return toFile(best.blob);
          });
        }
        return toFile(best.blob);
      });
    });
  }

  document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input || input.tagName !== 'INPUT' || input.type !== 'file') return;
    var root = formRoot();
    if (!root || !root.contains(input)) return;
    if (input.dataset.athAfV2Ready === '1') {
      input.dataset.athAfV2Ready = '';
      return;
    }

    var file = input.files && input.files[0];
    if (!file) return;

    e.preventDefault();
    e.stopImmediatePropagation();

    clearFileError(input);
    if (!isAllowedImage(file)) {
      showFileError(input, 'Please upload a JPG or PNG image only.');
      input.value = '';
      return;
    }
    if (file.size > maxPick) {
      showFileError(input, 'File must be 13 MB or smaller.');
      input.value = '';
      return;
    }

    setFileStatus(input, 'Compressing image…');
    input.disabled = true;
    if (typeof window.athAfUploadLock === 'function') { window.athAfUploadLock('compress'); }
    compressToTarget(file).then(function (out) {
      input.disabled = false;
      setFileStatus(input, '');
      if (!out || out.size > targetBytes) {
        showFileError(input, 'Could not compress this image under 2 MB. Try a clearer photo or smaller crop.');
        input.value = '';
        if (typeof window.athAfUploadUnlock === 'function') { window.athAfUploadUnlock('compress'); }
        return;
      }
      if (!assignFile(input, out)) {
        showFileError(input, 'Could not prepare the compressed image. Please try again.');
        input.value = '';
        if (typeof window.athAfUploadUnlock === 'function') { window.athAfUploadUnlock('compress'); }
        return;
      }
      clearFileError(input);
      var mb = (out.size / (1024 * 1024)).toFixed(2);
      setFileStatus(input, 'Compressed to ' + mb + ' MB (ready to submit).');
      // Hand off to Fluent upload lock; theme poll unlocks when .ff_uploading ends (or hard timeout).
      if (typeof window.athAfUploadLock === 'function') { window.athAfUploadLock('fluent'); }
      if (typeof window.athAfUploadUnlock === 'function') { window.athAfUploadUnlock('compress'); }
      input.dataset.athAfV2Ready = '1';
      // Defer Fluent's change handler so compress unlock paints first.
      window.setTimeout(function () {
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }, 0);
    }).catch(function () {
      input.disabled = false;
      setFileStatus(input, '');
      showFileError(input, 'Could not read this image. Please upload a JPG or PNG under 13 MB.');
      input.value = '';
      if (typeof window.athAfUploadUnlock === 'function') { window.athAfUploadUnlock('compress'); }
      if (typeof window.athAfUploadUnlockAll === 'function') { window.athAfUploadUnlockAll(); }
    });
  }, true);

  var emailSel = '#fluentform_' + formId + ' input[type="email"], #fluentform_' + formId + ' [name="email"], #fluentform_' + formId + ' [name="input_email"]';
  var submitSel = '#fluentform_' + formId + ' .ff-btn-submit, #fluentform_' + formId + ' button[type="submit"]';
  $(document.body).on('blur.athAfV2 change.athAfV2', emailSel, function () {
    var $form = $(this).closest('form');
    var email = String(this.value || '').trim();
    if (!email) return;
    fetchQuota(email).then(function (q) { $form.data('athAfV2Quota', q); });
  });
  // Capture phase so we run before Fluent's submit handlers (avoids 423 AJAX when over quota).
  document.addEventListener('click', function (e) {
    var btn = e.target && e.target.closest ? e.target.closest(submitSel) : null;
    if (!btn) return;
    var form = btn.closest('form');
    if (!form || !formRoot() || !formRoot().contains(form)) return;
    var $form = $(form);
    if ($form.data('athAfV2Pass')) {
      $form.removeData('athAfV2Pass');
      return;
    }
    var emailEl = findEmail(form);
    var nameEl = findName(form);
    var email = emailEl ? String(emailEl.value || '').trim() : '';
    var name = nameEl ? String(nameEl.value || '').trim() : '';
    if (!email) return;
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();
    var cached = $form.data('athAfV2Quota');
    if (cached && cached.allowed === false) {
      goLimit(cached, email, name);
      return;
    }
    fetchQuota(email).then(function (q) {
      $form.data('athAfV2Quota', q);
      if (q && q.allowed === false) {
        goLimit(q, email, name);
        return;
      }
      $form.data('athAfV2Pass', 1);
      if (form.requestSubmit) form.requestSubmit(btn);
      else $(btn).trigger('click');
    });
  }, true);
  // Fallback: Fluent returns HTTP 423 + errors.ath_af_v2_quota when server blocks.
  // Do not JSON.stringify(data) — Fluent payload has circular DOM/jQuery refs.
  $(document.body).on('fluentform_submission_failed.athAfV2', function (event, data, failedFormId) {
    var id = String(failedFormId || (data && (data.form_id || data.formId)) || '');
    if (id !== '' && id !== String(formId)) return;
    var errors = (data && data.errors) || {};
    var hit = Boolean(errors.ath_af_v2_quota);
    if (!hit && errors) {
      for (var k in errors) {
        if (!Object.prototype.hasOwnProperty.call(errors, k)) continue;
        if (k === 'ath_af_v2_quota' || k.indexOf('quota') !== -1) {
          hit = true;
          break;
        }
        var msg = errors[k];
        var text = Array.isArray(msg) ? msg.join(' ') : String(msg || '');
        if (text.indexOf('free artwork submissions') !== -1 || text.indexOf('critiques this month') !== -1) {
          hit = true;
          break;
        }
      }
    }
    if (!hit) return;
    var form = formRoot() ? formRoot().querySelector('form') : null;
    if (!form) return;
    var $form = $(form);
    var email = findEmail(form) ? String(findEmail(form).value || '').trim() : '';
    var name = findName(form) ? String(findName(form).value || '').trim() : '';
    goLimit($form.data('athAfV2Quota') || null, email, name);
  });
})(jQuery);
JS
	);
}

/**
 * @param array<string,mixed> $payload
 * @return array{ok:bool,sheet_row?:int,error?:string}
 */
function ath_af_v2_sheet_append( array $payload ) {
	$url = ath_af_v2_sheet_webapp_url();
	if ( $url === '' ) {
		return array( 'ok' => false, 'error' => 'missing_sheet_webapp_url' );
	}

	$payload['action'] = 'append_submission';
	$payload['secret'] = ath_af_v2_sheet_secret();

	// Apps Script web apps respond with 302 → googleusercontent echo URL that holds JSON.
	// Auto-follow re-POSTs and often yields 400/411 from Bluehost/cURL — disable and GET Location.
	$response = wp_remote_post(
		$url,
		array(
			'timeout'     => 25,
			'redirection' => 0,
			'headers'     => array( 'Content-Type' => 'application/json' ),
			'body'        => wp_json_encode( $payload ),
		)
	);

	$parsed = ath_af_v2_parse_apps_script_response( $response );
	if ( ! empty( $parsed['error'] ) ) {
		return array( 'ok' => false, 'error' => $parsed['error'] );
	}

	$code = (int) $parsed['code'];
	$body = $parsed['body'];
	if ( $code < 200 || $code >= 300 || ! is_array( $body ) || empty( $body['ok'] ) ) {
		$err = is_array( $body ) ? (string) ( $body['error'] ?? 'http_' . $code ) : 'http_' . $code;
		return array( 'ok' => false, 'error' => $err );
	}

	if ( ! empty( $payload['email'] ) ) {
		delete_transient( 'ath_af_v2_quota_' . md5( strtolower( sanitize_email( (string) $payload['email'] ) ) ) );
	}

	return array(
		'ok'        => true,
		'sheet_row' => isset( $body['sheet_row'] ) ? (int) $body['sheet_row'] : 0,
	);
}


/**
 * Rewrite fluentform_entry_details image field value(s) from local WP URL → Cloudinary URL.
 *
 * @param int    $entry_id
 * @param string $local_url
 * @param string $cloud_url
 * @return int Rows updated.
 */
function ath_af_v2_rewrite_entry_details_image_url( $entry_id, $local_url, $cloud_url ) {
	$entry_id  = (int) $entry_id;
	$local_url = trim( (string) $local_url );
	$cloud_url = trim( (string) $cloud_url );
	if ( $entry_id < 1 || $local_url === '' || $cloud_url === '' || ! function_exists( 'wpFluent' ) ) {
		return 0;
	}

	$updated = 0;
	$rows    = wpFluent()->table( 'fluentform_entry_details' )->where( 'submission_id', $entry_id )->get();
	if ( ! $rows ) {
		return 0;
	}
	foreach ( $rows as $row ) {
		$field = (string) ( $row->field_name ?? '' );
		$value = (string) ( $row->field_value ?? '' );
		if ( $value === '' ) {
			continue;
		}
		$is_image_field = (bool) preg_match( '/image|file|upload/i', $field );
		if ( ! $is_image_field && $value !== $local_url && strpos( $value, $local_url ) === false ) {
			continue;
		}
		$new = $value;
		if ( $value === $local_url ) {
			$new = $cloud_url;
		} elseif ( strpos( $value, $local_url ) !== false ) {
			$new = str_replace( $local_url, $cloud_url, $value );
		}
		if ( $new === $value ) {
			continue;
		}
		wpFluent()->table( 'fluentform_entry_details' )->where( 'id', (int) $row->id )->update(
			array( 'field_value' => $new )
		);
		$updated++;
	}
	return $updated;
}

/**
 * Rewrite Fluent Form entry response + entry_details image field(s) from local WP URL → Cloudinary URL.
 * Keeps the admin entry view / notifications working after the local file is removed.
 *
 * @param int    $entry_id
 * @param string $local_url
 * @param string $cloud_url
 * @return bool True if response updated.
 */
function ath_af_v2_rewrite_entry_image_url( $entry_id, $local_url, $cloud_url ) {
	$entry_id  = (int) $entry_id;
	$local_url = trim( (string) $local_url );
	$cloud_url = trim( (string) $cloud_url );
	if ( $entry_id < 1 || $local_url === '' || $cloud_url === '' || ! function_exists( 'wpFluent' ) ) {
		return false;
	}

	$row = wpFluent()->table( 'fluentform_submissions' )->where( 'id', $entry_id )->first();
	if ( ! $row || empty( $row->response ) ) {
		ath_af_v2_rewrite_entry_details_image_url( $entry_id, $local_url, $cloud_url );
		return false;
	}

	$response = json_decode( (string) $row->response, true );
	if ( ! is_array( $response ) ) {
		ath_af_v2_rewrite_entry_details_image_url( $entry_id, $local_url, $cloud_url );
		return false;
	}

	$changed = false;
	$replace = null;
	$replace = static function ( $value ) use ( $local_url, $cloud_url, &$changed, &$replace ) {
		if ( is_string( $value ) ) {
			if ( $value === $local_url ) {
				$changed = true;
				return $cloud_url;
			}
			return $value;
		}
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $k => $v ) {
				$out[ $k ] = $replace( $v );
			}
			return $out;
		}
		return $value;
	};

	foreach ( $response as $key => $value ) {
		$response[ $key ] = $replace( $value );
	}

	if ( $changed ) {
		wpFluent()->table( 'fluentform_submissions' )->where( 'id', $entry_id )->update(
			array(
				'response' => wp_json_encode( $response ),
			)
		);
	}

	ath_af_v2_rewrite_entry_details_image_url( $entry_id, $local_url, $cloud_url );
	return $changed;
}

/**
 * Delete a Fluent Form local upload after Cloudinary success.
 * Only paths under uploads/fluentform/ are allowed.
 *
 * @param string $local_url Original Fluent upload URL.
 * @return array{deleted:bool,path:string,error?:string}
 */
function ath_af_v2_delete_local_upload_after_cloudinary( $local_url ) {
	$local_url = trim( (string) $local_url );
	$out       = array(
		'deleted' => false,
		'path'    => '',
	);
	if ( $local_url === '' ) {
		$out['error'] = 'empty_url';
		return $out;
	}
	if ( strpos( $local_url, 'res.cloudinary.com' ) !== false ) {
		$out['error'] = 'already_cloudinary';
		return $out;
	}

	$path = ath_af_v2_uploads_url_to_path( $local_url );
	$out['path'] = $path;
	if ( $path === '' || ! is_file( $path ) ) {
		$out['error'] = 'missing_file';
		return $out;
	}

	$upload = wp_upload_dir();
	if ( ! empty( $upload['error'] ) ) {
		$out['error'] = 'upload_dir';
		return $out;
	}
	$base = trailingslashit( str_replace( '\\', '/', (string) $upload['basedir'] ) ) . 'fluentform/';
	$real_base = realpath( $base );
	$real_path = realpath( $path );
	if ( ! $real_base || ! $real_path || strpos( $real_path, $real_base ) !== 0 ) {
		$out['error'] = 'outside_fluentform';
		ath_af_v2_log( 'skip delete: path outside fluentform uploads', array( 'path' => basename( $path ) ) );
		return $out;
	}

	$ok = @unlink( $real_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	$out['deleted'] = (bool) $ok;
	if ( ! $ok ) {
		$out['error'] = 'unlink_failed';
	}
	ath_af_v2_log(
		$ok ? 'deleted local fluentform upload after Cloudinary' : 'failed to delete local upload after Cloudinary',
		array(
			'path' => basename( $real_path ),
		)
	);
	return $out;
}

/**
 * Notify admin on hard failures.
 *
 * @param string $subject
 * @param string $body
 */
function ath_af_v2_notify_admin( $subject, $body ) {
	$headers = array( 'Content-Type: text/plain; charset=UTF-8' );
	foreach ( ath_af_v2_limit_admin_emails() as $to ) {
		if ( $to !== '' ) {
			wp_mail( $to, $subject, $body, $headers );
		}
	}
}

/**
 * Fluent Form #41 ingest.
 *
 * @param int                 $entry_id
 * @param array<string,mixed> $form_data
 * @param object              $form
 */
function ath_af_v2_on_submission_inserted( $entry_id, $form_data, $form ) {
	$form_id = is_object( $form ) ? (int) ( $form->id ?? 0 ) : 0;
	if ( $form_id !== ath_af_v2_form_id() ) {
		return;
	}

	if ( ! ath_af_v2_ingest_enabled() ) {
		ath_af_v2_log( 'ingest skipped (disabled or missing config)', array( 'entry_id' => (int) $entry_id ) );
		return;
	}

	$entry_id = (int) $entry_id;
	$dedupe   = 'ath_af_v2_ingested_' . $entry_id;
	if ( get_transient( $dedupe ) ) {
		return;
	}

	$parsed = ath_af_v2_parse_form_data( is_array( $form_data ) ? $form_data : array() );
	if ( $parsed['email'] === '' || $parsed['image_url'] === '' ) {
		ath_af_v2_log( 'missing email or image', array( 'entry_id' => $entry_id, 'parsed' => $parsed ) );
		ath_af_v2_notify_admin(
			'[AF V2] Ingest skipped — missing email/image',
			"Entry #{$entry_id}\n" . wp_json_encode( $parsed, JSON_PRETTY_PRINT )
		);
		return;
	}

	// Belt-and-suspenders: never write Sheet1 / bump Count when over Quota.
	$quota = ath_af_v2_quota_status( $parsed['email'] );
	if ( empty( $quota['allowed'] ) ) {
		ath_af_v2_log(
			'ingest skipped (quota exceeded)',
			array(
				'entry_id' => $entry_id,
				'email'    => $parsed['email'],
				'count'    => $quota['count'],
				'quota'    => $quota['quota'],
			)
		);
		ath_af_v2_notify_quota_exceeded(
			$parsed['email'],
			$parsed['name'],
			(int) $quota['count'],
			(int) $quota['quota']
		);
		return;
	}

	$early = ( isset( $GLOBALS['ath_af_v2_early_cloudinary'][ $entry_id ] ) && is_array( $GLOBALS['ath_af_v2_early_cloudinary'][ $entry_id ] ) )
		? $GLOBALS['ath_af_v2_early_cloudinary'][ $entry_id ]
		: null;

	// Prefer the URL captured before notifications (may already be Cloudinary).
	$source_url = is_array( $early ) && ! empty( $early['local_url'] )
		? (string) $early['local_url']
		: (string) $parsed['image_url'];

	if ( is_array( $early ) && ! empty( $early['secure_url'] ) ) {
		$cloud_url = (string) $early['secure_url'];
		$email_url = (string) ( $early['email_url'] ?? ath_af_v2_cloudinary_compact_url( $cloud_url ) );
	} else {
		$local_for_compress = ath_af_v2_uploads_url_to_path( $source_url );
		if ( $local_for_compress !== '' && ath_af_v2_wait_for_local_file( $local_for_compress ) ) {
			ath_af_v2_maybe_compress_local_image( $local_for_compress );
		}

		$uploaded = ath_af_v2_cloudinary_upload( $source_url, 'ff41-' . $entry_id );
		if ( is_wp_error( $uploaded ) ) {
			ath_af_v2_log( 'cloudinary failed', array( 'entry_id' => $entry_id, 'error' => $uploaded->get_error_message() ) );
			ath_af_v2_notify_admin(
				'[AF V2] Cloudinary upload failed',
				"Entry #{$entry_id}\nEmail: {$parsed['email']}\nSource: {$source_url}\nError: " . $uploaded->get_error_message()
			);
			return;
		}
		$cloud_url = (string) $uploaded['url'];
		$email_url = ath_af_v2_cloudinary_compact_url( $cloud_url );
	}

	$created_at     = current_time( 'mysql' );
	$append_payload = array(
		'entry_id'       => $entry_id,
		'created_at'     => $created_at,
		'name'           => $parsed['name'],
		'email'          => $parsed['email'],
		'image_url'      => $cloud_url,
		'description'    => $parsed['description'],
		'display_name'   => $parsed['display_name'],
		'consent_social' => isset( $parsed['consent_social'] ) ? (string) $parsed['consent_social'] : '',
	);
	$sheet = ath_af_v2_sheet_append( $append_payload );

	if ( empty( $sheet['ok'] ) ) {
		ath_af_v2_log( 'sheet append failed', array( 'entry_id' => $entry_id, 'error' => $sheet['error'] ?? '' ) );
		ath_af_v2_notify_admin(
			'[AF V2] Sheet append failed',
			"Entry #{$entry_id}\nCloudinary OK: {$cloud_url}\nSheet error: " . ( $sheet['error'] ?? 'unknown' )
		);
		return;
	}

	set_transient( $dedupe, 1, DAY_IN_SECONDS );
	update_option(
		'ath_af_v2_last_ingest',
		array(
			'entry_id'  => $entry_id,
			'email'     => $parsed['email'],
			'image_url' => $cloud_url,
			'email_url' => $email_url,
			'sheet_row' => $sheet['sheet_row'] ?? 0,
			'at'        => $created_at,
		),
		false
	);

	// n8n AI critique (and any other listeners) receive Cloudinary URL via this payload.
	do_action( 'ath_af_v2_after_sheet_append', $entry_id, $append_payload, $sheet );

	// Point Fluent entry + entry_details at the compact Cloudinary URL, then drop local temp file.
	// (Notifications at priority 10 already parsed the compact URL when early upload succeeded.)
	ath_af_v2_rewrite_entry_image_url( $entry_id, $source_url, $email_url );
	if ( $email_url !== $cloud_url && strpos( (string) $parsed['image_url'], 'res.cloudinary.com' ) !== false ) {
		ath_af_v2_rewrite_entry_image_url( $entry_id, (string) $parsed['image_url'], $email_url );
	}
	ath_af_v2_delete_local_upload_after_cloudinary( $source_url );
}

// Before fluentform/submission_inserted (notifications @10): swap image to Cloudinary for email body.
add_filter( 'fluentform/submission_form_data', 'ath_af_v2_early_cloudinary_form_data', 5, 3 );
add_action( 'fluentform/submission_inserted', 'ath_af_v2_on_submission_inserted', 25, 3 );
add_filter( 'fluentform_validation_errors', 'ath_af_v2_validate_quota', 10, 4 );
add_filter( 'fluentform/validation_errors', 'ath_af_v2_validate_quota', 10, 4 );
add_filter( 'fluentform/validation_errors', 'ath_af_v2_validate_image_on_disk', 20, 4 );
add_filter(
	'fluentform/temp_file_delete_time',
	static function () {
		return DAY_IN_SECONDS;
	}
);
// Form 41 auto-deletes entries after submit; Fluent's attachment cleanup also empties temp/, wiping other guests' pending uploads.
add_filter(
	'fluentform/disable_attachment_delete',
	static function ( $disable, $form_id = 0 ) {
		return (int) $form_id === ath_af_v2_form_id() ? true : $disable;
	},
	10,
	2
);
add_filter( 'fluentform/file_upload_validations', 'ath_af_v2_file_upload_validations', 10, 2 );
add_action( 'rest_api_init', 'ath_af_v2_register_quota_route' );
add_action( 'wp_enqueue_scripts', 'ath_af_v2_enqueue_quota_assets', 30 );

/**
 * Thank-you ?from=art-feedback-limit&afv2=1:
 * - Skip production notify (hardcoded free_limit=3 / Make-era path).
 * - Send V2 limit email here (reliable). Client fetch is often aborted by redirect.
 */
add_action(
	'template_redirect',
	static function () {
		$from = isset( $_GET['from'] ) ? sanitize_key( wp_unslash( $_GET['from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$afv2 = isset( $_GET['afv2'] ) ? (string) wp_unslash( $_GET['afv2'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'art-feedback-limit' !== $from || '1' !== $afv2 ) {
			return;
		}
		remove_action( 'template_redirect', 'ath_art_feedback_maybe_notify_limit_on_thank_you', 5 );

		$email = isset( $_GET['email'] ) ? sanitize_email( wp_unslash( $_GET['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $email === '' || ! is_email( $email ) ) {
			return;
		}

		$name = '';
		if ( isset( $_GET['guest_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$name = sanitize_text_field( wp_unslash( $_GET['guest_name'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		ath_af_v2_bust_quota_cache( $email );
		$status = ath_af_v2_quota_status( $email );
		// Prefer live Sheet; URL params only as fallback for display/notify.
		$count = (int) $status['count'];
		$quota = (int) $status['quota'];
		if ( $quota < 1 && isset( $_GET['af_quota'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$quota = (int) $_GET['af_quota']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}
		if ( $count < 1 && isset( $_GET['af_count'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$count = (int) $_GET['af_count']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		}

		// Only when at/over Sheet quota (or URL says full).
		if ( ! empty( $status['allowed'] ) && $count < $quota ) {
			return;
		}

		ath_af_v2_notify_quota_exceeded( $email, $name, $count, $quota, false );
	},
	1
);

/**
 * Telegram catalog: exclude form #41 (no Notifications bot message).
 *
 * @param array<int,string> $catalog Catalog.
 * @return array<int,string>
 */
add_filter(
	'ath_fluent_telegram_form_catalog',
	static function ( $catalog ) {
		if ( ! is_array( $catalog ) ) {
			$catalog = array();
		}
		unset( $catalog[ ath_af_v2_form_id() ] );
		return $catalog;
	},
	25
);
