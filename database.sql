-- Database Proyek Tenggat (Kelompok 6)
-- Cara pakai: impor file ini lewat phpMyAdmin atau jalankan di MySQL.

CREATE DATABASE IF NOT EXISTS db_tenggat
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_tenggat;

CREATE TABLE IF NOT EXISTS tugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul_tugas VARCHAR(100) NOT NULL,
  detail_tugas VARCHAR(500) NOT NULL DEFAULT '',
  prioritas ENUM('Tinggi', 'Sedang', 'Rendah') NOT NULL DEFAULT 'Sedang',
  deadline DATE NOT NULL,
  status ENUM('aktif', 'selesai') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Data contoh awal (relatif terhadap tanggal hari ini agar selalu sesuai)
INSERT INTO tugas (judul_tugas, detail_tugas, prioritas, deadline, status) VALUES
  ('Tugas Harian', 'Latihan soal algoritma pertemuan 6, unggah dalam format PDF sebelum pukul 23.59.', 'Sedang', CURDATE(), 'aktif'),
  ('Laporan Praktikum Web', 'Bab 1–3 format PDF', 'Tinggi', DATE_ADD(CURDATE(), INTERVAL 3 DAY), 'aktif'),
  ('Presentasi Basis Data', 'Slide ERD dan normalisasi 3NF, maksimal 10 halaman.', 'Sedang', DATE_ADD(CURDATE(), INTERVAL 5 DAY), 'aktif'),
  ('Ringkasan Jaringan Komputer', 'Rangkuman materi lapisan transport TCP dan UDP.', 'Rendah', DATE_ADD(CURDATE(), INTERVAL 9 DAY), 'aktif'),
  ('Makalah Interaksi Manusia & Komputer', 'Evaluasi heuristik Nielsen pada aplikasi produktivitas harian.', 'Rendah', DATE_ADD(CURDATE(), INTERVAL 13 DAY), 'aktif'),
  ('Revisi Diagram Alur Sistem', 'Perbarui flowchart validasi POST dan respons 405 sebelum dikumpulkan ulang.', 'Tinggi', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'aktif'),
  ('Implementasi REST API & Pengujian', 'Dokumentasi endpoint CRUD beserta skenario uji respons 200 dan 405.', 'Tinggi', DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'selesai');
