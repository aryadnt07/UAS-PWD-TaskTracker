<?php
// Atur zona waktu Indonesia Barat agar perhitungan "Hari ini" akurat
date_default_timezone_set('Asia/Jakarta');

$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'db_tenggat';

// Membuat koneksi ke database MySQL
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek jika koneksi gagal
if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

// Gunakan charset utf8mb4 agar mendukung semua karakter
mysqli_set_charset($conn, 'utf8mb4');
