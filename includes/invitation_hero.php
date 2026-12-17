<?php
/**
 * NIMANTRA STUDIO - Dynamic Invitation Hero & Proof Card Renderer
 * Merender tampilan visual atas undangan sesuai desain yang dipilih pelanggan
 * serta langsung menyesuaikan nama mempelai, tanggal, waktu, dan lokasi.
 */

if (!function_exists('nimantra_parse_mempelai')) {
    function nimantra_parse_mempelai($raw_mempelai) {
        $mempelai = trim((string)$raw_mempelai);
        if ($mempelai === '') $mempelai = 'Mempelai';
        if (strpos($mempelai, '&') !== false) {
            $parts = array_map('trim', explode('&', $mempelai, 2));
        } elseif (stripos($mempelai, ' dan ') !== false) {
            $parts = array_map('trim', preg_split('/\s+dan\s+/i', $mempelai, 2));
        } else {
            $parts = [$mempelai, ''];
        }
        $p1 = $parts[0] ?: $mempelai;
        $p2 = $parts[1] ?? '';
        $display = $p2 !== '' ? ($p1 . ' & ' . $p2) : $p1;
        $init1 = mb_strtoupper(mb_substr($p1, 0, 1));
        $init2 = $p2 !== '' ? mb_strtoupper(mb_substr($p2, 0, 1)) : '';
        $monogram = $init2 !== '' ? ($init1 . '&' . $init2) : $init1;
        return [
            'p1' => $p1,
            'p2' => $p2,
            'display' => $display,
            'monogram' => $monogram,
        ];
    }
}

if (!function_exists('nimantra_format_tgl_indo')) {
    function nimantra_format_tgl_indo($date_str) {
        if (!$date_str) return '-';
        $ts = strtotime($date_str);
        if (!$ts) return $date_str;
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        return date('d', $ts) . ' ' . ($bulan[(int)date('m', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
    }
}

if (!function_exists('nimantra_detect_design_key')) {
    function nimantra_detect_design_key($order) {
        $id_desain = (int)($order['id_desain'] ?? 0);
        $nama_desain = strtolower(trim((string)($order['nama_desain'] ?? '')));
        $paket = strtolower(trim((string)($order['paket_nama'] ?? '')));
        $jenis = strtolower(trim((string)($order['jenis_produk'] ?? '')));

        if ($id_desain === 2 || strpos($nama_desain, 'ivory') !== false || strpos($paket, 'grafis') !== false) return 'ivory_letter';
        if ($id_desain === 3 || strpos($nama_desain, 'petal') !== false || strpos($paket, 'video') !== false || strpos($jenis, 'video') !== false) return 'petal_motion';
        if ($id_desain === 4 || strpos($nama_desain, 'olive') !== false || strpos($paket, 'premium') !== false) return 'olive_vow';
        if ($id_desain === 5 || strpos($nama_desain, 'kirana') !== false || strpos($paket, 'biasa') !== false || strpos($paket, 'art carton') !== false) return 'kirana_paper';
        if ($id_desain === 6 || strpos($nama_desain, 'garden') !== false || strpos($paket, 'exclusive') !== false) return 'garden_serenade';
        return 'sage_reverie';
    }
}

if (!function_exists('nimantra_has_custom_cover')) {
    function nimantra_has_custom_cover($order, $base_dir = null) {
        $base = $base_dir ?: dirname(__DIR__);
        $sampul = trim((string)($order['foto_sampul'] ?? ''));
        if ($sampul === '' || strpos($sampul, 'cat_') === 0) {
            return null;
        }
        if (is_file($base . '/assets/uploads/prewedding/' . $sampul)) {
            return 'assets/uploads/prewedding/' . $sampul;
        }
        return null;
    }
}

if (!function_exists('render_invitation_hero')) {
    function render_invitation_hero($order, $options = []) {
        $compact = !empty($options['compact']);
        $asset_prefix = $options['asset_prefix'] ?? '';
        $base_dir = dirname(__DIR__);

        $names = nimantra_parse_mempelai($order['nama_mempelai'] ?? ($order['nama_pelanggan'] ?? 'Mempelai'));
        $p1 = $names['p1'];
        $p2 = $names['p2'];
        $monogram = $names['monogram'];

        $full_w = trim((string)($order['nama_lengkap_wanita'] ?? ''));
        $full_p = trim((string)($order['nama_lengkap_pria'] ?? ''));
        $tgl_indo = nimantra_format_tgl_indo($order['tanggal_acara'] ?? '');
        $tgl_upper = strtoupper($tgl_indo);
        $waktu = trim((string)($order['waktu_acara'] ?? '10:00 - 13:00 WIB'));
        $lokasi = trim((string)($order['lokasi_acara'] ?? ''));

        $font_judul = trim((string)($order['font_judul'] ?? 'Cormorant Garamond'));
        $raw_color = trim((string)($order['warna_tema'] ?? '#384A38'));
        $accent = (preg_match('/^#[0-9A-Fa-f]{3,6}$/', $raw_color) && strtolower($raw_color) !== '#faf7f2') ? $raw_color : '#384A38';

        $design_key = nimantra_detect_design_key($order);

        static $hero_css_emitted = false;
        $hero_css = '';
        if (!$hero_css_emitted) {
            $hero_css_emitted = true;
            $hero_css = <<<'CSS'
<style>
  .inv-hero-custom {
    position: relative;
    width: 100%;
    min-height: 220px;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    background: #EFECE4;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
  }
  .inv-hero-custom.is-compact {
    min-height: 210px;
    aspect-ratio: auto;
  }
  .inv-hero-custom-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .inv-hero-custom-overlay {
    position: relative;
    z-index: 2;
    background: linear-gradient(180deg, rgba(20, 24, 20, 0.08) 0%, rgba(20, 24, 20, 0.58) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    padding: 36px 14px 16px;
    color: #FFFFFF;
    text-align: center;
    min-height: 100%;
    overflow-wrap: anywhere;
  }
  .inv-hero-custom.is-compact .inv-hero-custom-overlay {
    padding: 24px 14px 14px;
  }
  .inv-hero-custom-title {
    font-size: clamp(1.35rem, 1.05rem + 1.5vw, 2.1rem);
    line-height: 1.15;
    font-weight: 500;
    overflow-wrap: anywhere;
  }
  .inv-hero-custom.is-compact .inv-hero-custom-title {
    font-size: 1.35rem;
  }
  .inv-hero-custom-meta {
    font-size: clamp(0.7rem, 0.65rem + 0.25vw, 0.8rem);
    opacity: 0.92;
    margin-top: 4px;
    overflow-wrap: anywhere;
  }
  .inv-hero-custom.is-compact .inv-hero-custom-meta {
    font-size: 0.68rem;
  }

  .inv-hero-stage {
    padding: 20px 14px;
    position: relative;
    overflow: hidden;
    text-align: center;
  }
  .inv-hero-stage.is-compact {
    padding: 18px 14px;
  }
  .inv-hero-ivory-card {
    max-width: 410px;
    margin: 0 auto;
    background: #FCF9F3;
    border: 1px solid #DDD4C3;
    border-radius: 6px;
    padding: 18px 14px;
    box-shadow: 0 12px 30px rgba(64, 54, 38, 0.12);
    position: relative;
  }
  .inv-hero-ivory-card.is-compact {
    padding: 18px 14px;
  }
  /* Keep wax seal safely inside outer stage padding on 320px screens */
  .inv-hero-ivory-seal {
    position: absolute;
    right: -6px;
    bottom: -10px;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: radial-gradient(circle at 35% 30%, #E7C67A, #B68938);
    box-shadow: 0 4px 10px rgba(90, 65, 20, 0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFDF6;
    font-family: 'Cormorant Garamond', serif;
    font-size: 0.68rem;
    font-weight: 600;
    border: 2px solid rgba(255, 255, 255, 0.45);
  }
  .inv-hero-ivory-card.is-compact .inv-hero-ivory-seal {
    right: -8px;
    bottom: -8px;
    width: 34px;
    height: 34px;
    font-size: 0.62rem;
  }

  .inv-hero-kirana-grid {
    max-width: 410px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1fr;
    gap: 10px;
    align-items: stretch;
  }
  .inv-hero-kirana-grid.is-compact {
    grid-template-columns: 1.35fr 0.65fr;
  }
  .inv-hero-kirana-main,
  .inv-hero-kirana-side {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  .inv-hero-kirana-side {
    background: #D9C9B3;
    border: 1px solid #C8B59B;
    border-radius: 4px;
    padding: 10px 12px;
    display: flex;
    flex-direction: row;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    box-shadow: 0 8px 18px rgba(55, 45, 32, 0.08);
  }
  .inv-hero-kirana-grid.is-compact .inv-hero-kirana-side {
    flex-direction: column;
    justify-content: space-between;
    padding: 12px 8px;
  }
  .inv-hero-kirana-tag {
    background: #FFFDF9;
    border-radius: 3px;
    padding: 6px 10px;
    font-size: 0.58rem;
    color: #5E574D;
  }
  .inv-hero-kirana-grid.is-compact .inv-hero-kirana-tag {
    width: 100%;
    padding: 6px 8px;
  }

  @media (min-width: 400px) {
    .inv-hero-kirana-grid {
      grid-template-columns: 1.35fr 0.65fr;
    }
    .inv-hero-kirana-side {
      flex-direction: column;
      justify-content: space-between;
      padding: 12px 8px;
    }
    .inv-hero-kirana-tag {
      width: 100%;
      padding: 6px 8px;
    }
  }

  @media (min-width: 480px) {
    .inv-hero-custom:not(.is-compact) {
      min-height: 280px;
      aspect-ratio: 16 / 9;
    }
    .inv-hero-custom:not(.is-compact) .inv-hero-custom-overlay {
      padding: 44px 24px 24px;
    }
    .inv-hero-stage:not(.is-compact) {
      padding: 32px 22px;
    }
    .inv-hero-ivory-card:not(.is-compact) {
      padding: 28px 26px;
    }
    .inv-hero-ivory-card:not(.is-compact) .inv-hero-ivory-seal {
      right: -12px;
      bottom: -12px;
      width: 46px;
      height: 46px;
      font-size: 0.78rem;
    }
  }

  @media (min-width: 768px) {
    .inv-hero-custom:not(.is-compact) {
      min-height: 320px;
    }
  }
</style>
CSS;
        }

        // Jika pelanggan mengunggah foto prewedding khusus untuk sampul
        $custom_cover = nimantra_has_custom_cover($order, $base_dir);
        if ($custom_cover !== null && empty($options['force_template'])) {
            $img_url = $asset_prefix . $custom_cover;
            ob_start();
            echo $hero_css;
            ?>
            <div class="inv-hero-custom <?= $compact ? 'is-compact' : '' ?>">
              <img src="<?= htmlspecialchars($img_url) ?>" alt="<?= htmlspecialchars($names['display']) ?>" class="inv-hero-custom-img">
              <div class="inv-hero-custom-overlay">
                <div style="font-size:0.65rem; letter-spacing:0.18em; text-transform:uppercase; opacity:0.9; margin-bottom:4px;">THE WEDDING OF</div>
                <div class="inv-hero-custom-title" style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', Georgia, serif;">
                  <?= htmlspecialchars($names['display']) ?>
                </div>
                <div class="inv-hero-custom-meta">
                  <?= htmlspecialchars($tgl_upper) ?><?= $lokasi !== '' ? ' · ' . htmlspecialchars($lokasi) : '' ?>
                </div>
              </div>
            </div>
            <?php
            return ob_get_clean();
        }

        // Desain templat dinamis sesuai koleksi yang dipilih pelanggan
        $padOuter = $compact ? '18px 14px' : '24px 16px';
        $padInner = $compact ? '18px 14px' : '24px 18px';
        $titleSize = $compact ? '1.38rem' : 'clamp(1.45rem, 1.15rem + 1.6vw, 2.15rem)';
        $subSize = $compact ? '0.68rem' : '0.8rem';

        ob_start();
        echo $hero_css;
        if ($design_key === 'ivory_letter'):
            // Ivory Letter: Kartu stationery krem dengan bingkai botani & segel lilin monogram
            ?>
            <div class="inv-hero-stage <?= $compact ? 'is-compact' : '' ?>" style="background:linear-gradient(135deg, #EDE5D7 0%, #F6F1E7 50%, #E7DDD0 100%);">
              <svg viewBox="0 0 120 120" style="position:absolute; top:-8px; left:-8px; width:<?= $compact ? '72px' : '115px' ?>; opacity:0.42; pointer-events:none;" fill="none">
                <path d="M10,10 C32,26 42,50 38,84 M10,10 C34,14 58,24 80,44 M28,28 C44,24 52,32 46,44 M20,44 C34,42 40,52 34,62" stroke="#8C9A7F" stroke-width="1.4" stroke-linecap="round"/>
                <ellipse cx="48" cy="36" rx="7" ry="3.5" transform="rotate(-30 48 36)" fill="#B8C2AE" opacity="0.6"/>
                <ellipse cx="32" cy="56" rx="6" ry="3" transform="rotate(-15 32 56)" fill="#B8C2AE" opacity="0.6"/>
              </svg>
              <svg viewBox="0 0 120 120" style="position:absolute; bottom:-8px; right:-8px; width:<?= $compact ? '72px' : '115px' ?>; opacity:0.42; transform:rotate(180deg); pointer-events:none;" fill="none">
                <path d="M10,10 C32,26 42,50 38,84 M10,10 C34,14 58,24 80,44 M28,28 C44,24 52,32 46,44" stroke="#8C9A7F" stroke-width="1.4" stroke-linecap="round"/>
                <ellipse cx="48" cy="36" rx="7" ry="3.5" transform="rotate(-30 48 36)" fill="#B8C2AE" opacity="0.6"/>
              </svg>
              <div class="inv-hero-ivory-card <?= $compact ? 'is-compact' : '' ?>">
                <div style="border:1px solid #EAE2D3; padding:<?= $compact ? '12px 10px' : '20px 14px' ?>;">
                  <div style="font-size:0.62rem; letter-spacing:0.22em; color:#6D685E; text-transform:uppercase; margin-bottom:8px;">THE WEDDING OF</div>
                  <div style="display:inline-flex; align-items:center; justify-content:center; padding:4px 14px; border-top:1px solid #C9B99B; border-bottom:1px solid #C9B99B; font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $compact ? '1rem' : '1.35rem' ?>; color:<?= htmlspecialchars($accent) ?>; letter-spacing:0.08em; margin-bottom:10px;">
                    <?= htmlspecialchars($monogram) ?>
                  </div>
                  <div style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $titleSize ?>; line-height:1.15; color:#2C2A25; font-weight:500; margin-bottom:6px; overflow-wrap:anywhere;">
                    <?= htmlspecialchars($p1) ?>
                    <?php if ($p2 !== ''): ?>
                      <span style="font-style:italic; color:#B68E52; font-size:0.78em; margin:0 4px;">&amp;</span>
                      <?= htmlspecialchars($p2) ?>
                    <?php endif; ?>
                  </div>
                  <?php if ($full_w !== '' || $full_p !== ''): ?>
                    <div style="font-size:0.72rem; color:#6E6A61; margin-bottom:8px; overflow-wrap:anywhere;">
                      <?= htmlspecialchars(trim($full_w . ($full_w && $full_p ? ' & ' : '') . $full_p)) ?>
                    </div>
                  <?php endif; ?>
                  <div style="font-size:<?= $subSize ?>; letter-spacing:0.08em; color:#4A473F; font-weight:600;">
                    <?= htmlspecialchars($tgl_upper) ?>
                  </div>
                  <div style="font-size:<?= $compact ? '0.64rem' : '0.74rem' ?>; color:#7A756B; margin-top:3px; overflow-wrap:anywhere;">
                    <?= htmlspecialchars($waktu) ?><?= $lokasi !== '' ? ' · ' . htmlspecialchars($lokasi) : '' ?>
                  </div>
                </div>
                <div class="inv-hero-ivory-seal">
                  <?= htmlspecialchars($monogram) ?>
                </div>
              </div>
            </div>
            <?php
        elseif ($design_key === 'petal_motion'):
            // Petal Motion: Bingkai ponsel sinematik dengan kelopak bunga lembut
            ?>
            <div style="background:linear-gradient(145deg, #F4E6DF 0%, #FAF3EE 60%, #EFE0D7 100%); padding:<?= $padOuter ?>; position:relative; overflow:hidden; text-align:center;">
              <svg viewBox="0 0 200 120" style="position:absolute; inset:0; width:100%; height:100%; opacity:0.55; pointer-events:none;" preserveAspectRatio="xMidYMid slice">
                <ellipse cx="24" cy="28" rx="11" ry="6" transform="rotate(-25 24 28)" fill="#EBB9AC"/>
                <ellipse cx="172" cy="34" rx="12" ry="6.5" transform="rotate(20 172 34)" fill="#F1C8BD"/>
                <ellipse cx="32" cy="96" rx="10" ry="5.5" transform="rotate(35 32 96)" fill="#E8B0A2"/>
                <ellipse cx="168" cy="94" rx="12" ry="6" transform="rotate(-30 168 94)" fill="#EBB9AC"/>
              </svg>
              <div style="max-width:<?= $compact ? '220px' : '300px' ?>; margin:0 auto; background:#FFFDFB; border:<?= $compact ? '5px' : '8px' ?> solid #242624; border-radius:26px; padding:<?= $compact ? '18px 12px' : '28px 20px' ?>; box-shadow:0 16px 34px rgba(45,35,30,0.16); position:relative;">
                <div style="width:42px; height:4px; background:#D8D2CA; border-radius:99px; margin:0 auto <?= $compact ? '12px' : '18px' ?>;"></div>
                <div style="font-size:0.65rem; letter-spacing:0.14em; color:#8A6E65; text-transform:uppercase; margin-bottom:6px;">You're Invited!</div>
                <div style="font-size:0.74rem; color:#5B5550; margin-bottom:4px;">The Wedding of</div>
                <div style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $compact ? '1.35rem' : $titleSize ?>; line-height:1.15; color:#2C2A27; font-weight:500; margin-bottom:8px; overflow-wrap:anywhere;">
                  <?= htmlspecialchars($p1) ?>
                  <?php if ($p2 !== ''): ?>
                    <span style="font-style:italic; color:#C48B7B;"> &amp; </span><?= htmlspecialchars($p2) ?>
                  <?php endif; ?>
                </div>
                <div style="font-size:<?= $compact ? '0.64rem' : '0.74rem' ?>; color:#776F6A; margin-bottom:12px;">
                  <?= htmlspecialchars($tgl_indo) ?><br>
                  <?= htmlspecialchars($waktu) ?>
                </div>
                <span style="display:inline-flex; align-items:center; gap:5px; padding:4px 12px; border-radius:999px; background:#F3E5E0; color:#6D4B43; font-size:0.68rem; font-weight:600;">
                  ▶ Video Undangan · Petal Motion
                </span>
              </div>
            </div>
            <?php
        elseif ($design_key === 'olive_vow'):
            // Olive Vow: Kartu kertas linen & karangan daun zaitun emas + amplop olive
            ?>
            <div style="background:linear-gradient(135deg, #EAE3D5 0%, #F5EFE3 100%); padding:<?= $padOuter ?>; position:relative; overflow:hidden; text-align:center;">
              <div style="max-width:420px; margin:0 auto; background:#FAF7F0; border:1px solid #D8CFBC; border-radius:4px; padding:<?= $padInner ?>; box-shadow:0 12px 28px rgba(45,50,38,0.12); position:relative;">
                <div style="font-size:0.68rem; letter-spacing:0.28em; color:#A88642; font-weight:600; margin-bottom:10px;">OLIVE VOW</div>
                <div style="border:1px solid #C8B482; border-radius:999px 999px 8px 8px; padding:<?= $compact ? '14px 10px' : '24px 18px' ?>; background:rgba(255,255,255,0.6);">
                  <div style="font-size:0.6rem; letter-spacing:0.18em; color:#6E7364; text-transform:uppercase; margin-bottom:6px;">THE WEDDING OF</div>
                  <div style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $titleSize ?>; line-height:1.12; color:#2D382B; font-weight:500; letter-spacing:0.03em; margin-bottom:8px; overflow-wrap:anywhere;">
                    <?= htmlspecialchars(mb_strtoupper($p1)) ?>
                    <?php if ($p2 !== ''): ?>
                      <span style="font-style:italic; color:#B38D44; font-size:0.78em; margin:0 5px;">&amp;</span>
                      <?= htmlspecialchars(mb_strtoupper($p2)) ?>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:<?= $subSize ?>; color:#525A4E; font-weight:600; letter-spacing:0.06em;">
                    <?= htmlspecialchars($tgl_upper) ?>
                  </div>
                  <div style="font-size:<?= $compact ? '0.64rem' : '0.74rem' ?>; color:#6E7469; margin-top:4px;">
                    <?= htmlspecialchars($waktu) ?><?= $lokasi !== '' ? ' · ' . htmlspecialchars($lokasi) : '' ?>
                  </div>
                </div>
              </div>
            </div>
            <?php
        elseif ($design_key === 'kirana_paper'):
            // Kirana Paper: Minimalis bersih dengan amplop kraft berinisial pasangan
            ?>
            <div class="inv-hero-stage <?= $compact ? 'is-compact' : '' ?>" style="background:linear-gradient(135deg, #EADFD0 0%, #F5EFE6 100%);">
              <div class="inv-hero-kirana-grid <?= $compact ? 'is-compact' : '' ?>">
                <div class="inv-hero-kirana-main" style="background:#FFFFFF; border:1px solid #E3DCD0; border-radius:4px; padding:<?= $compact ? '16px 12px' : '24px 16px' ?>; box-shadow:0 10px 24px rgba(55,45,32,0.1); text-align:center;">
                  <div style="font-size:0.58rem; letter-spacing:0.18em; color:#77726A; text-transform:uppercase; margin-bottom:8px;">THE WEDDING OF</div>
                  <div style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $compact ? '1.3rem' : 'clamp(1.4rem, 1.15rem + 1.2vw, 1.95rem)' ?>; line-height:1.1; color:#2A2A27; font-weight:500; margin-bottom:10px; overflow-wrap:anywhere;">
                    <?= htmlspecialchars($p1) ?>
                    <?php if ($p2 !== ''): ?>
                      <br><span style="font-style:italic; color:#9E8356; font-size:0.82em;">&amp;</span> <?= htmlspecialchars($p2) ?>
                    <?php endif; ?>
                  </div>
                  <div style="font-size:<?= $compact ? '0.62rem' : '0.74rem' ?>; color:#57534C; font-weight:600; letter-spacing:0.05em;">
                    <?= htmlspecialchars($tgl_upper) ?>
                  </div>
                  <div style="font-size:<?= $compact ? '0.6rem' : '0.7rem' ?>; color:#847E75; margin-top:3px; overflow-wrap:anywhere;">
                    <?= htmlspecialchars($waktu) ?><?= $lokasi !== '' ? '<br>' . htmlspecialchars($lokasi) : '' ?>
                  </div>
                </div>
                <div class="inv-hero-kirana-side">
                  <div style="font-family:'Cormorant Garamond', serif; font-size:<?= $compact ? '0.95rem' : '1.25rem' ?>; letter-spacing:0.08em; color:#4A3F32; font-weight:600;">
                    <?= htmlspecialchars($monogram) ?>
                  </div>
                  <div class="inv-hero-kirana-tag">
                    Kirana Paper<br><strong>Art Carton</strong>
                  </div>
                </div>
              </div>
            </div>
            <?php
        elseif ($design_key === 'garden_serenade'):
            // Garden Serenade: Tablet/frame botani lily putih & sage
            ?>
            <div style="background:linear-gradient(135deg, #E7ECE3 0%, #F4F5EE 100%); padding:<?= $padOuter ?>; position:relative; overflow:hidden; text-align:center;">
              <div style="max-width:430px; margin:0 auto; background:#FFFFFF; border:<?= $compact ? '5px' : '8px' ?> solid #272B26; border-radius:18px; padding:<?= $padInner ?>; box-shadow:0 16px 34px rgba(34,44,34,0.14); position:relative;">
                <div style="font-size:0.65rem; letter-spacing:0.22em; color:#4A604B; font-weight:600; margin-bottom:8px;">GARDEN SERENADE</div>
                <div style="width:100%; height:<?= $compact ? '54px' : '90px' ?>; border-radius:10px; background:linear-gradient(135deg, #DCE6D9, #EFF3EC); display:flex; align-items:center; justify-content:center; margin-bottom:12px; border:1px solid #D4DFD1;">
                  <span style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $compact ? '1.15rem' : '1.55rem' ?>; color:#384A38; letter-spacing:0.1em;"><?= htmlspecialchars($monogram) ?></span>
                </div>
                <div style="font-size:0.62rem; letter-spacing:0.16em; color:#778074; text-transform:uppercase; margin-bottom:4px;">AN EXCLUSIVE WEDDING</div>
                <div style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $titleSize ?>; line-height:1.12; color:#242823; font-weight:500; margin-bottom:6px; overflow-wrap:anywhere;">
                  <?= htmlspecialchars($names['display']) ?>
                </div>
                <div style="font-size:<?= $subSize ?>; color:#555D52; font-weight:600;">
                  <?= htmlspecialchars($tgl_upper) ?>
                </div>
                <div style="font-size:<?= $compact ? '0.64rem' : '0.74rem' ?>; color:#757D71; margin-top:3px;">
                  <?= htmlspecialchars($waktu) ?><?= $lokasi !== '' ? ' · ' . htmlspecialchars($lokasi) : '' ?>
                </div>
              </div>
            </div>
            <?php
        else:
            // Sage Reverie (Default Website Signature): Ponsel linen sage botanical
            ?>
            <div style="background:linear-gradient(135deg, #E8E3D8 0%, #F4F0E7 100%); padding:<?= $padOuter ?>; position:relative; overflow:hidden; text-align:center;">
              <svg viewBox="0 0 120 120" style="position:absolute; top:-6px; left:-6px; width:<?= $compact ? '70px' : '110px' ?>; opacity:0.55; pointer-events:none;" fill="none">
                <path d="M8,16 C28,34 38,58 34,92 M8,16 C32,20 56,30 78,48" stroke="#5D745E" stroke-width="1.5" stroke-linecap="round"/>
                <ellipse cx="42" cy="36" rx="8" ry="4" transform="rotate(-25 42 36)" fill="#89A08A" opacity="0.65"/>
                <ellipse cx="28" cy="58" rx="7" ry="3.8" transform="rotate(-10 28 58)" fill="#7A927B" opacity="0.65"/>
                <ellipse cx="62" cy="44" rx="7" ry="3.5" transform="rotate(12 62 44)" fill="#98AE99" opacity="0.65"/>
              </svg>
              <svg viewBox="0 0 120 120" style="position:absolute; bottom:-6px; right:-6px; width:<?= $compact ? '70px' : '110px' ?>; opacity:0.55; transform:rotate(180deg); pointer-events:none;" fill="none">
                <path d="M8,16 C28,34 38,58 34,92 M8,16 C32,20 56,30 78,48" stroke="#5D745E" stroke-width="1.5" stroke-linecap="round"/>
                <ellipse cx="42" cy="36" rx="8" ry="4" transform="rotate(-25 42 36)" fill="#89A08A" opacity="0.65"/>
                <ellipse cx="28" cy="58" rx="7" ry="3.8" transform="rotate(-10 28 58)" fill="#7A927B" opacity="0.65"/>
              </svg>
              <div style="max-width:<?= $compact ? '230px' : '310px' ?>; margin:0 auto; background:#FCFBF7; border:<?= $compact ? '5px' : '8px' ?> solid #232623; border-radius:26px; padding:<?= $compact ? '18px 14px' : '28px 22px' ?>; box-shadow:0 16px 34px rgba(34,42,34,0.16); position:relative;">
                <div style="width:42px; height:4px; background:#D5D1C8; border-radius:99px; margin:0 auto <?= $compact ? '10px' : '16px' ?>;"></div>
                <div style="font-size:0.6rem; letter-spacing:0.18em; color:<?= htmlspecialchars($accent) ?>; text-transform:uppercase; font-weight:600; margin-bottom:6px;">PERNIKAHAN</div>
                <div style="font-family:'<?= htmlspecialchars($font_judul) ?>', 'Cormorant Garamond', serif; font-size:<?= $compact ? '1.4rem' : $titleSize ?>; line-height:1.12; color:#242823; font-weight:500; margin-bottom:8px; overflow-wrap:anywhere;">
                  <?= htmlspecialchars($p1) ?>
                  <?php if ($p2 !== ''): ?>
                    <br><span style="font-style:italic; color:#C99A58; font-size:0.78em;">&amp;</span><br><?= htmlspecialchars($p2) ?>
                  <?php endif; ?>
                </div>
                <div style="font-size:<?= $compact ? '0.64rem' : '0.74rem' ?>; color:#5F665C; margin-bottom:12px;">
                  <?= htmlspecialchars($tgl_indo) ?><br>
                  <?= htmlspecialchars($waktu) ?><?= $lokasi !== '' ? '<br>' . htmlspecialchars($lokasi) : '' ?>
                </div>
                <span style="display:inline-block; background:<?= htmlspecialchars($accent) ?>; color:#FFFFFF; font-size:0.66rem; font-weight:600; padding:5px 16px; border-radius:999px; letter-spacing:0.06em;">
                  RSVP
                </span>
              </div>
            </div>
            <?php
        endif;
        return ob_get_clean();
    }
}
