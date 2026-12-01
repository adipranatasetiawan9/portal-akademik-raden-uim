<?php
// Konfigurasi Koneksi Basis Data Ganda (Termux Lokal & Produksi radenadipranatasetiawan.net)
// Dirakit oleh R. Adi Pranata Setiawan — Teknik Informatika UIM

declare(strict_types=1);

function buka_brankas_data(): PDO {
    $host_aktif = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $mode_lokal = str_contains($host_aktif, '127.0.0.1') || str_contains($host_aktif, 'localhost');

    if ($mode_lokal) {
        // Kredensial Server Lokal Termux
        $db_host = '127.0.0.1';
        $db_nama = 'brankas_raden_uim';
        $db_user = 'raden_it';
        $db_pass = 'keraton2026';
    } else {
        // Sesuaikan 4 baris ini dengan data MySQL Database di cPanel/Hosting radenadipranatasetiawan.net
        $db_host = 'localhost';
        $db_nama = 'nama_db_hosting_anda';
        $db_user = 'user_db_hosting_anda';
        $db_pass = 'password_db_hosting_anda';
    }

    $jalur_dsn = "mysql:host={$db_host};dbname={$db_nama};charset=utf8mb4";
    $opsi_pdo = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    return new PDO($jalur_dsn, $db_user, $db_pass, $opsi_pdo);
}
