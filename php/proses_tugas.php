<?php
// File ini hanya menerima request POST dari formulir / tombol di index.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('405 Method Not Allowed: Halaman ini hanya menerima pengiriman form (POST).');
}

session_start();
require 'koneksi.php';

// Tentukan aksi yang diminta (default: tambah tugas baru)
$aksi = $_POST['aksi'] ?? 'tambah';

// Whitelist nama tab agar redirect tetap aman
$tab_asal = $_POST['tab'] ?? 'aktif';
if (!in_array($tab_asal, ['aktif', 'terlewat', 'selesai'], true)) {
    $tab_asal = 'aktif';
}

// =========================================================================
// AKSI 1: TAMBAH TUGAS BARU
// =========================================================================
if ($aksi === 'tambah') {
    $judul     = trim($_POST['judul_tugas'] ?? '');
    $detail    = trim($_POST['detail_tugas'] ?? '');
    $prioritas = $_POST['prioritas'] ?? '';
    $deadline  = $_POST['deadline'] ?? '';

    $errors = [];

    // Validasi judul tugas (wajib, 3–100 karakter)
    $panjang_judul = mb_strlen($judul, 'UTF-8');
    if ($judul === '') {
        $errors[] = 'Judul tugas wajib diisi.';
    } elseif ($panjang_judul < 3 || $panjang_judul > 100) {
        $errors[] = 'Judul tugas harus antara 3 sampai 100 karakter.';
    }

    // Validasi detail tugas (opsional, maksimal 500 karakter)
    if (mb_strlen($detail, 'UTF-8') > 500) {
        $errors[] = 'Detail tugas maksimal 500 karakter.';
    }

    // Validasi prioritas
    $pilihan_prioritas = ['Tinggi', 'Sedang', 'Rendah'];
    if (!in_array($prioritas, $pilihan_prioritas, true)) {
        $errors[] = 'Prioritas tidak valid.';
    }

    // Validasi tanggal deadline (format YYYY-MM-DD & tidak boleh kemarin)
    $bagian = explode('-', $deadline);
    $tanggal_valid = (count($bagian) === 3)
        && checkdate((int) $bagian[1], (int) $bagian[2], (int) $bagian[0]);

    if (!$tanggal_valid) {
        $errors[] = 'Tanggal tenggat tidak valid.';
    } elseif ($deadline < date('Y-m-d')) {
        $errors[] = 'Tanggal tenggat tidak boleh sebelum hari ini.';
    }

    // Jika ada error, simpan pesan & isian lama lalu kembali ke index.php
    if (!empty($errors)) {
        $_SESSION['flash_error'] = implode(' ', $errors);
        $_SESSION['old_input'] = [
            'judul_tugas'  => $judul,
            'detail_tugas' => $detail,
            'prioritas'    => $prioritas,
            'deadline'     => $deadline,
        ];
        header('Location: ../index.php');
        exit;
    }

    // Simpan ke database dengan prepared statement (aman dari SQL injection)
    $sql  = 'INSERT INTO tugas (judul_tugas, detail_tugas, prioritas, deadline, status) VALUES (?, ?, ?, ?, ?)';
    $stmt = mysqli_prepare($conn, $sql);
    $status_awal = 'aktif';
    mysqli_stmt_bind_param($stmt, 'sssss', $judul, $detail, $prioritas, $deadline, $status_awal);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $_SESSION['flash_sukses'] = 'Tugas berhasil ditambahkan.';
    header('Location: ../index.php?tab=aktif');
    exit;
}

// =========================================================================
// AKSI 2: UBAH STATUS TUGAS (AKTIF <-> SELESAI)
// =========================================================================
if ($aksi === 'ubah_status') {
    $id          = (int) ($_POST['id'] ?? 0);
    $status_baru = ($_POST['status_baru'] ?? '') === 'selesai' ? 'selesai' : 'aktif';

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'UPDATE tugas SET status = ? WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'si', $status_baru, $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['flash_sukses'] = ($status_baru === 'selesai')
            ? 'Tugas ditandai selesai.'
            : 'Tugas dikembalikan ke daftar aktif.';
    }

    header('Location: ../index.php?tab=' . $tab_asal);
    exit;
}

// =========================================================================
// AKSI 3: HAPUS TUGAS
// =========================================================================
if ($aksi === 'hapus') {
    $id = (int) ($_POST['id'] ?? 0);

    if ($id > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM tugas WHERE id = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $_SESSION['flash_sukses'] = 'Tugas berhasil dihapus.';
    }

    header('Location: ../index.php?tab=' . $tab_asal);
    exit;
}

// Jika aksi tidak dikenali
header('Location: ../index.php');
exit;
