<?php
/**
 * NIMANTRA STUDIO - Ruang Pengguna / Pelanggan Ulasan & Rating
 * Mockup 16: 16 / PENGGUNA - Ulasan & rating
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$current_page = 'ulasan';
$page_title = 'Ulasan & Rating — Nimantra Studio';

// Fetch reviews from DB or fallback
$pdo = getPelangganDB();
$pelanggan = $_SESSION['pelanggan_user'];
$user_id = $pelanggan['id'] ?? 5;

$submitted_reviews = [];
$pending_reviews = [];

if ($pdo) {
    try {
        // Fetch submitted reviews for this user
        $stmt = $pdo->prepare("SELECT * FROM ulasan WHERE id_user = ? ORDER BY id_ulasan DESC");
        $stmt->execute([$user_id]);
        $db_reviews = $stmt->fetchAll();
        foreach ($db_reviews as $r) {
            $submitted_reviews[] = [
                'id_ulasan' => $r['id_ulasan'],
                'nama_desain' => $r['nama_desain'],
                'rating' => (int)$r['rating'],
                'komentar' => $r['komentar'],
                'tgl_ulasan' => $r['tgl_ulasan'],
                'balasan_studio' => $r['balasan_studio'],
                'status' => $r['status'],
                'penulis' => $r['nama_pelanggan'],
                'foto_ulasan' => $r['foto_ulasan'] ?? null
            ];
        }

        // Fetch completed orders that haven't been reviewed yet by this user
        $stmtPend = $pdo->prepare("SELECT p.id_pesanan, p.no_pesanan, p.jenis_produk, p.paket_nama, p.nama_mempelai, p.tgl_pesanan,
                                          COALESCE(d.nama_desain, p.paket_nama, 'Undangan Nimantra') AS nama_desain,
                                          COALESCE(d.gambar_desain, 'cat_ivory_letter.jpg') AS gambar_desain
                                   FROM pesanan p
                                   LEFT JOIN desain_undangan d ON p.id_desain = d.id_desain
                                   WHERE p.id_user = ?
                                     AND p.status_produksi = 'Selesai'
                                     AND p.id_pesanan NOT IN (
                                         SELECT id_pesanan FROM ulasan WHERE id_pesanan IS NOT NULL AND id_user = ?
                                     )
                                   ORDER BY p.id_pesanan DESC");
        $stmtPend->execute([$user_id, $user_id]);
        foreach ($stmtPend->fetchAll() as $po) {
            $pending_reviews[] = [
                'id_pesanan' => (int)$po['id_pesanan'],
                'no_pesanan' => $po['no_pesanan'],
                'nama_desain' => $po['nama_desain'],
                'jenis_produk' => $po['jenis_produk'] ?: ($po['paket_nama'] ?? 'Undangan'),
                'tgl_selesai' => format_tanggal_indo($po['tgl_pesanan']),
                'gambar_desain' => $po['gambar_desain'],
                'mempelai' => $po['nama_mempelai'],
                'default_rating' => 5,
                'default_text' => ''
            ];
        }
    } catch (Exception $e) {
        $fallback_reviews = get_fallback_pelanggan_reviews();
        $submitted_reviews = $fallback_reviews['submitted'];
        $pending_reviews = $fallback_reviews['pending'];
    }
} else {
    $fallback_reviews = get_fallback_pelanggan_reviews();
    $submitted_reviews = $fallback_reviews['submitted'];
    $pending_reviews = $fallback_reviews['pending'];
}

// Batasi tampilan rating/ulasan aktif maksimal 5 item; sisanya & draft disembunyikan
$active_reviews = [];
$hidden_reviews = [];
foreach ($submitted_reviews as $rev) {
    $st = strtolower($rev['status'] ?? 'dipublikasikan');
    if ($st === 'draft' || $st === 'disembunyikan') {
        $hidden_reviews[] = $rev;
    } else {
        $active_reviews[] = $rev;
    }
}
$visible_reviews = array_slice($active_reviews, 0, 5);
if (count($active_reviews) > 5) {
    $hidden_reviews = array_merge(array_slice($active_reviews, 5), $hidden_reviews);
}

$selected_pending_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : (!empty($pending_reviews) ? (int)$pending_reviews[0]['id_pesanan'] : 0);
$current_pending = null;
foreach ($pending_reviews as $pr) {
    if ((int)$pr['id_pesanan'] === $selected_pending_id) {
        $current_pending = $pr;
        break;
    }
}
if (!$current_pending && !empty($pending_reviews)) {
    $current_pending = $pending_reviews[0];
}

$flash = get_flash_message();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="user-main">
  <!-- Top Meta Breadcrumb -->
  <div class="page-top-meta">16 / PENGGUNA · Ulasan & rating</div>

  <?php if ($flash): ?>
    <div class="flash-alert flash-alert-<?= htmlspecialchars($flash['type']) ?>">
      <span><?= htmlspecialchars($flash['text']) ?></span>
      <button type="button" onclick="this.parentElement.remove()" style="background:none; border:none; cursor:pointer;">✕</button>
    </div>
  <?php endif; ?>

  <!-- Header Row -->
  <div class="page-header-row" style="margin-bottom: 20px;">
    <div>
      <h1 class="page-title">Bagikan cerita Anda</h1>
      <p class="page-subtitle">Ulasan Anda membantu studio tumbuh dan pasangan lain menemukan undangannya.</p>
    </div>
  </div>

  <!-- Review Tabs matching Mockup 16 -->
  <div class="review-tabs">
    <button type="button" id="tabBelumDiulas" class="review-tab-btn active">
      Belum diulas (<?= count($pending_reviews) ?>)
    </button>
    <button type="button" id="tabUlasanSaya" class="review-tab-btn">
      Ulasan saya (<?= count($submitted_reviews) ?>)
    </button>
  </div>

  <!-- Review Layout Grid -->
  <div class="review-layout-grid">
    <!-- Left Column: Form Tulis Ulasan / Bagaimana Pengalaman Anda -->
    <div class="review-write-card" id="viewBelumDiulas">
      <h2 style="font-family: var(--usr-font-serif); font-size: 1.55rem; font-weight: 500; color: var(--usr-text-main); margin-bottom: 18px;">
        Bagaimana pengalaman Anda?
      </h2>

      <?php if ($current_pending): ?>
        <?php $p = $current_pending; ?>
        <?php if (count($pending_reviews) > 1): ?>
          <div style="margin-bottom: 14px;">
            <label style="display: block; font-size: 0.78rem; color: var(--usr-text-muted); margin-bottom: 4px;">Pilih pesanan selesai yang ingin diulas:</label>
            <select class="form-control-custom" onchange="window.location.href='ulasan.php?order_id=' + this.value">
              <?php foreach ($pending_reviews as $opt): ?>
                <option value="<?= (int)$opt['id_pesanan'] ?>" <?= ((int)$opt['id_pesanan'] === (int)$p['id_pesanan']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($opt['no_pesanan']) ?> · <?= htmlspecialchars($opt['nama_desain']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <!-- Order Card Preview -->
        <div class="review-order-banner">
          <div class="review-order-thumb">
            <img src="../assets/img/<?= htmlspecialchars($p['gambar_desain']) ?>" alt="<?= htmlspecialchars($p['nama_desain']) ?>">
          </div>
          <div style="flex: 1;">
            <div style="font-size: 0.74rem; color: var(--usr-primary); font-weight: 500; margin-bottom: 4px;">
              ● Selesai · Dapat diulas
            </div>
            <h3 style="font-family: var(--usr-font-serif); font-size: 1.5rem; font-weight: 500; color: var(--usr-text-main); line-height: 1.1; margin-bottom: 2px;">
              <?= htmlspecialchars($p['nama_desain']) ?>
            </h3>
            <div style="font-size: 0.82rem; color: var(--usr-text-muted); margin-bottom: 4px;">
              <?= htmlspecialchars($p['jenis_produk']) ?>
            </div>
            <div style="font-size: 0.78rem; color: var(--usr-text-muted);">
              <?= htmlspecialchars($p['no_pesanan']) ?> · Selesai <?= htmlspecialchars($p['tgl_selesai']) ?>
            </div>
          </div>
        </div>

        <!-- Rating Form -->
        <form action="actions.php" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="action" value="submit_review">
          <input type="hidden" name="id_pesanan" value="<?= (int)$p['id_pesanan'] ?>">
          <input type="hidden" name="nama_desain" value="<?= htmlspecialchars($p['nama_desain']) ?>">
          <input type="hidden" id="ratingValue" name="rating" value="5">

          <!-- Interactive Star Selector -->
          <div style="margin-bottom: 18px;">
            <label style="display: block; font-size: 0.86rem; font-weight: 600; color: var(--usr-text-main); margin-bottom: 8px;">
              Rating Anda
            </label>
            <div id="starRatingWrap" class="star-interactive-wrap">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <svg data-value="<?= $s ?>" viewBox="0 0 24 24" fill="#C99A58" stroke="#C99A58" stroke-width="1">
                  <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
              <?php endfor; ?>
            </div>
            <div id="ratingLabel" style="font-size: 0.78rem; color: var(--usr-text-muted);">
              5 dari 5 · Sangat puas
            </div>
          </div>

          <!-- Textarea Experience -->
          <div style="margin-bottom: 18px;">
            <label style="display: block; font-size: 0.8rem; color: var(--usr-text-muted); margin-bottom: 6px;">
              Ceritakan pengalaman Anda
            </label>
            <textarea name="komentar" rows="4" class="form-control-custom" style="resize: vertical;" placeholder="Ceritakan bagaimana hasil undangan dan pengalaman Anda bersama tim atelier Nimantra..." required><?= htmlspecialchars($p['default_text']) ?></textarea>
          </div>

          <!-- Add Photo Button -->
          <div style="margin-bottom: 18px;">
            <input type="file" id="photoInput" name="foto_hasil" accept="image/*" style="display: none;">
            <button type="button" id="btnUploadPhoto" class="btn-outline" style="font-size: 0.82rem; padding: 10px 16px;">
              ↑ Tambahkan foto hasil undangan
            </button>
            <div id="photoPreviewWrap"></div>
          </div>

          <!-- Checkbox Tampilkan Nama -->
          <div style="margin-bottom: 22px;">
            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; font-size: 0.8rem; color: var(--usr-text-body); line-height: 1.45;">
              <input type="checkbox" name="tampilkan_nama" value="1" checked style="margin-top: 3px; accent-color: var(--usr-primary);">
              <span>Tampilkan nama saya pada ulasan publik. Nomor dan email tidak ditampilkan.</span>
            </label>
          </div>

          <!-- Submit Buttons -->
          <div style="display: flex; gap: 10px; flex-wrap: wrap;">
            <button type="submit" name="submit_mode" value="publish" class="btn-primary" style="padding: 12px 24px;">
              Kirim ulasan →
            </button>
            <button type="submit" name="submit_mode" value="draft" class="btn-outline" style="padding: 12px 18px;">
              Simpan sebagai draft
            </button>
          </div>
        </form>
      <?php else: ?>
        <div style="text-align: center; padding: 32px 16px; color: var(--usr-text-muted);">
          <div style="font-size: 1.5rem; margin-bottom: 8px;">✦</div>
          <p style="font-size: 0.9rem;">Semua pesanan selesai Anda telah diulas. Terima kasih telah berbagi kebahagiaan!</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- Right Column: Ulasan yang Sudah Anda Kirim -->
    <div id="viewUlasanSaya">
      <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 18px; gap: 10px; flex-wrap: wrap;">
        <h2 style="font-family: var(--usr-font-serif); font-size: 1.55rem; font-weight: 500; color: var(--usr-text-main); margin: 0;">
          Ulasan yang sudah Anda kirim
        </h2>
        <span style="font-size: 0.76rem; color: var(--usr-text-muted);">
          Menampilkan maks. 5 ulasan aktif
        </span>
      </div>

      <?php
      $renderReviewCard = function($rev, $isHiddenExtra = false) {
        $st = strtolower($rev['status'] ?? 'dipublikasikan');
        $isDraftOrHidden = ($st === 'draft' || $st === 'disembunyikan');
        $dotColor = $isDraftOrHidden ? '#9C3828' : 'var(--usr-primary)';
        $statusLabel = $st === 'draft' ? 'Draft' : ($st === 'disembunyikan' ? 'Disembunyikan' : ucfirst($st));
        if ($isHiddenExtra && !$isDraftOrHidden) {
            $statusLabel .= ' · Disembunyikan (>5)';
        }
        $editPayload = htmlspecialchars(json_encode([
            'id' => (int)$rev['id_ulasan'],
            'text' => $rev['komentar'],
            'rating' => (int)$rev['rating'],
            'status' => $st
        ]), ENT_QUOTES, 'UTF-8');
        ?>
        <div class="submitted-review-card" style="<?= ($isDraftOrHidden || $isHiddenExtra) ? 'opacity: 0.9; border-style: dashed;' : '' ?>">
          <div class="submitted-review-status" style="color: <?= $dotColor ?>;">
            <span>●</span>
            <span><?= htmlspecialchars($statusLabel) ?></span>
          </div>

          <div style="margin-bottom: 6px;">
            <?= render_stars($rev['rating']) ?>
          </div>

          <div class="submitted-review-item">
            <?= htmlspecialchars($rev['nama_desain']) ?>
          </div>

          <div class="submitted-review-text">
            "<?= htmlspecialchars($rev['komentar']) ?>"
          </div>

          <?php if (!empty($rev['foto_ulasan'])): ?>
            <div style="margin: 8px 0;">
              <img src="../assets/img/<?= htmlspecialchars($rev['foto_ulasan']) ?>" alt="Foto ulasan" style="max-width: 96px; border-radius: 6px; border: 1px solid var(--usr-border-card);">
            </div>
          <?php endif; ?>

          <div class="submitted-review-author">
            <?= htmlspecialchars($rev['penulis']) ?> · <?= htmlspecialchars($rev['tgl_ulasan']) ?>
          </div>

          <?php if (!empty($rev['balasan_studio'])): ?>
            <div class="studio-reply-box">
              <span style="font-weight: 600; color: var(--usr-primary-dark);">Balasan studio:</span>
              <?= htmlspecialchars($rev['balasan_studio']) ?>
            </div>
          <?php endif; ?>

          <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
            <button type="button" class="btn-outline btn-sm" onclick='editReviewObj(<?= $editPayload ?>)'>
              Edit ulasan
            </button>
            <form action="actions.php" method="POST" style="margin: 0; display: inline;">
              <input type="hidden" name="action" value="toggle_review_status">
              <input type="hidden" name="id_ulasan" value="<?= (int)$rev['id_ulasan'] ?>">
              <?php if ($st === 'draft' || $st === 'disembunyikan'): ?>
                <input type="hidden" name="new_status" value="dipublikasikan">
                <button type="submit" class="btn-outline btn-sm" style="color: var(--usr-primary); border-color: var(--usr-primary);">
                  Publikasikan
                </button>
              <?php else: ?>
                <input type="hidden" name="new_status" value="draft">
                <button type="submit" class="btn-outline btn-sm">
                  Jadikan draft
                </button>
              <?php endif; ?>
            </form>
          </div>
        </div>
        <?php
      };
      ?>

      <?php if (empty($visible_reviews) && empty($hidden_reviews)): ?>
        <div class="submitted-review-card" style="text-align: center; color: var(--usr-text-muted);">
          Belum ada ulasan yang Anda kirim.
        </div>
      <?php elseif (empty($visible_reviews)): ?>
        <div class="submitted-review-card" style="text-align: center; color: var(--usr-text-muted);">
          Belum ada ulasan yang dipublikasikan. Cek draft Anda di bawah.
        </div>
      <?php else: ?>
        <?php foreach ($visible_reviews as $rev): ?>
          <?php $renderReviewCard($rev, false); ?>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (!empty($hidden_reviews)): ?>
        <div style="margin-top: 12px;">
          <button type="button" id="btnToggleHiddenReviews" class="btn-outline btn-sm" onclick="toggleHiddenReviews()" style="width: 100%; justify-content: center;">
            Lihat ulasan tersembunyi / draft (<?= count($hidden_reviews) ?>) ▾
          </button>
          <div id="hiddenReviewsWrap" style="display: none; margin-top: 12px;">
            <?php foreach ($hidden_reviews as $rev): ?>
              <?php $renderReviewCard($rev, true); ?>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div style="font-size: 0.76rem; color: var(--usr-text-muted); line-height: 1.45; margin-top: 14px; padding: 4px;">
        Hanya pesanan selesai milik Anda yang dapat diulas. Maksimal 5 ulasan aktif ditampilkan di halaman ini, sisanya tersimpan sebagai draft / tersembunyi.
      </div>
    </div>
  </div>

  <!-- Interactive Modal: Edit Ulasan -->
  <div id="editUlasanModal" class="modal-overlay">
    <div class="modal-box">
      <button type="button" class="modal-close-btn" onclick="closeModal('editUlasanModal')" aria-label="Tutup edit ulasan">✕</button>
      <div class="page-top-meta" style="margin-bottom: 4px;">PERBARUI ULASAN</div>
      <h3 style="font-family: var(--usr-font-serif); font-size: 1.6rem; margin-bottom: 16px;">Edit Ulasan Anda</h3>

      <form action="actions.php" method="POST">
        <input type="hidden" name="action" value="update_review">
        <input type="hidden" id="editReviewId" name="id_ulasan" value="">

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Rating</label>
          <select id="editReviewRating" name="rating" class="form-control-custom">
            <option value="5">★★★★★ (5 - Sangat Puas)</option>
            <option value="4">★★★★☆ (4 - Puas)</option>
            <option value="3">★★★☆☆ (3 - Baik)</option>
            <option value="2">★★☆☆☆ (2 - Cukup)</option>
            <option value="1">★☆☆☆☆ (1 - Kurang Puas)</option>
          </select>
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Status Tampilan</label>
          <select id="editReviewStatus" name="status" class="form-control-custom">
            <option value="dipublikasikan">Dipublikasikan</option>
            <option value="draft">Draft (Sembunyikan)</option>
          </select>
        </div>

        <div style="margin-bottom: 20px;">
          <label style="display: block; font-size: 0.8rem; font-weight: 600; margin-bottom: 6px;">Ulasan Anda</label>
          <textarea id="editReviewText" name="komentar" rows="4" class="form-control-custom" required></textarea>
        </div>

        <div class="usr-action-row" style="justify-content: flex-end;">
          <button type="button" class="btn-outline" onclick="closeModal('editUlasanModal')">Batal</button>
          <button type="submit" class="btn-primary">Perbarui Ulasan</button>
        </div>
      </form>
    </div>
  </div>

  <script>
  function editReviewObj(data) {
    document.getElementById('editReviewId').value = data.id;
    document.getElementById('editReviewText').value = data.text;
    document.getElementById('editReviewRating').value = data.rating;
    document.getElementById('editReviewStatus').value = (data.status === 'draft' || data.status === 'disembunyikan') ? 'draft' : 'dipublikasikan';
    openModal('editUlasanModal');
  }

  function toggleHiddenReviews() {
    const wrap = document.getElementById('hiddenReviewsWrap');
    const btn = document.getElementById('btnToggleHiddenReviews');
    if (!wrap || !btn) return;
    const isHidden = wrap.style.display === 'none';
    wrap.style.display = isHidden ? 'block' : 'none';
    btn.textContent = isHidden
      ? 'Sembunyikan ulasan tersembunyi / draft ▴'
      : 'Lihat ulasan tersembunyi / draft (<?= count($hidden_reviews) ?>) ▾';
  }
  </script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
