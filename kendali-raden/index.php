<?php
session_start();
require_once dirname(__DIR__) . '/sambungan_brankas.php';

$sandi_resmi = 'keratonuim';
$pesan_sistem = '';

if (isset($_GET['keluar'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (isset($_POST['sandi_masuk'])) {
    if ($_POST['sandi_masuk'] === $sandi_resmi) {
        $_SESSION['akses_raden'] = true;
    } else {
        $pesan_sistem = 'Kata sandi ruang kendali tidak sesuai.';
    }
}

$brankas = buka_brankas_data();

// Pembaruan Profil Akademik & Foto Profil
if (!empty($_SESSION['akses_raden']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_profil'])) {
    $nama_lengkap      = trim($_POST['nama_lengkap'] ?? '');
    $subjudul_akademik = trim($_POST['subjudul_akademik'] ?? '');
    $kutipan_gerbang   = trim($_POST['kutipan_gerbang'] ?? '');
    $riwayat           = trim($_POST['riwayat_pendidikan'] ?? '');
    $narasi            = trim($_POST['narasi_profil'] ?? '');

    $profil_lama = $brankas->query("SELECT foto_profil FROM profil_akademik WHERE id_profil = 1")->fetch();
    $foto_profil = $profil_lama['foto_profil'] ?? 'pusaka-media/profil-raden.jpg';

    if (!empty($_FILES['foto_profil_baru']['name']) && $_FILES['foto_profil_baru']['error'] === UPLOAD_ERR_OK) {
        $ekstensi = strtolower(pathinfo($_FILES['foto_profil_baru']['name'], PATHINFO_EXTENSION));
        if (in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $nama_foto = 'profil_raden_' . time() . '.' . $ekstensi;
            $tujuan_foto = dirname(__DIR__) . '/pusaka-media/' . $nama_foto;
            if (move_uploaded_file($_FILES['foto_profil_baru']['tmp_name'], $tujuan_foto)) {
                $foto_profil = 'pusaka-media/' . $nama_foto;
            }
        }
    }

    $stmt_profil = $brankas->prepare(
        "UPDATE profil_akademik SET
            nama_lengkap = :nama,
            subjudul_akademik = :subjudul,
            kutipan_gerbang = :kutipan,
            riwayat_pendidikan = :riwayat,
            narasi_profil = :narasi,
            foto_profil = :foto
         WHERE id_profil = 1"
    );
    $stmt_profil->execute([
        ':nama'     => $nama_lengkap,
        ':subjudul' => $subjudul_akademik,
        ':kutipan'  => $kutipan_gerbang,
        ':riwayat'  => $riwayat,
        ':narasi'   => $narasi,
        ':foto'     => $foto_profil,
    ]);
    $pesan_sistem = 'Profil akademik dan foto profil berhasil diperbarui.';
}

// Simpan Karya Baru atau Pembaruan (Sunting) Karya Lama
if (!empty($_SESSION['akses_raden']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_karya'])) {
    $id_edit  = (int) ($_POST['id_pusaka'] ?? 0);
    $pilar    = $_POST['pilar_babad'] ?? 'perkuliahan';
    $kategori = $_POST['kategori_karya'] ?? 'Proyek Aplikasi';
    $tahun    = trim($_POST['tahun_akademik'] ?? '2026');
    $judul    = trim($_POST['judul_karya'] ?? '');
    $ringkas  = trim($_POST['ringkasan_karya'] ?? '');
    $demo     = trim($_POST['tautan_demo'] ?? '');
    $github   = trim($_POST['tautan_github'] ?? '');
    $sampul   = trim($_POST['sampul_url'] ?? '');

    $data_lama = null;
    if ($id_edit > 0) {
        $cek = $brankas->prepare("SELECT * FROM arsip_pusaka_karya WHERE id_pusaka = :id");
        $cek->execute([':id' => $id_edit]);
        $data_lama = $cek->fetch();
    }

    if ($sampul === '') {
        $sampul = $data_lama['sampul_gambar'] ?? 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=800&q=80';
    }

    if (!empty($_FILES['berkas_gambar']['name']) && $_FILES['berkas_gambar']['error'] === UPLOAD_ERR_OK) {
        $ekstensi = strtolower(pathinfo($_FILES['berkas_gambar']['name'], PATHINFO_EXTENSION));
        if (in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $nama_baru = 'sampul_' . time() . '.' . $ekstensi;
            $tujuan = dirname(__DIR__) . '/pusaka-media/' . $nama_baru;
            if (move_uploaded_file($_FILES['berkas_gambar']['tmp_name'], $tujuan)) {
                $sampul = 'pusaka-media/' . $nama_baru;
            }
        }
    }

    $jalur_dokumen = $data_lama['berkas_dokumen'] ?? null;
    if (!empty($_FILES['berkas_tugas']['name']) && $_FILES['berkas_tugas']['error'] === UPLOAD_ERR_OK) {
        $ekstensi_dok = strtolower(pathinfo($_FILES['berkas_tugas']['name'], PATHINFO_EXTENSION));
        $izin_dokumen = ['pdf', 'doc', 'docx', 'zip', 'rar', 'ppt', 'pptx', 'xls', 'xlsx'];
        if (in_array($ekstensi_dok, $izin_dokumen, true)) {
            $nama_asli_bersih = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($_FILES['berkas_tugas']['name'], PATHINFO_FILENAME));
            $nama_dok_baru = $nama_asli_bersih . '_' . time() . '.' . $ekstensi_dok;
            $tujuan_dok = dirname(__DIR__) . '/pusaka-dokumen/' . $nama_dok_baru;
            if (move_uploaded_file($_FILES['berkas_tugas']['tmp_name'], $tujuan_dok)) {
                $jalur_dokumen = 'pusaka-dokumen/' . $nama_dok_baru;
            }
        }
    }

    if ($judul !== '' && $ringkas !== '') {
        if ($id_edit > 0 && $data_lama) {
            $stmt = $brankas->prepare(
                "UPDATE arsip_pusaka_karya SET
                    pilar_babad = :pilar,
                    kategori_karya = :kategori,
                    tahun_akademik = :tahun,
                    judul_karya = :judul,
                    ringkasan_karya = :ringkas,
                    sampul_gambar = :sampul,
                    berkas_dokumen = :dokumen,
                    tautan_demo = :demo,
                    tautan_github = :github
                 WHERE id_pusaka = :id"
            );
            $stmt->execute([
                ':pilar'    => $pilar,
                ':kategori' => $kategori,
                ':tahun'    => $tahun,
                ':judul'    => $judul,
                ':ringkas'  => $ringkas,
                ':sampul'   => $sampul,
                ':dokumen'  => $jalur_dokumen,
                ':demo'     => $demo !== '' ? $demo : null,
                ':github'   => $github !== '' ? $github : null,
                ':id'       => $id_edit,
            ]);
            $pesan_sistem = 'Perubahan data proyek/jurnal berhasil disimpan.';
        } else {
            $stmt = $brankas->prepare(
                "INSERT INTO arsip_pusaka_karya (pilar_babad, kategori_karya, tahun_akademik, judul_karya, ringkasan_karya, sampul_gambar, berkas_dokumen, tautan_demo, tautan_github)
                 VALUES (:pilar, :kategori, :tahun, :judul, :ringkas, :sampul, :dokumen, :demo, :github)"
            );
            $stmt->execute([
                ':pilar'    => $pilar,
                ':kategori' => $kategori,
                ':tahun'    => $tahun,
                ':judul'    => $judul,
                ':ringkas'  => $ringkas,
                ':sampul'   => $sampul,
                ':dokumen'  => $jalur_dokumen,
                ':demo'     => $demo !== '' ? $demo : null,
                ':github'   => $github !== '' ? $github : null,
            ]);
            $pesan_sistem = 'Data proyek/tugas/jurnal baru berhasil diunggah ke server.';
        }
    }
}

if (!empty($_SESSION['akses_raden']) && isset($_GET['hapus'])) {
    $id_hapus = (int) $_GET['hapus'];
    $stmt = $brankas->prepare("DELETE FROM arsip_pusaka_karya WHERE id_pusaka = :id");
    $stmt->execute([':id' => $id_hapus]);
    header('Location: index.php');
    exit;
}

$item_sunting = null;
if (!empty($_SESSION['akses_raden']) && isset($_GET['sunting'])) {
    $id_sunting = (int) $_GET['sunting'];
    $stmt_s = $brankas->prepare("SELECT * FROM arsip_pusaka_karya WHERE id_pusaka = :id");
    $stmt_s->execute([':id' => $id_sunting]);
    $item_sunting = $stmt_s->fetch();
}

$profil_aktif = $brankas->query("SELECT * FROM profil_akademik WHERE id_profil = 1")->fetch();
$semua_data   = $brankas->query("SELECT * FROM arsip_pusaka_karya ORDER BY id_pusaka DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruang Kendali Server &amp; Publikasi | R. Adi Pranata Setiawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-dark bg-dark border-bottom">
    <div class="container">
        <span class="navbar-brand fw-bold">RUANG KENDALI SERVER &amp; PUBLIKASI</span>
        <div class="d-flex gap-2">
            <a href="../index.php" class="btn btn-sm btn-outline-light rounded-1">Lihat Website</a>
            <?php if (!empty($_SESSION['akses_raden'])): ?>
                <a href="?keluar=1" class="btn btn-sm btn-danger rounded-1">Keluar</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container my-4">
    <?php if ($pesan_sistem !== ''): ?>
        <div class="alert alert-success border rounded-1"><?= htmlspecialchars($pesan_sistem) ?></div>
    <?php endif; ?>

    <?php if (empty($_SESSION['akses_raden'])): ?>
        <div class="row justify-content-center mt-5">
            <div class="col-md-4">
                <form method="POST" class="card p-4 border rounded-1 shadow-sm bg-white">
                    <h1 class="h5 fw-bold mb-3">Otentikasi Pengelola</h1>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Kata Sandi Pengelola</label>
                        <input type="password" name="sandi_masuk" class="form-control rounded-1" placeholder="Masukkan kata sandi..." required>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 rounded-1">Masuk Ruang Kendali</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-5">
                <form method="POST" enctype="multipart/form-data" class="card p-4 border rounded-1 shadow-sm bg-white mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 fw-bold mb-0">
                            <i class="bi bi-cloud-arrow-up text-primary"></i>
                            <?= $item_sunting ? 'Sunting Arsip #' . (int) $item_sunting['id_pusaka'] : 'Unggah Tugas, Proyek & Jurnal' ?>
                        </h2>
                        <?php if ($item_sunting): ?>
                            <a href="index.php" class="btn btn-sm btn-outline-secondary rounded-1">Batal</a>
                        <?php endif; ?>
                    </div>
                    <input type="hidden" name="simpan_karya" value="1">
                    <input type="hidden" name="id_pusaka" value="<?= (int) ($item_sunting['id_pusaka'] ?? 0) ?>">

                    <div class="mb-2">
                        <label class="form-label small fw-bold">Pilar Utama</label>
                        <?php $p_val = $item_sunting['pilar_babad'] ?? 'perkuliahan'; ?>
                        <select name="pilar_babad" class="form-select form-select-sm rounded-1">
                            <option value="perkuliahan" <?= $p_val === 'perkuliahan' ? 'selected' : '' ?>>Perkuliahan (Tugas Harian / Proyek Kuliah)</option>
                            <option value="penelitian" <?= $p_val === 'penelitian' ? 'selected' : '' ?>>Penelitian (Jurnal Scopus / SINTA 1 / Skripsi)</option>
                            <option value="pendidikan" <?= $p_val === 'pendidikan' ? 'selected' : '' ?>>Pendidikan (Modul / Materi Akademik)</option>
                            <option value="pengabdian" <?= $p_val === 'pengabdian' ? 'selected' : '' ?>>Pengabdian (Program Masyarakat / UMKM)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Jenis Kategori Luaran</label>
                        <?php $k_val = $item_sunting['kategori_karya'] ?? 'Proyek Aplikasi'; ?>
                        <select name="kategori_karya" class="form-select form-select-sm rounded-1">
                            <option value="Proyek Aplikasi" <?= $k_val === 'Proyek Aplikasi' ? 'selected' : '' ?>>Proyek Aplikasi</option>
                            <option value="Tugas Harian" <?= $k_val === 'Tugas Harian' ? 'selected' : '' ?>>Tugas Harian Mata Kuliah</option>
                            <option value="Jurnal Ilmiah Scopus / SINTA 1" <?= $k_val === 'Jurnal Ilmiah Scopus / SINTA 1' ? 'selected' : '' ?>>Jurnal Ilmiah Scopus / SINTA 1</option>
                            <option value="Modul & Bahan Ajar" <?= $k_val === 'Modul & Bahan Ajar' ? 'selected' : '' ?>>Modul &amp; Bahan Ajar</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Tahun Akademik</label>
                        <input type="text" name="tahun_akademik" value="<?= htmlspecialchars($item_sunting['tahun_akademik'] ?? '2026') ?>" class="form-control form-control-sm rounded-1" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Judul Proyek / Tugas / Artikel Jurnal</label>
                        <input type="text" name="judul_karya" value="<?= htmlspecialchars($item_sunting['judul_karya'] ?? '') ?>" class="form-control form-control-sm rounded-1" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Abstrak / Ringkasan Penjelasan</label>
                        <textarea name="ringkasan_karya" rows="3" class="form-control form-control-sm rounded-1" required><?= htmlspecialchars($item_sunting['ringkasan_karya'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold text-success">Unggah Berkas Tugas / Jurnal (PDF, DOCX, ZIP, PPTX)</label>
                        <input type="file" name="berkas_tugas" accept=".pdf,.doc,.docx,.zip,.rar,.ppt,.pptx,.xls,.xlsx" class="form-control form-control-sm rounded-1">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Unggah Foto Sampul (Dari Galeri HP)</label>
                        <input type="file" name="berkas_gambar" accept="image/*" class="form-control form-control-sm rounded-1">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Atau Tautan Gambar URL (Opsional)</label>
                        <input type="url" name="sampul_url" value="<?= htmlspecialchars($item_sunting['sampul_gambar'] ?? '') ?>" class="form-control form-control-sm rounded-1" placeholder="https://...">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Tautan Demo Aplikasi / Jurnal Online (Opsional)</label>
                        <input type="url" name="tautan_demo" value="<?= htmlspecialchars($item_sunting['tautan_demo'] ?? '') ?>" class="form-control form-control-sm rounded-1" placeholder="https://...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tautan Repositori GitHub (Opsional)</label>
                        <input type="url" name="tautan_github" value="<?= htmlspecialchars($item_sunting['tautan_github'] ?? '') ?>" class="form-control form-control-sm rounded-1" placeholder="https://github.com/adipranatasetiawan9/...">
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-1">
                        <?= $item_sunting ? 'Simpan Perubahan' : 'Unggah & Simpan ke Server' ?>
                    </button>
                </form>

                <form method="POST" enctype="multipart/form-data" class="card p-4 border rounded-1 shadow-sm bg-white">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-badge text-dark"></i> Kelola Profil &amp; Riwayat Pendidikan</h2>
                    <input type="hidden" name="simpan_profil" value="1">
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Nama Lengkap &amp; Gelar</label>
                        <input type="text" name="nama_lengkap" value="<?= htmlspecialchars($profil_aktif['nama_lengkap']) ?>" class="form-control form-control-sm rounded-1" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Status Akademik / Afiliasi</label>
                        <input type="text" name="subjudul_akademik" value="<?= htmlspecialchars($profil_aktif['subjudul_akademik']) ?>" class="form-control form-control-sm rounded-1" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Unggah Foto Profil Terbaru</label>
                        <input type="file" name="foto_profil_baru" accept="image/*" class="form-control form-control-sm rounded-1">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Kutipan Banner Utama</label>
                        <textarea name="kutipan_gerbang" rows="2" class="form-control form-control-sm rounded-1" required><?= htmlspecialchars($profil_aktif['kutipan_gerbang']) ?></textarea>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Daftar Riwayat Pendidikan &amp; Kompetensi (Satu per baris)</label>
                        <textarea name="riwayat_pendidikan" rows="4" class="form-control form-control-sm rounded-1" required><?= htmlspecialchars($profil_aktif['riwayat_pendidikan']) ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Narasi Biografi Singkat</label>
                        <textarea name="narasi_profil" rows="3" class="form-control form-control-sm rounded-1" required><?= htmlspecialchars($profil_aktif['narasi_profil']) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-dark w-100 rounded-1">Perbarui Profil Akademik</button>
                </form>
            </div>

            <div class="col-lg-7">
                <div class="card p-3 border rounded-1 shadow-sm bg-white">
                    <h2 class="h5 fw-bold mb-3">Arsip Tersimpan di Server (<?= count($semua_data) ?>)</h2>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered align-middle small mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>Kategori</th>
                                    <th>Judul Karya / Tugas</th>
                                    <th>Berkas</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($semua_data as $baris): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-primary text-uppercase"><?= htmlspecialchars($baris['pilar_babad']) ?></span><br>
                                            <span class="text-muted"><?= htmlspecialchars($baris['kategori_karya']) ?></span>
                                        </td>
                                        <td class="fw-semibold"><?= htmlspecialchars($baris['judul_karya']) ?></td>
                                        <td>
                                            <?php if (!empty($baris['berkas_dokumen'])): ?>
                                                <a href="../<?= htmlspecialchars($baris['berkas_dokumen']) ?>" target="_blank" class="badge bg-success text-decoration-none">Ada File</a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-nowrap">
                                            <a href="?sunting=<?= (int) $baris['id_pusaka'] ?>" class="btn btn-sm btn-outline-primary rounded-1">Sunting</a>
                                            <a href="?hapus=<?= (int) $baris['id_pusaka'] ?>" onclick="return confirm('Hapus catatan ini dari server?')" class="btn btn-sm btn-outline-danger rounded-1">Hapus</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
