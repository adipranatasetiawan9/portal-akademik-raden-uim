<?php
require_once __DIR__ . '/sambungan_brankas.php';

$brankas = buka_brankas_data();
$profil  = $brankas->query("SELECT * FROM profil_akademik WHERE id_profil = 1")->fetch();
$karya_pilihan = $brankas->query("SELECT * FROM arsip_pusaka_karya ORDER BY id_pusaka ASC LIMIT 6")->fetchAll();
$baris_riwayat = array_filter(array_map('trim', explode("\n", $profil['riwayat_pendidikan'] ?? '')));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($profil['nama_lengkap']) ?> | Portal Akademik &amp; Rekayasa Sistem</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        .gerbang-utama {
            position: relative;
            background: linear-gradient(rgba(15, 20, 28, 0.82), rgba(15, 20, 28, 0.90)),
                        url('https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=1400&q=80') center/cover no-repeat;
            padding: 6rem 0 5rem;
            border-bottom: 3px solid #c59b27;
        }
        .bingkai-profil {
            border: 2px solid #1e293b;
            border-radius: 4px;
            background-color: #ffffff;
            padding: 6px;
            cursor: zoom-in;
            transition: border-color 0.2s ease;
        }
        .bingkai-profil:hover {
            border-color: #c59b27;
        }
        .foto-profil-hd {
            width: 100%;
            max-width: 300px;
            aspect-ratio: 2 / 3;
            object-fit: cover;
            object-position: top center;
            image-rendering: high-quality;
        }
        .kartu-pilar {
            border: 1px solid #cbd5e1;
            border-top: 3px solid #0f172a;
            border-radius: 4px;
            background: #ffffff;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }
        .kartu-pilar:hover {
            transform: translateY(-4px);
            border-top-color: #c59b27;
        }
        .kartu-karya {
            border: 1px solid #d0d5dd;
            border-radius: 4px;
        }
        .sampul-karya {
            height: 185px;
            object-fit: cover;
            border-bottom: 1px solid #e2e8f0;
        }
    </style>
</head>
<body class="bg-light text-dark">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom border-secondary">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <?= htmlspecialchars($profil['nama_lengkap']) ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navigasiKeraton">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navigasiKeraton">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 small text-uppercase fw-semibold">
                <li class="nav-item"><a class="nav-link active text-warning" href="index.php">Beranda</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Pendidikan</a>
                    <ul class="dropdown-menu dropdown-menu-dark rounded-1">
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=pendidikan">Semua Arsip Pendidikan</a></li>
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=pendidikan&kategori=Modul+%26+Bahan+Ajar">Modul &amp; Bahan Ajar</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Perkuliahan</a>
                    <ul class="dropdown-menu dropdown-menu-dark rounded-1">
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=perkuliahan">Semua Luaran Perkuliahan</a></li>
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=perkuliahan&kategori=Tugas+Harian">Tugas Harian Mata Kuliah</a></li>
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=perkuliahan&kategori=Proyek+Aplikasi">Proyek Aplikasi Sistem</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Penelitian</a>
                    <ul class="dropdown-menu dropdown-menu-dark rounded-1">
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=penelitian">Semua Hasil Penelitian</a></li>
                        <li><a class="dropdown-item" href="babad-karya.php?pilar=penelitian&kategori=Jurnal+Ilmiah+Scopus+%2F+SINTA+1">Jurnal Ilmiah Scopus / SINTA 1</a></li>
                    </ul>
                </li>
                <li class="nav-item"><a class="nav-link" href="babad-karya.php?pilar=pengabdian">Pengabdian</a></li>
                <li class="nav-item"><a class="nav-link text-info" href="kendali-raden/index.php"><i class="bi bi-cloud-upload"></i> Unggah &amp; Kendali</a></li>
            </ul>
        </div>
    </div>
</nav>

<header class="gerbang-utama text-center text-white">
    <div class="container">
        <span class="badge bg-warning text-dark text-uppercase px-3 py-2 mb-3 rounded-1 fw-bold">
            Portal Akademik, Riset Ilmiah &amp; Rekayasa Perangkat Lunak
        </span>
        <h1 class="display-5 fw-bold text-uppercase mb-3">REKAM JEJAK REKAYASA SISTEM</h1>
        <p class="lead fst-italic mx-auto text-light opacity-75" style="max-width: 780px;">
            &ldquo;<?= htmlspecialchars($profil['kutipan_gerbang']) ?>&rdquo;
        </p>
    </div>
</header>

<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-md-4 text-center">
                <div class="bingkai-profil shadow-sm d-inline-block" data-bs-toggle="modal" data-bs-target="#modalFotoProfil" title="Klik untuk melihat resolusi asli Ultra HD">
                    <img src="<?= htmlspecialchars($profil['foto_profil']) ?>"
                         onerror="this.src='https://ui-avatars.com/api/?name=R+Adi+Pranata+Setiawan&size=600&background=0f172a&color=facc15&bold=true'"
                         alt="<?= htmlspecialchars($profil['nama_lengkap']) ?>"
                         class="img-fluid rounded-1 foto-profil-hd">
                </div>
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-1" data-bs-toggle="modal" data-bs-target="#modalFotoProfil">
                        <i class="bi bi-arrows-fullscreen"></i> Lihat Resolusi Penuh
                    </button>
                </div>
            </div>
            <div class="col-md-8">
                <h2 class="h3 fw-bold text-primary mb-1"><?= htmlspecialchars($profil['nama_lengkap']) ?></h2>
                <p class="text-uppercase small fw-bold text-secondary mb-3">
                    <?= htmlspecialchars($profil['subjudul_akademik']) ?>
                </p>
                <div class="p-3 bg-light border rounded-1 mb-3">
                    <h3 class="h6 fw-bold text-dark text-uppercase mb-2">Profil Pendidikan &amp; Kompetensi Rekayasa:</h3>
                    <ul class="list-unstyled mb-0 small text-dark lh-lg">
                        <?php foreach ($baris_riwayat as $baris): ?>
                            <li><?= htmlspecialchars($baris) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p class="small text-muted fst-italic mb-0">
                    &ldquo;<?= htmlspecialchars($profil['narasi_profil']) ?>&rdquo;
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Modal Lightbox Foto Profil Resolusi Asli -->
<div class="modal fade" id="modalFotoProfil" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-1 border-0">
            <div class="modal-header bg-dark text-white py-2">
                <h3 class="h6 modal-title mb-0"><?= htmlspecialchars($profil['nama_lengkap']) ?> &mdash; Resolusi Asli</h3>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center bg-black p-2">
                <img src="<?= htmlspecialchars($profil['foto_profil']) ?>"
                     onerror="this.src='https://ui-avatars.com/api/?name=R+Adi+Pranata+Setiawan&size=600&background=0f172a&color=facc15&bold=true'"
                     alt="<?= htmlspecialchars($profil['nama_lengkap']) ?>"
                     class="img-fluid">
            </div>
            <div class="modal-footer py-2 justify-content-between">
                <span class="small text-muted">Berkas asli tanpa kompresi server</span>
                <a href="<?= htmlspecialchars($profil['foto_profil']) ?>" target="_blank" class="btn btn-sm btn-primary rounded-1">
                    <i class="bi bi-box-arrow-up-right"></i> Buka Tab Baru (100% Zoom)
                </a>
            </div>
        </div>
    </div>
</div>

<section class="py-5 bg-light border-bottom">
    <div class="container">
        <div class="row align-items-center g-4 mb-5">
            <div class="col-md-5">
                <img src="https://images.unsplash.com/photo-1555066931-4365d14bab8c?auto=format&fit=crop&w=800&q=80"
                     alt="Arsitektur Kode dari Perangkat Lunak Mobile"
                     class="img-fluid rounded-1 border shadow-sm">
            </div>
            <div class="col-md-7">
                <h2 class="h3 fw-bold text-primary mb-3">Arsitektur Kode dari Perangkat Lunak Mobile</h2>
                <p class="text-secondary">
                    Seluruh sistem informasi pada portofolio ini dirancang, dikompilasi, dan diuji secara mandiri menggunakan lingkungan server Termux serta penyunting kode Acode pada perangkat mobile. Keterbatasan perangkat keras justru membentuk disiplin efisiensi kode, perancangan struktur basis data yang ringan, serta penguasaan menyeluruh pada lapisan backend maupun frontend.
                </p>
                <p class="text-secondary mb-0">
                    Setiap perancangan perangkat lunak mengacu pada kajian literatur sistematis (Systematic Literature Review) sehingga pemilihan algoritma, struktur basis data, maupun tata letak antarmuka memiliki landasan akademik yang dapat dipertanggungjawabkan.
                </p>
            </div>
        </div>

        <div class="row align-items-center g-4">
            <div class="col-md-7 order-2 order-md-1">
                <h2 class="h3 fw-bold text-primary mb-3">Transparansi Repositori &amp; Publikasi Ilmiah</h2>
                <p class="text-secondary">
                    Kredibilitas seorang pengembang perangkat lunak dan peneliti di bidang informatika dibuktikan melalui kode sumber yang terbuka untuk diaudit, aplikasi yang beroperasi pada server produksi, serta naskah publikasi ilmiah yang terstruktur.
                </p>
                <p class="text-secondary mb-0">
                    Seluruh arsip proyek tugas harian, sistem informasi, dan artikel jurnal pada portal ini terintegrasi langsung dengan repositori GitHub resmi serta berkas dokumen yang dapat diunduh untuk keperluan evaluasi akademik maupun kolaborasi profesional.
                </p>
            </div>
            <div class="col-md-5 order-1 order-md-2">
                <img src="https://images.unsplash.com/photo-1504639725590-34d0984388bd?auto=format&fit=crop&w=800&q=80"
                     alt="Transparansi Repositori dan Publikasi Ilmiah"
                     class="img-fluid rounded-1 border shadow-sm">
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-white border-bottom">
    <div class="container">
        <div class="text-center mb-4">
            <h2 class="h4 fw-bold text-uppercase">Empat Pilar Rekayasa &amp; Keilmuan</h2>
        </div>
        <div class="row g-3 text-center">
            <div class="col-6 col-md-3">
                <div class="p-4 h-100 kartu-pilar shadow-sm">
                    <i class="bi bi-code-slash fs-1 text-primary mb-2 d-block"></i>
                    <h3 class="h6 fw-bold mb-1">Presisi Arsitektur</h3>
                    <p class="small text-muted mb-0">Struktur backend PHP (PDO) yang aman dengan tata letak Bootstrap 5 mandiri.</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-4 h-100 kartu-pilar shadow-sm">
                    <i class="bi bi-phone fs-1 text-success mb-2 d-block"></i>
                    <h3 class="h6 fw-bold mb-1">Kemandirian Mobile</h3>
                    <p class="small text-muted mb-0">Membangun ekosistem server penuh langsung dari perangkat lunak mobile.</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-4 h-100 kartu-pilar shadow-sm">
                    <i class="bi bi-journal-check fs-1 text-warning mb-2 d-block"></i>
                    <h3 class="h6 fw-bold mb-1">Riset Bereputasi</h3>
                    <p class="small text-muted mb-0">Penerapan metode SPK, SIG, dan Blockchain berstandar jurnal ilmiah.</p>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-4 h-100 kartu-pilar shadow-sm">
                    <i class="bi bi-shield-check fs-1 text-danger mb-2 d-block"></i>
                    <h3 class="h6 fw-bold mb-1">Integritas Akademik</h3>
                    <p class="small text-muted mb-0">Menjaga orisinalitas karya dan marwah Universitas Islam Madura.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5 bg-light">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="h4 fw-bold mb-0">Repositori Proyek &amp; Publikasi Terdokumentasi</h2>
                <p class="small text-muted mb-0">Terhubung langsung dengan github.com/adipranatasetiawan9</p>
            </div>
            <a href="babad-karya.php?pilar=semua" class="btn btn-sm btn-dark rounded-1">Semua Arsip</a>
        </div>
        <div class="row g-4">
            <?php foreach ($karya_pilihan as $item): ?>
                <div class="col-md-6 col-lg-4">
                    <article class="card h-100 kartu-karya bg-white shadow-sm">
                        <img src="<?= htmlspecialchars($item['sampul_gambar']) ?>" class="card-img-top sampul-karya" alt="<?= htmlspecialchars($item['judul_karya']) ?>">
                        <div class="card-body d-flex flex-column">
                            <div class="mb-2 d-flex flex-wrap gap-1">
                                <span class="badge bg-primary text-uppercase rounded-1"><?= htmlspecialchars($item['pilar_babad']) ?></span>
                                <span class="badge bg-dark rounded-1"><?= htmlspecialchars($item['kategori_karya']) ?></span>
                                <span class="badge bg-secondary rounded-1"><?= htmlspecialchars($item['tahun_akademik']) ?></span>
                            </div>
                            <h3 class="h6 fw-bold text-dark"><?= htmlspecialchars($item['judul_karya']) ?></h3>
                            <p class="small text-muted flex-grow-1"><?= htmlspecialchars($item['ringkasan_karya']) ?></p>
                            <div class="pt-2 border-top d-flex flex-wrap gap-2">
                                <?php if (!empty($item['berkas_dokumen'])): ?>
                                    <a href="<?= htmlspecialchars($item['berkas_dokumen']) ?>" target="_blank" class="btn btn-sm btn-success rounded-1">
                                        <i class="bi bi-file-earmark-arrow-down"></i> Unduh Berkas
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($item['tautan_demo'])): ?>
                                    <a href="<?= htmlspecialchars($item['tautan_demo']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-1">
                                        <i class="bi bi-globe"></i> Buka Sistem
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($item['tautan_github'])): ?>
                                    <a href="<?= htmlspecialchars($item['tautan_github']) ?>" target="_blank" class="btn btn-sm btn-outline-dark rounded-1">
                                        <i class="bi bi-github"></i> GitHub
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<footer class="bg-white border-top py-4 text-center small text-muted">
    <div class="container">
        &copy; <?= date('Y') ?> Portal Akademik &amp; Rekayasa Sistem &mdash; <?= htmlspecialchars($profil['nama_lengkap']) ?>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
