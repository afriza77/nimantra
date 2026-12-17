<?php
/**
 * NIMANTRA STUDIO - Helper Utilities
 */

function format_rupiah($angka, $with_prefix = true) {
    $formatted = number_format((float)$angka, 0, ',', '.');
    return $with_prefix ? 'Rp' . $formatted : $formatted;
}

function format_tanggal_indo($date_str, $with_time = false) {
    if (!$date_str) return '-';
    $timestamp = strtotime($date_str);
    if (!$timestamp) return $date_str;

    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $d = date('d', $timestamp);
    $m = $bulan[(int)date('m', $timestamp)];
    $y = date('Y', $timestamp);
    
    if ($with_time) {
        $time = date('H.i', $timestamp);
        return "$d $m · $time WIB";
    }
    return "$d $m $y";
}

function get_payment_badge_class($status) {
    switch (strtolower(trim($status))) {
        case 'lunas':
            return 'badge-success';
        case 'perlu verifikasi':
            return 'badge-warning';
        case 'belum dibayar':
        default:
            return 'badge-muted';
    }
}

function get_production_badge_class($status) {
    switch (strtolower(trim($status))) {
        case 'selesai':
        case 'siap terbit':
            return 'badge-success';
        case 'menunggu persetujuan':
        case 'qc akhir':
            return 'badge-accent';
        case 'draft awal':
        case 'data diterima':
        case 'brief diterima':
            return 'badge-info';
        case 'belum diproduksi':
        default:
            return 'badge-muted';
    }
}

/**
 * Render Vector SVG Star Rating
 * Menampilkan bintang emas SVG solid yang tajam dan presisi
 */
function render_star_rating($rating = 5, $max = 5) {
    $rating = (int)$rating;
    $max = (int)$max;
    $html = '<div class="star-rating-box" style="display: inline-flex; align-items: center; gap: 4px;" title="' . $rating . ' dari ' . $max . ' bintang">';
    for ($i = 1; $i <= $max; $i++) {
        if ($i <= $rating) {
            // Golden Filled Star SVG
            $html .= '<svg width="18" height="18" viewBox="0 0 24 24" fill="#C99A58" xmlns="http://www.w3.org/2000/svg" style="display:inline-block; vertical-align:middle;">
                <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
            </svg>';
        } else {
            // Subtle Gray Outline Star SVG
            $html .= '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#D1C8BA" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg" style="display:inline-block; vertical-align:middle;">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>';
        }
    }
    $html .= '</div>';
    return $html;
}

function set_flash_message($type, $msg) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $msg
    ];
}

function get_flash_message() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function resolve_bukti_pembayaran_info($filename) {
    $filename = trim((string)$filename);
    if ($filename === '') {
        return ['exists' => false, 'url' => '', 'is_pdf' => false, 'filename' => ''];
    }
    $base = basename($filename);
    $ext = strtolower(pathinfo($base, PATHINFO_EXTENSION));
    $isPdf = ($ext === 'pdf');
    $p1 = __DIR__ . '/../../assets/uploads/bukti_pembayaran/' . $base;
    $p2 = __DIR__ . '/../../assets/img/' . $base;
    if (is_file($p1)) {
        return ['exists' => true, 'url' => '../assets/uploads/bukti_pembayaran/' . rawurlencode($base), 'is_pdf' => $isPdf, 'filename' => $base];
    }
    if (is_file($p2)) {
        return ['exists' => true, 'url' => '../assets/img/' . rawurlencode($base), 'is_pdf' => $isPdf, 'filename' => $base];
    }
    return ['exists' => false, 'url' => '', 'is_pdf' => $isPdf, 'filename' => $base];
}
