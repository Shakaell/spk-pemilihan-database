<?php
// Otomatis memilih pengaturan sesuai tempat website dijalankan:
// - dibuka lewat localhost  -> pakai database Laragon
// - dibuka lewat domain     -> pakai database InfinityFree
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$lokal = preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host);

if ($lokal) {
  // ===== LARAGON (lokal) =====
  $DB = ['host' => 'localhost', 'name' => 'spk_dbms', 'user' => 'root', 'pass' => ''];
} else {
  // ===== INFINITYFREE =====
  // Password: salin dari panel (MySQL Databases > MySQL Password > tombol salin),
  // lalu tempel di antara tanda kutip di bawah ini.
  $DB = [
    'host' => 'sql307.infinityfree.com',
    'name' => 'if0_43687322_spk',
    'user' => 'if0_43687322',
    'pass' => '...',
  ];
}

$pdo = new PDO(
  "mysql:host={$DB['host']};dbname={$DB['name']};charset=utf8mb4",
  $DB['user'], $DB['pass'],
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
