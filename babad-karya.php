<?php
declare(strict_types=1);
require_once __DIR__ . '/sambungan_brankas.php';
$pdo = buka_brankas_data();
// Pembaruan otomatis gambar kartu riset SINTA & proyek aplikasi
try {
    $aturan_gambar = [
        ['%SIAKAD Capaian OBE%', 'pusaka-media/cover_siakad_dashboard.jpg'],
        ['%Rancang Bangun Aplikasi Contoh Tugas UAS%', 'pusaka-media/cover_jurnal_sinta1.jpg'],
        ['%Proposal Tugas Akhir%', 'pusaka-media/cover_proposal_ml.jpg'],
        ['%BRImo%', 'pusaka-media/cover_sentimen_brimo.jpg'],
        ['%Portal Dukungan Publik%', 'pusaka-media/cover_portal_web.jpg'],
    ];
    $cols = [];
    foreach ($pdo->query("SHOW COLUMNS FROM arsip_pusaka_karya") as $c) {
        if (preg_match('/(gambar|sampul|foto|cover|thumb)/i', $c['Field'])) {
            $cols[] = $c['Field'];
        }
    }
    foreach ($aturan_gambar as [$pola, $img]) {
        if (file_exists(__DIR__ . '/' . $img) && filesize(__DIR__ . '/' . $img) > 5000 && $cols) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", $cols));
            $params = array_fill(0, count($cols), $img);
            $params[] = $pola;
            $pdo->prepare("UPDATE arsip_pusaka_karya SET $set WHERE judul_karya LIKE ?")->execute($params);
        }
    }
} catch (Throwable $e) {}
// Sinkronisasi otomatis sampul halaman 1 & berkas PDF publikasi
try {
    $map_pdf = [
        ['%Rancang Bangun Aplikasi Contoh Tugas UAS%', 'pusaka-media/cover_jurnal_sinta1.jpg', 'pusaka-media/naskah_artikel_ilmiah_siakad_obe_ews_uim.pdf'],
        ['%Proposal Tugas Akhir%Early Warning System%', 'pusaka-media/cover_proposal_ml.jpg', 'pusaka-media/proposal_tugas_akhir_bab_1_4_uim.pdf'],
        ['%BRImo%', 'pusaka-media/sampul_sentimen_brimo.png', 'pusaka-media/laporan_blueprint_sentimen_brimo.pdf'],
    ];
    foreach ($map_pdf as $m) {
        if (file_exists(__DIR__ . '/' . $m[1])) {
            $pdo->prepare("UPDATE arsip_pusaka_karya SET gambar_karya = ? WHERE judul_karya LIKE ?")->execute([$m[1], $m[0]]);
        }
        if (file_exists(__DIR__ . '/' . $m[2])) {
            $pdo->prepare("UPDATE arsip_pusaka_karya SET berkas_dokumen = ? WHERE judul_karya LIKE ?")->execute([$m[2], $m[0]]);
        }
    }
} catch (Throwable $e) {}

if (isset($_GET['unduh'])) {
    $id_unduh = (int)$_GET['unduh'];
    $stmt = $pdo->prepare("SELECT berkas_dokumen FROM arsip_pusaka_karya WHERE id_pusaka = ?");
    $stmt->execute([$id_unduh]);
    $berkas = (string)$stmt->fetchColumn();
    if ($berkas !== '' && file_exists(__DIR__ . '/' . $berkas)) {
        $pdo->prepare("UPDATE arsip_pusaka_karya SET jumlah_unduh = jumlah_unduh + 1 WHERE id_pusaka = ?")->execute([$id_unduh]);
        header('Location: ' . $berkas);
        exit;
    }
}

$pilar_valid = ['pendidikan', 'perkuliahan', 'penelitian', 'pengabdian'];
$pilar_aktif = in_array($_GET['pilar'] ?? '', $pilar_valid, true) ? $_GET['pilar'] : 'perkuliahan';

$tema_menu = [
    'pendidikan' => [
        'judul' => 'Pendidikan & Kompetensi Akademik',
        'sub'   => 'Dokumentasi kurikulum Program Studi Teknik Informatika Universitas Islam Madura (UIM) serta penguasaan bahasa pemrograman.',
        'banner_default' => buat_ilustrasi_karya(101, 'SIAKAD OBE', 'pendidikan'),
    ],
    'perkuliahan' => [
        'judul' => 'Perkuliahan & Rekayasa Perangkat Lunak',
        'sub'   => 'Arsip proyek perangkat lunak berbasis PHP 8 & MariaDB (phpMyAdmin), HTML, CSS, JavaScript, SIG spasial, dan Blockchain.',
        'banner_default' => buat_ilustrasi_karya(102, 'Server System 1448H', 'perkuliahan'),
    ],
    'penelitian' => [
        'judul' => 'Penelitian & Publikasi Jurnal Ilmiah SINTA 1',
        'sub'   => 'Naskah artikel jurnal ilmiah (29 halaman) bimbingan Dr. Hozairi, S.T., M.T. mengenai rancang bangun SIAKAD OBE-EWS dan pemodelan SAW pada Universitas Islam Madura.',
        'banner_default' => buat_ilustrasi_karya(103, 'Rancang Bangun Aplikasi Contoh Tugas UAS', 'penelitian'),
    ],
    'pengabdian' => [
        'judul' => 'Pengabdian Masyarakat & Inovasi Digital',
        'sub'   => 'Implementasi teknologi informasi tepat guna bagi institusi pendidikan dan masyarakat di Pamekasan, Madura.',
        'banner_default' => buat_ilustrasi_karya(104, 'SIG Pemetaan Kesehatan Sumenep', 'pengabdian'),
    ],
];

$kustom = $pdo->prepare("SELECT * FROM pengaturan_visual_menu WHERE kode_menu = ?");
$kustom->execute([$pilar_aktif]);
$data_banner = $kustom->fetch();
$info_menu = $tema_menu[$pilar_aktif];
$judul_hero = !empty($data_banner['judul_banner']) ? $data_banner['judul_banner'] : $info_menu['judul'];
$sub_hero = !empty($data_banner['subjudul_banner']) ? $data_banner['subjudul_banner'] : $info_menu['sub'];
$gambar_banner = (!empty($data_banner['gambar_banner']) && file_exists(__DIR__ . '/' . $data_banner['gambar_banner']))
    ? $data_banner['gambar_banner']
    : $info_menu['banner_default'];

$stmt = $pdo->prepare("SELECT * FROM arsip_pusaka_karya WHERE pilar_babad = ? ORDER BY id_pusaka ASC");
$stmt->execute([$pilar_aktif]);
$daftar_karya = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_hero) ?> — R. ADI PRANATA SETIAWAN</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: var(--bs-tertiary-bg); line-height: 1.65; }
        h1, h2, h3, h4, .font-heading { font-family: 'Lora', serif; }
        .navbar-custom { background-color: #0f172a; border-bottom: 3px solid #d97706; }
        .brand-full { font-family: 'Lora', serif; font-size: 0.92rem; line-height: 1.25; }
        @media (min-width: 768px) { .brand-full { font-size: 1.08rem; } }
        .hero-section { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border-bottom: 1px solid rgba(217, 119, 6, 0.35); }
        .card-clean {
            background-color: var(--bs-body-bg);
            border: 1px solid var(--bs-border-color);
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top py-2">
    <div class="container">
        <a class="navbar-brand fw-bold text-white text-wrap brand-full me-2" href="index.php">
            R. ADI PRANATA SETIAWAN
        </a>
        <div class="d-flex align-items-center gap-2 order-lg-3">
            <button class="btn btn-sm btn-outline-light" id="btnThemeToggle" type="button"><i class="bi bi-moon-stars" id="iconTheme"></i></button>
            <a href="kendali-raden/" class="btn btn-sm btn-warning fw-semibold px-3"><i class="bi bi-sliders me-1"></i>Kendali</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse order-lg-2" id="navMenu">
            <ul class="navbar-nav mx-auto gap-lg-2 py-2 py-lg-0 small fw-semibold">
                <li class="nav-item"><a class="nav-link" href="index.php">BERANDA</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif==='pendidikan'?'active text-warning':'' ?>" href="babad-karya.php?pilar=pendidikan">PENDIDIKAN</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif==='perkuliahan'?'active text-warning':'' ?>" href="babad-karya.php?pilar=perkuliahan">PERKULIAHAN</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif==='penelitian'?'active text-warning':'' ?>" href="babad-karya.php?pilar=penelitian">PENELITIAN</a></li>
                <li class="nav-item"><a class="nav-link <?= $pilar_aktif==='pengabdian'?'active text-warning':'' ?>" href="babad-karya.php?pilar=pengabdian">PENGABDIAN</a></li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero-section text-white py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <span class="badge bg-warning text-dark fw-semibold mb-3 px-3 py-2">
                    MENU <?= strtoupper($pilar_aktif) ?>
                </span>
                <h1 class="display-6 fw-bold mb-3"><?= htmlspecialchars($judul_hero) ?></h1>
                <p class="text-light opacity-75 mb-3"><?= htmlspecialchars($sub_hero) ?></p>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-dark border border-secondary px-3 py-2">
                        Total Tersimpan: <?= count($daftar_karya) ?> Karya
                    </span>
                    <a href="kendali-raden/" class="badge bg-warning text-dark text-decoration-none px-3 py-2">
                        + Tambah Data Baru
                    </a>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="rounded-3 overflow-hidden border border-secondary shadow">
                    <img src="<?= htmlspecialchars($gambar_banner) ?>" alt="<?= htmlspecialchars($judul_hero) ?>" class="img-fluid w-100" style="max-height:230px;object-fit:cover;">
                </div>
            </div>
        </div>
    </div>
</header>

<main class="container py-5">
    <div class="card-clean p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-8">
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-search"></i></span>
                    <input type="text" id="inputCariKarya" class="form-control border-start-0" placeholder="Cari judul, bahasa (PHP, JavaScript, HTML, CSS, MariaDB), atau tahun...">
                </div>
            </div>
            <div class="col-md-4 text-md-end small text-body-secondary">
                Menampilkan <strong id="jumlahTampil"><?= count($daftar_karya) ?></strong> arsip
            </div>
        </div>
    </div>

    <?php if (empty($daftar_karya)): ?>
        <div class="card-clean p-5 text-center">
            <h5 class="fw-bold">Belum Ada Arsip pada Menu <?= ucfirst($pilar_aktif) ?></h5>
            <p class="text-body-secondary small mb-3">Tambahkan tugas, proyek aplikasi, atau artikel jurnal melalui halaman Kendali.</p>
            <div><a href="kendali-raden/" class="btn btn-warning fw-semibold px-4">Buka Halaman Kendali</a></div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($daftar_karya as $k):
                $id = (int)$k['id_pusaka'];
                $sampul = tentukan_gambar_karya($k, __DIR__);
                $stack = $k['teknologi_stack'] ?? 'PHP 8, MariaDB (phpMyAdmin), Bootstrap 5.3.3';
                $daftar_bahasa = array_filter(array_map('trim', explode(',', $stack)));
                $apresiasi = (int)($k['jumlah_apresiasi'] ?? 0);
                $berkas_rel = trim((string)($k['berkas_dokumen'] ?? ''));
                $ada_berkas = ($berkas_rel !== '' && file_exists(__DIR__ . '/' . $berkas_rel));
            ?>
            <div class="<?= $pilar_aktif === 'penelitian' ? 'col-lg-8 mx-auto' : 'col-md-6 col-lg-4' ?> item-karya" data-cari="<?= htmlspecialchars(strtolower($k['judul_karya'] . ' ' . $k['ringkasan_karya'] . ' ' . $k['tahun_akademik'] . ' ' . $stack)) ?>">
                <article class="card-clean h-100 d-flex flex-column overflow-hidden">
                    <div style="height:210px;position:relative;overflow:hidden;border-bottom:1px solid var(--bs-border-color);">
                        <img src="<?= htmlspecialchars($sampul) ?>" alt="<?= htmlspecialchars($k['judul_karya']) ?>" class="w-100 h-100" style="object-fit:cover;">
                        <span class="position-absolute top-0 start-0 m-3 badge text-bg-warning text-dark fw-bold">
                            <?= htmlspecialchars($k['kategori_karya'] ?? ucfirst($pilar_aktif)) ?>
                        </span>
                        <span class="position-absolute bottom-0 end-0 m-2 badge text-bg-dark">
                            <?= htmlspecialchars($k['tahun_akademik']) ?>
                        </span>
                    </div>
                    <div class="p-4 flex-grow-1 d-flex flex-column">
                        <h4 class="h5 fw-bold mb-2"><?= htmlspecialchars($k['judul_karya']) ?></h4>
                        <p class="small text-body-secondary flex-grow-1"><?= htmlspecialchars($k['ringkasan_karya']) ?></p>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach ($daftar_bahasa as $bhs): ?>
                                <span class="badge bg-body-tertiary text-body border small"><?= htmlspecialchars($bhs) ?></span>
                            <?php endforeach; ?>
                            <span class="badge bg-body-tertiary text-body-secondary border small">Unduhan: <?= (int)($k['jumlah_unduh'] ?? 0) ?></span>
                        </div>
                        <div class="d-flex flex-wrap gap-2 pt-3 border-top">
                            <?php if ($ada_berkas): ?>
                                <a href="babad-karya.php?unduh=<?= $id ?>" target="_blank" class="btn btn-sm btn-warning fw-semibold flex-grow-1">
                                    <i class="bi bi-file-earmark-pdf-fill me-1"></i>Unduh Naskah PDF (29 Hlm)
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($k['tautan_demo'])): ?>
                                <a href="<?= htmlspecialchars($k['tautan_demo']) ?>" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1">
                                    <i class="bi bi-box-arrow-up-right me-1"></i>Buka Sistem
                                </a>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="kirimApresiasi(<?= $id ?>, this)">
                                <i class="bi bi-heart-fill me-1"></i><span id="apr-<?= $id ?>"><?= $apresiasi ?></span>
                            </button>
                            <?php if (!empty($k['tautan_github'])): ?>
                                <a href="<?= htmlspecialchars($k['tautan_github']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-github me-1"></i>GitHub
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const htmlEl = document.documentElement;
const btnTheme = document.getElementById('btnThemeToggle');
const iconTheme = document.getElementById('iconTheme');
function terapkanTema(t) {
    htmlEl.setAttribute('data-bs-theme', t);
    localStorage.setItem('tema_raden_uim', t);
    iconTheme.className = t === 'dark' ? 'bi bi-sun text-warning' : 'bi bi-moon-stars';
}
terapkanTema(localStorage.getItem('tema_raden_uim') || 'light');
btnTheme.addEventListener('click', () => terapkanTema(htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark'));

const inputCari = document.getElementById('inputCariKarya');
if (inputCari) {
    inputCari.addEventListener('input', function() {
        const q = this.value.toLowerCase().trim();
        let tampil = 0;
        document.querySelectorAll('.item-karya').forEach(el => {
            const cocok = el.getAttribute('data-cari').includes(q);
            el.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        document.getElementById('jumlahTampil').textContent = tampil;
    });
}

function kirimApresiasi(id, btn) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('jenis', 'apresiasi');
    fetch('index.php?api=interaksi', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'ok') {
                document.getElementById('apr-' + id).textContent = res.total;
                btn.classList.remove('btn-outline-danger');
                btn.classList.add('btn-danger');
            }
        });
}
</script>
</body>
</html>
