<?php
// Konfigurasi Koneksi Basis Data Ganda (Termux Lokal & Hosting Produksi)
// Dirakit oleh R. Adi Pranata Setiawan — Teknik Informatika UIM

declare(strict_types=1);

function buka_brankas_data(): PDO {
    $host_aktif = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $mode_lokal = str_contains($host_aktif, '127.0.0.1') || str_contains($host_aktif, 'localhost');

    if ($mode_lokal) {
        $db_host = '127.0.0.1';
        $db_nama = 'brankas_raden_uim';
        $db_user = 'raden_it';
        $db_pass = 'keraton2026';
    } else {
        $db_host = 'sql202.infinityfree.com';
        $db_nama = 'if0_43578752_raden_uim';
        $db_user = 'if0_43578752';
        $db_pass = '9a01kCF6mVlK7';
    }

    try {
        $jalur_dsn = "mysql:host={$db_host};dbname={$db_nama};charset=utf8mb4";
        $opsi_pdo = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($jalur_dsn, $db_user, $db_pass, $opsi_pdo);
        rapikan_skema_dan_data($pdo);
        return $pdo;
    } catch (PDOException $galat) {
        die("Koneksi Basis Data Gagal: " . htmlspecialchars($galat->getMessage()));
    }
}

function rapikan_skema_dan_data(PDO $pdo): void {
    try {
        $kolom = $pdo->query("SHOW COLUMNS FROM arsip_pusaka_karya")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('teknologi_stack', $kolom, true)) {
            $pdo->exec("ALTER TABLE arsip_pusaka_karya ADD COLUMN teknologi_stack varchar(255) DEFAULT 'PHP 8, MariaDB (phpMyAdmin), Bootstrap 5.3.3' AFTER ringkasan_karya");
        }
        if (!in_array('jumlah_dilihat', $kolom, true)) {
            $pdo->exec("ALTER TABLE arsip_pusaka_karya ADD COLUMN jumlah_dilihat int(11) NOT NULL DEFAULT 0");
        }
        if (!in_array('jumlah_unduh', $kolom, true)) {
            $pdo->exec("ALTER TABLE arsip_pusaka_karya ADD COLUMN jumlah_unduh int(11) NOT NULL DEFAULT 0");
        }
        if (!in_array('jumlah_apresiasi', $kolom, true)) {
            $pdo->exec("ALTER TABLE arsip_pusaka_karya ADD COLUMN jumlah_apresiasi int(11) NOT NULL DEFAULT 0");
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS pengaturan_visual_menu (
            kode_menu varchar(30) PRIMARY KEY,
            judul_banner varchar(180) NOT NULL,
            subjudul_banner text NOT NULL,
            gambar_banner varchar(255) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS log_aktivitas_kendali (
            id_log int(11) NOT NULL AUTO_INCREMENT,
            aksi_judul varchar(180) NOT NULL,
            alamat_ip varchar(64) DEFAULT '',
            waktu_catat timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id_log)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS pengaturan_sistem (
            kunci varchar(60) PRIMARY KEY,
            nilai varchar(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $cek1 = $pdo->query("SELECT nilai FROM pengaturan_sistem WHERE kunci = 'kalibrasi_data_murni_v1'")->fetchColumn();
        if (!$cek1) {
            $pdo->exec("ALTER TABLE arsip_pusaka_karya MODIFY jumlah_dilihat int(11) NOT NULL DEFAULT 0");
            $pdo->exec("ALTER TABLE arsip_pusaka_karya MODIFY jumlah_unduh int(11) NOT NULL DEFAULT 0");
            $pdo->exec("ALTER TABLE arsip_pusaka_karya MODIFY jumlah_apresiasi int(11) NOT NULL DEFAULT 0");
            $pdo->exec("UPDATE arsip_pusaka_karya SET jumlah_dilihat = 0, jumlah_unduh = 0, jumlah_apresiasi = 0");

            $pdo->exec("UPDATE arsip_pusaka_karya SET pilar_babad = 'perkuliahan' WHERE kategori_karya NOT LIKE '%Jurnal%' AND judul_karya NOT LIKE '%Jurnal%'");
            $pdo->exec("UPDATE arsip_pusaka_karya SET pilar_babad = 'penelitian' WHERE kategori_karya LIKE '%Jurnal%' OR judul_karya LIKE '%Evaluasi Capaian OBE%'");

            $kol_profil = $pdo->query("SHOW COLUMNS FROM profil_akademik")->fetchAll(PDO::FETCH_COLUMN);
            $afiliasi_lengkap = 'Mahasiswa Program Studi Teknik Informatika — Universitas Islam Madura (UIM) | TRAH Keraton Kerajaan Tulungagung';
            if (in_array('afiliasi', $kol_profil, true)) {
                $pdo->prepare("UPDATE profil_akademik SET afiliasi = ?")->execute([$afiliasi_lengkap]);
            }
            if (in_array('status_akademik', $kol_profil, true)) {
                $pdo->prepare("UPDATE profil_akademik SET status_akademik = ?")->execute([$afiliasi_lengkap]);
            }
            $pdo->exec("INSERT INTO pengaturan_sistem (kunci, nilai) VALUES ('kalibrasi_data_murni_v1', '1')");
        }

        $cek2 = $pdo->query("SELECT nilai FROM pengaturan_sistem WHERE kunci = 'kalibrasi_stack_github_v2'")->fetchColumn();
        if (!$cek2) {
            $pemetaan_repo = [
                [
                    'pola'   => '%BloodChain%',
                    'stack'  => 'HTML, CSS, JavaScript, Blockchain',
                    'github' => 'https://github.com/adipranatasetiawan9/BloodChainMalaysia2026',
                ],
                [
                    'pola'   => '%1448H%',
                    'stack'  => 'JavaScript, HTML, CSS, Node.js',
                    'github' => 'https://github.com/adipranatasetiawan9/server-system-initiated-1448H',
                ],
                [
                    'pola'   => '%SIG%',
                    'stack'  => 'HTML, CSS, JavaScript, Leaflet GIS',
                    'github' => 'https://github.com/adipranatasetiawan9/sig-sumenep-faskes',
                ],
                [
                    'pola'   => '%UMKM%',
                    'stack'  => 'JavaScript, HTML, CSS, PHP & MariaDB',
                    'github' => 'https://github.com/adipranatasetiawan9/UMKM-Konten-Promosi',
                ],
                [
                    'pola'   => '%SIAKAD%',
                    'stack'  => 'PHP 8, PDO, MariaDB (phpMyAdmin), Bootstrap 5.3.3',
                    'github' => 'https://github.com/adipranatasetiawan9/siakad-capaian-obe-seminar-proposal-tugas-akhir',
                ],
            ];

            $stmt_stack = $pdo->prepare("UPDATE arsip_pusaka_karya SET teknologi_stack = ?, tautan_github = COALESCE(NULLIF(tautan_github, ''), ?) WHERE judul_karya LIKE ?");
            foreach ($pemetaan_repo as $repo) {
                $stmt_stack->execute([$repo['stack'], $repo['github'], $repo['pola']]);
            }

            $pdo->exec("INSERT INTO pengaturan_sistem (kunci, nilai) VALUES ('kalibrasi_stack_github_v2', '1')");
        }

        $cek3 = $pdo->query("SELECT nilai FROM pengaturan_sistem WHERE kunci = 'kalibrasi_jurnal_sinta1_v3'")->fetchColumn();
        if (!$cek3) {
            $judul_jurnal = 'Rancang Bangun Aplikasi Contoh Tugas UAS pada Universitas Islam Madura';
            $kategori_jurnal = 'Jurnal Ilmiah SINTA 1';
            $ringkasan_jurnal = 'Naskah artikel ilmiah (29 halaman) pada Program Studi Teknik Informatika Universitas Islam Madura (bimbingan Dr. Hozairi, S.T., M.T.) yang merancang dan memverifikasi aplikasi web SIAKAD OBE-EWS berbasis PHP (PDO), MySQL/MariaDB, dan Bootstrap 5. Sistem mengeksekusi aturan penilaian kampus (presensi Sakit -2, Izin -3, Alpa -4; bobot 15% presensi, 15% tugas, 30% UTS, 40% UAS), pemetaan CPMK, peringatan dini tiga tingkat, evaluasi mata kuliah dengan Simple Additive Weighting (SAW), serta kontrol periode input nilai oleh BAAK.';
            $stack_jurnal = 'PHP 8 (PDO), MariaDB (phpMyAdmin), Bootstrap 5, Chart.js, SAW & OBE';
            $demo_jurnal = 'http://siakad-obe-uim.kesug.com';
            $github_jurnal = 'https://github.com/adipranatasetiawan9/siakad-capaian-obe-seminar-proposal-tugas-akhir';
            $berkas_jurnal = 'pusaka-dokumen/Jurnal_SIAKAD_OBE_EWS_UIM_ID.pdf';

            $stmt_cek = $pdo->query("SELECT id_pusaka FROM arsip_pusaka_karya WHERE pilar_babad = 'penelitian' OR judul_karya LIKE '%Simple Additive Weighting%' ORDER BY id_pusaka ASC LIMIT 1");
            $id_jurnal = $stmt_cek->fetchColumn();

            if ($id_jurnal) {
                $sql_upd = "UPDATE arsip_pusaka_karya
                            SET pilar_babad = 'penelitian',
                                kategori_karya = ?,
                                tahun_akademik = '2026',
                                judul_karya = ?,
                                ringkasan_karya = ?,
                                teknologi_stack = ?,
                                berkas_dokumen = ?,
                                tautan_demo = ?,
                                tautan_github = ?
                            WHERE id_pusaka = ?";
                $pdo->prepare($sql_upd)->execute([
                    $kategori_jurnal,
                    $judul_jurnal,
                    $ringkasan_jurnal,
                    $stack_jurnal,
                    $berkas_jurnal,
                    $demo_jurnal,
                    $github_jurnal,
                    $id_jurnal
                ]);
            } else {
                $sql_ins = "INSERT INTO arsip_pusaka_karya (pilar_babad, kategori_karya, tahun_akademik, judul_karya, ringkasan_karya, teknologi_stack, berkas_dokumen, tautan_demo, tautan_github, jumlah_dilihat, jumlah_unduh, jumlah_apresiasi)
                            VALUES ('penelitian', ?, '2026', ?, ?, ?, ?, ?, ?, 0, 0, 0)";
                $pdo->prepare($sql_ins)->execute([
                    $kategori_jurnal,
                    $judul_jurnal,
                    $ringkasan_jurnal,
                    $stack_jurnal,
                    $berkas_jurnal,
                    $demo_jurnal,
                    $github_jurnal
                ]);
            }

            $pdo->exec("INSERT INTO pengaturan_sistem (kunci, nilai) VALUES ('kalibrasi_jurnal_sinta1_v3', '1')");
        }
    } catch (Throwable $e) {
    }
}

function catat_log_kendali(PDO $pdo, string $aksi): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $pdo->prepare("INSERT INTO log_aktivitas_kendali (aksi_judul, alamat_ip) VALUES (?, ?)")->execute([$aksi, $ip]);
    } catch (Throwable $e) {
    }
}

function ambil_foto_trah(PDO $pdo, string $kunci_db, string $prefix_file, string $base_dir, string $judul_fallback): string {
    try {
        $stmt = $pdo->prepare("SELECT nilai FROM pengaturan_sistem WHERE kunci = ?");
        $stmt->execute([$kunci_db]);
        $val = trim((string)$stmt->fetchColumn());
        if ($val !== '' && file_exists($base_dir . '/' . ltrim($val, '/'))) {
            return $val;
        }
    } catch (Throwable $e) {
    }

    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $rel = "pusaka-media/{$prefix_file}.{$ext}";
        if (file_exists($base_dir . '/' . $rel)) {
            return $rel;
        }
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="520" viewBox="0 0 800 520">'
         . '<defs><linearGradient id="gTrah" x1="0%" y1="0%" x2="100%" y2="100%">'
         . '<stop offset="0%" stop-color="#0f172a"/><stop offset="100%" stop-color="#1e293b"/></linearGradient></defs>'
         . '<rect width="800" height="520" fill="url(#gTrah)"/>'
         . '<rect x="36" y="36" width="728" height="448" rx="18" fill="none" stroke="#d97706" stroke-width="2" stroke-dasharray="10 6"/>'
         . '<text x="400" y="235" fill="#fbbf24" font-family="serif" font-size="22" font-weight="bold" text-anchor="middle">TRAH KERATON KERAJAAN TULUNGAGUNG</text>'
         . '<text x="400" y="275" fill="#e2e8f0" font-family="sans-serif" font-size="16" text-anchor="middle">' . htmlspecialchars($judul_fallback) . '</text>'
         . '<text x="400" y="315" fill="#94a3b8" font-family="sans-serif" font-size="13" text-anchor="middle">Unggah foto melalui menu Kendali &gt; Tab Profil</text>'
         . '</svg>';
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

function tentukan_gambar_karya(array $item, string $base_dir): string {
    $judul = (string)($item['judul_karya'] ?? '');
    $v = '?v=20261206f';
    if (stripos($judul, 'BRImo') !== false) {
        $g = trim((string)($item['gambar_karya'] ?? ''));
        if ($g !== '' && file_exists($base_dir . '/' . $g)) {
            return $g . $v;
        }
    }
    $map = [
        'BloodChain' => 'pusaka-media/vis_bloodchain.png',
        '1448H' => 'pusaka-media/vis_server1448h.png',
        'Sumenep' => 'pusaka-media/vis_sig_sumenep.png',
        'UMKM' => 'pusaka-media/vis_umkm_promo.png',
        'SIAKAD Capaian OBE' => 'pusaka-media/vis_siakad_obe.png',
        'Rancang Bangun Aplikasi Contoh Tugas UAS' => 'pusaka-media/vis_jurnal_sinta1.png',
        'Portal Dukungan Publik' => 'pusaka-media/vis_portal_qris.png',
        'Proposal Tugas Akhir' => 'pusaka-media/vis_proposal_ta.png',
    ];
    foreach ($map as $kata => $file) {
        if (stripos($judul, $kata) !== false && file_exists($base_dir . '/' . $file)) {
            return $file . $v;
        }
    }
    $g = trim((string)($item['gambar_karya'] ?? ''));
    return ($g !== '' && file_exists($base_dir . '/' . $g)) ? $g . $v : 'pusaka-media/vis_siakad_obe.png' . $v;
}

function buat_ilustrasi_karya(int $id, string $judul, string $pilar): string {
    $j_low = strtolower($judul);

    if ($pilar === 'penelitian' || str_contains($j_low, 'tugas uas') || str_contains($j_low, 'saw') || str_contains($j_low, 'evaluasi capaian')) {
        $bg1 = '#1e293b'; $bg2 = '#0f172a'; $aksen = '#f59e0b'; $label = 'JURNAL SINTA 1 // SIAKAD OBE-EWS & SAW';
        $elemen = '<rect x="80" y="90" width="640" height="270" rx="16" fill="#0b1120" stroke="#334155" stroke-width="2"/>'
                . '<rect x="130" y="230" width="55" height="90" rx="6" fill="#38bdf8"/>'
                . '<rect x="215" y="185" width="55" height="135" rx="6" fill="#10b981"/>'
                . '<rect x="300" y="145" width="55" height="175" rx="6" fill="#f59e0b"/>'
                . '<rect x="385" y="165" width="55" height="155" rx="6" fill="#6366f1"/>'
                . '<polyline points="155,215 240,170 325,130 410,150 560,115" fill="none" stroke="#fbbf24" stroke-width="4"/>'
                . '<circle cx="560" cy="115" r="8" fill="#fbbf24"/>'
                . '<rect x="490" y="175" width="185" height="24" rx="5" fill="#1e293b"/>'
                . '<rect x="490" y="212" width="145" height="24" rx="5" fill="#1e293b"/>'
                . '<rect x="490" y="249" width="165" height="24" rx="5" fill="#1e293b"/>';
    } elseif (str_contains($j_low, 'siakad')) {
        $bg1 = '#172554'; $bg2 = '#1e3a8a'; $aksen = '#38bdf8'; $label = 'ACADEMIC SYSTEM // SIAKAD OBE';
        $elemen = '<rect x="70" y="80" width="660" height="290" rx="16" fill="#0f172a" stroke="#3b82f6" stroke-width="2"/>'
                . '<rect x="70" y="80" width="160" height="290" rx="16" fill="#1e293b"/>'
                . '<rect x="95" y="115" width="110" height="16" rx="4" fill="#38bdf8"/>'
                . '<rect x="95" y="150" width="90" height="12" rx="4" fill="#475569"/>'
                . '<rect x="95" y="175" width="100" height="12" rx="4" fill="#475569"/>'
                . '<rect x="260" y="115" width="135" height="75" rx="10" fill="#1e3a8a" stroke="#60a5fa"/>'
                . '<rect x="415" y="115" width="135" height="75" rx="10" fill="#065f46" stroke="#34d399"/>'
                . '<rect x="570" y="115" width="135" height="75" rx="10" fill="#78350f" stroke="#fbbf24"/>'
                . '<rect x="260" y="215" width="445" height="125" rx="10" fill="#1e293b"/>';
    } elseif (str_contains($j_low, 'umkm') || str_contains($j_low, 'pemasaran')) {
        $bg1 = '#064e3b'; $bg2 = '#047857'; $aksen = '#34d399'; $label = 'DIGITAL COMMERCE // UMKM';
        $elemen = '<rect x="85" y="85" width="630" height="280" rx="16" fill="#022c22" stroke="#10b981" stroke-width="2"/>'
                . '<rect x="120" y="120" width="170" height="210" rx="12" fill="#065f46"/>'
                . '<circle cx="205" cy="185" r="36" fill="#34d399" fill-opacity="0.3" stroke="#34d399" stroke-width="3"/>'
                . '<rect x="320" y="120" width="170" height="210" rx="12" fill="#065f46"/>'
                . '<circle cx="405" cy="185" r="36" fill="#fbbf24" fill-opacity="0.3" stroke="#fbbf24" stroke-width="3"/>'
                . '<rect x="520" y="120" width="160" height="210" rx="12" fill="#065f46"/>'
                . '<path d="M555 245 L585 205 L615 225 L650 175" fill="none" stroke="#34d399" stroke-width="4"/>';
    } elseif (str_contains($j_low, 'sig') || str_contains($j_low, 'geografis') || str_contains($j_low, 'sumenep')) {
        $bg1 = '#134e4a'; $bg2 = '#0f766e'; $aksen = '#2dd4bf'; $label = 'SPATIAL GIS // PEMETAAN KESEHATAN';
        $elemen = '<rect x="75" y="80" width="650" height="290" rx="16" fill="#042f2e" stroke="#2dd4bf" stroke-width="2"/>'
                . '<path d="M110 150 Q260 110 380 200 T690 180" fill="none" stroke="#14b8a6" stroke-width="3" stroke-dasharray="8 6"/>'
                . '<path d="M130 290 Q310 240 460 310 T680 270" fill="none" stroke="#0d9488" stroke-width="3"/>'
                . '<circle cx="240" cy="165" r="14" fill="#ef4444" stroke="#fff" stroke-width="3"/>'
                . '<circle cx="430" cy="215" r="16" fill="#f59e0b" stroke="#fff" stroke-width="3"/>'
                . '<circle cx="595" cy="175" r="14" fill="#10b981" stroke="#fff" stroke-width="3"/>'
                . '<line x1="240" y1="165" x2="430" y2="215" stroke="#fbbf24" stroke-width="2"/>'
                . '<line x1="430" y1="215" x2="595" y2="175" stroke="#fbbf24" stroke-width="2"/>';
    } elseif (str_contains($j_low, '1448h') || str_contains($j_low, 'server')) {
        $bg1 = '#1e1b4b'; $bg2 = '#312e81'; $aksen = '#a5b4fc'; $label = 'SERVER AUTOMATION // 1448H';
        $elemen = '<rect x="85" y="85" width="630" height="280" rx="16" fill="#0f172a" stroke="#6366f1" stroke-width="2"/>'
                . '<circle cx="240" cy="225" r="78" fill="#1e1b4b" stroke="#fbbf24" stroke-width="4"/>'
                . '<line x1="240" y1="225" x2="240" y2="170" stroke="#fbbf24" stroke-width="4"/>'
                . '<line x1="240" y1="225" x2="280" y2="225" stroke="#38bdf8" stroke-width="4"/>'
                . '<rect x="365" y="135" width="305" height="45" rx="8" fill="#1e293b" stroke="#4f46e5"/>'
                . '<rect x="365" y="200" width="305" height="45" rx="8" fill="#1e293b" stroke="#4f46e5"/>'
                . '<rect x="365" y="265" width="305" height="45" rx="8" fill="#1e293b" stroke="#4f46e5"/>'
                . '<circle cx="395" cy="157" r="6" fill="#10b981"/><circle cx="395" cy="222" r="6" fill="#10b981"/><circle cx="395" cy="287" r="6" fill="#fbbf24"/>';
    } else {
        $bg1 = '#450a0a'; $bg2 = '#7f1d1d'; $aksen = '#fca5a5'; $label = 'BLOCKCHAIN LEDGER // SUPPLY CHAIN';
        $elemen = '<rect x="75" y="85" width="650" height="280" rx="16" fill="#1f0707" stroke="#ef4444" stroke-width="2"/>'
                . '<rect x="115" y="165" width="130" height="120" rx="14" fill="#7f1d1d" stroke="#f87171" stroke-width="2.5"/>'
                . '<rect x="335" y="165" width="130" height="120" rx="14" fill="#7f1d1d" stroke="#fbbf24" stroke-width="2.5"/>'
                . '<rect x="555" y="165" width="130" height="120" rx="14" fill="#7f1d1d" stroke="#f87171" stroke-width="2.5"/>'
                . '<line x1="245" y1="225" x2="335" y2="225" stroke="#fbbf24" stroke-width="4"/>'
                . '<line x1="465" y1="225" x2="555" y2="225" stroke="#fbbf24" stroke-width="4"/>'
                . '<circle cx="400" cy="225" r="22" fill="#ef4444"/>';
    }

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="450" viewBox="0 0 800 450">'
         . '<defs><linearGradient id="bg'.$id.'" x1="0%" y1="0%" x2="100%" y2="100%">'
         . '<stop offset="0%" stop-color="'.$bg1.'"/><stop offset="100%" stop-color="'.$bg2.'"/></linearGradient></defs>'
         . '<rect width="800" height="450" fill="url(#bg'.$id.')"/>'
         . $elemen
         . '<text x="400" y="48" fill="'.$aksen.'" font-family="sans-serif" font-size="15" font-weight="bold" letter-spacing="2" text-anchor="middle">'.$label.'</text>'
         . '</svg>';
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}
