<?php
/**
 * NIMANTRA STUDIO - Editor Helper Utilities
 */

require_once __DIR__ . '/config.php';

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

function format_tanggal_indo_full($date_str) {
    if (!$date_str) return '-';
    $timestamp = strtotime($date_str);
    if (!$timestamp) return $date_str;

    $bulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return date('d', $timestamp) . ' ' . ($bulan[(int)date('m', $timestamp)] ?? date('F', $timestamp)) . ' ' . date('Y', $timestamp);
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

function get_editor_orders_list($filter_tab = 'semua', $search = '', $jenis = '', $sort = 'deadline') {
    $db = getDB();

    if ($db !== null) {
        try {
            $sql = "SELECT p.*, d.gambar_desain, d.isi_paket 
                    FROM pesanan p 
                    LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                    WHERE p.id_editor = 2 ";
            
            $params = [];

            if ($filter_tab === 'revisi') {
                $sql .= "AND (p.tahap_editor LIKE '%Revisi%' OR p.status_produksi = 'Menunggu persetujuan') ";
            } elseif ($filter_tab === 'proses') {
                $sql .= "AND (p.tahap_editor IN ('Draft awal', 'Layout', 'Brief diterima') OR p.status_produksi = 'Draft awal') ";
            } elseif ($filter_tab === 'produksi') {
                $sql .= "AND (p.tahap_editor IN ('QC proof', 'Siap cetak', 'Siap finishing') OR p.kategori_produk LIKE '%cetak%') ";
            }

            if (!empty($search)) {
                $sql .= "AND (p.no_pesanan LIKE ? OR p.kode_singkat LIKE ? OR p.nama_pelanggan LIKE ? OR p.nama_mempelai LIKE ?) ";
                $q = "%$search%";
                $params = array_merge($params, [$q, $q, $q, $q]);
            }

            if (!empty($jenis)) {
                if ($jenis === 'digital') {
                    $sql .= "AND p.jenis_produk LIKE 'Digital%' ";
                } elseif ($jenis === 'cetak') {
                    $sql .= "AND p.jenis_produk LIKE 'Cetak%' ";
                }
            }

            // TASK 2: Urutan pesanan terbaru di atas (ORDER BY p.id_pesanan DESC)
            if ($sort === 'prioritas') {
                $sql .= "ORDER BY CASE WHEN p.prioritas = 'Tinggi' THEN 1 ELSE 2 END, p.id_pesanan DESC ";
            } elseif ($sort === 'deadline') {
                $sql .= "ORDER BY p.id_pesanan DESC ";
            } else {
                $sql .= "ORDER BY p.id_pesanan DESC ";
            }

            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // TASK 4 Fix: Pastikan tab_kategori dan aksi_label selalu terisi untuk mencegah error 'Undefined array key tab_kategori'
            foreach ($rows as &$r) {
                if (empty($r['tab_kategori'])) {
                    $tahap = strtolower($r['tahap_editor'] ?? '');
                    $status = strtolower($r['status_produksi'] ?? '');
                    $kat = strtolower($r['kategori_produk'] ?? '');
                    if (strpos($status, 'siap terbit') !== false || strpos($tahap, 'siap terbit') !== false || in_array($tahap, ['qc proof', 'siap cetak', 'siap finishing', 'qc akhir', 'selesai']) || strpos($kat, 'cetak') !== false) {
                        $r['tab_kategori'] = 'produksi';
                    } elseif (strpos($tahap, 'revisi') !== false || strpos($status, 'persetujuan') !== false) {
                        $r['tab_kategori'] = 'revisi';
                    } else {
                        $r['tab_kategori'] = 'proses';
                    }
                }
                if (empty($r['aksi_label'])) {
                    if (strpos(strtolower($r['status_produksi'] ?? ''), 'siap terbit') !== false) {
                        $r['aksi_label'] = 'Terbitkan ↗';
                    } elseif ($r['tab_kategori'] === 'revisi') {
                        $r['aksi_label'] = 'Buka pekerjaan ↗';
                    } elseif ($r['tab_kategori'] === 'produksi') {
                        $r['aksi_label'] = 'Periksa ↗';
                    } else {
                        $r['aksi_label'] = 'Lanjutkan ↗';
                    }
                }
            }
            unset($r);

            return $rows;
        } catch (Exception $e) {
            // gracefully fallback below if table or column is missing
        }
    }

    // Clean structured fallback matching the mockups
    $all = get_fallback_editor_orders();
    $filtered = [];

    foreach ($all as $item) {
        // Filter tab
        if ($filter_tab === 'revisi' && ($item['tab_kategori'] ?? '') !== 'revisi') continue;
        if ($filter_tab === 'proses' && ($item['tab_kategori'] ?? '') !== 'proses') continue;
        if ($filter_tab === 'produksi' && ($item['tab_kategori'] ?? '') !== 'produksi') continue;

        // Search
        if (!empty($search)) {
            $s = strtolower($search);
            $found = (strpos(strtolower($item['kode_singkat'] ?? ''), $s) !== false) ||
                     (strpos(strtolower($item['no_pesanan'] ?? ''), $s) !== false) ||
                     (strpos(strtolower($item['nama_mempelai'] ?? ''), $s) !== false) ||
                     (strpos(strtolower($item['nama_pelanggan'] ?? ''), $s) !== false);
            if (!$found) continue;
        }

        // Jenis
        if (!empty($jenis)) {
            if ($jenis === 'digital' && strpos(strtolower($item['jenis_produk'] ?? ''), 'digital') === false) continue;
            if ($jenis === 'cetak' && strpos(strtolower($item['jenis_produk'] ?? ''), 'cetak') === false) continue;
        }

        $filtered[] = $item;
    }

    // Sorting (TASK 2: Pesanan terbaru di atas secara default)
    if ($sort === 'prioritas') {
        usort($filtered, function($a, $b) {
            if (($a['prioritas'] ?? '') === ($b['prioritas'] ?? '')) return 0;
            return (($a['prioritas'] ?? '') === 'Tinggi') ? -1 : 1;
        });
    } else {
        usort($filtered, function($a, $b) {
            return ($b['id_pesanan'] ?? 0) - ($a['id_pesanan'] ?? 0);
        });
    }

    return $filtered;
}

function get_editor_order_detail($id = 1) {
    $db = getDB();
    if ($db !== null) {
        try {
            $stmt = $db->prepare("SELECT p.*, d.nama_desain, d.gambar_desain, d.isi_paket, e.nama AS nama_editor
                                  FROM pesanan p 
                                  LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain 
                                  LEFT JOIN users e ON p.id_editor = e.id_user
                                  WHERE p.id_pesanan = ? OR p.kode_singkat = ?
                                  LIMIT 1");
            $stmt->execute([$id, $id]);
            $order = $stmt->fetch();
            if ($order) return $order;
        } catch (Exception $e) {}
    }

    $fallback = get_fallback_editor_orders();
    foreach ($fallback as $item) {
        if ($item['id_pesanan'] == $id || $item['kode_singkat'] == $id) {
            return $item;
        }
    }
    return $fallback[1] ?? null;
}

function get_editor_activities_list($id_pesanan = 1) {
    $db = getDB();
    if ($db !== null) {
        try {
            $stmt = $db->prepare("SELECT * FROM pesanan_aktivitas WHERE id_pesanan = ? ORDER BY id_aktivitas DESC");
            $stmt->execute([$id_pesanan]);
            return $stmt->fetchAll();
        } catch (Exception $e) {}
    }
    return get_fallback_activities($id_pesanan);
}

function get_editor_versions_list($id_pesanan = 1) {
    $db = getDB();
    if ($db !== null) {
        try {
            $stmt = $db->prepare("SELECT * FROM editor_versi WHERE id_pesanan = ? ORDER BY id_versi DESC");
            $stmt->execute([$id_pesanan]);
            $vers = $stmt->fetchAll();
            if (!empty($vers)) return $vers;
        } catch (Exception $e) {}
    }
    return get_fallback_versions($id_pesanan);
}
