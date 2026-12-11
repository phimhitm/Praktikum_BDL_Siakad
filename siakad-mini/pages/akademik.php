<?php
$allMhs = $pdo->query("
    SELECT m.nim, m.nama, p.nama_prodi AS prodi, m.angkatan
    FROM mahasiswa m
    INNER JOIN prodi p ON m.kode_prodi = p.kode_prodi
    ORDER BY m.nim ASC
")->fetchAll();
$nimTerpilih = $_GET['nim'] ?? ($allMhs[0]['nim'] ?? '');
if (!in_array($nimTerpilih, array_column($allMhs, 'nim'), true) && !empty($allMhs)) {
    $nimTerpilih = $allMhs[0]['nim'];
}

// Profil Mahasiswa
$stmtProfil = $pdo->prepare("
    SELECT m.nim, m.nama, p.nama_prodi AS prodi, m.angkatan
    FROM mahasiswa m
    INNER JOIN prodi p ON m.kode_prodi = p.kode_prodi
    WHERE m.nim = ?
");
$stmtProfil->execute([$nimTerpilih]);
$profil = $stmtProfil->fetch();

// Transkrip Lintas Semester
$stmtTranskrip = $pdo->prepare("SELECT * FROM v_krs_lengkap WHERE nim = ? ORDER BY semester ASC, kode_mk ASC");
$stmtTranskrip->execute([$nimTerpilih]);
$transkrip = $stmtTranskrip->fetchAll();

/* Soal 2i: Rata-rata tertimbang kumulatif seluruh semester (nilai NULL tidak dihitung) */
$stmtKumulatif = $pdo->prepare("
    SELECT 
        COALESCE(SUM(mk.sks), 0) AS total_sks_tempuh,
        COALESCE(SUM(CASE WHEN k.nilai_angka IS NOT NULL THEN mk.sks ELSE 0 END), 0) AS total_sks_dinilai,
        ROUND(SUM(k.nilai_angka * mk.sks) / NULLIF(SUM(CASE WHEN k.nilai_angka IS NOT NULL THEN mk.sks ELSE 0 END), 0), 2) AS rata_tertimbang
    FROM krs k
    INNER JOIN matakuliah mk ON k.kode_mk = mk.kode_mk
    WHERE k.nim = ?
");
$stmtKumulatif->execute([$nimTerpilih]);
$rekapKumulatif = $stmtKumulatif->fetch();

/* Soal 2f: Daftar peserta suatu MK dengan filter angkatan */
$allMk = $pdo->query("SELECT kode_mk, nama_mk FROM matakuliah ORDER BY kode_mk ASC")->fetchAll();
$mkFilter = $_GET['mk_filter'] ?? ($allMk[0]['kode_mk'] ?? '');
$angkatanFilter = $_GET['angkatan_filter'] ?? '';

if ($angkatanFilter !== '') {
    $stmtPeserta = $pdo->prepare("
        SELECT m.nim, m.nama, p.nama_prodi AS prodi, m.angkatan, k.semester, k.nilai_angka
        FROM krs k
        INNER JOIN mahasiswa m ON k.nim = m.nim
        INNER JOIN prodi p ON m.kode_prodi = p.kode_prodi
        WHERE k.kode_mk = ? AND m.angkatan = ?
        ORDER BY m.nim ASC
    ");
    $stmtPeserta->execute([$mkFilter, (int)$angkatanFilter]);
} else {
    $stmtPeserta = $pdo->prepare("
        SELECT m.nim, m.nama, p.nama_prodi AS prodi, m.angkatan, k.semester, k.nilai_angka
        FROM krs k
        INNER JOIN mahasiswa m ON k.nim = m.nim
        INNER JOIN prodi p ON m.kode_prodi = p.kode_prodi
        WHERE k.kode_mk = ?
        ORDER BY m.nim ASC
    ");
    $stmtPeserta->execute([$mkFilter]);
}
$daftarPeserta = $stmtPeserta->fetchAll();
?>

<div class="page-header">
    <h3 class="page-title">Akademik Mahasiswa &amp; Transkrip</h3>
    <div class="quick-actions no-print">
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">Cetak Transkrip</button>
    </div>
</div>

<!-- Filter Mahasiswa -->
<div class="card mb-4 no-print">
    <div class="card-body">
        <form method="GET" class="filter-form">
            <input type="hidden" name="page" value="akademik">
            <input type="hidden" name="mk_filter" value="<?= htmlspecialchars($mkFilter) ?>">
            <input type="hidden" name="angkatan_filter" value="<?= htmlspecialchars($angkatanFilter) ?>">
            <div class="form-group grow-2">
                <label class="form-label">Pilih Mahasiswa</label>
                <select name="nim" class="form-select" onchange="this.form.submit()">
                    <?php foreach ($allMhs as $m): ?>
                        <option value="<?= htmlspecialchars($m['nim']) ?>" <?= $m['nim'] === $nimTerpilih ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['nim']) ?> - <?= htmlspecialchars($m['nama']) ?> (<?= htmlspecialchars($m['prodi']) ?> - <?= (int)$m['angkatan'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary">Tampilkan</button>
            </div>
        </form>
    </div>
</div>

<?php if ($profil): ?>
<div class="grid grid-split-4-8 mb-4" id="transkrip">
    <!-- Profil & Capaian Kumulatif -->
    <div>
        <div class="card profile-card mb-3">
            <div class="avatar-circle">
                <?= htmlspecialchars(strtoupper(substr($profil['nama'], 0, 2))) ?>
            </div>
            <h4 style="margin-bottom: 6px;"><?= htmlspecialchars($profil['nama']) ?></h4>
            <div class="text-muted text-small">NIM <?= htmlspecialchars($profil['nim']) ?></div>
            <div class="text-muted text-small">Prodi <?= htmlspecialchars($profil['prodi']) ?></div>
            <div class="text-muted text-small">Angkatan <?= (int)$profil['angkatan'] ?></div>
        </div>

        <div class="grid grid-2">
            <div class="card card-accent-primary">
                <div class="card-body">
                    <div class="text-small text-muted">Total SKS Tempuh</div>
                    <div class="kpi-value text-primary" style="font-size:1.5rem;">
                        <?= (int)$rekapKumulatif['total_sks_tempuh'] ?>
                    </div>
                </div>
            </div>
            <div class="card card-accent-success">
                <div class="card-body">
                    <div class="text-small text-muted">Rata Tertimbang</div>
                    <div class="kpi-value text-success" style="font-size:1.5rem;">
                        <?= $rekapKumulatif['rata_tertimbang'] !== null ? number_format((float)$rekapKumulatif['rata_tertimbang'], 2) : '-' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Transkrip Nilai -->
    <div class="card">
        <div class="card-header">
            <span>Transkrip Nilai Akademikgit a</span>
            <a href="index.php?page=krs&nim=<?= urlencode($nimTerpilih) ?>" class="btn btn-outline-secondary btn-sm no-print">Kelola KRS &rarr;</a>
        </div>
        <div class="card-body card-body-flush">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Semester</th>
                            <th>Kode</th>
                            <th>Mata Kuliah</th>
                            <th class="text-center">SKS</th>
                            <th class="text-center">Nilai</th>
                            <th class="text-center">Huruf</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transkrip)): ?>
                            <tr><td colspan="6" class="text-center text-muted">Belum ada riwayat pengambilan mata kuliah.</td></tr>
                        <?php else: ?>
                            <?php foreach ($transkrip as $t): ?>
                            <tr>
                                <td><?= htmlspecialchars($t['semester']) ?></td>
                                <td><?= htmlspecialchars($t['kode_mk']) ?></td>
                                <td><?= htmlspecialchars($t['nama_mk']) ?></td>
                                <td class="text-center"><?= (int)$t['sks'] ?></td>
                                <td class="text-center"><?= $t['nilai_angka'] !== null ? number_format((float)$t['nilai_angka'], 2) : '-' ?></td>
                                <td class="text-center fw-bold"><?= htmlspecialchars($t['nilai_huruf']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Peserta per MK & Angkatan (Soal 2f) -->
<div class="card no-print">
    <div class="card-header">
        <span>Daftar Peserta Setiap Mata Kuliah &amp; Angkatan
    </div>
    <div class="card-body">
        <form method="GET" class="filter-form mb-3">
            <input type="hidden" name="page" value="akademik">
            <input type="hidden" name="nim" value="<?= htmlspecialchars($nimTerpilih) ?>">
            <div class="form-group grow-2">
                <select name="mk_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                    <?php foreach ($allMk as $mk): ?>
                        <option value="<?= htmlspecialchars($mk['kode_mk']) ?>" <?= $mk['kode_mk'] === $mkFilter ? 'selected' : '' ?>>
                            <?= htmlspecialchars($mk['kode_mk']) ?> - <?= htmlspecialchars($mk['nama_mk']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group grow-1">
                <select name="angkatan_filter" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">Semua Angkatan</option>
                    <option value="2023" <?= $angkatanFilter === '2023' ? 'selected' : '' ?>>Angkatan 2023</option>
                    <option value="2024" <?= $angkatanFilter === '2024' ? 'selected' : '' ?>>Angkatan 2024</option>
                    <option value="2025" <?= $angkatanFilter === '2025' ? 'selected' : '' ?>>Angkatan 2025</option>
                    <option value="2026" <?= $angkatanFilter === '2026' ? 'selected' : '' ?>>Angkatan 2026</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Prodi</th>
                        <th>Angkatan</th>
                        <th>Semester</th>
                        <th>Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarPeserta)): ?>
                        <tr><td colspan="6" class="text-center text-muted">Tidak ada peserta ditemukan.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftarPeserta as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['nim']) ?></td>
                            <td><?= htmlspecialchars($p['nama']) ?></td>
                            <td><?= htmlspecialchars($p['prodi']) ?></td>
                            <td><?= (int)$p['angkatan'] ?></td>
                            <td><?= htmlspecialchars($p['semester']) ?></td>
                            <td><?= $p['nilai_angka'] !== null ? number_format((float)$p['nilai_angka'], 2) : '-' ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
