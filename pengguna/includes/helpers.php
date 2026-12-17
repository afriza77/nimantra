<?php
/**
 * NIMANTRA STUDIO - Helper Functions for Ruang Pengguna / Pelanggan
 */

function format_rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

if (!function_exists('format_tanggal_indo')) {
    function format_tanggal_indo($date_str, $with_time = false) {
        if (!$date_str) return '-';
        $timestamp = strtotime($date_str);
        if (!$timestamp) return $date_str;

        $bulan_full = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $bulan_short = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
        ];

        $d = date('d', $timestamp);
        $m_idx = (int)date('m', $timestamp);
        $y = date('Y', $timestamp);

        if ($with_time) {
            $time = date('H.i', $timestamp);
            return "$d " . ($bulan_short[$m_idx] ?? date('M', $timestamp)) . " · $time WIB";
        }
        return "$d " . ($bulan_full[$m_idx] ?? date('F', $timestamp)) . " $y";
    }
}

function render_stars($rating, $max = 5) {
    $html = '<div class="star-rating-display" style="display: inline-flex; gap: 3px; color: #C99A58;">';
    for ($i = 1; $i <= $max; $i++) {
        if ($i <= $rating) {
            $html .= '<svg width="15" height="15" viewBox="0 0 24 24" fill="#C99A58" stroke="#C99A58" stroke-width="1"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
        } else {
            $html .= '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#D2C8B8" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>';
        }
    }
    $html .= '</div>';
    return $html;
}

function badge_status_bayar($status) {
    switch (strtolower($status)) {
        case 'lunas':
            return '<span class="badge-status-pembayaran badge-lunas"><span class="badge-dot">●</span> Pembayaran · Lunas</span>';
        case 'perlu verifikasi':
            return '<span class="badge-status-pembayaran badge-verifikasi"><span class="badge-dot">●</span> Perlu verifikasi</span>';
        default:
            return '<span class="badge-status-pembayaran badge-belum-bayar"><span class="badge-dot">●</span> Belum dibayar</span>';
    }
}

function badge_status_produksi($status) {
    switch (strtolower($status)) {
        case 'menunggu persetujuan':
            return '<span class="badge-status-produksi badge-persetujuan"><span class="badge-dot">●</span> Proses · Menunggu persetujuan</span>';
        case 'selesai':
            return '<span class="badge-status-produksi badge-selesai"><span class="badge-dot">●</span> Selesai</span>';
        case 'draft awal':
        case 'revisi 1':
        case 'revisi 2':
            return '<span class="badge-status-produksi badge-proses"><span class="badge-dot">●</span> Dalam proses</span>';
        default:
            return '<span class="badge-status-produksi badge-netral"><span class="badge-dot">●</span> ' . htmlspecialchars($status) . '</span>';
    }
}

function set_flash_message($type, $text) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'text' => $text
    ];
}

function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $msg = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $msg;
    }
    return null;
}
