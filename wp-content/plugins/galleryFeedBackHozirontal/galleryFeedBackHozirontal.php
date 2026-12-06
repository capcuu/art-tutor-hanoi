<?php
/*
Plugin Name: GalleryFeedBack
Kế thừa gallery exhibition
Bản này chạy đổi link WP sang Cloudinary tương ứng, phải kèm plugin Cloudinary hỗ trợ
Có lightbox và phân trang!
Version: 2.2
Author: Hung Nguyen + ChatGPT
*/

if ( ! function_exists( 'galleryFeedBack_parse_row_time' ) ) {
  /**
   * Parse sheet date/time cells to a unix timestamp for sorting.
   * Supports "Y-m-d H:i:s" and "n/j/Y H:i:s" (Fluent / Sheets export).
   *
   * @param mixed $value Cell value.
   * @return int Unix timestamp, or 0 when empty/unparseable.
   */
  function galleryFeedBack_parse_row_time( $value ) {
    $value = trim( (string) $value );
    if ( $value === '' ) {
      return 0;
    }
    $ts = strtotime( $value );
    return $ts ? (int) $ts : 0;
  }
}

if ( ! function_exists('convert_sheet_to_csv') ) {
  /**
   * Lấy dữ liệu CSV từ Google Sheet URL
   *
   * @param string $sheet_url URL full của Google Sheets (có thể chứa ?gid=…)
   * @return string CSV raw, hoặc chuỗi rỗng nếu lỗi
   */
  function convert_sheet_to_csv( $sheet_url ) {
    // 1) Parse ID của spreadsheet
    if ( ! preg_match( '/\/spreadsheets\/d\/([a-zA-Z0-9-_]+)/', $sheet_url, $m ) ) {
      return '';
    }
    $sheet_id = $m[1];

    // 2) Lấy gid (tab) nếu có (?gid= hoặc #gid=), mặc định 0
    $gid = '0';
    if ( preg_match( '/[?&#]gid=([0-9]+)/', $sheet_url, $g ) ) {
      $gid = $g[1];
    }

    // 3) Xây export URL
    $export_url = sprintf(
      'https://docs.google.com/spreadsheets/d/%s/export?format=csv&gid=%s',
      $sheet_id,
      $gid
    );

    $cache_key = 'ath_gallery_csv_' . md5( $sheet_id . '_' . $gid );

    // 4) Gọi HTTP API của WP để lấy CSV (Google thường 307 → googleusercontent)
    $resp = wp_remote_get(
      $export_url,
      array(
        'timeout'     => 45,
        'redirection' => 5,
        'user-agent'  => 'Mozilla/5.0 (compatible; ArtTutorHanoiGallery/2.1; +https://arttutorhanoi.com/)',
        'headers'     => array(
          'Accept' => 'text/csv,text/plain,*/*',
        ),
      )
    );
    if ( is_wp_error( $resp ) ) {
      $stale = get_transient( $cache_key );
      return is_string( $stale ) ? $stale : '';
    }
    $code = (int) wp_remote_retrieve_response_code( $resp );
    if ( $code < 200 || $code >= 300 ) {
      $stale = get_transient( $cache_key );
      return is_string( $stale ) ? $stale : '';
    }
    $body = (string) wp_remote_retrieve_body( $resp );
    if ( $body === '' || stripos( $body, '<html' ) !== false ) {
      $stale = get_transient( $cache_key );
      return is_string( $stale ) ? $stale : '';
    }
    set_transient( $cache_key, $body, 5 * MINUTE_IN_SECONDS );
    return $body;
  }
}


add_shortcode('galleryFeedBack', 'galleryFeedBack_shortcode');

function galleryFeedBack_shortcode($atts) {
    // 1) Thiết lập shortcode và mặc định
    $atts = shortcode_atts([
        'sheet_url'              => '',
        'date_column'            => 'Date',
        'image_column'           => 'Image Upload',
        'columns'                => 3,
        'author_column'          => 'Name',
        'description_column'     => 'Description',
        'displayName_column'     => 'Display Your Name on Gallery?',
        'teacherComment_column'  => 'Teacher comment',
        'teacherImage_column'   => 'Teacher Image Upload',
        'teacherImage2_column'  => 'Teacher Image Upload 2',
        // Newest feedback first (sheet "Sent date"); falls back to Date.
        'sort_column'            => 'Sent date',
        'start_row'              => 2,
        'items_per_page'         => 9,
    ], $atts, 'galleryFeedBack');

    if (!$atts['sheet_url']) {
        return '<p style="color:red;">Vui lòng cung cấp sheet_url.</p>';
    }

// 2) Lấy thẳng CSV từ Google Sheets
$csv = convert_sheet_to_csv($atts['sheet_url']);
if (empty($csv)) {
    return '<p style="color:red;">Lỗi khi đọc dữ liệu từ Google Sheets. Vui lòng kiểm tra lại sheet_url.</p>';
}
   
    // 3) Parse CSV thành mảng rows
    $rows = [];
    $stream = fopen('php://memory','r+');
    fwrite($stream, $csv);
    rewind($stream);
    while (($r = fgetcsv($stream)) !== false) {
        $rows[] = $r;
    }
    fclose($stream);




    // 4) Lấy header & tìm index các cột
    $headers = array_shift($rows);
    
    //*** Đọc ngược từ dưới, ưu tiên cái mới
    $rows = array_reverse($rows);
    
    $image_index        = array_search($atts['image_column'], $headers);
    $teacherComment_idx = array_search($atts['teacherComment_column'], $headers);
    $teacherImage_idx  = array_search($atts['teacherImage_column'], $headers);
    $teacherImage2_idx = array_search($atts['teacherImage2_column'], $headers);
    $date_idx           = array_search($atts['date_column'], $headers);
    $sort_idx           = array_search($atts['sort_column'], $headers);
    $author_idx         = array_search($atts['author_column'], $headers);
    $description_idx    = array_search($atts['description_column'], $headers);
    $displayName_idx    = array_search($atts['displayName_column'], $headers);

    if ($image_index === false) {
        return '<p style="color:red;">Không tìm thấy cột ảnh.</p>';
    }

    $unlock_cfg         = function_exists( 'ath_art_feedback_gallery_unlock_config' )
        ? ath_art_feedback_gallery_unlock_config()
        : array( 'enabled' => false );
    $unlock_delimiter   = ! empty( $unlock_cfg['delimiter'] ) ? (string) $unlock_cfg['delimiter'] : '---FULL---';
    $unlock_enabled     = ! empty( $unlock_cfg['enabled'] );
    $unlock_nonce       = wp_create_nonce( 'ath_af_gallery_unlock' );
    $unlock_ajax_url    = function_exists( 'ath_art_feedback_gallery_unlock_verify_url' )
        ? ath_art_feedback_gallery_unlock_verify_url()
        : admin_url( 'admin-ajax.php' );
    $unlock_paypal_url   = ! empty( $unlock_cfg['paypal_url'] ) ? (string) $unlock_cfg['paypal_url'] : '';
    $unlock_full_url     = ! empty( $unlock_cfg['full_critique_url'] ) ? (string) $unlock_cfg['full_critique_url'] : '';
    $unlock_pay_href     = $unlock_paypal_url !== '' ? $unlock_paypal_url : $unlock_full_url;
    $unlock_price        = ! empty( $unlock_cfg['price'] ) ? (string) $unlock_cfg['price'] : '5 USD';
    $unlock_instructions = ! empty( $unlock_cfg['instructions'] ) ? (string) $unlock_cfg['instructions'] : '';

    // 5) Phân trang đơn giản
    $page           = isset($_GET['gallery_page']) ? max(1, intval($_GET['gallery_page'])) : 1;
    $items_per_page = max(1, intval($atts['items_per_page']));

    // 6) Lọc rows hợp lệ (cột A, có ảnh, có comment)
    $filtered = [];
    foreach ($rows as $row) {
        
        if (!isset($row[0]) || trim($row[0]) === '') break;
        if (empty($row[$image_index]) || empty($row[$teacherComment_idx])) continue;
        $filtered[] = $row;
    }

    // Newest feedback first (Sent date). Fallback: submission Date.
    // Sheet row reverse alone is upload order — a late feedback on an old row
    // would stay near the bottom of the gallery.
    usort(
        $filtered,
        function ( $a, $b ) use ( $sort_idx, $date_idx ) {
            $a_sort = ( $sort_idx !== false && isset( $a[ $sort_idx ] ) )
                ? galleryFeedBack_parse_row_time( $a[ $sort_idx ] ) : 0;
            $b_sort = ( $sort_idx !== false && isset( $b[ $sort_idx ] ) )
                ? galleryFeedBack_parse_row_time( $b[ $sort_idx ] ) : 0;
            if ( $a_sort === $b_sort ) {
                $a_date = ( $date_idx !== false && isset( $a[ $date_idx ] ) )
                    ? galleryFeedBack_parse_row_time( $a[ $date_idx ] ) : 0;
                $b_date = ( $date_idx !== false && isset( $b[ $date_idx ] ) )
                    ? galleryFeedBack_parse_row_time( $b[ $date_idx ] ) : 0;
                return $b_date <=> $a_date;
            }
            return $b_sort <=> $a_sort;
        }
    );
    
    
    $total_items = count($filtered);
    $total_pages = max(1, ceil($total_items / $items_per_page));
    if ($page > $total_pages) $page = $total_pages;
    $offset     = ($page - 1) * $items_per_page;
    $paged_rows = array_slice($filtered, $offset, $items_per_page);

    // 7) Build gallery HTML, Luu lai item per page de khong bi loi nho cache
$html = '<div id="gallery-container" class="gsheet-gallery"'
      . ' data-items-per-page="' . $items_per_page . '"'
      . ' data-total-pages="'    . $total_pages    . '"'
      //Xếp ngang, thay vì xếp dọc       . ' style="position:relative; column-count:' . intval($atts['columns']) . '">';
      . ' style="display:grid; '
      . 'grid-template-columns:repeat(' . intval($atts['columns']) . ',minmax(0,1fr)); '
      . 'gap:20px;max-width:100%;box-sizing:border-box;">';
    
   /////////////////////
// loader overlay (ẩn sẵn)
//Hieu ung load cho gallery
$html .= '
<style>
  #gallery-loader {
    position: absolute;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(255,255,255,0.75);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 10;
  }
  /* simple CSS spinner */
  #gallery-loader .spinner {
    border: 4px solid #eee;
    border-top:   4px solid #333;
    border-radius: 50%;
    width: 30px; height: 30px;
    animation: spin 1s linear infinite;
  }
  @keyframes spin {
    to { transform: rotate(360deg); }
  }
</style>

<div id="gallery-loader"><div class="spinner"></div></div>
';
    ///////////////////// 
    
foreach ($paged_rows as $row) {
    $raw_url     = trim($row[$image_index]);
    $opt_url     = str_replace(
                      '/upload/',
                      '/upload/w_300,h_300,c_fill,q_auto,f_auto/', // Đảm bảo kích thước ảnh đều nhau.
                      $raw_url 
                   );
    $large_url = str_replace(
                    '/upload/',
                     '/upload/w_800,q_auto,f_auto/',
                     $raw_url 
                    );
    
    //Ảnh do teacher comment (cột K + cột L optional)
    $raw_url2 = ( $teacherImage_idx !== false && isset( $row[ $teacherImage_idx ] ) )
        ? trim( $row[ $teacherImage_idx ] ) : '';
    $large_url2 = $raw_url2 !== '' ? str_replace(
                    '/upload/',
                     '/upload/w_800,q_auto,f_auto/',
                     $raw_url2
                    ) : '';
    $raw_url3 = ( $teacherImage2_idx !== false && isset( $row[ $teacherImage2_idx ] ) )
        ? trim( $row[ $teacherImage2_idx ] ) : '';
    $large_url3 = $raw_url3 !== '' ? str_replace(
                    '/upload/',
                     '/upload/w_800,q_auto,f_auto/',
                     $raw_url3
                    ) : '';
        // Lấy author + description
    $author      = isset($row[$author_idx])      ? esc_html(trim($row[$author_idx]))      : '';
    $date = isset($row[$date_idx]) ? esc_html(trim($row[$date_idx])) : '';
    $date  = substr($date, 0, 10);  // Do nạp lên nhiều thông tin, chỉ cắt lấy ngày tháng năm
//Kiểm tra có cho hiện không

    $author_value = isset($row[$author_idx]) ? $row[$author_idx] : '';
    $display_name_value = isset($row[$displayName_idx]) ? $row[$displayName_idx] : '';
    if ($display_name_value === 'No, keep me anonymous') {
    $author_value = 'Anonymous';
    }

    $raw_comment     = isset( $row[ $teacherComment_idx ] ) ? (string) $row[ $teacherComment_idx ] : '';
    $comment_teaser  = $raw_comment;
    $comment_full    = '';
    $comment_locked  = '0';
    if ( $unlock_enabled && function_exists( 'ath_art_feedback_split_teacher_comment' ) ) {
        list( $comment_teaser, $comment_full, $has_split ) = ath_art_feedback_split_teacher_comment( $raw_comment, $unlock_delimiter );
        if ( $has_split ) {
            $comment_locked = '1';
        }
    }

    $reviewer_name  = '';
    $reviewer_photo = '';
    $reviewer_cv    = '';
    // WP Artists-tab saves (reviewer_source=wp) → real teacher; older gallery rows → same seed-random as before.
    $reviewer_seed = $date . '|' . $author_value . '|' . md5( $raw_comment );
    $reviewer      = null;
    if ( function_exists( 'ath_art_feedback_gallery_reviewer_for_row' ) ) {
        $reviewer = ath_art_feedback_gallery_reviewer_for_row( $raw_url, $reviewer_seed );
    } elseif ( function_exists( 'ath_art_feedback_gallery_reviewer_for_seed' ) ) {
        $reviewer = ath_art_feedback_gallery_reviewer_for_seed( $reviewer_seed );
    }
    if ( is_array( $reviewer ) ) {
        $reviewer_name  = $reviewer['name'];
        $reviewer_photo = $reviewer['photo'];
        $reviewer_cv    = ! empty( $reviewer['cv'] ) ? (string) $reviewer['cv'] : '';
    }

    $html .= '<div style="break-inside: avoid; margin-bottom:20px; text-align:center;">'
          .  '<img src="' . esc_url($opt_url) . '" '
          .  'data-large="' . esc_url($large_url) . '" '
          .  'data-large2="' . esc_url($large_url2) . '" '
          .  'data-large3="' . esc_url($large_url3) . '" '
          //Nạp các thông tin 
          .  'data-date="' . esc_attr($date) . '" '
          .  'data-displayName="' . esc_attr(isset($row[$displayName_idx]) ? $row[$displayName_idx] : '') . '" '    
          .  'data-author="' . esc_attr($author_value) . '" '
          .  'data-comment="' . esc_attr( $comment_teaser ) . '" '
          .  'data-comment-full="' . esc_attr( $comment_full ) . '" '
          .  'data-comment-locked="' . esc_attr( $comment_locked ) . '" '
          .  'data-reviewer-name="' . esc_attr( $reviewer_name ) . '" '
          .  'data-reviewer-photo="' . esc_attr( $reviewer_photo ) . '" '
          .  'data-reviewer-cv="' . esc_attr( $reviewer_cv ) . '" '
          .  'data-description="' . esc_attr(isset($row[$description_idx]) ? $row[$description_idx] : '') . '" '
          .  'onclick="galleryFeedBack_openLightbox(this)" '
          .  'style="width:100%; height:auto; border-radius:8px; cursor:pointer;" />'

          // caption bên dưới ảnh
          .  '<div class="caption" style="margin-top:8px; font-size:14px; color:#333;">'
          .     '<div class="caption-author"><strong>' . $author_value . '</strong></div>'
          .     '<div class="caption-date">' . $date . '</div>'
          .  '</div>'
          .  '</div>';
}

    $html .= '</div>'; // đóng gallery-container
    


    // 8) Build pagination HTML
    $html .= '<div class="gallery-pagination" style="text-align:center; margin-top:20px; font-size:16px;">';
    if ($total_pages > 1) {
        
        //Cả 3 đều thêm items_per_page để làm fallback
        // Prev
        if ($page > 1) {
            $prev = $page - 1;
            $html .= '<a href="?gallery_page=' . $prev . '&items_per_page=' . $items_per_page . '" class="page-link" data-page="' . $prev . '" style="margin:0 8px;">Prev</a>';

        }
        // Page numbers
        for ($i = 1; $i <= $total_pages; $i++) {
            if ($i == $page) {
                $html .= '<strong style="margin:0 5px;">' . $i . '</strong>';
            } else {
                $html .= '<a href="?gallery_page=' . $i . '&items_per_page=' . $items_per_page . '" class="page-link" data-page="' . $i . '" style="margin:0 5px;">' . $i . '</a>';

            }
        }
        // Next
        if ($page < $total_pages) {
            $next = $page + 1;
            $html .= '<a href="?gallery_page=' . $next . '&items_per_page=' . $items_per_page . '" class="page-link" data-page="' . $next . '" style="margin:0 8px;">Next</a>';

        }
    }
    $html .= '</div>';

    // 9) Lightbox overlay + script
    $donate_url = 'https://www.paypal.com/ncp/payment/G5MJCQTNX2QYL';
    if ( function_exists( 'ath_art_feedback_config' ) ) {
        $af_cfg = ath_art_feedback_config();
        if ( ! empty( $af_cfg['donate']['paypal_url'] ) ) {
            $donate_url = (string) $af_cfg['donate']['paypal_url'];
        }
    }
    $donate_url_esc = esc_url( $donate_url );

    $html .= '
<style>

  #lightbox-overlay img {
    max-width: 100vw;
    max-height: 100vh;
    border-radius: 8px;
  }
  #lightbox-donate {
    margin-top: 14px;
    margin-bottom: 60px;
    padding: 14px 16px;
    border: 1px solid rgba(255,255,255,0.18);
    border-radius: 8px;
    background: rgba(255,255,255,0.035);
  }
  #lightbox-donate__title {
    margin: 0 0 6px;
    font-size: 15px;
    font-weight: 600;
  }
  #lightbox-donate__lead {
    margin: 0 0 12px;
    font-size: 14px;
    line-height: 1.45;
    opacity: 0.86;
  }
  #lightbox-donate__btn {
    display: inline-block;
    padding: 9px 14px;
    border: 1px solid rgba(255,255,255,0.45);
    border-radius: 6px;
    color: #fff !important;
    text-decoration: none !important;
    font-weight: 600;
    font-size: 14px;
  }
  #lightbox-donate__btn:hover {
    background: rgba(255,255,255,0.12);
  }
  #lightbox-unlock {
    margin-top: 16px;
    margin-bottom: 24px;
    padding: 16px 18px;
    border: 1px solid rgba(255,255,255,0.28);
    border-radius: 8px;
    background: rgba(13,148,136,0.15);
  }
  #lightbox-unlock__title {
    margin: 0 0 8px;
    font-size: 17px;
    font-weight: 600;
  }
  #lightbox-unlock__lead {
    margin: 0 0 12px;
    font-size: 14px;
    line-height: 1.45;
    opacity: 0.92;
  }
  #lightbox-unlock__btn {
    display: inline-block;
    margin-bottom: 14px;
    padding: 10px 16px;
    border-radius: 6px;
    background: #0d9488;
    color: #fff !important;
    text-decoration: none !important;
    font-weight: 600;
    font-size: 15px;
  }
  #lightbox-unlock__btn:hover {
    background: #0f766e;
  }
  #lightbox-unlock-pass {
    width: 100%;
    max-width: 280px;
    padding: 10px 12px;
    border-radius: 6px;
    border: 1px solid rgba(255,255,255,0.35);
    background: rgba(0,0,0,0.35);
    color: #fff;
    font-size: 15px;
    box-sizing: border-box;
  }
  #lightbox-unlock-submit {
    margin-top: 10px;
    padding: 9px 14px;
    border-radius: 6px;
    border: 1px solid rgba(255,255,255,0.45);
    background: rgba(255,255,255,0.12);
    color: #fff;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
  }
  #lightbox-unlock-error {
    margin: 10px 0 0;
    font-size: 14px;
    color: #fca5a5;
    display: none;
  }
  /* Locked preview: teacher paint-over + full critique visible but blurred until pass */
  #lightbox-overlay.af-preview-locked #lightbox-image2,
  #lightbox-overlay.af-preview-locked #lightbox-image3 {
    filter: blur(12px);
    opacity: 0.55;
    transition: filter 0.35s ease, opacity 0.35s ease;
    pointer-events: none;
    user-select: none;
  }
  #lightbox-overlay.af-preview-locked #lightbox-comment-full {
    filter: blur(3px);
    opacity: 0.78;
    transition: filter 0.35s ease, opacity 0.35s ease;
    pointer-events: none;
    user-select: none;
    margin-top: 4px;
    line-height: 1.55;
  }
  #lightbox-comment-full-heading {
    display: block;
    margin-top: 14px;
    margin-bottom: 6px;
    font-weight: 600;
    opacity: 1;
  }
  #lightbox-comment a,
  #lightbox-comment-full a {
    color: #7dd3fc;
    text-decoration: underline;
    text-underline-offset: 2px;
    word-break: break-all;
  }
  #lightbox-comment a:hover,
  #lightbox-comment-full a:hover {
    color: #bae6fd;
  }
  #lightbox-reviewer {
    display: none;
    align-items: center;
    gap: 12px;
    margin: 12px 0 14px;
    padding: 10px 12px;
    border-radius: 8px;
    background: rgba(255,255,255,0.08);
    max-width: 420px;
  }
  #lightbox-reviewer img {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
    border: 2px solid rgba(255,255,255,0.35);
  }
  .af-lightbox-reviewer__label {
    font-size: 13px;
    opacity: 0.85;
  }
  .af-lightbox-reviewer__meta strong {
    font-size: 16px;
    font-weight: 600;
  }
  .af-lightbox-reviewer__meta strong a {
    color: inherit;
    text-decoration: underline;
    text-underline-offset: 2px;
  }
  .af-lightbox-reviewer__meta strong a:hover {
    color: #bae6fd;
  }
</style>

<div id="lightbox" style="width:100%; height:100%;">
  <div id="lightbox-overlay" onclick="galleryFeedBack_closeLightbox()" style="
         display: none;
         position: fixed;
         top: 0 !important;
         left: 0 !important;
         width: 100vw !important;
         height: 100vh !important;
         background: rgba(0,0,0,0.9) !important;
         justify-content: center;
         align-items: flex-start;   /* cho phép nội dung bắt đầu từ trên */
         overflow: auto;            /* bật cuộn */
         padding: 40px 80px;           /* thêm khoảng trên/dưới khi scroll */
         -webkit-overflow-scrolling: touch;    /* ① enable touch scrolling */
         overscroll-behavior: contain;         /* ② stop scroll chaining */
         box-sizing: border-box;
         z-index: 10000;
        ">
    <div style="display:flex; flex-direction:column; border-radius:0px; max-width:90vw;" onclick="event.stopPropagation();">
       <div style="flex:1;">
        <img id="lightbox-image" src="" style="max-width:100%; max-height:80vh; border-radius:0px;display:block; margin: 0 auto;" />
        <img id="lightbox-image2" src="" style="max-width:100%; max-height:80vh; border-radius:0px;display:block; margin: 0 auto;" />
        <img id="lightbox-image3" src="" style="max-width:100%; max-height:80vh; border-radius:0px;display:none; margin: 10px auto 0;" />
      </div>
      
    <div style="color:white; width:100%; font-size:16px;">
        <div id="lightbox-author" style="text-align: center;"></div>
        <div id="lightbox-date" style="text-align: center;"></div>
        <div id="lightbox-reviewer" aria-live="polite"></div>
        <div id="lightbox-description"></div>
        <div id="lightbox-comment"></div>
        <div id="lightbox-donate" style="display:none;">
          <p id="lightbox-donate__title">Free feedback stays free.</p>
          <p id="lightbox-donate__lead">If this critique helped you, a small optional donation helps us keep reviewing artwork for new artists.</p>
          <a id="lightbox-donate__btn" href="' . $donate_url_esc . '" target="_blank" rel="noopener noreferrer" data-ga-event="art_feedback_donate_lightbox" onclick="galleryFeedBack_trackDonateClick(this);">Support free art feedback</a>
        </div>';
    if ( $unlock_enabled && $unlock_pay_href !== '' ) {
        $unlock_pay_href_esc     = esc_url( $unlock_pay_href );
        $unlock_price_esc       = esc_html( $unlock_price );
        $unlock_instructions_esc = esc_html( $unlock_instructions );
        $unlock_link_target     = ' target="_blank" rel="noopener noreferrer"';
        $html .= '
        <div id="lightbox-unlock" style="display:none;">
          <p id="lightbox-unlock__title">Read the full critique</p>
          <p id="lightbox-unlock__lead">' . $unlock_instructions_esc . '</p>
          <a id="lightbox-unlock__btn" href="' . $unlock_pay_href_esc . '"' . $unlock_link_target . '>Unlock — ' . $unlock_price_esc . '</a>
          <div>
            <label for="lightbox-unlock-pass" style="display:block;margin-bottom:6px;font-size:14px;">Gallery access code</label>
            <input id="lightbox-unlock-pass" type="password" autocomplete="off" placeholder="Enter code from email" />
            <button type="button" id="lightbox-unlock-submit" onclick="galleryFeedBack_tryUnlock()">View full critique</button>
            <p id="lightbox-unlock-error"></p>
          </div>
        </div>';
    }
    $html .= '
      </div>
      
    </div>

  </div>
</div>


<script>
var athAfGalleryUnlock = {
  enabled: ' . ( $unlock_enabled ? 'true' : 'false' ) . ',
  ajaxUrl: ' . wp_json_encode( $unlock_ajax_url ) . ',
  nonce: ' . wp_json_encode( $unlock_nonce ) . '
};
var galleryFeedBack_currentImg = null;
var galleryFeedBack_pageUnlocked = false;

function galleryFeedBack_isUnlocked() {
  if (!athAfGalleryUnlock.enabled) return true;
  return galleryFeedBack_pageUnlocked === true;
}

function galleryFeedBack_escapeHtml(text) {
  return (text || "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}

function galleryFeedBack_linkify(text) {
  // Stop before whitespace / another http(s) URL; trim trailing punctuation.
  return (text || "").replace(
    /(https?:\/\/(?:(?!https?:\/\/)[^\s<])+)/g,
    function (url) {
      var href = url.replace(/[.,:;!?"\')\]]+$/g, "");
      var trail = url.slice(href.length);
      return "<a href=\"" + href + "\" target=\"_blank\" rel=\"noopener noreferrer\">" + href + "</a>" + trail;
    }
  );
}

function galleryFeedBack_nl2br(text) {
  return galleryFeedBack_linkify(galleryFeedBack_escapeHtml(text)).replace(/\n/g, "<br>");
}

function galleryFeedBack_setPreviewLocked(isLocked) {
  var overlay = document.getElementById("lightbox-overlay");
  if (overlay) {
    overlay.classList.toggle("af-preview-locked", !!isLocked);
  }
}

function galleryFeedBack_scrollLightboxTop() {
  var overlay = document.getElementById("lightbox-overlay");
  if (!overlay) return;
  overlay.scrollTo({ top: 0, left: 0, behavior: "smooth" });
  if (overlay.scrollTop > 0) {
    overlay.scrollTop = 0;
  }
}

function galleryFeedBack_renderReviewer(item) {
  var el = document.getElementById("lightbox-reviewer");
  if (!el) return;
  var name = item.dataset.reviewerName || "";
  var photo = item.dataset.reviewerPhoto || "";
  var cv = item.dataset.reviewerCv || "";
  if (!name || !photo) {
    el.style.display = "none";
    el.innerHTML = "";
    return;
  }
  el.style.display = "flex";
  el.innerHTML = "";
  var img = document.createElement("img");
  img.src = photo;
  img.alt = "Portrait of " + name;
  img.width = 48;
  img.height = 48;
  var meta = document.createElement("div");
  meta.className = "af-lightbox-reviewer__meta";
  var label = document.createElement("span");
  label.className = "af-lightbox-reviewer__label";
  label.textContent = "Critique by";
  var strong = document.createElement("strong");
  if (cv) {
    var nameLink = document.createElement("a");
    nameLink.href = cv;
    nameLink.target = "_blank";
    nameLink.rel = "noopener noreferrer";
    nameLink.textContent = name;
    strong.appendChild(nameLink);
  } else {
    strong.textContent = name;
  }
  meta.appendChild(label);
  meta.appendChild(document.createElement("br"));
  meta.appendChild(strong);
  el.appendChild(img);
  el.appendChild(meta);
}

function galleryFeedBack_applyTeacherImages(img) {
  var lightImg2 = document.getElementById("lightbox-image2");
  var lightImg3 = document.getElementById("lightbox-image3");
  var largeSrc2 = img.dataset.large2;
  var largeSrc3 = img.dataset.large3;
  if (lightImg2) {
    lightImg2.style.marginTop = "10px";
    lightImg2.style.display = largeSrc2 ? "block" : "none";
    lightImg2.src = largeSrc2 ? largeSrc2 : "";
  }
  if (lightImg3) {
    lightImg3.style.display = largeSrc3 ? "block" : "none";
    lightImg3.src = largeSrc3 ? largeSrc3 : "";
  }
}

function galleryFeedBack_fillLightboxInfo(targetImg) {
  var item = targetImg || galleryFeedBack_currentImg;
  if (!item) return;

  var authorEl  = document.getElementById("lightbox-author");
  var dateEl    = document.getElementById("lightbox-date");
  var descEl    = document.getElementById("lightbox-description");
  var commentEl = document.getElementById("lightbox-comment");
  var donateEl  = document.getElementById("lightbox-donate");
  var unlockEl  = document.getElementById("lightbox-unlock");
  if (!authorEl || !dateEl || !descEl || !commentEl) return;

  var teaser = item.dataset.comment || "N/A";
  var full = item.dataset.commentFull || "";
  var locked = item.dataset.commentLocked === "1";
  var unlocked = galleryFeedBack_isUnlocked();

  authorEl.innerHTML   = "<strong>"+ (item.dataset.author || "N/A")+"</strong>";
  authorEl.style.fontSize = "x-large";
  dateEl.innerText     = item.dataset.date || "N/A";
  dateEl.style.fontStyle = "italic";
  descEl.innerHTML     = "&#9658; Description: <br>" + (item.dataset.description || "N/A");
  descEl.style.marginBottom = "10px";

  galleryFeedBack_renderReviewer(item);

  if (locked && !unlocked) {
    var fullBlock = full
      ? "<span id=\"lightbox-comment-full-heading\">Full critique:</span>"
        + "<div id=\"lightbox-comment-full\">" + galleryFeedBack_nl2br(full) + "</div>"
      : "";
    commentEl.innerHTML = "&#9658; Summary: <br>" + galleryFeedBack_nl2br(teaser) + fullBlock;
  } else if (locked && unlocked && full) {
    commentEl.innerHTML = "&#9658; Summary: <br>" + galleryFeedBack_nl2br(teaser)
      + "<br><br><strong>Full critique:</strong><br>" + galleryFeedBack_nl2br(full);
  } else {
    commentEl.innerHTML  = "&#9658; Comment: <br>" + galleryFeedBack_nl2br(teaser + (full ? "\n\n" + full : ""));
  }

  authorEl.style.display   = "";
  dateEl.style.display     = "";
  descEl.style.display     = "";
  commentEl.style.display  = "";
  commentEl.style.marginBottom  = "8px";

  galleryFeedBack_applyTeacherImages(item);
  galleryFeedBack_setPreviewLocked(locked && !unlocked && (full !== "" || item.dataset.large2 || item.dataset.large3));

  if (unlockEl) {
    unlockEl.style.display = (locked && !unlocked) ? "" : "none";
  }
  if (donateEl) {
    donateEl.style.display = (locked && !unlocked) ? "none" : "";
  }
}

function galleryFeedBack_tryUnlock() {
  var errEl = document.getElementById("lightbox-unlock-error");
  var passEl = document.getElementById("lightbox-unlock-pass");
  var submitEl = document.getElementById("lightbox-unlock-submit");
  if (errEl) { errEl.style.display = "none"; errEl.textContent = ""; }
  if (!passEl || !athAfGalleryUnlock.enabled) return;
  var pass = (passEl.value || "").trim();
  if (!pass) {
    if (errEl) {
      errEl.textContent = "Enter your gallery access code.";
      errEl.style.display = "block";
    }
    return;
  }
  if (submitEl) { submitEl.disabled = true; submitEl.textContent = "Checking…"; }
  var body = new FormData();
  body.append("pass", pass);
  if (athAfGalleryUnlock.ajaxUrl.indexOf("admin-ajax.php") !== -1) {
    body.append("action", "ath_af_gallery_unlock");
    body.append("nonce", athAfGalleryUnlock.nonce);
  }
  fetch(athAfGalleryUnlock.ajaxUrl, { method: "POST", credentials: "same-origin", body: body })
    .then(function(r) {
      return r.text().then(function(t) {
        try { return JSON.parse(t); } catch (e) { return { success: false, data: { message: "Session expired. Refresh the page (Ctrl+F5) and try again." } }; }
      });
    })
    .then(function(data) {
      if (data && data.success) {
        galleryFeedBack_pageUnlocked = true;
        galleryFeedBack_fillLightboxInfo(galleryFeedBack_currentImg);
        window.requestAnimationFrame(function() {
          galleryFeedBack_scrollLightboxTop();
        });
        return;
      }
      if (errEl) {
        errEl.textContent = (data && data.data && data.data.message) ? data.data.message : "Invalid access code.";
        errEl.style.display = "block";
      }
    })
    .catch(function() {
      if (errEl) {
        errEl.textContent = "Could not verify. Try again.";
        errEl.style.display = "block";
      }
    })
    .finally(function() {
      if (submitEl) { submitEl.disabled = false; submitEl.textContent = "View full critique"; }
    });
}

function galleryFeedBack_openLightbox(img) {
  galleryFeedBack_currentImg = img;
  var largeSrc = img.dataset.large || img.src;
  var largeSrc2 = img.dataset.large2;
  var largeSrc3 = img.dataset.large3;

  // Tham chiếu tới các phần tử
  var overlay      = document.getElementById("lightbox-overlay");
  var lightImg     = document.getElementById("lightbox-image");
  var lightImg2 = document.getElementById("lightbox-image2");
  var lightImg3 = document.getElementById("lightbox-image3");
  var authorEl     = document.getElementById("lightbox-author");
  var dateEl       = document.getElementById("lightbox-date");
  var descEl       = document.getElementById("lightbox-description");
  var commentEl    = document.getElementById("lightbox-comment");
  var donateEl     = document.getElementById("lightbox-donate");
  var unlockEl     = document.getElementById("lightbox-unlock");
  var unlockErrEl  = document.getElementById("lightbox-unlock-error");
  var unlockPassEl = document.getElementById("lightbox-unlock-pass");

  // 1) Ẩn text info trước, Đảm bảo khi ảnh load chậm thì text không bị nhẩy vị trí !
  authorEl.style.display      = "none";
  dateEl.style.display        = "none";
  descEl.style.display        = "none";
  commentEl.style.display     = "none";
  if (donateEl) { donateEl.style.display = "none"; }
  if (unlockEl) { unlockEl.style.display = "none"; }
  if (unlockErrEl) { unlockErrEl.style.display = "none"; unlockErrEl.textContent = ""; }
  if (unlockPassEl) { unlockPassEl.value = ""; }

  // 2) Show overlay & khóa cuộn
  overlay.style.display       = "flex";
  document.body.style.overflow = "hidden";

  lightImg.onload = function() {
    galleryFeedBack_fillLightboxInfo();
    lightImg.onload = null;
  };

  // 4) Gán src để bắt đầu load ảnh
  lightImg.src = largeSrc;
  if (lightImg.complete && lightImg.naturalWidth) {
    galleryFeedBack_fillLightboxInfo();
    lightImg.onload = null;
  }
}

function galleryFeedBack_trackDonateClick(el) {
  var authorEl = document.getElementById("lightbox-author");
  var author = authorEl ? (authorEl.textContent || "").replace(/^\s+|\s+$/g, "") : "";
  var href = el && el.href ? el.href : "";
  try {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
      event: "art_feedback_donate_lightbox",
      link_url: href,
      critique_author: author
    });
    if (typeof gtag === "function") {
      gtag("event", "art_feedback_donate_lightbox", {
        send_to: "G-5NBD91RK6N",
        transport_type: "beacon",
        link_url: href,
        critique_author: author,
        page_location: window.location.href
      });
    }
  } catch (err) {}
  return true;
}

 
 
  function galleryFeedBack_closeLightbox() {
    galleryFeedBack_setPreviewLocked(false);
    document.getElementById("lightbox-overlay").style.display = "none";
    document.body.style.overflow = "";
  }

  (function() {
    var passIn = document.getElementById("lightbox-unlock-pass");
    if (passIn) {
      passIn.addEventListener("keydown", function(e) {
        if (e.key === "Enter") {
          e.preventDefault();
          galleryFeedBack_tryUnlock();
        }
      });
    }
  })();
</script>
';


$html .= <<<JS
<script>
document.addEventListener("click", function(e) {
  if (!e.target.matches(".page-link")) return;
  e.preventDefault();
  const container = document.getElementById("gallery-container");
  const loader = document.getElementById("gallery-loader");
 const perPage   = parseInt(container.dataset.itemsPerPage, 10);
  
  // Khóa chiều cao tạm thời, tránh layout nhẩy khi load
  var h = container.getBoundingClientRect().height + 'px';
  container.style.minHeight = h;

  // 1) Show spinner overlay
  loader.style.display = "flex";

  // 2) Fetch mới
  var url = new URL(window.location.href);
  url.searchParams.set("gallery_page", e.target.dataset.page);
 //Kết quả là, sau khi gọi xong, url.href sẽ chứa luôn ...?items_per_page=9 (hoặc giá trị tương ứng), đảm bảo mỗi lần fetch bạn đều gửi đúng số item cần hiển thị, bất kể URL gốc có gì.
 url.searchParams.set("items_per_page", perPage);

  fetch(url)
    .then(r => r.text())
    .then(html => {
      const doc = new DOMParser().parseFromString(html, 'text/html');
      container.innerHTML = doc.getElementById("gallery-container").innerHTML;
      
    // —— Thêm dòng này để remove inline height thả khóa chiều cao, không bị lỗi khi vừa load vừa resize browser
    container.style.height = container.scrollHeight + 'px';
    setTimeout(()=>{
    //Mở khóa cả 2 giới hạn height
    container.style.removeProperty('min-height');
    container.style.removeProperty('height');
    }, 300);  // sau khi transition xong
      
      document.querySelector(".gallery-pagination").innerHTML =
        doc.querySelector(".gallery-pagination").innerHTML;
    })
    .catch(console.error)
    .finally(() => {
      // 3) Ẩn spinner
      loader.style.display = "none";

      
    });
});

</script>
JS;


    return $html;
}