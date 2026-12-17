<?php
/**
 * NIMANTRA STUDIO - Struk Pembayaran Resmi (Print / PDF View)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = getDB();
$id_pesanan = (int)($_GET['id'] ?? 1);

$stmt = $pdo->prepare("SELECT o.*, d.nama_desain, d.isi_paket FROM pesanan o LEFT JOIN desain_undangan d ON o.id_desain = d.id_desain WHERE o.id_pesanan = ?");
$stmt->execute([$id_pesanan]);
$order = $stmt->fetch();

if (!$order) {
    die("Pesanan tidak ditemukan.");
}

$stmtPay = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY id_pembayaran DESC LIMIT 1");
$stmtPay->execute([$id_pesanan]);
$payment = $stmtPay->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="theme-color" content="#384A38">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <title>Struk Pembayaran — <?= htmlspecialchars($order['no_pesanan']) ?></title>
  <link rel="icon" type="image/png" href="../assets/img/logo_nimantra_baru.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/admin.css?v=20261217a">
  <style>
    body {
      background-color: #F7F5F0;
      display: flex;
      justify-content: center;
      min-height: 100vh;
      min-height: 100dvh;
      padding: max(20px, env(safe-area-inset-top, 0px)) max(14px, env(safe-area-inset-right, 0px)) max(24px, env(safe-area-inset-bottom, 0px)) max(14px, env(safe-area-inset-left, 0px));
    }
    @media (min-width: 640px) {
      body { padding: 40px 20px; }
    }
    .print-container {
      max-width: 480px;
      width: 100%;
    }
    @media print {
      body {
        background: #fff;
        padding: 0;
      }
      .no-print {
        display: none !important;
      }
      .struk-card {
        border: none;
        box-shadow: none;
      }
    }
  </style>
</head>
<body>
<div class="print-container">
  <div class="no-print" style="margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
    <a href="pesanan-detail.php?id=<?= $order['id_pesanan'] ?>" style="font-size: 0.84rem; color: var(--adm-text-muted);">← Kembali ke detail pesanan</a>
    <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak Struk (PDF)</button>
  </div>

  <div class="struk-card">
    <div class="struk-brand">
      <img src="../assets/img/logo_nimantra_baru.png" alt="Nimantra Logo">
      <span>nimantra studio</span>
    </div>

    <div class="struk-title">
      <span>Struk pembayaran</span>
      <span style="font-size: 0.76rem; color: #2F592E; background-color: #E6EFE4; padding: 2px 8px; border-radius: 9999px;">● Lunas</span>
    </div>

    <div class="struk-meta-row">
      <?= htmlspecialchars($payment['no_invoice'] ?? 'INV/2026/1018/0248') ?> · <?= htmlspecialchars($order['no_pesanan']) ?>
    </div>

    <div style="font-size: 0.84rem; margin-bottom: 14px;">
      <div><span style="color: var(--adm-text-muted);">Nama pemesan:</span> <strong><?= htmlspecialchars($order['nama_pelanggan']) ?></strong></div>
      <div style="margin-top: 4px;"><span style="color: var(--adm-text-muted);">Tanggal pesanan:</span> <?= format_tanggal_indo($order['tgl_pesanan']) ?></div>
      <div style="margin-top: 4px;"><span style="color: var(--adm-text-muted);">Tanggal bayar:</span> <?= format_tanggal_indo($payment['tgl_pembayaran'] ?? $order['tgl_pesanan'], true) ?></div>
    </div>

    <div class="struk-divider"></div>

    <div style="margin-bottom: 14px;">
      <div style="font-weight: 600; font-size: 0.92rem;"><?= htmlspecialchars($order['nama_desain'] ?? 'Sage Reverie') ?> · <?= htmlspecialchars($order['paket_nama']) ?></div>
      <div style="font-size: 0.78rem; color: var(--adm-text-muted); margin-top: 2px;">Jumlah: <?= (int)$order['jumlah'] ?> undangan</div>
      
      <div style="margin-top: 12px; display: flex; flex-direction: column; gap: 6px; font-size: 0.84rem;">
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--adm-text-muted);">Subtotal paket</span>
          <span><?= format_rupiah($order['subtotal']) ?></span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--adm-text-muted);">Personalisasi</span>
          <span>Termasuk</span>
        </div>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--adm-text-muted);">Biaya layanan</span>
          <span><?= format_rupiah($order['biaya_layanan']) ?></span>
        </div>
        <?php if ($order['biaya_ongkir'] > 0): ?>
        <div style="display: flex; justify-content: space-between;">
          <span style="color: var(--adm-text-muted);">Biaya ongkos kirim</span>
          <span><?= format_rupiah($order['biaya_ongkir']) ?></span>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="struk-divider"></div>

    <div class="struk-total-row">
      <span>Total pembayaran</span>
      <span style="font-family: var(--adm-font-serif); font-size: 1.4rem; color: var(--adm-primary-dark);"><?= format_rupiah($order['total_harga']) ?></span>
    </div>

    <div style="font-size: 0.8rem; color: var(--adm-text-muted); margin-top: 8px;">
      Metode: <?= htmlspecialchars($payment['metode'] ?? 'QRIS') ?><br>
      Referensi pembayaran: <?= htmlspecialchars($payment['referensi_pembayaran'] ?? 'NMT-PAY-0248') ?>
    </div>

    <div class="struk-note">
      Terima kasih telah mempercayakan cerita bahagia Anda kepada nimantra studio.
    </div>

    <div style="text-align: center; font-size: 0.74rem; color: var(--adm-text-muted); border-top: 1px dashed var(--adm-border-subtle); padding-top: 12px;">
      Nimantra Studio — Atelier Undangan Digital & Cetak, Bogor
    </div>
  </div>
</div>
</body>
</html>
