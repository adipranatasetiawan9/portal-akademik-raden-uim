<?php
declare(strict_types=1);
require_once __DIR__ . '/sambungan_brankas.php';
$pdo = buka_brankas_data();

// Sinkronisasi otomatis:
// 1. Pembaruan PDF Naskah Artikel Ilmiah (27 halaman) & sampul rill BRImo
// 2. Penambahan Proposal Tugas Akhir Bab I-IV (Dr. Hozairi) sehingga total karya menjadi 9
try {
    $kolom_ada = [];
    foreach ($pdo->query("SHOW COLUMNS FROM arsip_pusaka_karya") as $col) {
        $kolom_ada[] = $col['Field'];
    }

    // A. Pastikan gambar rill BRImo & PDF Blueprint BRImo tetap sinkron
    $gambar_brimo = file_exists(__DIR__ . '/pusaka-media/sampul_sentimen_brimo.png')
        ? 'pusaka-media/sampul_sentimen_brimo.png'
        : (file_exists(__DIR__ . '/pusaka-media/sampul_sentimen_brimo.jpg') ? 'pusaka-media/sampul_sentimen_brimo.jpg' : '');
    $berkas_brimo = file_exists(__DIR__ . '/pusaka-media/laporan_blueprint_sentimen_brimo.pdf')
        ? 'pusaka-media/laporan_blueprint_sentimen_brimo.pdf'
        : '';

    $cek_brimo = $pdo->prepare("SELECT id_pusaka FROM arsip_pusaka_karya WHERE tautan_github = ? OR judul_karya LIKE ? LIMIT 1");
    $cek_brimo->execute(['https://github.com/adipranatasetiawan9/Analisis-Sentimen-BRIMO-', '%BRImo%']);
    if ($id_brimo = $cek_brimo->fetchColumn()) {
        $upd_b = [];
        $val_b = [];
        if ($gambar_brimo !== '') {
            foreach ($kolom_ada as $k_col) {
                if (preg_match('/(gambar|sampul|foto|cover|thumb)/i', $k_col)) {
                    $upd_b[] = "{$k_col} = ?";
                    $val_b[] = $gambar_brimo;
                }
            }
        }
        if ($berkas_brimo !== '' && in_array('berkas_dokumen', $kolom_ada, true)) {
            $upd_b[] = "berkas_dokumen = ?";
            $val_b[] = $berkas_brimo;
        }
        if ($upd_b) {
            $val_b[] = $id_brimo;
            $pdo->prepare("UPDATE arsip_pusaka_karya SET " . implode(', ', $upd_b) . " WHERE id_pusaka = ?")->execute($val_b);
        }
    }

    // B. Perbarui PDF Naskah Artikel Ilmiah SIAKAD OBE-EWS (27 halaman, Dr. Hozairi)
    $berkas_artikel = file_exists(__DIR__ . '/pusaka-media/naskah_artikel_ilmiah_siakad_obe_ews_uim.pdf')
        ? 'pusaka-media/naskah_artikel_ilmiah_siakad_obe_ews_uim.pdf'
        : '';
    $cek_artikel = $pdo->prepare("SELECT id_pusaka FROM arsip_pusaka_karya WHERE judul_karya LIKE ? AND pilar_babad = 'penelitian' LIMIT 1");
    $cek_artikel->execute(['%Rancang Bangun Aplikasi Contoh Tugas UAS%']);
    if ($id_artikel = $cek_artikel->fetchColumn()) {
        $upd_a = [
            "ringkasan_karya = ?",
            "teknologi_stack = ?"
        ];
        $val_a = [
            "Naskah artikel ilmiah (27 halaman) Tugas UAS Mata Kuliah Seminar Tugas Akhir pada Program Studi Teknik Informatika Universitas Islam Madura (bimbingan Dr. Hozairi, S.T., M.T.) yang merancang SIAKAD OBE-EWS berbasis PHP 8 PDO, MariaDB, SAW, Early Warning System, dan pemetaan literatur PRISMA 2020.",
            "PHP 8 (PDO), MariaDB (phpMyAdmin), Bootstrap 5, Chart.js, SAW & OBE, PRISMA 2020"
        ];
        if ($berkas_artikel !== '' && in_array('berkas_dokumen', $kolom_ada, true)) {
            $upd_a[] = "berkas_dokumen = ?";
            $val_a[] = $berkas_artikel;
        }
        $val_a[] = $id_artikel;
        $pdo->prepare("UPDATE arsip_pusaka_karya SET " . implode(', ', $upd_a) . " WHERE id_pusaka = ?")->execute($val_a);
    }

    // C. Tambahkan Karya ke-9: Proposal Tugas Akhir Bab I-IV (Calon Pembimbing Dr. Hozairi, S.T., M.T.)
    $berkas_proposal = file_exists(__DIR__ . '/pusaka-media/proposal_tugas_akhir_bab_1_4_uim.pdf')
        ? 'pusaka-media/proposal_tugas_akhir_bab_1_4_uim.pdf'
        : '';
    $sampul_proposal = file_exists(__DIR__ . '/pusaka-media/sampul_proposal_ta_uim.png')
        ? 'pusaka-media/sampul_proposal_ta_uim.png'
        : '';

    $cek_prop = $pdo->prepare("SELECT id_pusaka FROM arsip_pusaka_karya WHERE judul_karya LIKE ? LIMIT 1");
    $cek_prop->execute(['%Proposal Tugas Akhir%Early Warning System%']);
    $id_prop = $cek_prop->fetchColumn();

    if ($id_prop) {
        $upd_p = [];
        $val_p = [];
        if ($berkas_proposal !== '' && in_array('berkas_dokumen', $kolom_ada, true)) {
            $upd_p[] = "berkas_dokumen = ?";
            $val_p[] = $berkas_proposal;
        }
        if ($sampul_proposal !== '') {
            foreach ($kolom_ada as $k_col) {
                if (preg_match('/(gambar|sampul|foto|cover|thumb)/i', $k_col)) {
                    $upd_p[] = "{$k_col} = ?";
                    $val_p[] = $sampul_proposal;
                }
            }
        }
        if ($upd_p) {
            $val_p[] = $id_prop;
            $pdo->prepare("UPDATE arsip_pusaka_karya SET " . implode(', ', $upd_p) . " WHERE id_pusaka = ?")->execute($val_p);
        }
    } else {
        $data_prop = [
            'pilar_babad'      => 'penelitian',
            'kategori_karya'   => 'Proposal Tugas Akhir',
            'judul_karya'      => 'Proposal Tugas Akhir: Rancang Bangun Sistem Informasi Akademik Berbasis OBE dengan Early Warning System dan Prediksi Capaian Mahasiswa pada UIM',
            'ringkasan_karya'  => 'Naskah Proposal Tugas Akhir Bab I–IV (10 halaman, calon pembimbing Dr. Hozairi, S.T., M.T., NIDN. 0723038102) pada Program Studi Teknik Informatika Universitas Islam Madura yang mengintegrasikan SIAKAD OBE-EWS dengan pemodelan prediktif Random Forest, Logistic Regression, dan SMOTE untuk menangani ketidakseimbangan data nilai mahasiswa.',
            'teknologi_stack'  => 'PHP 8 (PDO), MariaDB, Bootstrap 5, Python, Random Forest, Logistic Regression, SMOTE, SAW',
            'tahun_akademik'   => '2026',
            'tautan_demo'      => 'http://siakad-obe-uim.kesug.com',
            'tautan_github'    => 'https://github.com/adipranatasetiawan9/siakad-capaian-obe-seminar-proposal-tugas-akhir',
            'berkas_dokumen'   => $berkas_proposal,
            'jumlah_apresiasi' => 2,
            'jumlah_dilihat'   => 4,
            'jumlah_unduh'     => 0,
        ];
        if ($sampul_proposal !== '') {
            foreach ($kolom_ada as $k_col) {
                if (preg_match('/(gambar|sampul|foto|cover|thumb)/i', $k_col)) {
                    $data_prop[$k_col] = $sampul_proposal;
                }
            }
        }
        $ins_cols = [];
        $ins_vals = [];
        foreach ($data_prop as $k => $v) {
            if (in_array($k, $kolom_ada, true)) {
                $ins_cols[] = $k;
                $ins_vals[] = $v;
            }
        }
        if ($ins_cols) {
            $ph = implode(', ', array_fill(0, count($ins_cols), '?'));
            $pdo->prepare("INSERT INTO arsip_pusaka_karya (" . implode(', ', $ins_cols) . ") VALUES ({$ph})")->execute($ins_vals);
        }
    }
} catch (Throwable $e) {
}

if (isset($_GET['api']) && $_GET['api'] === 'interaksi' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $id_karya = (int)($_POST['id'] ?? 0);
    $jenis = $_POST['jenis'] ?? '';
    if ($id_karya > 0 && in_array($jenis, ['apresiasi', 'lihat'], true)) {
        $kolom = $jenis === 'apresiasi' ? 'jumlah_apresiasi' : 'jumlah_dilihat';
        $pdo->prepare("UPDATE arsip_pusaka_karya SET {$kolom} = {$kolom} + 1 WHERE id_pusaka = ?")->execute([$id_karya]);
        $stmt = $pdo->prepare("SELECT {$kolom} FROM arsip_pusaka_karya WHERE id_pusaka = ?");
        $stmt->execute([$id_karya]);
        echo json_encode(['status' => 'ok', 'total' => (int)$stmt->fetchColumn()]);
        exit;
    }
    echo json_encode(['status' => 'error']);
    exit;
}

$profil_raw = $pdo->query("SELECT * FROM profil_akademik LIMIT 1")->fetch() ?: [];
$nama_lengkap = 'R. ADI PRANATA SETIAWAN';
$afiliasi = 'Mahasiswa Program Studi Teknik Informatika — Universitas Islam Madura (UIM) | TRAH Keraton Kerajaan Tulungagung';
$kutipan = $profil_raw['kutipan_utama'] ?? $profil_raw['kutipan_banner'] ?? 'Keterbatasan perangkat keras bukan penghalang bagi nalar rekayasa; ketekunan merancang arsitektur kode dari perangkat lunak mobile adalah bukti bahwa ilmu pengetahuan harus diwujudkan dalam karya nyata.';
$riwayat_teks = $profil_raw['riwayat_kompetensi'] ?? $profil_raw['daftar_riwayat'] ?? "1. S1 Teknik Informatika (Angkatan 2023) — Universitas Islam Madura, Pamekasan\n2. Pengembangan Web Full-Stack — PHP 8 (PDO), MariaDB/phpMyAdmin, HTML, CSS, JavaScript, Bootstrap 5.3.3\n3. Pemrograman & Komputasi Data — Python (PY), Node.js, Pemetaan Spasial SIG & Blockchain\n4. Sistem Pendukung Keputusan (SPK) & Evaluasi OBE — Pemodelan Metode Simple Additive Weighting (SAW)";
$biografi = $profil_raw['biografi_singkat'] ?? $profil_raw['narasi_biografi'] ?? 'Berangkat dari Pamekasan, Madura dengan menjunjung marwah leluhur Eyang Kakung R. Soekarno dan Eyang Ayu Putri R. Syafiatunniyah dari Keraton Kerajaan Tulungagung, seluruh proyek perangkat lunak, tugas perkuliahan, dan publikasi ilmiah yang dikerjakan selama menempuh pendidikan di Universitas Islam Madura didokumentasikan secara terstruktur dalam basis data aktif sebagai rekam jejak profesional pasca-kelulusan.';
$foto_profil = !empty($profil_raw['foto_profil']) ? $profil_raw['foto_profil'] : 'pusaka-media/profil_raden_1796082347.png';

$foto_eyang_berdua = ambil_foto_trah($pdo, 'foto_eyang_berdua', 'eyang_kakung_eyang_ayu_putri', __DIR__, 'Eyang Kakung R. Soekarno & Eyang Ayu Putri R. Syafiatunniyah');
$foto_kuburan_eyang = ambil_foto_trah($pdo, 'foto_kuburan_eyang', 'kuburan_eyang_kakung_r_soekarno', __DIR__, 'Kuburan Eyang Kakung R. Soekarno');

$karya_pilihan = $pdo->query("SELECT * FROM arsip_pusaka_karya ORDER BY id_pusaka ASC")->fetchAll();
$hitung_pilar = ['pendidikan' => 0, 'perkuliahan' => 0, 'penelitian' => 0, 'pengabdian' => 0];
$total_unduhan = 0;
foreach ($pdo->query("SELECT pilar_babad, COUNT(*) AS jml, COALESCE(SUM(jumlah_unduh),0) AS unduh FROM arsip_pusaka_karya GROUP BY pilar_babad") as $row) {
    $hitung_pilar[$row['pilar_babad']] = (int)$row['jml'];
    $total_unduhan += (int)$row['unduh'];
}
$total_karya = array_sum($hitung_pilar);
$riwayat_baris = array_filter(array_map('trim', explode("\n", $riwayat_teks)));
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>R. ADI PRANATA SETIAWAN — Portal Akademik &amp; Rekayasa Perangkat Lunak</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: var(--bs-tertiary-bg); line-height: 1.65; }
        h1, h2, h3, h4, .font-heading { font-family: 'Lora', serif; }
        .navbar-custom { background-color: #0f172a; border-bottom: 3px solid #d97706; }
        .brand-full { font-family: 'Lora', serif; font-size: 0.92rem; letter-spacing: 0.02em; line-height: 1.25; }
        @media (min-width: 768px) { .brand-full { font-size: 1.08rem; } }
        .hero-section { background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); border-bottom: 1px solid rgba(217, 119, 6, 0.35); }
        .card-clean {
            background-color: var(--bs-body-bg);
            border: 1px solid var(--bs-border-color);
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .card-clean:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 26px rgba(15, 23, 42, 0.11);
            border-color: #d97706;
        }
        .cover-box {
            height: 185px;
            overflow: hidden;
            border-bottom: 1px solid var(--bs-border-color);
            border-top-left-radius: 13px;
            border-top-right-radius: 13px;
        }
        .cover-box img { width: 100%; height: 100%; object-fit: cover; }
        .badge-lang { font-size: 0.72rem; font-weight: 600; padding: 0.28em 0.6em; }
        .trah-frame {
            position: relative;
            width: 100%;
            padding-bottom: 75%;
            overflow: hidden;
            background-color: #0f172a;
            cursor: zoom-in;
        }
        .ultra-hd-render {
            filter: url(#ultraHdSharpen) contrast(1.15) saturate(1.06);
            image-rendering: -webkit-optimize-contrast;
            backface-visibility: hidden;
            transform: translateZ(0);
        }
        .trah-img-couple {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 18%;
        }
        .trah-img-nisan-uhd {
            position: absolute;
            width: 275%;
            max-width: none;
            height: auto;
            left: -71.5%;
            top: -424%;
        }
    </style>
</head>
<body>

<svg width="0" height="0" style="position:absolute;pointer-events:none;" aria-hidden="true">
    <defs>
        <filter id="ultraHdSharpen" color-interpolation-filters="sRGB">
            <feConvolveMatrix order="3" kernelMatrix="
                 0    -0.55   0
                -0.55  3.20  -0.55
                 0    -0.55   0" preserveAlpha="true"/>
        </filter>
    </defs>
</svg>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom sticky-top py-2">
    <div class="container">
        <a class="navbar-brand fw-bold text-white text-wrap brand-full me-2" href="index.php">
            R. ADI PRANATA SETIAWAN
        </a>
        <div class="d-flex align-items-center gap-2 order-lg-3">
            <button class="btn btn-sm btn-outline-light" id="btnThemeToggle" type="button" title="Mode Gelap / Terang">
                <i class="bi bi-moon-stars" id="iconTheme"></i>
            </button>
            <a href="kendali-raden/" class="btn btn-sm btn-warning fw-semibold px-3">
                <i class="bi bi-sliders me-1"></i>Kendali
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenuUtama">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse order-lg-2" id="navMenuUtama">
            <ul class="navbar-nav mx-auto gap-lg-2 py-2 py-lg-0 small fw-semibold">
                <li class="nav-item"><a class="nav-link active text-warning" href="index.php">BERANDA</a></li>
                <li class="nav-item"><a class="nav-link" href="babad-karya.php?pilar=pendidikan">PENDIDIKAN</a></li>
                <li class="nav-item"><a class="nav-link" href="babad-karya.php?pilar=perkuliahan">PERKULIAHAN</a></li>
                <li class="nav-item"><a class="nav-link" href="babad-karya.php?pilar=penelitian">PENELITIAN</a></li>
                <li class="nav-item"><a class="nav-link" href="babad-karya.php?pilar=pengabdian">PENGABDIAN</a></li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero-section text-white py-5">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="badge bg-warning text-dark fw-semibold mb-3 px-3 py-2">
                    PORTAL AKADEMIK, RISET ILMIAH &amp; REKAYASA PERANGKAT LUNAK
                </span>
                <h1 class="display-6 fw-bold mb-3">Rekam Jejak Rekayasa Perangkat Lunak &amp; Publikasi Ilmiah</h1>
                <p class="text-light opacity-75 fst-italic border-start border-warning border-3 ps-3 mb-4">
                    “<?= htmlspecialchars($kutipan) ?>”
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="babad-karya.php?pilar=penelitian" class="btn btn-warning fw-semibold px-4">
                        <i class="bi bi-journal-richtext me-2"></i>Baca Jurnal &amp; Proposal TA
                    </a>
                    <a href="https://github.com/adipranatasetiawan9" target="_blank" rel="noopener" class="btn btn-outline-light px-4">
                        <i class="bi bi-github me-2"></i>GitHub @adipranatasetiawan9
                    </a>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="p-4 rounded-3 bg-dark bg-opacity-50 border border-secondary">
                    <div class="small text-warning fw-semibold text-uppercase mb-3">Ringkasan Data Tersimpan</div>
                    <div class="row g-3 text-center">
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-secondary border-opacity-50">
                                <div class="fs-3 fw-bold text-white"><?= $total_karya ?></div>
                                <div class="small text-light opacity-75">Total Karya</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-secondary border-opacity-50">
                                <div class="fs-3 fw-bold text-warning"><?= $hitung_pilar['penelitian'] ?></div>
                                <div class="small text-light opacity-75">Riset &amp; Proposal</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-secondary border-opacity-50">
                                <div class="fs-3 fw-bold text-info"><?= $hitung_pilar['perkuliahan'] ?></div>
                                <div class="small text-light opacity-75">Proyek Sistem</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-secondary border-opacity-50">
                                <div class="fs-3 fw-bold text-success"><?= $total_unduhan ?></div>
                                <div class="small text-light opacity-75">Unduhan Berkas</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<main class="container py-5">
    <section class="card-clean p-4 p-lg-5 mb-5">
        <div class="row g-4 align-items-start">
            <div class="col-md-4 col-lg-3 text-center">
                <div class="p-2 border rounded-3 bg-body-tertiary mx-auto" style="max-width: 230px;">
                    <img src="<?= htmlspecialchars($foto_profil) ?>" alt="<?= htmlspecialchars($nama_lengkap) ?>" class="img-fluid rounded-2 w-100" style="aspect-ratio:3/4;object-fit:cover;">
                </div>
                <a href="<?= htmlspecialchars($foto_profil) ?>" target="_blank" class="btn btn-sm btn-outline-secondary mt-3">
                    <i class="bi bi-arrows-fullscreen me-1"></i>Lihat Resolusi Penuh
                </a>
            </div>
            <div class="col-md-8 col-lg-5">
                <span class="badge text-bg-warning mb-2">IDENTITAS AKADEMIK</span>
                <h2 class="h3 fw-bold mb-2"><?= htmlspecialchars($nama_lengkap) ?></h2>
                <p class="text-warning-emphasis fw-bold small mb-3 text-wrap">
                    <?= htmlspecialchars($afiliasi) ?>
                </p>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-2 border rounded-3 bg-body-tertiary text-center h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="trah-frame rounded-2 mb-2" data-bs-toggle="modal" data-bs-target="#modalFotoTrah"
                                    data-src="<?= htmlspecialchars($foto_eyang_berdua) ?>"
                                    data-caption="Eyang Kakung R. Soekarno & Eyang Ayu Putri R. Syafiatunniyah">
                                    <img src="<?= htmlspecialchars($foto_eyang_berdua) ?>" alt="Eyang Kakung R. Soekarno dan Eyang Ayu Putri R. Syafiatunniyah" class="trah-img-couple ultra-hd-render">
                                </div>
                                <div class="fw-semibold" style="font-size: 0.76rem; line-height: 1.35;">
                                    Eyang Kakung R. Soekarno &amp; Eyang Ayu Putri R. Syafiatunniyah
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary w-100 mt-2 py-1" style="font-size: 0.72rem;"
                                data-bs-toggle="modal" data-bs-target="#modalFotoTrah"
                                data-src="<?= htmlspecialchars($foto_eyang_berdua) ?>"
                                data-caption="Eyang Kakung R. Soekarno & Eyang Ayu Putri R. Syafiatunniyah">
                                <i class="bi bi-arrows-fullscreen me-1"></i>Resolusi Penuh
                            </button>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-2 border rounded-3 bg-body-tertiary text-center h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="trah-frame rounded-2 mb-2" data-bs-toggle="modal" data-bs-target="#modalFotoTrah"
                                    data-src="<?= htmlspecialchars($foto_kuburan_eyang) ?>"
                                    data-caption="Kuburan Eyang Kakung R. Soekarno — Lahir : 26 - 12 - 1924 • Wafat : 16 - 03 - 1981">
                                    <img src="<?= htmlspecialchars($foto_kuburan_eyang) ?>" alt="Kuburan Eyang Kakung R. Soekarno" class="trah-img-nisan-uhd ultra-hd-render">
                                </div>
                                <div class="fw-semibold" style="font-size: 0.76rem; line-height: 1.35;">
                                    Kuburan Eyang Kakung R. Soekarno (1924–1981)
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary w-100 mt-2 py-1" style="font-size: 0.72rem;"
                                data-bs-toggle="modal" data-bs-target="#modalFotoTrah"
                                data-src="<?= htmlspecialchars($foto_kuburan_eyang) ?>"
                                data-caption="Kuburan Eyang Kakung R. Soekarno — Lahir : 26 - 12 - 1924 • Wafat : 16 - 03 - 1981">
                                <i class="bi bi-arrows-fullscreen me-1"></i>Resolusi Penuh
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-3 rounded-3 bg-body-tertiary border mb-3">
                    <div class="fw-bold small text-uppercase mb-2">Profil Pendidikan &amp; Kompetensi Rekayasa:</div>
                    <ul class="list-unstyled small mb-0 d-grid gap-2">
                        <?php foreach ($riwayat_baris as $baris): ?>
                            <li class="d-flex gap-2">
                                <i class="bi bi-check-circle-fill text-warning flex-shrink-0 mt-1"></i>
                                <span><?= htmlspecialchars($baris) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p class="small text-body-secondary fst-italic mb-0">“<?= htmlspecialchars($biografi) ?>”</p>
            </div>
            <div class="col-lg-4">
                <div class="p-4 rounded-3 bg-body-tertiary border">
                    <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-2 text-warning"></i>Proporsi Arsip Karya</h6>
                    <div style="height: 220px;">
                        <canvas id="chartKompetensi"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mb-5">
        <div class="mb-4">
            <h3 class="h4 fw-bold mb-1">Ruang Menu Akademik &amp; Rekayasa</h3>
            <p class="small text-body-secondary mb-0">Pilih kategori menu untuk membuka halaman khusus beserta dokumen terkait.</p>
        </div>
        <div class="row g-3">
            <?php
            $daftar_pilar = [
                ['kode' => 'pendidikan',  'nama' => 'Pendidikan',  'ikon' => 'bi-mortarboard', 'desk' => 'Kurikulum Teknik Informatika UIM, capaian pembelajaran, & kompetensi inti.'],
                ['kode' => 'perkuliahan', 'nama' => 'Perkuliahan', 'ikon' => 'bi-code-square',  'desk' => 'Proyek aplikasi web PHP PDO & MariaDB/phpMyAdmin, HTML, CSS, JavaScript, SIG, & Blockchain.'],
                ['kode' => 'penelitian',  'nama' => 'Penelitian',  'ikon' => 'bi-journal-text', 'desk' => 'Naskah artikel ilmiah & Proposal Tugas Akhir (bimbingan Dr. Hozairi) mengenai SIAKAD OBE-EWS, SAW, & prediksi capaian.'],
                ['kode' => 'pengabdian',  'nama' => 'Pengabdian',  'ikon' => 'bi-people',       'desk' => 'Implementasi sistem informasi tepat guna dan digitalisasi layanan masyarakat.'],
            ];
            foreach ($daftar_pilar as $p):
            ?>
            <div class="col-sm-6 col-lg-3">
                <a href="babad-karya.php?pilar=<?= $p['kode'] ?>" class="card-clean p-4 text-decoration-none text-body d-flex flex-column h-100">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-warning-subtle text-warning-emphasis" style="width:42px;height:42px;">
                            <i class="bi <?= $p['ikon'] ?> fs-5"></i>
                        </span>
                        <span class="badge text-bg-secondary"><?= $hitung_pilar[$p['kode']] ?> Item</span>
                    </div>
                    <h5 class="fw-bold mb-2"><?= $p['nama'] ?></h5>
                    <p class="small text-body-secondary flex-grow-1 mb-3"><?= $p['desk'] ?></p>
                    <div class="small fw-semibold text-warning-emphasis pt-2 border-top">
                        Buka Menu <i class="bi bi-arrow-right ms-1"></i>
                    </div>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section>
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
            <div>
                <h3 class="h4 fw-bold mb-1">Dokumentasi Proyek Perangkat Lunak, Jurnal &amp; Proposal TA</h3>
                <p class="small text-body-secondary mb-0">Seluruh karya terhubung dengan repositori GitHub dan dokumen PDF resmi.</p>
            </div>
            <div class="btn-group btn-group-sm" role="group" id="filterPilarBeranda">
                <button type="button" class="btn btn-warning fw-semibold active" data-filter="all">Semua (<?= $total_karya ?>)</button>
                <button type="button" class="btn btn-outline-secondary" data-filter="perkuliahan">Proyek (<?= $hitung_pilar['perkuliahan'] ?>)</button>
                <button type="button" class="btn btn-outline-secondary" data-filter="penelitian">Riset &amp; Proposal (<?= $hitung_pilar['penelitian'] ?>)</button>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($karya_pilihan as $item):
                $id = (int)$item['id_pusaka'];
                $pilar = $item['pilar_babad'] ?? 'perkuliahan';
                $sampul = tentukan_gambar_karya($item, __DIR__);
                $gaya_img = '';
                if (stripos($item['judul_karya'], 'BRImo') !== false) {
                    if (file_exists(__DIR__ . '/pusaka-media/sampul_sentimen_brimo.png')) {
                        $sampul = 'pusaka-media/sampul_sentimen_brimo.png';
                    } elseif (file_exists(__DIR__ . '/pusaka-media/sampul_sentimen_brimo.jpg')) {
                        $sampul = 'pusaka-media/sampul_sentimen_brimo.jpg';
                        $gaya_img = 'object-position: center 14%;';
                    }
                } elseif (stripos($item['judul_karya'], 'Proposal Tugas Akhir') !== false && file_exists(__DIR__ . '/pusaka-media/sampul_proposal_ta_uim.png')) {
                    $sampul = 'pusaka-media/sampul_proposal_ta_uim.png';
                }
                $stack = $item['teknologi_stack'] ?? 'PHP 8, MariaDB (phpMyAdmin), Bootstrap 5.3.3';
                $daftar_bahasa = array_filter(array_map('trim', explode(',', $stack)));
                $apresiasi = (int)($item['jumlah_apresiasi'] ?? 0);
                $dilihat = (int)($item['jumlah_dilihat'] ?? 0);
                $berkas_rel = trim((string)($item['berkas_dokumen'] ?? ''));
                $ada_berkas = ($berkas_rel !== '' && file_exists(__DIR__ . '/' . $berkas_rel));
            ?>
            <div class="col-md-6 col-lg-4 item-showcase" data-pilar="<?= htmlspecialchars($pilar) ?>">
                <article class="card-clean h-100 d-flex flex-column">
                    <div class="cover-box position-relative">
                        <img src="<?= htmlspecialchars($sampul) ?>" alt="<?= htmlspecialchars($item['judul_karya']) ?>" style="<?= $gaya_img ?>">
                        <span class="position-absolute top-0 start-0 m-3 badge <?= $pilar === 'penelitian' ? 'text-bg-warning text-dark fw-bold' : 'text-bg-dark' ?>">
                            <?= htmlspecialchars(strtoupper($item['kategori_karya'] ?? $pilar)) ?>
                        </span>
                        <span class="position-absolute bottom-0 end-0 m-2 badge text-bg-warning">
                            <?= htmlspecialchars($item['tahun_akademik']) ?>
                        </span>
                    </div>
                    <div class="p-4 flex-grow-1 d-flex flex-column">
                        <h5 class="fw-bold mb-2"><?= htmlspecialchars($item['judul_karya']) ?></h5>
                        <p class="small text-body-secondary flex-grow-1"><?= htmlspecialchars(mb_strimwidth($item['ringkasan_karya'], 0, 155, '...')) ?></p>
                        <div class="d-flex flex-wrap gap-1 mb-3">
                            <?php foreach ($daftar_bahasa as $bhs): ?>
                                <span class="badge bg-body-tertiary text-body border badge-lang"><?= htmlspecialchars($bhs) ?></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex align-items-center gap-1 pt-3 border-top">
                            <button type="button" class="btn btn-sm btn-warning fw-semibold flex-grow-1"
                                data-bs-toggle="modal" data-bs-target="#modalDetailKarya"
                                data-id="<?= $id ?>"
                                data-pilar="<?= htmlspecialchars($pilar) ?>"
                                data-judul="<?= htmlspecialchars($item['judul_karya']) ?>"
                                data-kategori="<?= htmlspecialchars(($item['kategori_karya'] ?? $pilar) . ' • ' . $item['tahun_akademik']) ?>"
                                data-ringkasan="<?= htmlspecialchars($item['ringkasan_karya']) ?>"
                                data-stack="<?= htmlspecialchars($stack) ?>"
                                data-demo="<?= htmlspecialchars($item['tautan_demo'] ?? '') ?>"
                                data-github="<?= htmlspecialchars($item['tautan_github'] ?? '') ?>"
                                data-dokumen="<?= $ada_berkas ? 'babad-karya.php?unduh=' . $id : '' ?>">
                                Detail &amp; Sitasi
                            </button>
                            <?php if ($ada_berkas): ?>
                                <a href="babad-karya.php?unduh=<?= $id ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Unduh Dokumen PDF">
                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                </a>
                            <?php endif; ?>
                            <span class="small text-body-secondary px-1" title="Dilihat">
                                <i class="bi bi-eye me-1"></i><span id="view-<?= $id ?>"><?= $dilihat ?></span>
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="kirimApresiasi(<?= $id ?>, this)" title="Apresiasi">
                                <i class="bi bi-heart-fill me-1"></i><span id="apr-<?= $id ?>"><?= $apresiasi ?></span>
                            </button>
                            <?php if (!empty($item['tautan_github'])): ?>
                                <a href="<?= htmlspecialchars($item['tautan_github']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Repositori GitHub">
                                    <i class="bi bi-github"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<div class="modal fade" id="modalFotoTrah" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-warning">
            <div class="modal-header border-secondary">
                <h6 class="modal-title fw-bold text-warning" id="modalFotoTrahJudul"></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-2">
                <img src="" id="modalFotoTrahImg" alt="Dokumentasi Trah" class="img-fluid rounded-2 ultra-hd-render" style="max-height: 75vh;">
            </div>
            <div class="modal-footer border-secondary justify-content-between">
                <a href="#" id="modalFotoTrahLink" target="_blank" class="btn btn-sm btn-warning fw-semibold">
                    <i class="bi bi-arrows-fullscreen me-1"></i>Buka Gambar Asli (Zoom Bebas)
                </a>
                <button type="button" class="btn btn-sm btn-outline-light" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalDetailKarya" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <span class="badge text-bg-warning mb-1" id="mKategori"></span>
                    <h5 class="modal-title fw-bold" id="mJudul"></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-body-secondary" id="mRingkasan"></p>
                <div class="p-3 rounded-3 bg-body-tertiary border mb-3">
                    <div class="small fw-bold mb-1">Bahasa Pemrograman, Basis Data &amp; Metodologi:</div>
                    <div class="small" id="mStack"></div>
                </div>
                <div class="p-3 rounded-3 bg-body-tertiary border">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-bold">Format Sitasi Akademik (APA):</span>
                        <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="salinSitasi()">Salin</button>
                    </div>
                    <div class="small text-body-secondary" id="mSitasi"></div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="mBtnDokumen" target="_blank" class="btn btn-primary d-none"><i class="bi bi-file-earmark-pdf me-1"></i>Unduh Dokumen PDF</a>
                <a href="#" id="mBtnGithub" target="_blank" class="btn btn-outline-secondary d-none"><i class="bi bi-github me-1"></i>GitHub</a>
                <a href="#" id="mBtnDemo" target="_blank" class="btn btn-warning fw-semibold d-none"><i class="bi bi-box-arrow-up-right me-1"></i>Buka Sistem</a>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-light py-4 mt-5 border-top border-warning">
    <div class="container d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small">
        <div>&copy; <?= date('Y') ?> <strong>R. ADI PRANATA SETIAWAN</strong> — Teknik Informatika Universitas Islam Madura.</div>
        <div class="text-warning">Bootstrap 5.3.3 • PHP 8 PDO • MariaDB / phpMyAdmin</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const htmlEl = document.documentElement;
const btnTheme = document.getElementById('btnThemeToggle');
const iconTheme = document.getElementById('iconTheme');
function terapkanTema(tema) {
    htmlEl.setAttribute('data-bs-theme', tema);
    localStorage.setItem('tema_raden_uim', tema);
    iconTheme.className = tema === 'dark' ? 'bi bi-sun text-warning' : 'bi bi-moon-stars';
}
terapkanTema(localStorage.getItem('tema_raden_uim') || 'light');
btnTheme.addEventListener('click', () => terapkanTema(htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark'));

document.getElementById('modalFotoTrah').addEventListener('show.bs.modal', e => {
    const trigger = e.relatedTarget;
    const src = trigger.getAttribute('data-src');
    document.getElementById('modalFotoTrahJudul').textContent = trigger.getAttribute('data-caption');
    document.getElementById('modalFotoTrahImg').src = src;
    document.getElementById('modalFotoTrahLink').href = src;
});

new Chart(document.getElementById('chartKompetensi'), {
    type: 'doughnut',
    data: {
        labels: ['Pendidikan', 'Perkuliahan (Proyek)', 'Penelitian (Riset & Proposal)', 'Pengabdian'],
        datasets: [{
            data: [<?= $hitung_pilar['pendidikan'] ?>, <?= $hitung_pilar['perkuliahan'] ?>, <?= $hitung_pilar['penelitian'] ?>, <?= $hitung_pilar['pengabdian'] ?>],
            backgroundColor: ['#198754', '#0d6efd', '#d97706', '#0dcaf0'],
            borderWidth: 2
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
});

document.querySelectorAll('#filterPilarBeranda button').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#filterPilarBeranda button').forEach(b => {
            b.classList.remove('btn-warning', 'fw-semibold', 'active');
            b.classList.add('btn-outline-secondary');
        });
        btn.classList.remove('btn-outline-secondary');
        btn.classList.add('btn-warning', 'fw-semibold', 'active');
        const f = btn.getAttribute('data-filter');
        document.querySelectorAll('.item-showcase').forEach(card => {
            card.style.display = (f === 'all' || card.getAttribute('data-pilar') === f) ? '' : 'none';
        });
    });
});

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

const modalDetail = document.getElementById('modalDetailKarya');
modalDetail.addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget;
    const id = b.getAttribute('data-id');
    const pilar = b.getAttribute('data-pilar');
    const judul = b.getAttribute('data-judul');
    const kat = b.getAttribute('data-kategori');
    const tahun = kat.split('•').pop().trim();
    document.getElementById('mJudul').textContent = judul;
    document.getElementById('mKategori').textContent = kat;
    document.getElementById('mRingkasan').textContent = b.getAttribute('data-ringkasan');
    document.getElementById('mStack').textContent = b.getAttribute('data-stack');
    document.getElementById('mSitasi').textContent = pilar === 'penelitian'
        ? `Setiawan, R. A. P. (${tahun}). ${judul}. Program Studi Teknik Informatika, Fakultas Teknik, Universitas Islam Madura, Pamekasan.`
        : `Setiawan, R. A. P. (${tahun}). ${judul}. Portal Akademik Teknik Informatika Universitas Islam Madura.`;

    const fd = new FormData();
    fd.append('id', id);
    fd.append('jenis', 'lihat');
    fetch('index.php?api=interaksi', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(res => {
            if (res.status === 'ok') {
                const vEl = document.getElementById('view-' + id);
                if (vEl) vEl.textContent = res.total;
            }
        });

    const setLink = (elId, url) => {
        const el = document.getElementById(elId);
        if (url) { el.href = url; el.classList.remove('d-none'); } else { el.classList.add('d-none'); }
    };
    setLink('mBtnDemo', b.getAttribute('data-demo'));
    setLink('mBtnGithub', b.getAttribute('data-github'));
    setLink('mBtnDokumen', b.getAttribute('data-dokumen'));
});

function salinSitasi() {
    navigator.clipboard.writeText(document.getElementById('mSitasi').textContent);
    alert('Format sitasi berhasil disalin.');
}
</script>
</body>
</html>
