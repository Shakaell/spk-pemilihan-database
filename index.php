<?php
session_start();
if (empty($_SESSION['uid'])) { header('Location: login.php'); exit; }
require __DIR__ . '/config.php';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES); }
function q($sql, $p = []){ global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function f($n, $d = 4){ return number_format($n, $d, ',', '.'); }
function dot($n){ return number_format($n, 2, '.', ''); }
function csvOut($nama, $rows){
  header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename=$nama");
  echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w'); foreach ($rows as $r) fputcsv($o, $r); exit;
}
const DEF = ['C1' => [0.25, 'benefit'], 'C2' => [0.25, 'benefit'], 'C3' => [0.15, 'benefit'], 'C4' => [0.20, 'benefit'], 'C5' => [0.10, 'cost'], 'C6' => [0.05, 'cost']];

function muat(){
  $A = q("SELECT * FROM alternatif ORDER BY kode")->fetchAll();
  $K = q("SELECT * FROM kriteria ORDER BY kode")->fetchAll();
  $N = [];
  foreach (q("SELECT * FROM nilai") as $r) $N[$r['alternatif_id']][$r['kriteria_id']] = (float)$r['nilai'];
  return [$A, $K, $N];
}
// SAW: benefit r = x/max, cost r = min/x, V = jumlah(w * r)
function saw($A, $K, $N, $W = null){
  $V = []; $R = [];
  foreach ($K as $k) {
    $col = array_map(fn($a) => $N[$a['id']][$k['id']] ?? 0, $A);
    $pos = array_filter($col, fn($v) => $v > 0);
    $mx = $col ? max($col) : 0; $mn = $pos ? min($pos) : 1;
    $w = $W[$k['id']] ?? (float)$k['bobot'];
    foreach ($A as $a) {
      $x = $N[$a['id']][$k['id']] ?? 0;
      $r = $k['jenis'] == 'benefit' ? ($mx ? $x / $mx : 0) : ($x > 0 ? $mn / $x : 0);
      $R[$a['id']][$k['id']] = $r;
      $V[$a['id']] = ($V[$a['id']] ?? 0) + $w * $r;
    }
  }
  arsort($V);
  return [$V, $R];
}

// ---------- Unduhan ----------
$dl = $_GET['dl'] ?? '';
if ($dl) {
  [$A, $K, $N] = muat();
  $H = ['tipe', 'kode', 'nama', 'jenis', 'satuan', 'bobot'];
  if ($dl == 'template') csvOut('template_spk.csv', [$H, ['alternatif', 'A1', 'MySQL', 'RDBMS', '', ''], ['kriteria', 'C1', 'Kemudahan Penggunaan', 'benefit', 'skor 1-5', '0.20'], ['nilai', 'A1', 'C1', '4', '', '']]);
  if ($dl == 'data') {
    $ak = array_column($A, 'kode', 'id'); $kk = array_column($K, 'kode', 'id'); $rows = [$H];
    foreach ($A as $a) $rows[] = ['alternatif', $a['kode'], $a['nama'], $a['jenis'], '', ''];
    foreach ($K as $k) $rows[] = ['kriteria', $k['kode'], $k['nama'], $k['jenis'], $k['satuan'], dot($k['bobot'])];
    foreach ($N as $ai => $r) foreach ($r as $ki => $v) $rows[] = ['nilai', $ak[$ai] ?? '', $kk[$ki] ?? '', $v, '', ''];
    csvOut('data_spk.csv', $rows);
  }
  if ($dl == 'csv' || $dl == 'xls') {
    [$V] = saw($A, $K, $N); $by = array_column($A, null, 'id'); $rows = [['Peringkat', 'Kode', 'Alternatif', 'Nilai V']]; $i = 0;
    foreach ($V as $id => $v) $rows[] = [++$i, $by[$id]['kode'], $by[$id]['nama'], round($v, 4)];
    if ($dl == 'csv') csvOut('hasil_saw.csv', $rows);
    header('Content-Type: application/vnd.ms-excel; charset=utf-8'); header('Content-Disposition: attachment; filename=hasil_saw.xls');
    echo '<meta charset="utf-8"><table border="1">';
    foreach ($rows as $r) echo '<tr><td>' . implode('</td><td>', array_map('e', $r)) . '</td></tr>';
    echo '</table>'; exit;
  }
}

$page = $_GET['page'] ?? 'kelola';
$pesan = ''; $err = '';

// ---------- Aksi form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = $_POST['aksi'] ?? '';
  try {
    if ($a == 'simpan_alt') {
      $p = [trim($_POST['kode']), trim($_POST['nama']), trim($_POST['jenis'])];
      if ($_POST['id'] !== '') q("UPDATE alternatif SET kode=?, nama=?, jenis=? WHERE id=?", [...$p, $_POST['id']]);
      else q("INSERT INTO alternatif(kode,nama,jenis) VALUES(?,?,?)", $p);
      $pesan = 'Alternatif tersimpan.';
    } elseif ($a == 'hapus_alt') {
      q("DELETE FROM alternatif WHERE id=?", [$_POST['id']]); $pesan = 'Alternatif dihapus.';
    } elseif ($a == 'tambah_krit') {
      q("INSERT INTO kriteria(kode,nama,jenis,satuan,bobot) VALUES(?,?,?,?,0)", [trim($_POST['kode']), trim($_POST['nama']), $_POST['jenis'], trim($_POST['satuan'])]);
      $pesan = 'Kriteria ditambahkan. Atur bobotnya di menu Bobot Kriteria.';
    } elseif ($a == 'impor') {
      if (empty($_FILES['f']['tmp_name'])) throw new Exception('Pilih file CSV terlebih dahulu.');
      $h = fopen($_FILES['f']['tmp_name'], 'r'); $n = 0;
      while (($r = fgetcsv($h)) !== false) {
        $t = strtolower(ltrim(trim($r[0] ?? ''), "\xEF\xBB\xBF")); $r = array_pad($r, 6, '');
        if ($t == 'alternatif') { q("INSERT INTO alternatif(kode,nama,jenis) VALUES(?,?,?) ON DUPLICATE KEY UPDATE nama=VALUES(nama), jenis=VALUES(jenis)", [$r[1], $r[2], $r[3]]); $n++; }
        elseif ($t == 'kriteria') { q("INSERT INTO kriteria(kode,nama,jenis,satuan,bobot) VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE nama=VALUES(nama), jenis=VALUES(jenis), satuan=VALUES(satuan), bobot=VALUES(bobot)", [$r[1], $r[2], strtolower($r[3]) == 'cost' ? 'cost' : 'benefit', $r[4], (float)$r[5]]); $n++; }
        elseif ($t == 'nilai') { q("REPLACE INTO nilai(alternatif_id,kriteria_id,nilai) SELECT a.id,k.id,? FROM alternatif a, kriteria k WHERE a.kode=? AND k.kode=?", [(float)$r[3], $r[1], $r[2]]); $n++; }
      }
      $pesan = "$n baris berhasil diimpor.";
    } elseif ($a == 'reset') {
      foreach (q("SELECT id,kode FROM kriteria")->fetchAll() as $k) { $d = DEF[$k['kode']] ?? [0, 'benefit']; q("UPDATE kriteria SET bobot=?, jenis=? WHERE id=?", [$d[0], $d[1], $k['id']]); }
      $pesan = 'Bobot dikembalikan ke nilai default.';
    } elseif ($a == 'bobot') {
      $tot = array_sum(array_map('floatval', $_POST['w']));
      if (abs($tot - 1) > 0.001) $err = 'Total bobot harus 1,00 (sekarang ' . f($tot, 2) . ').';
      else { foreach ($_POST['w'] as $id => $w) q("UPDATE kriteria SET bobot=?, jenis=? WHERE id=?", [$w, $_POST['j'][$id], $id]); header('Location: ?page=nilai'); exit; }
    } elseif ($a == 'nilai') {
      [$A, $K] = muat(); $salah = 0;
      foreach ($K as $k) foreach ($A as $al) {
        $v = (float)($_POST['n'][$al['id']][$k['id']] ?? 0); $skor = str_starts_with($k['satuan'], 'skor');
        if (($skor && ($v < 1 || $v > 5)) || (!$skor && $v <= 0)) { $salah++; continue; }
        q("REPLACE INTO nilai(alternatif_id,kriteria_id,nilai) VALUES(?,?,?)", [$al['id'], $k['id'], $v]);
      }
      if ($salah) $err = "$salah sel perlu diperbaiki."; else { header('Location: ?page=hasil'); exit; }
    }
  } catch (Exception $ex) { $err = 'Gagal menyimpan: ' . $ex->getMessage(); }
}

[$A, $K, $N] = muat();
$menu = ['kelola' => 'Kelola Data', 'bobot' => 'Bobot Kriteria', 'nilai' => 'Penilaian Alternatif', 'hasil' => 'Hasil Perhitungan', 'sensitivitas' => 'Uji Sensitivitas'];
$menuPendek = ['kelola' => 'Kelola', 'bobot' => 'Bobot', 'nilai' => 'Penilaian', 'hasil' => 'Hasil', 'sensitivitas' => 'Sensitivitas'];
if (!isset($menu[$page])) $page = 'kelola';
$judul = $menu[$page];
$ico = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#06291f" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5.5" rx="7.5" ry="3"/><path d="M4.5 5.5v6.5c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3V5.5"/><path d="M4.5 12v6.5c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3V12"/></svg>';
// Ikon tombol aksi (tampil di HP) dan ikon bottom navigation
$svg = fn($p, $s = 16) => '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . $p . '</svg>';
$icoEdit = $svg('<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4z"/>');
$icoDel = $svg('<path d="M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14"/>');
$navIco = [
  'kelola' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
  'bobot' => '<path d="M12 3v18M5 7h14M5 7l-3 7a3 3 0 006 0zM19 7l-3 7a3 3 0 006 0z"/>',
  'nilai' => '<path d="M9 11l3 3 8-8M20 12v7a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h9"/>',
  'hasil' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
  'sensitivitas' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
];
$subs = [
  'kelola' => 'Kelola daftar alternatif DBMS dan kriteria evaluasi praktikum sebagai dasar perhitungan metode SAW.',
  'bobot' => 'Tentukan bobot preferensi dan sifat masing-masing kriteria metode SAW dengan total bobot tepat 1,00.',
  'nilai' => 'Lengkapi matriks keputusan untuk ' . count($A) . ' alternatif DBMS terhadap seluruh kriteria sebelum menjalankan perhitungan SAW.',
  'hasil' => 'Peringkat akhir ' . count($A) . ' alternatif DBMS menggunakan metode Simple Additive Weighting (SAW).',
  'sensitivitas' => 'Evaluasi kestabilan peringkat saat bobot setiap kriteria dinaikkan atau diturunkan secara bergantian.',
];
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0c2a22">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<title><?= e($judul) ?> - SPK Pemilihan Tools Database</title>
<style>
:root{--g:#0b6b4f;--gd:#085540;--gl:#e2f5ec;--bg:#eef2f0;--bd:#e3e9e6;--tx:#14201b;--mu:#5f6d67;--red:#c62828;--am:#fff4d6;--ac:#2ee6a6;--r:16px;
--sh:0 1px 2px rgba(10,42,34,.06),0 12px 30px -16px rgba(10,42,34,.28)}
*{box-sizing:border-box}
body{margin:0;font:14px/1.55 "Plus Jakarta Sans","Segoe UI",system-ui,-apple-system,sans-serif;color:var(--tx);background:var(--bg);display:flex;min-height:100vh;font-variant-numeric:tabular-nums;-webkit-text-size-adjust:100%}
aside{width:248px;background:linear-gradient(180deg,#0d3a2f 0%,#071f19 100%);color:#a9c7bb;padding:24px 16px;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;box-shadow:4px 0 24px -12px rgba(0,0,0,.4)}
.brand{display:flex;gap:12px;align-items:center;margin-bottom:28px;padding:0 6px}
.brand i{width:38px;height:38px;border-radius:12px;background:linear-gradient(135deg,#2ee6a6,#0b8f63);flex:none;box-shadow:0 8px 18px -8px #2ee6a6}
.brand b{display:block;line-height:1.25;color:#fff;font-weight:800}.brand small{color:#86ad9f;font-size:11px}
aside a{display:block;padding:11px 14px;border-radius:12px;color:#a9c7bb;text-decoration:none;margin-bottom:4px;font-weight:500;transition:.15s}
aside a:hover{background:rgba(255,255,255,.08);color:#fff}
aside a.on{background:rgba(46,230,166,.16);color:#fff;font-weight:700;box-shadow:inset 3px 0 0 var(--ac)}
.foot a.out{background:rgba(255,255,255,.08);color:#fff;margin-bottom:12px;font-weight:600;font-size:13px}.foot a.out:hover{background:rgba(255,255,255,.16)}
.foot{margin-top:auto;font-size:12px;color:#86ad9f;border-top:1px solid rgba(255,255,255,.12);padding:14px 6px 0}.foot b{color:#e6f4ee}
main{flex:1;padding:32px 40px;min-width:0}h1{margin:0 0 4px;font-size:28px;font-weight:800;letter-spacing:-.02em}.sub{color:var(--mu);margin:0}
.crumb{font-size:12px;color:var(--mu);margin-bottom:6px;font-weight:500}.head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin-bottom:24px;flex-wrap:wrap}
.pill{border:1px solid var(--bd);background:#fff;border-radius:99px;padding:4px 14px;font-size:12px;font-weight:600;white-space:nowrap;box-shadow:0 1px 2px rgba(10,42,34,.05)}
.card{background:#fff;border:1px solid #e8eeeb;border-radius:var(--r);padding:22px;margin-bottom:22px;box-shadow:var(--sh)}
.ch{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:14px}.ch h3{margin:0;font-size:16px;font-weight:700;letter-spacing:-.01em}.ch p{margin:2px 0 0;color:var(--mu);font-size:12.5px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:22px}
.tw{overflow-x:auto;-webkit-overflow-scrolling:touch}table{width:100%;border-collapse:collapse}
th{font-size:11.5px;color:var(--mu);font-weight:700;text-transform:uppercase;letter-spacing:.04em;text-align:left;padding:10px 8px;border-bottom:1px solid var(--bd);vertical-align:bottom}
td{padding:11px 8px;border-bottom:1px solid #eff3f1}tr:last-child td{border-bottom:0}tbody tr:hover td,table tr:hover td{background:#fafcfb}
.btn{border:1px solid var(--bd);background:#fff;border-radius:10px;padding:8px 14px;cursor:pointer;font:inherit;font-size:13px;font-weight:600;color:var(--tx);text-decoration:none;display:inline-block;transition:.15s;box-shadow:0 1px 2px rgba(10,42,34,.05)}
.btn:hover{border-color:#c9d6d0;transform:translateY(-1px)}
.btn.p{background:linear-gradient(180deg,#0f7d5b,#0b6b4f);border-color:#0b6b4f;color:#fff;box-shadow:0 6px 14px -6px rgba(11,107,79,.6)}.btn.p:hover{background:linear-gradient(180deg,#0d6e51,#085540)}
.btn.d{background:#fdeaea;border-color:#f5c6c6;color:var(--red)}.btn.s{padding:4px 11px;font-size:12px}.btn:disabled{opacity:.45;cursor:not-allowed;transform:none}
.ib svg{display:none}
input,select{font:inherit;padding:8px 10px;border:1px solid var(--bd);border-radius:10px;background:#fff;transition:.15s}
input:focus,select:focus{outline:none;border-color:var(--g);box-shadow:0 0 0 3px rgba(11,107,79,.16)}input.n{width:88px;text-align:right}
.tag{padding:3px 11px;border-radius:99px;font-size:12px;font-weight:600;background:var(--gl);color:var(--g);white-space:nowrap}.tag.c{background:var(--am);color:#8a5a00}.tag.r{background:#fdeaea;color:var(--red)}
.ok,.er,.wr{padding:12px 16px;border-radius:12px;margin-bottom:18px}.ok{background:var(--gl);border:1px solid #b9dfcd;color:var(--gd)}
.er{background:#fdeaea;border:1px solid #f5c6c6;color:var(--red)}.wr{background:var(--am);border:1px solid #f0d99a;color:#7a5200}
.trk{height:12px;border-radius:99px;background:#e9f1ed}
.bar{height:12px;border-radius:99px;background:linear-gradient(90deg,#a8d9c5,#6fc2a2)}
.bar.t{background:linear-gradient(90deg,#0fb37d,#2ee6a6);box-shadow:0 0 14px rgba(46,230,166,.75)}
.top td{background:linear-gradient(90deg,#e2f5ec,#f3fbf7);font-weight:700}.top td:first-child{border-radius:12px 0 0 12px}.top td:last-child{border-radius:0 12px 12px 0}.top td:nth-child(3){color:var(--g);font-size:16px;font-weight:800}
.bot{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.bad{outline:2px solid var(--red);background:#fdeaea}
.hero{display:flex;gap:16px;align-items:center;background:linear-gradient(120deg,#0d3a2f,#0b6b4f);color:#fff;border-radius:var(--r);padding:20px 24px;margin-bottom:22px;box-shadow:0 14px 30px -16px rgba(11,107,79,.8)}
.hero i{width:44px;height:44px;border-radius:13px;background:linear-gradient(135deg,#2ee6a6,#0fb37d);flex:none}.hero small{color:#b9e6d4}.hero b{font-size:19px;font-weight:800}
.hero .pill{margin-left:auto;background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.25);color:#fff}
.seg{display:inline-flex}.seg input{display:none}.seg span{display:block;padding:4px 12px;font-size:12px;font-weight:600;color:var(--mu);border:1px solid var(--bd);cursor:pointer}
.seg label:first-child span{border-radius:9px 0 0 9px}.seg label:last-child span{border-radius:0 9px 9px 0;border-left:0}
.seg input:checked+span{background:var(--gl);color:var(--g)}.seg label:last-child input:checked+span{background:var(--am);color:#8a5a00}
input[type=range]{accent-color:var(--g);width:100%;padding:0;box-shadow:none}
.drop{display:block;border:2px dashed #cfdcd6;border-radius:14px;padding:30px;text-align:center;color:var(--mu);cursor:pointer;background:#fafcfb;transition:.15s}.drop.over,.drop:hover{border-color:var(--g);background:var(--gl)}.drop b{color:var(--tx);display:block;font-weight:700}
dialog{border:0;border-radius:18px;padding:24px;width:min(440px,92vw);box-shadow:0 30px 60px -20px rgba(0,0,0,.45)}dialog::backdrop{background:rgba(7,31,25,.5);backdrop-filter:blur(2px)}
dialog label{display:block;margin-bottom:12px;font-size:12px;font-weight:600;color:var(--mu)}dialog input,dialog select{width:100%;margin-top:4px;color:var(--tx)}
details summary{cursor:pointer;display:flex;justify-content:space-between;list-style:none}details summary::-webkit-details-marker{display:none}
.calc{display:grid;grid-template-columns:repeat(auto-fit,minmax(135px,1fr));gap:10px;margin-top:12px}.calc div{border:1px solid var(--bd);border-radius:12px;padding:10px 12px;font-size:12px;color:var(--mu);background:#fafcfb}.calc b{display:block;color:var(--tx);font-size:15px;font-weight:800}
.brand i,.hero i{display:grid;place-items:center}.hero i svg{width:26px;height:26px}
.stk th:first-child,.stk td:first-child{position:sticky;left:0;background:#fff;z-index:1}

/* Elemen khusus tampilan HP: disembunyikan di layar lebar */
.mtop,.bnav,.mfoot{display:none}

/* ============ Tablet & HP (<= 900px) ============ */
@media(max-width:900px){
  body{display:block;padding-bottom:calc(84px + env(safe-area-inset-bottom,0px))}
  aside{display:none}
  .mtop{display:flex;align-items:center;gap:12px;background:linear-gradient(180deg,#0c2a22,#103a2f);color:#fff;padding:calc(14px + env(safe-area-inset-top,0px)) 18px 18px;border-radius:0 0 22px 22px}
  .mtop i{width:40px;height:40px;border-radius:12px;background:#1fbf8a;display:grid;place-items:center;flex:none}
  .mtop b{display:block;font-size:15px;font-weight:700;line-height:1.2}.mtop small{display:block;font-size:11px;color:#9fc7b8;font-weight:500;margin-top:2px}
  main{padding:18px 16px 8px}
  h1{font-size:26px;letter-spacing:-.03em}.sub{font-size:13px;line-height:1.5}
  .head{margin-bottom:16px;gap:12px}
  .grid{grid-template-columns:1fr;gap:16px}
  .card{padding:18px 16px 10px;border-radius:20px;margin-bottom:16px;box-shadow:0 2px 10px rgba(16,35,29,.06)}
  .ch{margin-bottom:6px}.ch h3{font-size:17px}.ch p{max-width:200px;line-height:1.4}
  .ch .btn.p{padding:9px 12px;border-radius:11px;white-space:nowrap}
  .hero{padding:16px;gap:12px;flex-wrap:wrap;border-radius:20px}.hero b{font-size:16px}.hero .pill{margin-left:0}
  .btn{min-height:36px}
  .drop{padding:18px 14px}

  /* Tabel -> daftar kartu */
  table.rl,table.rl tbody{display:block}
  table.rl tr{display:grid;align-items:center;column-gap:12px;row-gap:2px;padding:12px 0;border-top:1px solid var(--bd)}
  table.rl tr.hd{display:none}
  table.rl td{padding:0;border:0;background:none!important;min-width:0}
  table.rl td.cd b{display:grid;place-items:center;width:38px;height:38px;border-radius:11px;background:var(--gl);color:var(--g);font-size:13px}
  table.rl td.cd{grid-column:1;grid-row:1/3}
  table.rl td.nm{font-weight:600;font-size:14.5px}
  table.rl td.jn,table.rl td.st{color:var(--mu);font-size:12px}
  /* Alternatif */
  table.alt tr{grid-template-columns:50px 1fr auto}
  table.alt td.nm{grid-column:2;grid-row:1}table.alt td.jn{grid-column:2;grid-row:2}
  table.alt td.ak{grid-column:3;grid-row:1/3;display:flex;gap:6px;white-space:nowrap}
  table.alt td.ak form{display:block!important}
  /* Kriteria */
  table.krit tr{grid-template-columns:50px auto 1fr}
  table.krit td.nm{grid-column:2/4;grid-row:1}table.krit td.jn{grid-column:2;grid-row:2}table.krit td.st{grid-column:3;grid-row:2}
  /* Bobot */
  table.bob tr{grid-template-columns:96px 1fr;row-gap:8px}
  table.bob td.bn{grid-column:1/-1}table.bob td.bw{grid-column:1}table.bob td.br{grid-column:2}table.bob td.bs{grid-column:1/-1}

  /* Tombol aksi jadi ikon */
  .ib{width:34px;height:34px;padding:0!important;border-radius:10px;display:inline-grid;place-items:center}
  .ib svg{display:block}.ib span{display:none}

  .mout{margin-left:auto;width:38px;height:38px;border-radius:11px;background:rgba(255,255,255,.1);display:grid;place-items:center;color:#fff;flex:none}
  .dk{display:none}
  .mfoot{display:block;text-align:center;font-size:11px;color:var(--mu);padding:6px 16px 18px}

  /* Bottom navigation */
  .bnav{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:20;background:#fff;border-top:1px solid var(--bd);justify-content:space-around;padding:8px 4px calc(10px + env(safe-area-inset-bottom,0px));box-shadow:0 -6px 20px -10px rgba(10,42,34,.25)}
  .bnav a{display:flex;flex-direction:column;align-items:center;gap:4px;font-size:10.5px;color:var(--mu);font-weight:500;text-decoration:none;flex:1;min-width:0}
  .bnav .pl{width:46px;height:28px;border-radius:14px;display:grid;place-items:center;transition:.15s}
  .bnav a.on{color:var(--g);font-weight:700}.bnav a.on .pl{background:#e0f1e9}
}
@media(max-width:380px){h1{font-size:23px}.bnav a{font-size:9.5px}}
</style></head><body>
<aside>
  <div class="brand"><i><?= $ico ?></i><div><b>SPK Pemilihan<br>Tools Database</b><small>Metode SAW - Praktikum</small></div></div>
  <?php foreach ($menu as $k => $v): ?><a href="?page=<?= $k ?>" class="<?= $page == $k ? 'on' : '' ?>"><?= $v ?></a><?php endforeach; ?>
  <div class="foot"><a class="out" href="logout.php" onclick="return confirm('Keluar dari aplikasi?')">Keluar &middot; <?= e($_SESSION['nama'] ?? '') ?></a><b>Kelompok 1 Kelas C</b><br>Semester Ganjil 2026</div>
</aside>
<div class="mtop"><i><?= $ico ?></i><div><b>SPK Pemilihan Tools Database</b><small>Metode SAW &middot; Praktikum</small></div>
  <a class="mout" href="logout.php" aria-label="Keluar" onclick="return confirm('Keluar dari aplikasi?')"><?= $svg('<path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9"/>', 18) ?></a></div>
<main>
<div class="crumb">Beranda &rsaquo; <?= e($judul) ?></div>
<div class="head">
  <div><h1><?= e($judul) ?></h1><p class="sub"><?= e($subs[$page]) ?></p></div>
  <?php if ($page == 'kelola'): ?><span class="pill"><?= count($A) ?> Alternatif &middot; <?= count($K) ?> Kriteria</span>
  <?php elseif ($page == 'bobot'): ?><form method="post"><input type="hidden" name="aksi" value="reset"><button class="btn" onclick="return confirm('Kembalikan semua bobot ke nilai default?')">Atur Ulang Default</button></form>
  <?php elseif ($page == 'nilai'): ?><span class="pill">Matriks <?= count($A) ?> &times; <?= count($K) ?></span>
  <?php elseif ($page == 'hasil'): ?><span><a class="btn" href="?dl=csv">Unduh CSV</a> <a class="btn p" href="?dl=xls">Unduh Excel</a></span>
  <?php elseif ($page == 'sensitivitas'): $d = (float)($_GET['d'] ?? 0.05); if ($d <= 0 || $d > 0.5) $d = 0.05; ?>
    <form method="get" class="bot"><input type="hidden" name="page" value="sensitivitas"><input type="hidden" name="run" value="1">
      <select name="d" title="Perubahan bobot"><?php foreach ([0.02, 0.05, 0.10] as $o): ?><option value="<?= $o ?>" <?= $d == $o ? 'selected' : '' ?>>Perubahan bobot: &plusmn;<?= f($o, 2) ?></option><?php endforeach; ?></select>
      <button class="btn p">Jalankan <?= 2 * count($K) ?> Skenario</button></form>
  <?php endif; ?>
</div>
<?php if ($pesan): ?><div class="ok"><?= e($pesan) ?></div><?php endif; ?>
<?php if ($err): ?><div class="er"><?= e($err) ?></div><?php endif; ?>

<?php if ($page == 'kelola'): ?>
<div class="grid">
  <div class="card"><div class="ch"><div><h3>Alternatif (DBMS)</h3><p>Kandidat perangkat lunak basis data yang dievaluasi.</p></div>
    <button class="btn p s" onclick="openA({id:'',kode:'',nama:'',jenis:'RDBMS'})">+ Tambah<span class="dk"> Alternatif</span></button></div>
    <table class="rl alt"><tr class="hd"><th>Kode</th><th>Nama DBMS</th><th>Jenis</th><th>Aksi</th></tr>
    <?php foreach ($A as $a): ?><tr><td class="cd"><b><?= e($a['kode']) ?></b></td><td class="nm"><?= e($a['nama']) ?></td><td class="jn"><?= e($a['jenis']) ?></td>
      <td class="ak" style="white-space:nowrap"><button class="btn s ib" aria-label="Ubah" data-a="<?= e(json_encode($a)) ?>" onclick="openA(JSON.parse(this.dataset.a))"><?= $icoEdit ?><span>Ubah</span></button>
      <form method="post" style="display:inline" onsubmit="return confirm('Hapus alternatif ini?')"><input type="hidden" name="aksi" value="hapus_alt"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn d s ib" aria-label="Hapus"><?= $icoDel ?><span>Hapus</span></button></form></td></tr>
    <?php endforeach; ?></table>
  </div>
  <div class="card"><div class="ch"><div><h3>Kriteria</h3><p>Parameter penilaian beserta sifat Benefit atau Cost.</p></div>
    <button class="btn p s" onclick="document.getElementById('dk').showModal()">+ Tambah<span class="dk"> Kriteria</span></button></div>
    <table class="rl krit"><tr class="hd"><th>Kode</th><th>Nama</th><th>Jenis</th><th>Satuan</th></tr>
    <?php foreach ($K as $k): ?><tr><td class="cd"><b><?= e($k['kode']) ?></b></td><td class="nm"><?= e($k['nama']) ?></td>
      <td class="jn"><span class="tag <?= $k['jenis'] == 'cost' ? 'c' : '' ?>"><?= ucfirst($k['jenis']) ?></span></td><td class="st"><?= e($k['satuan']) ?></td></tr>
    <?php endforeach; ?></table>
  </div>
</div>
<div class="card"><div class="ch" style="flex-wrap:wrap"><div><h3>Impor dan Ekspor Data</h3><p>Unggah data alternatif dan kriteria secara massal atau unduh berkas cadangan dalam format CSV.</p></div>
  <span><a class="btn" href="?dl=template">Unduh Template CSV</a> <a class="btn p" href="?dl=data">Ekspor Data</a></span></div>
  <form method="post" enctype="multipart/form-data" id="fi"><input type="hidden" name="aksi" value="impor">
  <label class="drop" id="dz"><b>Seret file CSV ke sini</b>Atau klik untuk memilih berkas (.csv) dari perangkat Anda.<input type="file" name="f" accept=".csv" hidden></label></form>
</div>
<dialog id="da"><form method="post"><input type="hidden" name="aksi" value="simpan_alt"><input type="hidden" name="id" id="ai">
  <h3 style="margin-top:0">Alternatif DBMS</h3>
  <label>Kode<input name="kode" id="ak" required></label><label>Nama DBMS<input name="nama" id="an" required></label>
  <label>Jenis<input name="jenis" id="aj" list="jl" required><datalist id="jl"><option>RDBMS<option>ORDBMS<option>Embedded RDBMS<option>NoSQL</datalist></label>
  <div class="bot"><button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button><button class="btn p">Simpan</button></div></form></dialog>
<dialog id="dk"><form method="post"><input type="hidden" name="aksi" value="tambah_krit">
  <h3 style="margin-top:0">Tambah Kriteria</h3>
  <label>Kode<input name="kode" required></label><label>Nama kriteria<input name="nama" required></label>
  <label>Sifat<select name="jenis"><option value="benefit">Benefit</option><option value="cost">Cost</option></select></label>
  <label>Satuan<input name="satuan" placeholder="skor 1-5, MB, menit" required></label>
  <div class="bot"><button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button><button class="btn p">Simpan</button></div></form></dialog>
<script>
function openA(a){ai.value=a.id;ak.value=a.kode;an.value=a.nama;aj.value=a.jenis;da.showModal()}
const dz=document.getElementById('dz'),inp=dz.querySelector('input'),fi=document.getElementById('fi');
inp.onchange=()=>fi.submit();
['dragover','dragenter'].forEach(v=>dz.addEventListener(v,x=>{x.preventDefault();dz.classList.add('over')}));
['dragleave','drop'].forEach(v=>dz.addEventListener(v,()=>dz.classList.remove('over')));
dz.addEventListener('drop',x=>{x.preventDefault();inp.files=x.dataTransfer.files;fi.submit()});
</script>

<?php elseif ($page == 'bobot'): $tot = array_sum(array_column($K, 'bobot')); ?>
<form method="post" class="card"><input type="hidden" name="aksi" value="bobot">
  <div class="ch"><div><h3>Pengaturan Bobot Kriteria (C1-C<?= count($K) ?>)</h3><p>Sesuaikan nilai bobot melalui kolom angka atau penggeser, lalu pilih sifat Benefit atau Cost.</p></div><span class="pill"><?= count($K) ?> Kriteria Aktif</span></div>
  <table class="rl bob"><tr class="hd"><th>Kriteria</th><th>Bobot</th><th style="width:34%">Proporsi (0,00 - 1,00)</th><th>Sifat Kriteria</th></tr>
  <?php foreach ($K as $k): $id = $k['id']; ?><tr><td class="bn"><b><?= e($k['kode']) ?></b> &nbsp;<?= e($k['nama']) ?><br><small style="color:var(--mu)">Satuan: <?= e($k['satuan']) ?></small></td>
    <td class="bw"><input class="n bw" type="number" step="0.01" min="0" max="1" name="w[<?= $id ?>]" value="<?= dot($k['bobot']) ?>" oninput="ubah(this,1)"></td>
    <td class="br"><input type="range" class="rg" min="0" max="1" step="0.01" value="<?= dot($k['bobot']) ?>" oninput="ubah(this,0)"></td>
    <td class="bs"><span class="seg"><label><input type="radio" name="j[<?= $id ?>]" value="benefit" <?= $k['jenis'] == 'benefit' ? 'checked' : '' ?>><span>Benefit</span></label><label><input type="radio" name="j[<?= $id ?>]" value="cost" <?= $k['jenis'] == 'cost' ? 'checked' : '' ?>><span>Cost</span></label></span></td></tr>
  <?php endforeach; ?></table>
  <div class="bot" style="margin-top:18px;border-top:1px solid var(--bd);padding-top:14px"><div>Total bobot: <b id="tot"></b> <span id="st" class="tag"></span></div>
    <button class="btn p" id="sv">Simpan dan Lanjut ke Penilaian &rarr;</button></div>
</form>
<script>
function ubah(el,n){const tr=el.closest('tr');(n?tr.querySelector('.rg'):tr.querySelector('input.bw')).value=el.value;tot()}
function tot(){let s=0;document.querySelectorAll('input.bw').forEach(i=>s+=parseFloat(i.value)||0);
const o=Math.abs(s-1)<0.001;tot_.textContent=s.toFixed(2).replace('.',',');st.textContent=o?'Valid':'Total bobot harus 1,00';st.className='tag'+(o?'':' r');sv.disabled=!o}
const tot_=document.getElementById('tot');tot();
</script>

<?php elseif ($page == 'nilai'): ?>
<form method="post" class="card" id="fn"><input type="hidden" name="aksi" value="nilai">
  <div class="bot" style="margin-bottom:12px"><span class="pill" style="white-space:normal">C1-C4 diisi skor 1-5, C5 dan C6 diisi angka lebih besar dari 0</span><b id="bad" style="color:var(--red);font-size:12px"></b></div>
  <div class="tw"><table class="stk"><tr><th>Alternatif (DBMS)<br><small>Kode &amp; Nama</small></th>
  <?php foreach ($K as $k): $skor = str_starts_with($k['satuan'], 'skor'); ?><th style="text-align:center"><?= e($k['kode']) ?><br><?= e($k['nama']) ?><?= $skor ? '' : ' (' . e($k['satuan']) . ')' ?><br><span class="tag <?= $k['jenis'] == 'cost' ? 'c' : '' ?>"><?= ucfirst($k['jenis']) ?></span></th><?php endforeach; ?></tr>
  <?php foreach ($A as $a): ?><tr data-a="<?= e($a['kode']) ?>"><td style="white-space:nowrap"><b><?= e($a['kode']) ?></b> <?= e($a['nama']) ?></td>
    <?php foreach ($K as $k): ?><td style="text-align:center"><input class="n" type="number" step="any" inputmode="decimal" data-skor="<?= str_starts_with($k['satuan'], 'skor') ? 1 : 0 ?>" name="n[<?= $a['id'] ?>][<?= $k['id'] ?>]" value="<?= e(($N[$a['id']][$k['id']] ?? 0) + 0) ?>" oninput="cek()"></td><?php endforeach; ?></tr>
  <?php endforeach; ?></table></div>
  <div class="bot" style="margin-top:16px"><span><label class="btn">Muat dari CSV<input type="file" id="csv" accept=".csv" hidden></label></span><button class="btn p" id="hit">Hitung</button></div>
</form>
<script>
function cek(){let b=0;document.querySelectorAll('#fn input.n').forEach(i=>{const v=parseFloat(i.value),bad=i.dataset.skor=='1'?!(v>=1&&v<=5):!(v>0);
i.classList.toggle('bad',bad);i.title=bad?(i.dataset.skor=='1'?'Nilai harus 1-5':'Nilai harus lebih dari 0'):'';b+=bad});
document.getElementById('bad').textContent=b?b+' sel perlu diperbaiki':'';document.getElementById('hit').disabled=b>0}
document.getElementById('csv').onchange=ev=>{const r=new FileReader();r.onload=()=>{r.result.split(/\r?\n/).forEach(l=>{const c=l.split(/[,;]/).map(x=>x.trim().replace(/^\uFEFF/,''));
const tr=document.querySelector('tr[data-a="'+c[0]+'"]');if(tr)tr.querySelectorAll('input.n').forEach((i,n)=>{if(c[n+1]!==undefined&&c[n+1]!=='')i.value=c[n+1]})});cek()};r.readAsText(ev.target.files[0])};
cek();
</script>

<?php elseif ($page == 'hasil'): [$V, $R] = saw($A, $K, $N); $ids = array_keys($V); $by = array_column($A, null, 'id'); ?>
<?php if ($V): $top = $by[$ids[0]]; ?>
<div class="hero"><i><?= $ico ?></i><div><small>Hasil Evaluasi Metode SAW</small><br><b>Rekomendasi teratas: <?= e($top['nama']) ?> (V = <?= f($V[$ids[0]]) ?>)</b></div><span class="pill">Peringkat #1</span></div>
<div class="card"><div class="ch"><div><h3>Peringkat</h3><p>Urutan alternatif dari nilai preferensi (V) tertinggi ke terendah.</p></div><span class="tag"><?= count($A) ?> Alternatif</span></div>
  <div class="tw"><table><tr><th>Peringkat</th><th>Alternatif</th><th>Nilai V</th><th style="width:35%;min-width:110px">Grafik Skor V</th></tr>
  <?php foreach ($ids as $i => $id): ?><tr class="<?= $i == 0 ? 'top' : '' ?>"><td><?= $i + 1 ?></td><td><?= e($by[$id]['nama']) ?></td><td><?= f($V[$id]) ?></td>
    <td><div class="trk"><div class="bar <?= $i == 0 ? 't' : '' ?>" style="width:<?= round($V[$id] * 100) ?>%"></div></div></td></tr><?php endforeach; ?></table></div></div>
<?php if (count($ids) > 1 && $V[$ids[0]] - $V[$ids[1]] < 0.03): ?><div class="wr">Selisih nilai dua alternatif berdekatan sangat kecil (kurang dari 0,03). Disarankan dibahas bersama sebelum keputusan.</div><?php endif; ?>
<details class="card" open><summary><span><b>Matriks Ternormalisasi</b><br><small style="color:var(--mu)">Benefit: r = x / max, Cost: r = min / x</small></span><span>&#8963;</span></summary>
  <div class="tw"><table style="margin-top:10px"><tr><th>Alternatif</th><?php foreach ($K as $k): ?><th><?= e($k['kode']) ?> (<?= f($k['bobot'], 2) ?>)</th><?php endforeach; ?></tr>
  <?php foreach ($A as $a): ?><tr><td style="white-space:nowrap"><b><?= e($a['kode']) ?></b> <?= e($a['nama']) ?></td><?php foreach ($K as $k): ?><td><?= f($R[$a['id']][$k['id']]) ?></td><?php endforeach; ?></tr><?php endforeach; ?></table></div></details>
<details class="card" open><summary><span><b>Contoh Perhitungan <?= e($top['kode']) ?> <?= e($top['nama']) ?></b><br><small style="color:var(--mu)">Penjumlahan hasil perkalian bobot kriteria (w) dengan nilai ternormalisasi (r).</small></span><span>&#8963;</span></summary>
  <div class="card" style="margin:12px 0 0;background:var(--bg);overflow-wrap:anywhere">V = <?= implode(' + ', array_map(fn($k) => f($k['bobot'] * $R[$top['id']][$k['id']]), $K)) ?> = <b><?= f($V[$ids[0]]) ?></b></div>
  <div class="calc"><?php foreach ($K as $k): ?><div><?= e($k['kode']) ?> (<?= f($k['bobot'], 2) ?> &times; <?= f($R[$top['id']][$k['id']]) ?>)<b><?= f($k['bobot'] * $R[$top['id']][$k['id']]) ?></b></div><?php endforeach; ?></div></details>
<?php else: ?><div class="card">Belum ada data. Tambahkan alternatif di menu Kelola Data.</div><?php endif; ?>

<?php elseif ($page == 'sensitivitas'):
  $by = array_column($A, null, 'id'); [$base] = saw($A, $K, $N); $bi = array_keys($base);
  $nm = fn($ids, $i) => isset($ids[$i]) ? $by[$ids[$i]]['nama'] : '-';
  $cell = function ($ids, $i) use ($bi, $by, $nm) { $n = $nm($ids, $i); if (($ids[$i] ?? 0) != ($bi[$i] ?? 0)) $n .= ' (tukar dg ' . $nm($bi, $i) . ')'; return $n; };
  $rows = []; $beda = 0; $s1 = $s2 = true;
  if (isset($_GET['run'])) foreach ($K as $k) foreach ([['naik', $d], ['turun', -$d]] as [$lb, $dd]) {
    $W = []; foreach ($K as $x) $W[$x['id']] = (float)$x['bobot'];
    $W[$k['id']] = max(0, $W[$k['id']] + $dd); $s = array_sum($W) ?: 1;
    foreach ($W as $i => $w) $W[$i] = $w / $s;
    [$v] = saw($A, $K, $N, $W); $ids = array_keys($v);
    $ubah = array_slice($ids, 0, 3) !== array_slice($bi, 0, 3); $beda += $ubah;
    $s1 = $s1 && ($ids[0] ?? 0) == ($bi[0] ?? 0); $s2 = $s2 && ($ids[1] ?? 0) == ($bi[1] ?? 0);
    $rows[] = [$k['kode'] . ' ' . $lb, $nm($ids, 0), $nm($ids, 1), $cell($ids, 2), $ubah];
  }
?>
<?php if ($rows): ?>
<div class="hero"><i><?= $ico ?></i><div><b><?= $s1 && $s2 ? e($nm($bi, 0)) . ' tetap peringkat 1 dan ' . e($nm($bi, 1)) . ' tetap peringkat 2 di semua skenario.' : 'Peringkat teratas berubah pada sebagian skenario.' ?></b><br>
  <small><?= count($rows) - $beda ?> dari <?= count($rows) ?> skenario identik dengan peringkat awal; <?= $beda ?> skenario mengubah tiga besar.</small></div><span class="pill"><?= count($rows) ?> Skenario Diuji</span></div>
<div class="card"><div class="ch" style="flex-wrap:wrap"><div><h3>Hasil Simulasi <?= count($rows) ?> Skenario</h3><p>Perbandingan tiga besar peringkat pada setiap skenario kenaikan dan penurunan bobot.</p></div>
  <small style="color:var(--mu)">Peringkat awal: <?= e($nm($bi, 0)) ?>, <?= e($nm($bi, 1)) ?>, <?= e($nm($bi, 2)) ?></small></div>
  <div class="tw"><table><tr><th>Skenario</th><th>Peringkat 1</th><th>Peringkat 2</th><th>Peringkat 3</th><th>Berubah?</th></tr>
  <?php foreach ($rows as $r): ?><tr style="<?= $r[4] ? 'background:var(--am)' : '' ?>"><td style="white-space:nowrap"><?= e($r[0]) ?></td><td><?= e($r[1]) ?></td><td><?= e($r[2]) ?></td><td><?= e($r[3]) ?></td>
    <td><span class="tag <?= $r[4] ? 'c' : '' ?>"><?= $r[4] ? 'Ya' : 'Tidak' ?></span></td></tr><?php endforeach; ?></table></div></div>
<?php else: ?><div class="card">Klik <b>Jalankan <?= 2 * count($K) ?> Skenario</b> untuk menguji kestabilan peringkat.</div><?php endif; ?>
<?php endif; ?>
</main>
<div class="mfoot"><b>Kelompok 1 Kelas C</b> &middot; Semester Ganjil 2026</div>
<nav class="bnav" aria-label="Navigasi utama">
  <?php foreach ($menu as $k => $v): ?><a href="?page=<?= $k ?>" class="<?= $page == $k ? 'on' : '' ?>"><span class="pl"><?= $svg($navIco[$k], 20) ?></span><?= $menuPendek[$k] ?></a><?php endforeach; ?>
</nav>
</body></html>
