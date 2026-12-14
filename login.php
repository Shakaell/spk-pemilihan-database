<?php
session_start();
require __DIR__ . '/config.php';

// Sudah login -> langsung ke aplikasi
if (!empty($_SESSION['uid'])) { header('Location: index.php'); exit; }

// Tabel pengguna dibuat otomatis jika belum ada.
// Akun awal: username "admin", password "admin123" (SEGERA ganti setelah login pertama).
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  nama VARCHAR(80) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");
if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
  $pdo->prepare("INSERT INTO users(username,nama,password_hash) VALUES(?,?,?)")
      ->execute(['admin', 'Administrator', password_hash('admin123', PASSWORD_DEFAULT)]);
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$err = ''; $user = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = trim($_POST['username'] ?? ''); $pass = $_POST['password'] ?? '';
  if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
    $err = 'Sesi tidak valid. Muat ulang halaman lalu coba lagi.';
  } elseif (($_SESSION['kunci'] ?? 0) > time()) {
    $err = 'Terlalu banyak percobaan. Coba lagi dalam ' . ($_SESSION['kunci'] - time()) . ' detik.';
  } else {
    $s = $pdo->prepare("SELECT * FROM users WHERE username=?"); $s->execute([$user]); $u = $s->fetch();
    usleep(300000); // memperlambat tebak-tebakan password
    if ($u && password_verify($pass, $u['password_hash'])) {
      session_regenerate_id(true);
      $_SESSION = ['uid' => $u['id'], 'username' => $u['username'], 'nama' => $u['nama']];
      if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT))
        $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
      header('Location: index.php'); exit;
    }
    $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
    if ($_SESSION['gagal'] >= 5) { $_SESSION['kunci'] = time() + 60; $_SESSION['gagal'] = 0; $err = 'Terlalu banyak percobaan. Coba lagi dalam 60 detik.'; }
    else $err = 'Username atau password salah.';
  }
}
$ico = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#06291f" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5.5" rx="7.5" ry="3"/><path d="M4.5 5.5v6.5c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3V5.5"/><path d="M4.5 12v6.5c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3V12"/></svg>';
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0c2a22">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<title>Masuk - SPK Pemilihan Tools Database</title>
<style>
:root{--g:#0b6b4f;--gd:#085540;--gl:#e2f5ec;--bg:#eef2f0;--bd:#e3e9e6;--tx:#14201b;--mu:#5f6d67;--red:#c62828;--ac:#2ee6a6}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;font:14px/1.55 "Plus Jakarta Sans","Segoe UI",system-ui,sans-serif;color:var(--tx);background:var(--bg);display:grid;grid-template-columns:1.1fr 1fr;-webkit-text-size-adjust:100%}
.side{position:relative;overflow:hidden;background:linear-gradient(160deg,#0d3a2f 0%,#071f19 100%);color:#a9c7bb;padding:48px 56px;display:flex;flex-direction:column}
.side::before,.side::after{content:"";position:absolute;border-radius:50%;pointer-events:none}
.side::before{width:420px;height:420px;right:-140px;bottom:-120px;background:radial-gradient(circle,rgba(46,230,166,.35),transparent 68%)}
.side::after{width:260px;height:260px;left:-90px;top:38%;background:radial-gradient(circle,rgba(46,230,166,.16),transparent 70%)}
.brand{display:flex;gap:12px;align-items:center;position:relative;z-index:1}
.brand i{width:42px;height:42px;border-radius:13px;background:linear-gradient(135deg,#2ee6a6,#0b8f63);display:grid;place-items:center;box-shadow:0 8px 18px -8px #2ee6a6;flex:none}
.brand b{display:block;color:#fff;font-weight:800;line-height:1.25}.brand small{color:#86ad9f;font-size:11px}
.pitch{margin:auto 0;position:relative;z-index:1;max-width:460px}
.pitch h2{margin:0 0 12px;color:#fff;font-size:34px;line-height:1.2;font-weight:800;letter-spacing:-.025em}
.pitch h2 em{font-style:normal;color:var(--ac)}.pitch p{margin:0 0 26px;font-size:15px;line-height:1.6}
.pitch ul{list-style:none;margin:0;padding:0;display:grid;gap:12px}
.pitch li{display:flex;gap:12px;align-items:center;color:#d5eadf;font-weight:500}
.pitch li span{width:30px;height:30px;border-radius:10px;background:rgba(46,230,166,.16);display:grid;place-items:center;flex:none;color:var(--ac)}
.sfoot{font-size:12px;color:#86ad9f;position:relative;z-index:1}.sfoot b{color:#e6f4ee}
.main{display:grid;place-items:center;padding:32px 24px}
.card{width:min(400px,100%);background:#fff;border:1px solid #e8eeeb;border-radius:20px;padding:32px 28px;box-shadow:0 1px 2px rgba(10,42,34,.06),0 24px 50px -24px rgba(10,42,34,.35)}
.card h1{margin:0 0 4px;font-size:26px;font-weight:800;letter-spacing:-.02em}.card .sub{margin:0 0 22px;color:var(--mu)}
label{display:block;font-size:12px;font-weight:600;color:var(--mu);margin-bottom:14px}
.f{position:relative;margin-top:5px}
.f>svg{position:absolute;left:13px;top:50%;transform:translateY(-50%);color:#8a9a93;pointer-events:none}
input{font:inherit;width:100%;padding:12px 14px 12px 40px;border:1px solid var(--bd);border-radius:12px;background:#fff;color:var(--tx);transition:.15s}
input:focus{outline:none;border-color:var(--g);box-shadow:0 0 0 3px rgba(11,107,79,.16)}
.eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:36px;height:36px;border:0;background:none;color:#8a9a93;cursor:pointer;border-radius:10px;display:grid;place-items:center}
.eye:hover{background:var(--gl);color:var(--g)}
.btn{width:100%;margin-top:6px;border:1px solid var(--g);background:linear-gradient(180deg,#0f7d5b,#0b6b4f);color:#fff;border-radius:12px;padding:13px;font:inherit;font-weight:700;font-size:14px;cursor:pointer;box-shadow:0 8px 16px -8px rgba(11,107,79,.7);transition:.15s}
.btn:hover{background:linear-gradient(180deg,#0d6e51,#085540);transform:translateY(-1px)}
.er{display:flex;gap:8px;align-items:flex-start;background:#fdeaea;border:1px solid #f5c6c6;color:var(--red);padding:11px 14px;border-radius:12px;margin-bottom:16px;font-weight:500}
.note{text-align:center;font-size:12px;color:var(--mu);margin:18px 0 0}
.mfoot{display:none}
@media(max-width:900px){
  body{display:block}
  .side{padding:calc(18px + env(safe-area-inset-top,0px)) 20px 74px;border-radius:0 0 26px 26px}
  .brand i{width:40px;height:40px}.pitch,.sfoot{display:none}
  .main{padding:0 16px;margin-top:-52px;position:relative;z-index:2;display:block}
  .card{margin:0 auto;padding:26px 22px;border-radius:20px;box-shadow:0 2px 10px rgba(16,35,29,.08),0 20px 40px -24px rgba(10,42,34,.4)}
  .card h1{font-size:24px}
  .mfoot{display:block;text-align:center;font-size:11px;color:var(--mu);padding:22px 16px calc(22px + env(safe-area-inset-bottom,0px))}
  input{font-size:16px} /* mencegah zoom otomatis di iOS */
}
</style></head><body>
<section class="side">
  <div class="brand"><i><?= $ico ?></i><div><b>SPK Pemilihan<br>Tools Database</b><small>Metode SAW &middot; Praktikum</small></div></div>
  <div class="pitch">
    <h2>Pilih <em>tools database</em> terbaik secara terukur.</h2>
    <p>Bandingkan alternatif DBMS dengan metode Simple Additive Weighting berdasarkan kriteria praktikum.</p>
    <ul>
      <li><span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></span>Kelola alternatif dan kriteria</li>
      <li><span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></span>Perhitungan dan peringkat otomatis</li>
      <li><span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg></span>Uji sensitivitas bobot kriteria</li>
    </ul>
  </div>
  <div class="sfoot"><b>Kelompok 1 Kelas C</b> &middot; Semester Ganjil 2026</div>
</section>
<main class="main">
  <form class="card" method="post" autocomplete="on">
    <h1>Masuk</h1><p class="sub">Silakan masuk untuk mengakses aplikasi SPK.</p>
    <?php if ($err): ?><div class="er" role="alert"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex:none;margin-top:2px"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.5v.01"/></svg><?= e($err) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <label>Username
      <div class="f"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
      <input name="username" value="<?= e($user) ?>" placeholder="Masukkan username" autocomplete="username" required autofocus></div></label>
    <label>Password
      <div class="f"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2.5"/><path d="M8 11V8a4 4 0 018 0v3"/></svg>
      <input type="password" name="password" id="pw" placeholder="Masukkan password" autocomplete="current-password" required style="padding-right:46px">
      <button type="button" class="eye" id="eye" aria-label="Tampilkan password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div></label>
    <button class="btn">Masuk</button>
    <p class="note">Lupa password? Hubungi administrator.</p>
  </form>
  <div class="mfoot"><b>Kelompok 1 Kelas C</b> &middot; Semester Ganjil 2026</div>
</main>
<script>
const pw=document.getElementById('pw');
document.getElementById('eye').onclick=()=>{const s=pw.type==='password';pw.type=s?'text':'password';pw.focus()};
</script>
</body></html>
