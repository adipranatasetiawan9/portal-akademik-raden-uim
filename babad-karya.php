<?php
require_once __DIR__ . '/sambungan_brankas.php';

$brankas = buka_brankas_data();

$pilar_aktif    = $_GET['pilar'] ?? 'semua';
$kategori_aktif = trim($_GET['kategori'] ?? '');
$tahun_aktif    = trim($_GET['tahun'] ?? '');
$kata_kunci     = trim($_GET['cari'] ?? '');

$daftar_pilar_sah = ['semua', 'pendidikan', 'perkuliahan', 'penelitian', 'pengabdian'];
if (!in_array($pilar_aktif, $daftar_pilar_sah, true)) {
    $pilar_aktif = 'semua';
}

$sql = "SELECT * FROM arsip_pusaka_karya WHERE 1=1";
$parameter = [];

if ($pilar_aktif !== 'semua') {
    $sql .= " AND pilar_babad = :pilar";
    $parameter[':pilar'] = $pilar_aktif;
}
if ($kategori_aktif !== '') {
    $sql .= " AND kategori_karya = :kategori";
    $parameter[':kategori'] = $kategori_aktif;
}
if ($tahun_aktif !== '') {
    $sql .= " AND tahun_akademik = :tahun";
    $parameter[':tahun'] = $tahun_aktif;
}
if ($kata_kunci !== '') {
    $sql .= " AND (judul_karya LIKE :cari OR ringkasan_karya LIKE :cari OR kategori_karya LIKE :cari)";
    $parameter[':cari'] = '%' . $kata_kunci . '%';
}

$sql .= " ORDER BY id_pusaka DESC";
$titah_sql = $brankas->prepare($sql);
$titah_sql->execute($parameter);
$kumpulan_karya = $titah_sql->fetchAll();

$judul_halaman = $pilar_aktif === 'semua' ? 'Seluruh Arsip Karya & Publikasi' : ucfirst($pilar_aktif);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman) ?> | R. Adi Pranata Setiawan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .lapisan-gerbang {
            background: linear-gradient(rgba(15, 20, 28, 0.82), rgba(15, 20, 28, 0.90)),
                        url('https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=1400&q=80') center/cover no-repeat;
            padding: 4.5rem 0 3.5rem;
            border-bottom: 3px solid #c59b27;
        }
        .kartu-pusaka {
            border: 1px solid #d0d5dd;
            border-radius: 4px;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .kartu-pusaka:hover {
            transform: translateY(-4px);
            border-color: #1e3a8a;
        }
        .bingkai-sampul {
            height: 195px;
            object-fit: cover;
            border-bottom: 1px solid #e4e7ec;
        }
    </style>
</head>
<body class="bg-light text-dark">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom border-secondary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">R. ADI PRANATA SETIAWAN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuKeratonIT">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuKeratonIT">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 small text-uppercase fw-semibold align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif === 'pendidikan' ? 'active text-warning' : '' ?>" href="babad-karya.php?pilar=pendidikan">Pendidikan</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif === 'perkuliahan' ? 'active text-warning' : '' ?>" href="babad-karya.php?pilar=perkuliahan">Perkuliahan</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif === 'penelitian' ? 'active text-warning' : '' ?>" href="babad-karya.php?pilar=penelitian">Penelitian</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif === 'pengabdian' ? 'active text-warning' : '' ?>" href="babad-karya.php?pilar=pengabdian">Pengabdian</a></li>
                <li class="nav-item"><a class="nav-link text-info" href="kendali-raden/index.php"><i class="bi bi-cloud-upload"></i> Kendali</a></li>
            </ul>
        </div>
    </div>
</nav>

<header class="lapisan-gerbang text-center text-white">
    <div class="container">
        <h1 class="display-5 fw-bold text-warning text-uppercase"><?= htmlspecialchars($judul_halaman) ?></h1>
        <p class="lead mb-0 text-light opacity-75">Dokumentasi Tugas Harian, Publikasi Ilmiah &amp; Rekayasa Sistem &mdash; Universitas Islam Madura</p>
    </div>
</header>

<main class="container my-5">
    <form method="GET" action="babad-karya.php" class="row g-2 bg-white p-3 border rounded-1 shadow-sm mb-4">
        <div class="col-md-2">
            <select name="pilar" class="form-select form-select-sm rounded-1">
                <option value="semua" <?= $pilar_aktif === 'semua' ? 'selected' : '' ?>>Semua Pilar</option>
                <option value="pendidikan" <?= $pilar_aktif === 'pendidikan' ? 'selected' : '' ?>>Pendidikan</option>
                <option value="perkuliahan" <?= $pilar_aktif === 'perkuliahan' ? 'selected' : '' ?>>Perkuliahan</option>
                <option value="penelitian" <?= $pilar_aktif === 'penelitian' ? 'selected' : '' ?>>Penelitian</option>
                <option value="pengabdian" <?= $pilar_aktif === 'pengabdian' ? 'selected' : '' ?>>Pengabdian</option>
            </select>
        </div>
        <div class="col-md-3">
            <select name="kategori" class="form-select form-select-sm rounded-1">
                <option value="">Semua Jenis Luaran</option>
                <option value="Proyek Aplikasi" <?= $kategori_aktif === 'Proyek Aplikasi' ? 'selected' : '' ?>>Proyek Aplikasi</option>
                <option value="Tugas Harian" <?= $kategori_aktif === 'Tugas Harian' ? 'selected' : '' ?>>Tugas Harian</option>
                <option value="Jurnal Ilmiah Scopus / SINTA 1" <?= $kategori_aktif === 'Jurnal Ilmiah Scopus / SINTA 1' ? 'selected' : '' ?>>Jurnal Ilmiah Scopus / SINTA 1</option>
                <option value="Modul & Bahan Ajar" <?= $kategori_aktif === 'Modul & Bahan Ajar' ? 'selected' : '' ?>>Modul &amp; Bahan Ajar</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="tahun" class="form-select form-select-sm rounded-1">
                <option value="">Semua Tahun</option>
                <option value="2026" <?= $tahun_aktif === '2026' ? 'selected' : '' ?>>Tahun 2026</option>
                <option value="2025" <?= $tahun_aktif === '2025' ? 'selected' : '' ?>>Tahun 2025</option>
                <option value="2024" <?= $tahun_aktif === '2024' ? 'selected' : '' ?>>Tahun 2024</option>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="cari" value="<?= htmlspecialchars($kata_kunci) ?>" class="form-control form-control-sm rounded-1" placeholder="Kata kunci judul atau metode...">
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-sm btn-dark rounded-1"><i class="bi bi-search"></i> Cari Arsip</button>
        </div>
    </form>

    <div class="row g-4">
        <?php if (empty($kumpulan_karya)): ?>
            <div class="col-12">
                <div class="alert alert-secondary border rounded-1 text-center py-4">
                    Tidak ditemukan arsip karya sesuai kriteria pencarian tersebut.
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($kumpulan_karya as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100 kartu-pusaka bg-white shadow-sm">
                        <img src="<?= htmlspecialchars($item['sampul_gambar']) ?>" class="card-img-top bingkai-sampul" alt="<?= htmlspecialchars($item['judul_karya']) ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2 d-flex flex-wrap gap-1">
                                <span class="badge bg-primary text-uppercase rounded-1"><?= htmlspecialchars($item['pilar_babad']) ?></span>
                                <span class="badge bg-dark rounded-1"><?= htmlspecialchars($item['kategori_karya']) ?></span>
                                <span class="badge bg-secondary rounded-1"><?= htmlspecialchars($item['tahun_akademik']) ?></span>
                            </div>
                            <h2 class="h5 fw-bold text-primary mb-2"><?= htmlspecialchars($item['judul_karya']) ?></h2>
                            <p class="card-text text-muted small flex-grow-1"><?= htmlspecialchars($item['ringkasan_karya']) ?></p>
                            <div class="pt-3 border-top d-flex flex-wrap gap-2">
                                <?php if (!empty($item['berkas_dokumen'])): ?>
                                    <a href="<?= htmlspecialchars($item['berkas_dokumen']) ?>" target="_blank" class="btn btn-sm btn-success rounded-1">
                                        <i class="bi bi-file-earmark-arrow-down"></i> Unduh Berkas
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($item['tautan_demo'])): ?>
                                    <a href="<?= htmlspecialchars($item['tautan_demo']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-1">
                                        <i class="bi bi-globe"></i> Lihat Sistem
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($item['tautan_github'])): ?>
                                    <a href="<?= htmlspecialchars($item['tautan_github']) ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-1">
                                        <i class="bi bi-github"></i> Kode Sumber
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<footer class="bg-white border-top py-4 text-center small text-muted">
    <div class="container">&copy; <?= date('Y') ?> Portal Akademik &amp; Rekayasa Sistem &mdash; R. Adi Pranata Setiawan</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
