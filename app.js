// app.js — Interaksi ringan di sisi browser (terpisah dari HTML/PHP)
// Validasi utama tetap dijalankan ulang di proses_tugas.php.

const form = document.getElementById('form-tugas');
const inputJudul = document.getElementById('judul_tugas');
const inputDetail = document.getElementById('detail_tugas');
const inputDeadline = document.getElementById('deadline');
const hintDetail = document.getElementById('hint-detail');
const previewDeadline = document.getElementById('deadline-preview');
const formError = document.getElementById('form-error');

// Helper: tanggal hari ini format YYYY-MM-DD (waktu lokal browser)
function tanggalHariIni() {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
}

// Helper: hitung selisih hari antara YYYY-MM-DD dan hari ini
function hitungSelisihHari(nilaiTanggal) {
  const [y, m, d] = nilaiTanggal.split('-').map(Number);
  const target = new Date(y, m - 1, d);
  const now = new Date();
  const hariIni = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  return Math.round((target - hariIni) / 86400000);
}

// Tampilkan pratinjau sisa hari saat pengguna memilih tanggal
function perbaruiPreviewDeadline() {
  if (!inputDeadline || !previewDeadline) return;

  const nilai = inputDeadline.value;
  if (!nilai) {
    previewDeadline.textContent = '';
    previewDeadline.className = 'field-preview field--full';
    return;
  }

  const selisih = hitungSelisihHari(nilai);
  if (selisih < 0) {
    previewDeadline.textContent = 'Tanggal sudah lewat. Pilih minimal hari ini.';
    previewDeadline.className = 'field-preview field--full is-warn';
  } else if (selisih === 0) {
    previewDeadline.textContent = 'Pratinjau: masuk grup Hari ini.';
    previewDeadline.className = 'field-preview field--full is-today';
  } else if (selisih <= 7) {
    previewDeadline.textContent = `Pratinjau: ${selisih} hari lagi (Minggu ini).`;
    previewDeadline.className = 'field-preview field--full';
  } else {
    previewDeadline.textContent = `Pratinjau: ${selisih} hari lagi (Mendatang).`;
    previewDeadline.className = 'field-preview field--full';
  }
}

// Atur batas minimum date picker ke hari ini
if (inputDeadline) {
  inputDeadline.min = tanggalHariIni();
  inputDeadline.addEventListener('input', perbaruiPreviewDeadline);
  inputDeadline.addEventListener('change', perbaruiPreviewDeadline);
  perbaruiPreviewDeadline();
}

// Hitung karakter detail tugas secara langsung
if (inputDetail && hintDetail) {
  const perbaruiCounter = () => {
    const len = inputDetail.value.length;
    hintDetail.textContent = len > 0
      ? `${len} / 500 karakter.`
      : 'Maksimal 500 karakter jika diisi.';
  };
  inputDetail.addEventListener('input', perbaruiCounter);
  perbaruiCounter();
}

// Validasi awal sebelum formulir dikirim ke proses_tugas.php
if (form && formError) {
  form.addEventListener('submit', (e) => {
    const judul = inputJudul.value.trim();
    const detail = inputDetail.value.trim();
    const deadline = inputDeadline.value;
    let pesan = '';

    if (judul === '') {
      pesan = 'Judul tugas wajib diisi.';
    } else if (judul.length < 3 || judul.length > 100) {
      pesan = 'Judul tugas harus antara 3 sampai 100 karakter.';
    } else if (detail.length > 500) {
      pesan = 'Detail tugas maksimal 500 karakter.';
    } else if (!deadline) {
      pesan = 'Tanggal tenggat wajib dipilih.';
    } else if (hitungSelisihHari(deadline) < 0) {
      pesan = 'Tanggal tenggat tidak boleh sebelum hari ini.';
    }

    if (pesan !== '') {
      e.preventDefault();
      formError.textContent = pesan;
      formError.hidden = false;
    } else {
      formError.hidden = true;
    }
  });

  form.addEventListener('reset', () => {
    formError.hidden = true;
    setTimeout(() => {
      perbaruiPreviewDeadline();
      if (hintDetail) hintDetail.textContent = 'Maksimal 500 karakter jika diisi.';
    }, 0);
  });
}

// Konfirmasi sederhana sebelum menghapus tugas
document.querySelectorAll('.form-hapus').forEach((f) => {
  f.addEventListener('submit', (e) => {
    if (!confirm('Yakin ingin menghapus tugas ini?')) {
      e.preventDefault();
    }
  });
});

// Sembunyikan otomatis pesan sukses setelah 3,5 detik
const alertSukses = document.querySelector('.alert--success');
if (alertSukses) {
  setTimeout(() => {
    alertSukses.hidden = true;
  }, 3500);
}
