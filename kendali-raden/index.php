<?php
declare(strict_types=1);
session_start();
require_once dirname(__DIR__) . '/sambungan_brankas.php';
$pdo = buka_brankas_data();

$SANDI_KENDALI = 'keratonuim';
if (empty($_SESSION['csrf_raden'])) {
    $_SESSION['csrf_raden'] = bin2hex(random_bytes(16));
}

if (isset($_GET['keluar'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$pesan_status = '';
$tipe_alert = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_login'])) {
    if (hash_equals($SANDI_KENDALI, trim((string)($_POST['kata_sandi'] ?? '')))) {
        $_SESSION['akses_kendali_raden'] = true;
        catat_log_kendali($pdo, 'Login pengelola berhasil');
        header('Location: index.php');
        exit;
    } else {
        $pesan_status = 'Kata sandi pengelola tidak sesuai.';
        $tipe_alert = 'danger';
    }
}

$sudah_masuk = !empty($_SESSION['akses_kendali_raden']);

if ($sudah_masuk && isset($_GET['ekspor_sql'])) {
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="cadangan_raden_uim_' . date('Ymd_His') . '.sql"');
    $out = "-- Cadangan Basis Data R. ADI PRANATA SETIAWAN\n-- Waktu: " . date('Y-m-d H:i:s') . "\n\n";
    foreach (['arsip_pusaka_karya', 'profil_akademik', 'pengaturan_visual_menu', 'pengaturan_sistem'] as $tbl) {
        try {
            $rows = $pdo->query("SELECT * FROM `{$tbl}`")->fetchAll();
            $out .= "-- Tabel: {$tbl} (" . count($rows) . " baris)\n";
            foreach ($rows as $r) {
                $cols = implode('`, `', array_keys($r));
                $vals = implode(', ', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($r)));
                $out .= "REPLACE INTO `{$tbl}` (`{$cols}`) VALUES ({$vals});\n";
            }
            $out .= "\n";
        } catch (Throwable $e) {}
    }
    catat_log_kendali($pdo, 'Mengunduh cadangan database SQL');
    echo $out;
    exit;
}

if ($sudah_masuk && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token_valid = hash_equals($_SESSION['csrf_raden'], (string)($_POST['csrf_token'] ?? ''));
    if (!$token_valid) {
        $pesan_status = 'Token sesi tidak valid. Silakan muat ulang halaman.';
        $tipe_alert = 'danger';
    } else {
        $dir_media = dirname(__DIR__) . '/pusaka-media/';
        $dir_dok = dirname(__DIR__) . '/pusaka-dokumen/';
        if (!is_dir($dir_media)) mkdir($dir_media, 0755, true);
        if (!is_dir($dir_dok)) mkdir($dir_dok, 0755, true);

        if (isset($_POST['unggah_karya'])) {
            $pilar = $_POST['pilar_babad'] ?? 'perkuliahan';
            $kat = trim($_POST['kategori_karya'] ?? 'Proyek Aplikasi');
            $tahun = trim($_POST['tahun_akademik'] ?? date('Y'));
            $judul = trim($_POST['judul_karya'] ?? '');
            $ringkasan = trim($_POST['ringkasan_karya'] ?? '');
            $stack = trim($_POST['teknologi_stack'] ?? 'PHP 8, MariaDB (phpMyAdmin), Bootstrap 5.3.3');
            $demo = trim($_POST['tautan_demo'] ?? '');
            $github = trim($_POST['tautan_github'] ?? '');
            $sampul = trim($_POST['url_sampul'] ?? '');
            $berkas = '';

            if (!empty($_FILES['file_sampul']['name']) && $_FILES['file_sampul']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['file_sampul']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $nama_baru = 'sampul_' . time() . '_' . random_int(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['file_sampul']['tmp_name'], $dir_media . $nama_baru)) {
                        $sampul = 'pusaka-media/' . $nama_baru;
                    }
                }
            }
            if (!empty($_FILES['file_dokumen']['name']) && $_FILES['file_dokumen']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['file_dokumen']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['pdf', 'doc', 'docx', 'zip', 'pptx', 'xlsx'], true)) {
                    $nama_baru = 'dok_' . time() . '_' . random_int(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['file_dokumen']['tmp_name'], $dir_dok . $nama_baru)) {
                        $berkas = 'pusaka-dokumen/' . $nama_baru;
                    }
                }
            }

            if ($judul !== '' && $ringkasan !== '') {
                $sql = "INSERT INTO arsip_pusaka_karya (pilar_babad, kategori_karya, tahun_akademik, judul_karya, ringkasan_karya, teknologi_stack, sampul_gambar, berkas_dokumen, tautan_demo, tautan_github, jumlah_dilihat, jumlah_unduh, jumlah_apresiasi)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, 0)";
                $pdo->prepare($sql)->execute([$pilar, $kat, $tahun, $judul, $ringkasan, $stack, $sampul, $berkas ?: null, $demo ?: null, $github ?: null]);
                catat_log_kendali($pdo, 'Menambahkan karya: ' . mb_strimwidth($judul, 0, 60, '...'));
                $pesan_status = 'Arsip karya baru berhasil disimpan ke server.';
            }
        }

        if (isset($_POST['simpan_edit_karya'])) {
            $id_edit = (int)($_POST['id_pusaka'] ?? 0);
            $pilar = $_POST['pilar_babad'] ?? 'perkuliahan';
            $kat = trim($_POST['kategori_karya'] ?? 'Proyek Aplikasi');
            $tahun = trim($_POST['tahun_akademik'] ?? date('Y'));
            $judul = trim($_POST['judul_karya'] ?? '');
            $ringkasan = trim($_POST['ringkasan_karya'] ?? '');
            $stack = trim($_POST['teknologi_stack'] ?? '');
            $demo = trim($_POST['tautan_demo'] ?? '');
            $github = trim($_POST['tautan_github'] ?? '');

            $lama = $pdo->prepare("SELECT sampul_gambar, berkas_dokumen FROM arsip_pusaka_karya WHERE id_pusaka = ?");
            $lama->execute([$id_edit]);
            $row_lama = $lama->fetch() ?: [];
            $sampul = (string)($row_lama['sampul_gambar'] ?? '');
            $berkas = (string)($row_lama['berkas_dokumen'] ?? '');

            if (!empty($_FILES['edit_sampul']['name']) && $_FILES['edit_sampul']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['edit_sampul']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $nama_baru = 'sampul_' . time() . '_' . random_int(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['edit_sampul']['tmp_name'], $dir_media . $nama_baru)) {
                        $sampul = 'pusaka-media/' . $nama_baru;
                    }
                }
            }

            if (!empty($_FILES['edit_dokumen']['name']) && $_FILES['edit_dokumen']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['edit_dokumen']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['pdf', 'doc', 'docx', 'zip', 'pptx', 'xlsx'], true)) {
                    $nama_baru = 'dok_' . time() . '_' . random_int(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['edit_dokumen']['tmp_name'], $dir_dok . $nama_baru)) {
                        $berkas = 'pusaka-dokumen/' . $nama_baru;
                    }
                }
            }

            $sql = "UPDATE arsip_pusaka_karya SET pilar_babad=?, kategori_karya=?, tahun_akademik=?, judul_karya=?, ringkasan_karya=?, teknologi_stack=?, sampul_gambar=?, berkas_dokumen=?, tautan_demo=?, tautan_github=? WHERE id_pusaka=?";
            $pdo->prepare($sql)->execute([$pilar, $kat, $tahun, $judul, $ringkasan, $stack, $sampul, $berkas ?: null, $demo ?: null, $github ?: null, $id_edit]);
            catat_log_kendali($pdo, 'Menyunting arsip #' . $id_edit);
            $pesan_status = 'Perubahan pada arsip #' . $id_edit . ' berhasil disimpan.';
        }

        if (isset($_POST['hapus_karya'])) {
            $id_hapus = (int)($_POST['id_pusaka'] ?? 0);
            $pdo->prepare("DELETE FROM arsip_pusaka_karya WHERE id_pusaka = ?")->execute([$id_hapus]);
            catat_log_kendali($pdo, 'Menghapus arsip #' . $id_hapus);
            $pesan_status = 'Arsip #' . $id_hapus . ' telah dihapus.';
            $tipe_alert = 'warning';
        }

        if (isset($_POST['simpan_banner_menu'])) {
            $kode_menu = $_POST['kode_menu'] ?? 'perkuliahan';
            $j_banner = trim($_POST['judul_banner'] ?? '');
            $s_banner = trim($_POST['subjudul_banner'] ?? '');
            $cek = $pdo->prepare("SELECT gambar_banner FROM pengaturan_visual_menu WHERE kode_menu = ?");
            $cek->execute([$kode_menu]);
            $g_banner = (string)$cek->fetchColumn();

            if (!empty($_FILES['file_banner_menu']['name']) && $_FILES['file_banner_menu']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['file_banner_menu']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $nama_baru = 'banner_' . $kode_menu . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['file_banner_menu']['tmp_name'], $dir_media . $nama_baru)) {
                        $g_banner = 'pusaka-media/' . $nama_baru;
                    }
                }
            }
            $pdo->prepare("REPLACE INTO pengaturan_visual_menu (kode_menu, judul_banner, subjudul_banner, gambar_banner) VALUES (?, ?, ?, ?)")
                ->execute([$kode_menu, $j_banner, $s_banner, $g_banner]);
            catat_log_kendali($pdo, 'Memperbarui banner menu ' . strtoupper($kode_menu));
            $pesan_status = 'Banner menu ' . strtoupper($kode_menu) . ' berhasil diperbarui.';
        }

        if (isset($_POST['simpan_profil'])) {
            $kolom_profil = $pdo->query("SHOW COLUMNS FROM profil_akademik")->fetchAll(PDO::FETCH_COLUMN);
            $set_parts = [];
            $params = [];
            $peta = [
                'nama_lengkap' => $_POST['nama_lengkap'] ?? '',
                'nama_gelar' => $_POST['nama_lengkap'] ?? '',
                'afiliasi' => $_POST['afiliasi'] ?? '',
                'status_akademik' => $_POST['afiliasi'] ?? '',
                'kutipan_utama' => $_POST['kutipan_utama'] ?? '',
                'kutipan_banner' => $_POST['kutipan_utama'] ?? '',
                'riwayat_kompetensi' => $_POST['riwayat_kompetensi'] ?? '',
                'daftar_riwayat' => $_POST['riwayat_kompetensi'] ?? '',
                'biografi_singkat' => $_POST['biografi_singkat'] ?? '',
                'narasi_biografi' => $_POST['biografi_singkat'] ?? '',
            ];
            foreach ($peta as $col => $val) {
                if (in_array($col, $kolom_profil, true)) {
                    $set_parts[] = "`{$col}` = ?";
                    $params[] = trim($val);
                }
            }
            if (!empty($_FILES['foto_profil_baru']['name']) && $_FILES['foto_profil_baru']['error'] === UPLOAD_ERR_OK && in_array('foto_profil', $kolom_profil, true)) {
                $ext = strtolower(pathinfo($_FILES['foto_profil_baru']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $nama_baru = 'profil_raden_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['foto_profil_baru']['tmp_name'], $dir_media . $nama_baru)) {
                        $set_parts[] = "`foto_profil` = ?";
                        $params[] = 'pusaka-media/' . $nama_baru;
                    }
                }
            }
            if (!empty($set_parts)) {
                $pdo->prepare("UPDATE profil_akademik SET " . implode(', ', $set_parts))->execute($params);
            }

            if (!empty($_FILES['foto_eyang_berdua_baru']['name']) && $_FILES['foto_eyang_berdua_baru']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto_eyang_berdua_baru']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $nama_baru = 'eyang_kakung_eyang_ayu_putri.' . $ext;
                    if (move_uploaded_file($_FILES['foto_eyang_berdua_baru']['tmp_name'], $dir_media . $nama_baru)) {
                        $pdo->prepare("REPLACE INTO pengaturan_sistem (kunci, nilai) VALUES ('foto_eyang_berdua', ?)")
                            ->execute(['pusaka-media/' . $nama_baru]);
                    }
                }
            }

            if (!empty($_FILES['foto_kuburan_eyang_baru']['name']) && $_FILES['foto_kuburan_eyang_baru']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto_kuburan_eyang_baru']['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    $nama_baru = 'kuburan_eyang_kakung_r_soekarno.' . $ext;
                    if (move_uploaded_file($_FILES['foto_kuburan_eyang_baru']['tmp_name'], $dir_media . $nama_baru)) {
                        $pdo->prepare("REPLACE INTO pengaturan_sistem (kunci, nilai) VALUES ('foto_kuburan_eyang', ?)")
                            ->execute(['pusaka-media/' . $nama_baru]);
                    }
                }
            }

            catat_log_kendali($pdo, 'Memperbarui profil & dokumentasi trah leluhur');
            $pesan_status = 'Profil akademik dan dokumentasi Trah Keraton Kerajaan Tulungagung berhasil diperbarui.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Kendali — R. ADI PRANATA SETIAWAN</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: var(--bs-tertiary-bg); }
        h1, h2, h3, h4, h5, .font-heading { font-family: 'Lora', serif; }
        .navbar-custom { background-color: #0f172a; border-bottom: 3px solid #d97706; }
        .card-clean {
            background-color: var(--bs-body-bg);
            border: 1px solid var(--bs-border-color);
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
        }
    </style>
</head>
<body>

<?php if (!$sudah_masuk): ?>
    <div class="container min-vh-100 d-flex flex-column justify-content-center align-items-center py-4">
        <div class="card-clean p-4 p-sm-5 w-100" style="max-width: 420px;">
            <div class="text-center mb-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-warning-subtle text-warning-emphasis mb-3" style="width:56px;height:56px;">
                    <i class="bi bi-shield-lock fs-3"></i>
                </span>
                <h1 class="h4 fw-bold mb-1">Otentikasi Pengelola</h1>
                <p class="small text-body-secondary mb-0">R. ADI PRANATA SETIAWAN</p>
            </div>

            <?php if ($pesan_status): ?>
                <div class="alert alert-<?= $tipe_alert ?> small py-2"><?= htmlspecialchars($pesan_status) ?></div>
            <?php endif; ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Pengelola</label>
                    <div class="input-group">
                        <input type="password" name="kata_sandi" id="inputSandiLogin" class="form-control" placeholder="Masukkan kata sandi..." required autofocus>
                        <button class="btn btn-outline-secondary" type="button" onclick="toggleSandi()"><i class="bi bi-eye" id="ikonMata"></i></button>
                    </div>
                </div>
                <button type="submit" name="aksi_login" class="btn btn-warning fw-semibold w-100 mb-3">
                    Masuk Ruang Kendali
                </button>
                <div class="text-center">
                    <a href="../index.php" class="small text-body-secondary text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Website</a>
                </div>
            </form>
        </div>
    </div>
    <script>
    function toggleSandi() {
        const inp = document.getElementById('inputSandiLogin');
        const ico = document.getElementById('ikonMata');
        inp.type = inp.type === 'password' ? 'text' : 'password';
        ico.className = inp.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    }
    </script>
<?php else:
    $semua_karya = $pdo->query("SELECT * FROM arsip_pusaka_karya ORDER BY id_pusaka ASC")->fetchAll();
    $profil_raw = $pdo->query("SELECT * FROM profil_akademik LIMIT 1")->fetch() ?: [];
    $log_terbaru = $pdo->query("SELECT * FROM log_aktivitas_kendali ORDER BY id_log DESC LIMIT 12")->fetchAll();
    $total_unduh = array_sum(array_column($semua_karya, 'jumlah_unduh'));
    $total_apr = array_sum(array_column($semua_karya, 'jumlah_apresiasi'));
    $total_riset = count(array_filter($semua_karya, fn($r) => ($r['pilar_babad'] ?? '') === 'penelitian'));
    $pilihan_stack = ['PHP 8 (PDO)', 'MariaDB (phpMyAdmin)', 'JavaScript', 'HTML', 'CSS', 'Bootstrap 5', 'Chart.js', 'SAW & OBE'];
?>
    <nav class="navbar navbar-dark navbar-custom py-3">
        <div class="container">
            <span class="navbar-brand fw-bold small mb-0">RUANG KENDALI — R. ADI PRANATA SETIAWAN</span>
            <div class="d-flex flex-wrap gap-2">
                <a href="?ekspor_sql=1" class="btn btn-sm btn-outline-warning"><i class="bi bi-database-down me-1"></i>Cadangan SQL</a>
                <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-light">Lihat Website</a>
                <a href="?keluar=1" class="btn btn-sm btn-danger">Keluar</a>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <?php if ($pesan_status): ?>
            <div class="alert alert-<?= $tipe_alert ?>"><?= htmlspecialchars($pesan_status) ?></div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="card-clean p-3">
                    <div class="small text-body-secondary">Total Karya</div>
                    <div class="fs-3 fw-bold"><?= count($semua_karya) ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-clean p-3">
                    <div class="small text-body-secondary">Jurnal SINTA 1</div>
                    <div class="fs-3 fw-bold text-warning-emphasis"><?= $total_riset ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-clean p-3">
                    <div class="small text-body-secondary">Total Unduhan</div>
                    <div class="fs-3 fw-bold text-primary"><?= $total_unduh ?></div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="card-clean p-3">
                    <div class="small text-body-secondary">Apresiasi Publik</div>
                    <div class="fs-3 fw-bold text-danger"><?= $total_apr ?></div>
                </div>
            </div>
        </div>

        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item"><button class="nav-link active fw-semibold" data-bs-toggle="tab" data-bs-target="#tabUnggah" type="button">Unggah Karya</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabKelola" type="button">Kelola Arsip (<?= count($semua_karya) ?>)</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabBanner" type="button">Banner Menu</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabProfil" type="button">Profil &amp; Trah Leluhur</button></li>
            <li class="nav-item"><button class="nav-link fw-semibold" data-bs-toggle="tab" data-bs-target="#tabLog" type="button">Log Aktivitas</button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="tabUnggah">
                <div class="card-clean p-4">
                    <h5 class="fw-bold mb-3">Unggah Tugas, Proyek Aplikasi, atau Jurnal Ilmiah</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_raden'] ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Menu Tujuan</label>
                                <select name="pilar_babad" class="form-select">
                                    <option value="perkuliahan">Perkuliahan (Proyek &amp; Tugas)</option>
                                    <option value="penelitian">Penelitian (Jurnal Ilmiah SINTA 1)</option>
                                    <option value="pendidikan">Pendidikan (Kurikulum UIM)</option>
                                    <option value="pengabdian">Pengabdian Masyarakat</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Kategori Luaran</label>
                                <select name="kategori_karya" class="form-select">
                                    <option value="Proyek Aplikasi">Proyek Aplikasi</option>
                                    <option value="Jurnal Ilmiah SINTA 1">Jurnal Ilmiah SINTA 1</option>
                                    <option value="Tugas Harian">Tugas Harian</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Tahun Akademik</label>
                                <input type="text" name="tahun_akademik" class="form-control" value="<?= date('Y') ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Judul Karya</label>
                                <input type="text" name="judul_karya" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Ringkasan / Abstrak</label>
                                <textarea name="ringkasan_karya" rows="3" class="form-control" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Bahasa Pemrograman &amp; Database (Klik Cepat)</label>
                                <input type="text" name="teknologi_stack" id="inpStackBaru" class="form-control mb-2" value="PHP 8 (PDO), MariaDB (phpMyAdmin), Bootstrap 5">
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($pilihan_stack as $st): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="tambahStack('inpStackBaru', '<?= $st ?>')">+ <?= $st ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Unggah Berkas PDF / Dokumen</label>
                                <input type="file" name="file_dokumen" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Unggah Foto Sampul (Dari Galeri HP)</label>
                                <input type="file" name="file_sampul" accept="image/*" class="form-control" onchange="pratinjauGambar(this, 'prevSampul')">
                                <img id="prevSampul" class="img-fluid rounded-2 mt-2 d-none border" style="max-height:130px;">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Atau Tautan Gambar URL (Opsional)</label>
                                <input type="url" name="url_sampul" class="form-control" placeholder="https://...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tautan Demo Aplikasi / Jurnal Online</label>
                                <input type="url" name="tautan_demo" class="form-control" placeholder="http://...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tautan Repositori GitHub</label>
                                <input type="url" name="tautan_github" class="form-control" placeholder="https://github.com/adipranatasetiawan9/...">
                            </div>
                            <div class="col-12">
                                <button type="submit" name="unggah_karya" class="btn btn-warning fw-semibold w-100">Simpan &amp; Publikasikan</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="tab-pane fade" id="tabKelola">
                <div class="card-clean p-4">
                    <h5 class="fw-bold mb-3">Daftar Arsip Tersimpan</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="small">
                                    <th>ID</th>
                                    <th>Menu &amp; Bahasa</th>
                                    <th>Judul</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($semua_karya as $item): ?>
                                <tr>
                                    <td class="small">#<?= (int)$item['id_pusaka'] ?></td>
                                    <td>
                                        <span class="badge text-bg-warning"><?= htmlspecialchars(strtoupper($item['pilar_babad'])) ?></span>
                                        <div class="small text-body-secondary mt-1"><?= htmlspecialchars($item['teknologi_stack'] ?? '') ?></div>
                                    </td>
                                    <td class="fw-semibold small"><?= htmlspecialchars($item['judul_karya']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary me-1"
                                            data-bs-toggle="modal" data-bs-target="#modalEditArsip"
                                            data-id="<?= (int)$item['id_pusaka'] ?>"
                                            data-pilar="<?= htmlspecialchars($item['pilar_babad']) ?>"
                                            data-kat="<?= htmlspecialchars($item['kategori_karya'] ?? '') ?>"
                                            data-tahun="<?= htmlspecialchars($item['tahun_akademik']) ?>"
                                            data-judul="<?= htmlspecialchars($item['judul_karya']) ?>"
                                            data-ringkasan="<?= htmlspecialchars($item['ringkasan_karya']) ?>"
                                            data-stack="<?= htmlspecialchars($item['teknologi_stack'] ?? '') ?>"
                                            data-demo="<?= htmlspecialchars($item['tautan_demo'] ?? '') ?>"
                                            data-github="<?= htmlspecialchars($item['tautan_github'] ?? '') ?>">
                                            Edit
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Hapus arsip ini?');">
                                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_raden'] ?>">
                                            <input type="hidden" name="id_pusaka" value="<?= (int)$item['id_pusaka'] ?>">
                                            <button type="submit" name="hapus_karya" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade" id="tabBanner">
                <div class="card-clean p-4">
                    <h5 class="fw-bold mb-3">Ubah Gambar &amp; Judul Header per Menu</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_raden'] ?>">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">Pilih Menu</label>
                                <select name="kode_menu" class="form-select">
                                    <option value="pendidikan">Pendidikan</option>
                                    <option value="perkuliahan">Perkuliahan</option>
                                    <option value="penelitian">Penelitian (Jurnal SINTA 1)</option>
                                    <option value="pengabdian">Pengabdian</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label small fw-semibold">Judul Header</label>
                                <input type="text" name="judul_banner" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Deskripsi Header</label>
                                <textarea name="subjudul_banner" rows="2" class="form-control" required></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Unggah Gambar Baru (JPG/PNG/WEBP)</label>
                                <input type="file" name="file_banner_menu" accept="image/*" class="form-control">
                            </div>
                            <div class="col-12">
                                <button type="submit" name="simpan_banner_menu" class="btn btn-warning fw-semibold px-4">Simpan Visual Menu</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="tab-pane fade" id="tabProfil">
                <div class="card-clean p-4">
                    <h5 class="fw-bold mb-3">Perbarui Profil &amp; Dokumentasi Trah Keraton Kerajaan Tulungagung</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_raden'] ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap</label>
                                <input type="text" name="nama_lengkap" class="form-control" value="R. ADI PRANATA SETIAWAN">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Unggah Foto Profil Terbaru</label>
                                <input type="file" name="foto_profil_baru" accept="image/*" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Foto Eyang Kakung &amp; Eyang Ayu Putri</label>
                                <input type="file" name="foto_eyang_berdua_baru" accept="image/*" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Foto Kuburan Eyang Kakung R. Soekarno</label>
                                <input type="file" name="foto_kuburan_eyang_baru" accept="image/*" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Status Akademik &amp; Trah</label>
                                <input type="text" name="afiliasi" class="form-control" value="Mahasiswa Program Studi Teknik Informatika — Universitas Islam Madura (UIM) | TRAH Keraton Kerajaan Tulungagung">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Kutipan Utama</label>
                                <textarea name="kutipan_utama" rows="2" class="form-control"><?= htmlspecialchars($profil_raw['kutipan_utama'] ?? $profil_raw['kutipan_banner'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Daftar Riwayat Pendidikan &amp; Kompetensi</label>
                                <textarea name="riwayat_kompetensi" rows="4" class="form-control"><?= htmlspecialchars($profil_raw['riwayat_kompetensi'] ?? $profil_raw['daftar_riwayat'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Narasi Biografi</label>
                                <textarea name="biografi_singkat" rows="3" class="form-control"><?= htmlspecialchars($profil_raw['biografi_singkat'] ?? $profil_raw['narasi_biografi'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="simpan_profil" class="btn btn-warning fw-semibold px-4">Simpan Profil &amp; Foto Trah</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="tab-pane fade" id="tabLog">
                <div class="card-clean p-4">
                    <h5 class="fw-bold mb-3">Catatan Aktivitas Pengelola</h5>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Aktivitas</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($log_terbaru as $lg): ?>
                                <tr>
                                    <td class="text-body-secondary text-nowrap"><?= htmlspecialchars($lg['waktu_catat']) ?></td>
                                    <td><?= htmlspecialchars($lg['aksi_judul']) ?></td>
                                    <td><?= htmlspecialchars($lg['alamat_ip']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <div class="modal fade" id="modalEditArsip" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <form method="POST" enctype="multipart/form-data" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_raden'] ?>">
                <input type="hidden" name="id_pusaka" id="eId">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Arsip Karya</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small">Menu</label>
                            <select name="pilar_babad" id="ePilar" class="form-select">
                                <option value="pendidikan">Pendidikan</option>
                                <option value="perkuliahan">Perkuliahan</option>
                                <option value="penelitian">Penelitian</option>
                                <option value="pengabdian">Pengabdian</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Kategori</label>
                            <input type="text" name="kategori_karya" id="eKat" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Tahun</label>
                            <input type="text" name="tahun_akademik" id="eTahun" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Judul Karya</label>
                            <input type="text" name="judul_karya" id="eJudul" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Ringkasan / Abstrak</label>
                            <textarea name="ringkasan_karya" id="eRingkasan" rows="3" class="form-control" required></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small">Bahasa Pemrograman &amp; Database</label>
                            <input type="text" name="teknologi_stack" id="eStack" class="form-control mb-2">
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($pilihan_stack as $st): ?>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="tambahStack('eStack', '<?= $st ?>')">+ <?= $st ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Ganti Gambar Sampul (Opsional)</label>
                            <input type="file" name="edit_sampul" accept="image/*" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Unggah / Ganti Berkas PDF (Opsional)</label>
                            <input type="file" name="edit_dokumen" accept=".pdf,.doc,.docx,.zip" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Tautan Demo / Sistem</label>
                            <input type="url" name="tautan_demo" id="eDemo" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small">Tautan GitHub</label>
                            <input type="url" name="tautan_github" id="eGithub" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_edit_karya" class="btn btn-warning fw-semibold px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function tambahStack(inputId, nilai) {
        const inp = document.getElementById(inputId);
        const bagian = inp.value.split(',').map(s => s.trim()).filter(Boolean);
        if (!bagian.includes(nilai)) {
            bagian.push(nilai);
            inp.value = bagian.join(', ');
        }
    }
    function pratinjauGambar(input, targetId) {
        const img = document.getElementById(targetId);
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = e => { img.src = e.target.result; img.classList.remove('d-none'); };
            reader.readAsDataURL(input.files[0]);
        }
    }
    document.getElementById('modalEditArsip').addEventListener('show.bs.modal', e => {
        const b = e.relatedTarget;
        document.getElementById('eId').value = b.getAttribute('data-id');
        document.getElementById('ePilar').value = b.getAttribute('data-pilar');
        document.getElementById('eKat').value = b.getAttribute('data-kat');
        document.getElementById('eTahun').value = b.getAttribute('data-tahun');
        document.getElementById('eJudul').value = b.getAttribute('data-judul');
        document.getElementById('eRingkasan').value = b.getAttribute('data-ringkasan');
        document.getElementById('eStack').value = b.getAttribute('data-stack');
        document.getElementById('eDemo').value = b.getAttribute('data-demo');
        document.getElementById('eGithub').value = b.getAttribute('data-github');
    });
    </script>
<?php endif; ?>
</body>
</html>
