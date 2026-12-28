<?php
session_start();
require 'koneksi.php';

// Ambil pesan flash (sukses/error) lalu hapus supaya hanya muncul sekali
$flash_error  = $_SESSION['flash_error'] ?? '';
$flash_sukses = $_SESSION['flash_sukses'] ?? '';
$old_input    = $_SESSION['old_input'] ?? [];
unset($_SESSION['flash_error'], $_SESSION['flash_sukses'], $_SESSION['old_input']);

// Tab aktif dari query string ?tab=aktif|terlewat|selesai
$tab_aktif = $_GET['tab'] ?? 'aktif';
if (!in_array($tab_aktif, ['aktif', 'terlewat', 'selesai'], true)) {
    $tab_aktif = 'aktif';
}

// Ambil semua tugas, urut dari deadline terdekat
$hasil = mysqli_query($conn, 'SELECT * FROM tugas ORDER BY deadline ASC, id DESC');

$hari_ini_obj = new DateTime('today');
$nama_bulan   = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
];

// Kelompokkan tugas berdasarkan status & sisa hari
$grup_hari_ini   = [];
$grup_minggu_ini = [];
$grup_mendatang  = [];
$grup_terlewat   = [];
$grup_selesai    = [];

while ($row = mysqli_fetch_assoc($hasil)) {
    $deadline_obj = new DateTime($row['deadline']);
    $selisih_hari = (int) $hari_ini_obj->diff($deadline_obj)->format('%r%a');
    $row['selisih_hari'] = $selisih_hari;

    // Cek status selesai DULU agar tetap di tab Selesai walau hari sudah berganti
    if ($row['status'] === 'selesai') {
        $grup_selesai[] = $row;
    } elseif ($selisih_hari < 0) {
        $grup_terlewat[] = $row;
    } elseif ($selisih_hari === 0) {
        $grup_hari_ini[] = $row;
    } elseif ($selisih_hari <= 7) {
        $grup_minggu_ini[] = $row;
    } else {
        $grup_mendatang[] = $row;
    }
}

$total_aktif    = count($grup_hari_ini) + count($grup_minggu_ini) + count($grup_mendatang);
$total_terlewat = count($grup_terlewat);
$total_selesai  = count($grup_selesai);

// Helper sederhana: format tanggal YYYY-MM-DD -> "28 Des 2026"
function format_tanggal($tanggal, $nama_bulan) {
    $t = strtotime($tanggal);
    return date('j', $t) . ' ' . $nama_bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

// Helper sederhana: teks & class warna untuk sisa hari
function info_deadline($row) {
    if ($row['status'] === 'selesai') {
        return ['teks' => 'Selesai', 'kelas' => 'due-badge--done'];
    }
    $s = $row['selisih_hari'];
    if ($s < 0) {
        return ['teks' => 'Terlewat ' . abs($s) . ' hari', 'kelas' => 'due-badge--overdue'];
    }
    if ($s === 0) {
        return ['teks' => 'Hari ini', 'kelas' => 'due-badge--today'];
    }
    if ($s <= 3) {
        return ['teks' => $s . ' hari lagi', 'kelas' => 'due-badge--soon'];
    }
    return ['teks' => $s . ' hari lagi', 'kelas' => 'due-badge--normal'];
}

// Helper sederhana: tampilkan satu baris tugas
function tampil_tugas($row, $tab_asal, $nama_bulan) {
    $id          = (int) $row['id'];
    $judul       = htmlspecialchars($row['judul_tugas'], ENT_QUOTES, 'UTF-8');
    $detail      = htmlspecialchars($row['detail_tugas'], ENT_QUOTES, 'UTF-8');
    $prioritas   = $row['prioritas'];
    $deadline    = htmlspecialchars($row['deadline'], ENT_QUOTES, 'UTF-8');
    $tgl_teks    = format_tanggal($row['deadline'], $nama_bulan);
    $info        = info_deadline($row);
    $is_selesai  = ($row['status'] === 'selesai');
    $status_baru = $is_selesai ? 'aktif' : 'selesai';
    $prio_kelas  = strtolower($prioritas);
    $bar2_op     = ($prioritas === 'Rendah') ? ' opacity="0.22"' : '';
    $bar3_op     = ($prioritas === 'Tinggi') ? '' : ' opacity="0.22"';
    $row_kelas   = $is_selesai ? 'task-row is-done' : 'task-row';
    $label_cek   = $is_selesai ? 'Batalkan tanda selesai: ' . $judul : 'Tandai selesai: ' . $judul;
    $title_cek   = $is_selesai ? 'Batalkan tanda selesai' : 'Tandai selesai';
    ?>
    <article class="<?= $row_kelas ?>">
      <div class="task-row__main">
        <form class="inline-form" action="proses_tugas.php" method="POST">
          <input type="hidden" name="aksi" value="ubah_status">
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="status_baru" value="<?= $status_baru ?>">
          <input type="hidden" name="tab" value="<?= $tab_asal ?>">
          <button
            type="submit"
            class="done-toggle<?= $is_selesai ? ' is-checked' : '' ?>"
            title="<?= $title_cek ?>"
            aria-label="<?= $label_cek ?>"
          >
            <span class="done-toggle__box" aria-hidden="true">
              <svg viewBox="0 0 12 12" fill="none">
                <path d="M2.5 6.2 4.9 8.6 9.5 3.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </span>
          </button>
        </form>

        <span class="prio-icon prio-icon--<?= $prio_kelas ?>" title="Prioritas <?= htmlspecialchars($prioritas, ENT_QUOTES, 'UTF-8') ?>">
          <svg viewBox="0 0 14 14" fill="currentColor" aria-hidden="true">
            <rect x="1.5" y="8" width="2.6" height="4.5" rx="0.8"/>
            <rect x="5.7" y="5" width="2.6" height="7.5" rx="0.8"<?= $bar2_op ?>/>
            <rect x="9.9" y="2" width="2.6" height="10.5" rx="0.8"<?= $bar3_op ?>/>
          </svg>
          <span class="sr-only">Prioritas <?= htmlspecialchars($prioritas, ENT_QUOTES, 'UTF-8') ?></span>
        </span>

        <div class="task-row__body">
          <h3 class="task-row__title"><?= $judul ?></h3>
          <?php if ($detail !== ''): ?>
            <p class="task-row__detail"><?= $detail ?></p>
          <?php endif; ?>
        </div>
      </div>

      <div class="task-row__right">
        <div class="task-row__meta">
          <span class="due-badge <?= $info['kelas'] ?> mono"><?= $info['teks'] ?></span>
          <time class="due-date mono" datetime="<?= $deadline ?>"><?= $tgl_teks ?></time>
        </div>

        <form class="inline-form form-hapus" action="proses_tugas.php" method="POST">
          <input type="hidden" name="aksi" value="hapus">
          <input type="hidden" name="id" value="<?= $id ?>">
          <input type="hidden" name="tab" value="<?= $tab_asal ?>">
          <button type="submit" class="btn-del" title="Hapus tugas" aria-label="Hapus tugas: <?= $judul ?>">
            <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
              <path d="M3.5 4.5h9M6.2 4.5V3.2h3.6v1.3M5 4.5l.6 8.3h4.8l.6-8.3" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </button>
        </form>
      </div>
    </article>
    <?php
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Tenggat — Manajemen Tugas &amp; Deadline</title>
  <meta name="description" content="Kelola daftar tugas, prioritas, dan tenggat waktu dalam satu ruang kerja yang rapi dan terurut otomatis.">
  <meta name="theme-color" content="#f7f7f8">
  <link rel="icon" href="favicon.svg" type="image/svg+xml">

  <!-- Tipografi tunggal: Instrument Sans -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wdth,wght@75..100,400..600&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="styles.css">
  <script src="app.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#daftar-tugas">Lewati ke daftar tugas</a>

  <div class="app-shell">
    <!-- ================================================================
         PANEL KIRI: Brand + Composer Input Tugas (tetap / tidak scroll di desktop)
         ================================================================ -->
    <aside class="rail" aria-label="Tambah tugas baru">
      <header class="rail-header">
        <a class="brand" href="index.php" aria-label="Tenggat, beranda">
          <span class="brand-mark" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="none">
              <rect width="20" height="20" rx="5" fill="currentColor"/>
              <path d="M5.5 6.8h9M10 6.8v7" stroke="#ffffff" stroke-width="1.8" stroke-linecap="round"/>
              <circle cx="14.2" cy="13.2" r="1.4" fill="#5b86ff"/>
            </svg>
          </span>
          <span class="brand-name">Tenggat</span>
        </a>
      </header>

      <section class="composer" aria-labelledby="composer-title">
        <div class="composer-head">
          <h2 id="composer-title">Buat tugas baru</h2>
          <p class="composer-sub">Tentukan prioritas dan tenggat untuk menyusun urutan kerja.</p>
        </div>

        <?php if ($flash_error !== ''): ?>
          <div class="alert alert--error" role="alert"><?= htmlspecialchars($flash_error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($flash_sukses !== ''): ?>
          <div class="alert alert--success" role="status"><?= htmlspecialchars($flash_sukses, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form id="form-tugas" class="task-form" action="proses_tugas.php" method="POST" novalidate>
          <input type="hidden" name="aksi" value="tambah">

          <div class="field field--full">
            <label for="judul_tugas">Judul tugas <span class="req" aria-hidden="true">*</span></label>
            <input
              id="judul_tugas"
              name="judul_tugas"
              type="text"
              minlength="3"
              maxlength="100"
              required
              autocomplete="off"
              placeholder="Laporan Praktikum Web"
              value="<?= htmlspecialchars($old_input['judul_tugas'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
            <span class="field-hint" id="hint-judul">3–100 karakter.</span>
          </div>

          <div class="field field--full">
            <label for="detail_tugas">Detail tugas <span class="opt">Opsional</span></label>
            <textarea
              id="detail_tugas"
              name="detail_tugas"
              maxlength="500"
              rows="3"
              placeholder="Catatan pengerjaan, format berkas, atau referensi..."
            ><?= htmlspecialchars($old_input['detail_tugas'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            <span class="field-hint" id="hint-detail">Maksimal 500 karakter jika diisi.</span>
          </div>

          <div class="field">
            <label for="prioritas">Prioritas <span class="req" aria-hidden="true">*</span></label>
            <div class="select-wrap">
              <?php $old_prio = $old_input['prioritas'] ?? 'Sedang'; ?>
              <select id="prioritas" name="prioritas" required>
                <option value="Tinggi"<?= $old_prio === 'Tinggi' ? ' selected' : '' ?>>Tinggi</option>
                <option value="Sedang"<?= $old_prio === 'Sedang' ? ' selected' : '' ?>>Sedang</option>
                <option value="Rendah"<?= $old_prio === 'Rendah' ? ' selected' : '' ?>>Rendah</option>
              </select>
              <svg class="select-chevron" viewBox="0 0 12 12" aria-hidden="true">
                <path d="M3 4.5l3 3 3-3" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>

          <div class="field">
            <label for="deadline">Tenggat waktu <span class="req" aria-hidden="true">*</span></label>
            <input
              id="deadline"
              name="deadline"
              type="date"
              min="<?= date('Y-m-d') ?>"
              required
              value="<?= htmlspecialchars($old_input['deadline'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
          </div>

          <p class="field-preview field--full" id="deadline-preview" aria-live="polite"></p>
          <p class="form-error field--full" id="form-error" role="alert" hidden></p>

          <div class="form-actions field--full">
            <button class="btn btn-primary" type="submit">
              <svg class="btn-ico" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M8 3.2v9.6M3.2 8h9.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
              </svg>
              Simpan tugas
            </button>
            <button class="btn btn-ghost" type="reset">Bersihkan</button>
          </div>
        </form>
      </section>
    </aside>

    <!-- ================================================================
         PANEL KANAN: Daftar Tugas Utama (area yang di-scroll di desktop)
         ================================================================ -->
    <main id="daftar-tugas" class="canvas">
      <!-- Switcher tab status murni HTML + CSS -->
      <input class="tab-radio" type="radio" name="status-tab" id="tab-aktif"<?= $tab_aktif === 'aktif' ? ' checked' : '' ?>>
      <input class="tab-radio" type="radio" name="status-tab" id="tab-terlewat"<?= $tab_aktif === 'terlewat' ? ' checked' : '' ?>>
      <input class="tab-radio" type="radio" name="status-tab" id="tab-selesai"<?= $tab_aktif === 'selesai' ? ' checked' : '' ?>>

      <header class="canvas-bar">
        <div class="canvas-bar__left">
          <h1>Daftar tugas</h1>
        </div>
      </header>

      <div class="canvas-scroll">
        <div class="canvas-inner">

          <!-- Ringkasan jumlah tugas (hanya informasi; pergantian daftar lewat tab di bawah) -->
          <div class="status-summary" role="region" aria-label="Ringkasan status tugas">
            <div class="stat-card stat-card--aktif">
              <div class="stat-card__top">
                <span class="stat-card__label">Aktif</span>
                <span class="stat-card__icon" aria-hidden="true">
                  <svg viewBox="0 0 18 18" fill="none">
                    <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M9 5.6V9l2.3 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </div>
              <span class="stat-card__value mono"><?= $total_aktif ?></span>
            </div>

            <div class="stat-card stat-card--terlewat">
              <div class="stat-card__top">
                <span class="stat-card__label">Terlewat</span>
                <span class="stat-card__icon" aria-hidden="true">
                  <svg viewBox="0 0 18 18" fill="none">
                    <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M9 5.7v3.6" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
                    <circle cx="9" cy="12.2" r="0.9" fill="currentColor"/>
                  </svg>
                </span>
              </div>
              <span class="stat-card__value mono"><?= $total_terlewat ?></span>
            </div>

            <div class="stat-card stat-card--selesai">
              <div class="stat-card__top">
                <span class="stat-card__label">Sudah selesai</span>
                <span class="stat-card__icon" aria-hidden="true">
                  <svg viewBox="0 0 18 18" fill="none">
                    <circle cx="9" cy="9" r="6.5" stroke="currentColor" stroke-width="1.5"/>
                    <path d="M6.2 9.1 8.1 11l3.7-3.9" stroke="currentColor" stroke-width="1.55" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                </span>
              </div>
              <span class="stat-card__value mono"><?= $total_selesai ?></span>
            </div>
          </div>

          <!-- Baris tab status + indikator urutan di pojok kanan -->
          <div class="tabs-toolbar">
            <nav class="canvas-tabs" aria-label="Filter status tugas">
              <label class="canvas-tab" for="tab-aktif">Aktif</label>
              <label class="canvas-tab" for="tab-terlewat">Terlewat</label>
              <label class="canvas-tab" for="tab-selesai">Selesai</label>
            </nav>
            <span class="sort-pill">
              <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                <path d="M2.5 4.5h11M4.5 8h7M6.5 11.5h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
              Urut: Deadline terdekat
            </span>
          </div>

          <!-- TAB 1: AKTIF -->
          <div class="tab-panel tab-panel--aktif" role="region" aria-label="Tugas aktif">
            <?php if ($total_aktif === 0): ?>
              <p class="empty-state">Belum ada tugas aktif. Tambahkan tugas baru dari formulir di sebelah kiri.</p>
            <?php endif; ?>

            <?php if (!empty($grup_hari_ini)): ?>
              <section class="task-group" aria-labelledby="grp-today">
                <div class="group-header">
                  <h2 id="grp-today">Hari ini</h2>
                  <span class="group-count mono"><?= count($grup_hari_ini) ?></span>
                </div>
                <div class="task-rows">
                  <?php foreach ($grup_hari_ini as $row) tampil_tugas($row, 'aktif', $nama_bulan); ?>
                </div>
              </section>
            <?php endif; ?>

            <?php if (!empty($grup_minggu_ini)): ?>
              <section class="task-group" aria-labelledby="grp-week">
                <div class="group-header">
                  <h2 id="grp-week">Minggu ini</h2>
                  <span class="group-count mono"><?= count($grup_minggu_ini) ?></span>
                </div>
                <div class="task-rows">
                  <?php foreach ($grup_minggu_ini as $row) tampil_tugas($row, 'aktif', $nama_bulan); ?>
                </div>
              </section>
            <?php endif; ?>

            <?php if (!empty($grup_mendatang)): ?>
              <section class="task-group" aria-labelledby="grp-later">
                <div class="group-header">
                  <h2 id="grp-later">Mendatang</h2>
                  <span class="group-count mono"><?= count($grup_mendatang) ?></span>
                </div>
                <div class="task-rows">
                  <?php foreach ($grup_mendatang as $row) tampil_tugas($row, 'aktif', $nama_bulan); ?>
                </div>
              </section>
            <?php endif; ?>
          </div>

          <!-- TAB 2: TERLEWAT -->
          <div class="tab-panel tab-panel--terlewat" role="region" aria-label="Tugas terlewat">
            <?php if ($total_terlewat === 0): ?>
              <p class="empty-state">Tidak ada tugas yang terlewat. Kerja bagus!</p>
            <?php else: ?>
              <section class="task-group" aria-labelledby="grp-overdue">
                <div class="group-header">
                  <h2 id="grp-overdue">Belum dikerjakan</h2>
                  <span class="group-count mono"><?= $total_terlewat ?></span>
                </div>
                <div class="task-rows">
                  <?php foreach ($grup_terlewat as $row) tampil_tugas($row, 'terlewat', $nama_bulan); ?>
                </div>
              </section>
            <?php endif; ?>
          </div>

          <!-- TAB 3: SELESAI -->
          <div class="tab-panel tab-panel--selesai" role="region" aria-label="Tugas selesai">
            <?php if ($total_selesai === 0): ?>
              <p class="empty-state">Belum ada tugas yang ditandai selesai.</p>
            <?php else: ?>
              <section class="task-group" aria-labelledby="grp-done">
                <div class="group-header">
                  <h2 id="grp-done">Riwayat selesai</h2>
                  <span class="group-count mono"><?= $total_selesai ?></span>
                </div>
                <div class="task-rows">
                  <?php foreach ($grup_selesai as $row) tampil_tugas($row, 'selesai', $nama_bulan); ?>
                </div>
              </section>
            <?php endif; ?>
          </div>

        </div>
      </div>
    </main>
  </div>
</body>
</html>
